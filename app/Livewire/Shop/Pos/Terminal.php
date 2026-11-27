<?php

namespace App\Livewire\Shop\Pos;

use App\Enums\CustomerType;
use App\Enums\PaymentMethod;
use App\Enums\PriceLevel;
use App\Livewire\Concerns\WithItemPicker;
use App\Models\AcademicSession;
use App\Models\Account;
use App\Models\ClassSet;
use App\Models\Customer;
use App\Models\HeldSale;
use App\Models\ProductUnit;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Shift;
use App\Models\User;
use App\Services\Inventory\InsufficientStock;
use App\Services\Parties\SaveCustomer;
use App\Services\Sales\Authority;
use App\Services\Sales\Checkout;
use App\Services\Sales\NeedsApproval;
use App\Services\Sales\PinApprovals;
use App\Services\Sales\PricesChanged;
use App\Services\Sales\RecordSaleReturn;
use App\Services\Sales\SaleRefused;
use App\Services\Sales\Shifts;
use App\Support\Decimal;
use App\Support\Printing\PrintSettings;
use App\Support\Tenancy\CurrentShop;
use App\Support\WhatsApp;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The till (permission: pos.access). The cart lives in the browser (the
 * posTerminal Alpine component in pos.js) so scanning and typing never wait
 * for the server; this component answers its questions (items, customers,
 * class sets, invoices to return against, held carts, PIN approvals) and
 * checks out the finished cart through App\Services\Sales\Checkout.
 *
 * Selling needs an open shift (one per cashier).
 */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Point of sale')]
class Terminal extends Component
{
    use WithItemPicker;

    /** How long a PIN approval stays usable, in seconds. */
    private const APPROVAL_TTL = 300;

    public ?int $shiftId = null;

    public string $openingFloat = '';

    /** ?return=INV-00012 (from a sale's page) opens the return for that invoice. */
    public string $returnNumber = '';

    public function mount(): void
    {
        $this->shiftId = Shift::openFor($this->user())?->id;
        $this->returnNumber = mb_substr(trim((string) request()->query('return', '')), 0, 30);
    }

    public function openShift(Shifts $shifts): void
    {
        $this->authorize('pos.access');
        $this->validate(['openingFloat' => ['nullable', 'numeric', 'min:0', 'max:99999999']], [], ['openingFloat' => 'cash in the drawer']);

        $this->shiftId = $shifts->open($this->user(), $this->openingFloat === '' ? '0' : $this->openingFloat)->id;
        $this->dispatch('toast', message: 'Shift opened. Happy selling!');
    }

    // ── Items ────────────────────────────────────────────────────────────

    protected function itemPicked(ProductVariant $variant, ?ProductUnit $unit = null): void
    {
        $this->dispatch('pos-add', line: $this->linePayload($variant, $unit));
    }

    private function linePayload(ProductVariant $variant, ?ProductUnit $unit = null, array $extra = []): array
    {
        $variant->loadMissing(['product.baseUnit', 'units.unit', 'stockLevels']);
        $unit ??= $variant->units->firstWhere('is_base', true) ?? $variant->units->first();

        return [
            'variant_id' => $variant->id,
            'name' => $variant->product->name,
            'label' => $variant->label(),
            'sku' => $variant->sku,
            'track_stock' => (bool) $variant->product->track_stock,
            'on_hand' => Decimal::trim($variant->onHand()),
            'base_short' => $variant->product->baseUnit?->short_name ?? 'pc',
            'tax_rate' => $variant->product->tax_rate !== null ? Decimal::trim($variant->product->tax_rate) : null,
            'unit_id' => $unit?->id,
            'units' => $variant->units->map(fn (ProductUnit $option) => [
                'id' => $option->id,
                'name' => $option->unit->name,
                'label' => $option->label(),
                'factor' => Decimal::trim($option->factor),
                'prices' => [
                    'retail' => $option->retail_price,
                    'wholesale' => $option->wholesale_price,
                    'school' => $option->school_price,
                ],
            ])->values()->all(),
        ] + $extra;
    }

    // ── Customers ────────────────────────────────────────────────────────

    public function customers(string $term = ''): array
    {
        $term = trim($term);

        return Customer::query()->listed()->where('is_active', true)
            ->when($term !== '', function (Builder $query) use ($term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->where(fn (Builder $q) => $q->where('name', 'like', $like)->orWhere('phone', 'like', $like)
                    ->orWhere('contact_person', 'like', $like)->orWhere('city', 'like', $like));
            })
            ->orderByRaw($term === '' ? 'updated_at DESC' : 'name')->limit(15)->get()
            ->map(fn (Customer $customer) => $this->customerPayload($customer))->all();
    }

    public function customer(int $id): ?array
    {
        $customer = Customer::query()->find($id);

        return $customer ? $this->customerPayload($customer) : null;
    }

    /** Quick add from the till: name, phone and kind; the rest can be filled in later. */
    public function addCustomer(string $name, string $phone = '', string $type = 'individual'): array
    {
        if (! $this->user()->can('customers.manage')) {
            return ['ok' => false, 'error' => 'Your role can’t add customers. Ask someone who can, or sell as Walk-in.'];
        }

        $validator = Validator::make(['name' => trim($name), 'phone' => trim($phone), 'type' => $type], [
            'name' => ['required', 'string', 'max:160', Rule::unique('customers', 'name')->where('shop_id', CurrentShop::id())],
            'phone' => ['nullable', 'string', 'max:30'],
            'type' => ['required', Rule::in(array_column(CustomerType::cases(), 'value'))],
        ], ['name.unique' => 'There’s already a customer with that name; search for them instead.']);
        if ($validator->fails()) {
            return ['ok' => false, 'error' => $validator->errors()->first()];
        }

        try {
            $customer = app(SaveCustomer::class)->handle(null, [
                'name' => trim($name),
                'phone' => trim($phone) ?: null,
                'type' => $type,
                'price_level' => $type === 'school' ? PriceLevel::School->value : PriceLevel::Retail->value,
            ]);
        } catch (\Throwable $e) {
            report($e);

            return ['ok' => false, 'error' => 'That customer couldn’t be added. Check the name isn’t already in use.'];
        }

        return ['ok' => true, 'customer' => $this->customerPayload($customer)];
    }

    private function customerPayload(Customer $customer): array
    {
        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'kind' => $customer->is_walk_in ? 'Walk-in' : $customer->type->label(),
            'is_walk_in' => (bool) $customer->is_walk_in,
            'is_school' => $customer->isSchool(),
            'level' => $customer->price_level->value,
            'level_label' => $customer->price_level->label(),
            'balance' => (string) $customer->balance,
            'credit_limit' => $customer->credit_limit !== null ? (string) $customer->credit_limit : null,
        ];
    }

    // ── Class sets ───────────────────────────────────────────────────────

    public function classSets(?int $customerId = null): array
    {
        $session = AcademicSession::query()->where('is_current', true)->first();
        $level = $customerId ? (Customer::query()->find($customerId)?->price_level ?? PriceLevel::Retail) : PriceLevel::Retail;

        return ClassSet::query()->with(['grade', 'school', 'items.variant.baseUnit'])
            ->where('is_active', true)
            ->when($session, fn ($q) => $q->where('academic_session_id', $session->id))
            ->get()
            ->sortBy(fn (ClassSet $set) => [$set->school_id === $customerId ? 0 : 1, $set->school?->name ?? '', $set->grade->sort_order ?? 0])
            ->map(fn (ClassSet $set) => [
                'id' => $set->id,
                'title' => $set->title(),
                'school' => $set->schoolName(),
                'items' => $set->items->count(),
                'optional' => $set->items->where('is_optional', true)->count(),
                'total' => $set->total($level),
            ])->values()->all();
    }

    public function classSetLines(int $id): array
    {
        $set = ClassSet::query()->with(['grade', 'school', 'items.variant'])->find($id);
        if (! $set) {
            return [];
        }

        $variants = ProductVariant::query()->with(['product.baseUnit', 'units.unit', 'stockLevels'])
            ->whereKey($set->items->pluck('variant_id'))->get()->keyBy('id');

        return $set->items->map(function ($item) use ($variants, $set) {
            $variant = $variants[$item->variant_id] ?? null;
            if (! $variant || ! $variant->is_active || ! $variant->product->is_active) {
                return null;
            }

            return $this->linePayload($variant, null, [
                'quantity' => Decimal::trim($item->quantity),
                'class_set_id' => $set->id,
                'set_title' => $set->title().' · '.$set->schoolName(),
                'optional' => (bool) $item->is_optional,
            ]);
        })->filter()->values()->all();
    }

    // ── Returns ──────────────────────────────────────────────────────────

    /** An invoice to take items back from, with what's left of each line. */
    public function findSale(string $number): array
    {
        $number = Str::upper(trim($number));
        if ($number === '') {
            return ['ok' => false, 'error' => 'Type or scan the invoice number.'];
        }

        $sale = Sale::query()->with(['customer', 'items.variant.product', 'items.returnItems.saleReturn'])
            ->where('number', $number)->first()
            ?? Sale::query()->with(['customer', 'items.variant.product', 'items.returnItems.saleReturn'])->where('number', 'like', '%'.addcslashes($number, '%_\\'))->latest('id')->first();

        if (! $sale) {
            return ['ok' => false, 'error' => "No invoice {$number} in this shop."];
        }
        if ($sale->isVoided()) {
            return ['ok' => false, 'error' => "{$sale->number} is void."];
        }

        $items = $sale->items->map(fn (SaleItem $item) => [
            'sale_item_id' => $item->id,
            'name' => $item->item_name,
            'unit' => $item->unit_label,
            'sold' => Decimal::trim($item->quantity),
            'returnable' => Decimal::trim(Decimal::div($item->returnableQuantity(), $item->factor)),
            'unit_paid' => $item->paidUnitPrice(),
        ])->filter(fn ($item) => Decimal::isPositive($item['returnable']))->values()->all();

        return [
            'ok' => true,
            'sale' => [
                'id' => $sale->id,
                'number' => $sale->number,
                'date' => $sale->sale_date->format('d/m/Y'),
                'total' => (string) $sale->total,
                'customer' => $this->customerPayload($sale->customer),
                'items' => $items,
            ],
        ];
    }

    /** What the return lines in the cart are worth, worked out exactly as the return will be. */
    public function returnValue(?int $saleId, array $lines, RecordSaleReturn $returns): array
    {
        try {
            $sale = $saleId ? Sale::query()->findOrFail($saleId) : null;
            $value = $returns->value($sale, array_map(fn ($line) => [
                'sale_item_id' => $line['sale_item_id'] ?? null,
                'product_unit_id' => $line['unit_id'] ?? null,
                'quantity' => (string) ($line['quantity'] ?? ''),
                'unit_price' => (string) ($line['unit_price'] ?? ''),
            ], array_values($lines)));
        } catch (SaleRefused|InvalidArgumentException|ModelNotFoundException $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }

        return ['ok' => true, 'total' => $value['total'], 'amounts' => array_column($value['lines'], 'line_total')];
    }

    // ── Held carts ───────────────────────────────────────────────────────

    public function heldSales(): array
    {
        return HeldSale::query()->with(['user', 'customer'])->latest()->get()->map(fn (HeldSale $held) => [
            'id' => $held->id,
            'label' => $held->label ?: ($held->customer && ! $held->customer->is_walk_in ? $held->customer->name : 'Cart #'.$held->id),
            'items' => $held->items_count,
            'total' => (string) $held->total,
            'by' => $held->user?->name,
            'when' => $held->created_at->diffForHumans(),
        ])->all();
    }

    public function hold(array $cart, string $label = '', string $total = '0'): array
    {
        $this->authorize('pos.access');
        $lines = $cart['lines'] ?? [];
        if (! is_array($lines) || $lines === [] || count($lines) > 300) {
            return ['ok' => false, 'error' => 'There’s nothing to hold.'];
        }

        HeldSale::create([
            'user_id' => $this->user()->id,
            'customer_id' => isset($cart['customer']['id']) && ! ($cart['customer']['is_walk_in'] ?? true) ? (int) $cart['customer']['id'] : null,
            'label' => mb_substr(trim($label), 0, 80) ?: null,
            'cart' => ['lines' => array_values($lines), 'customer' => $cart['customer'] ?? null, 'discount' => (string) ($cart['discount'] ?? ''), 'taxRate' => (string) ($cart['taxRate'] ?? ''), 'note' => (string) ($cart['note'] ?? '')],
            'items_count' => count($lines),
            'total' => is_numeric($total) ? Decimal::round($total, 2) : 0,
        ]);

        return ['ok' => true, 'count' => HeldSale::query()->count()];
    }

    public function resume(int $id): array
    {
        $held = HeldSale::query()->find($id);
        if (! $held) {
            return ['ok' => false, 'error' => 'That cart was already resumed at another till.'];
        }

        $cart = $held->cart;
        $held->delete();

        // Refresh the customer (their balance may have changed).
        if (isset($cart['customer']['id']) && ($customer = Customer::query()->find((int) $cart['customer']['id']))) {
            $cart['customer'] = $this->customerPayload($customer);
        }

        return ['ok' => true, 'cart' => $cart, 'count' => HeldSale::query()->count()];
    }

    public function discardHeld(int $id): array
    {
        HeldSale::query()->whereKey($id)->delete();

        return ['ok' => true, 'held' => $this->heldSales()];
    }

    // ── Approvals and checkout ───────────────────────────────────────────

    /**
     * Someone types their PIN to allow what the cashier's role doesn't. The
     * approval is good for this cart for a few minutes.
     *
     * @param  list<string>  $permissions
     */
    public function approve(string $pin, array $permissions, ?string $discountPercent, PinApprovals $pins): array
    {
        $key = 'pos-pin:'.CurrentShop::id().':'.$this->user()->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return ['ok' => false, 'error' => 'Too many wrong PINs. Wait '.RateLimiter::availableIn($key).' seconds.'];
        }

        $approver = $pins->find($pin);
        if (! $approver) {
            RateLimiter::hit($key, 60);

            return ['ok' => false, 'error' => 'That PIN isn’t right.'];
        }
        RateLimiter::clear($key);

        foreach (array_intersect($permissions, ['pos.override-price', 'pos.discount', 'pos.credit-sale', 'sales.returns']) as $permission) {
            if (! $approver->can($permission)) {
                return ['ok' => false, 'error' => "{$approver->name}’s role can’t approve this either."];
            }
        }
        if (in_array('pos.discount', $permissions, true) && is_numeric($discountPercent)) {
            $limit = Authority::discountLimit($approver);
            if ($limit !== null && Decimal::cmp($discountPercent, $limit) > 0) {
                return ['ok' => false, 'error' => "{$approver->name} can give up to ".Decimal::trim($limit).'% discount.'];
            }
        }

        $token = Str::random(40);
        session()->put("pos.approvals.{$token}", ['user_id' => $approver->id, 'expires' => now()->addSeconds(self::APPROVAL_TTL)->timestamp]);

        return ['ok' => true, 'token' => $token, 'name' => $approver->name];
    }

    /** @param  list<string>  $approvals  tokens from approve() */
    public function checkout(array $cart, array $approvals, Checkout $checkout): array
    {
        $this->authorize('pos.access');

        $shift = $this->shiftId ? Shift::query()->open()->where('user_id', $this->user()->id)->find($this->shiftId) : null;
        if (! $shift) {
            return ['ok' => false, 'error' => 'Your shift is closed. Open a shift to keep selling.', 'reload' => true];
        }

        $validator = Validator::make($cart, [
            'uuid' => ['required', 'uuid'],
            'customer_id' => ['nullable', 'integer'],
            'lines' => ['array', 'max:300'],
            'lines.*.unit_id' => ['required', 'integer'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'lines.*.list_price' => ['nullable', 'numeric'],
            'lines.*.discount' => ['nullable', 'numeric', 'min:0'],
            'lines.*.class_set_id' => ['nullable', 'integer'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'return_sale_id' => ['nullable', 'integer'],
            'returns' => ['array', 'max:300'],
            'returns.*.sale_item_id' => ['nullable', 'integer'],
            'returns.*.unit_id' => ['nullable', 'integer'],
            'returns.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'returns.*.unit_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'payments' => ['array', 'max:10'],
            'payments.*.option' => ['required', 'string', 'max:40'],
            'payments.*.amount' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'payments.*.reference' => ['nullable', 'string', 'max:60'],
            'credit' => ['nullable', 'numeric', 'min:0'],
            'expected_total' => ['required', 'numeric'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        if ($validator->fails()) {
            return ['ok' => false, 'error' => $validator->errors()->first()];
        }

        $authority = new Authority($this->user(), $this->approvers($approvals));

        try {
            $result = $checkout->handle($cart, $authority, $shift);
        } catch (NeedsApproval $e) {
            return ['ok' => false, 'approval' => ['reasons' => array_values($e->reasons), 'permissions' => array_keys($e->reasons), 'percent' => $e->discountPercent]];
        } catch (PricesChanged $e) {
            return ['ok' => false, 'error' => $e->getMessage(), 'prices' => $e->prices];
        } catch (InsufficientStock $e) {
            return ['ok' => false, 'error' => 'Only '.qty($e->available)." of {$e->variant->displayName()} is in stock."];
        } catch (SaleRefused|DomainException|InvalidArgumentException $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        } catch (ModelNotFoundException) {
            return ['ok' => false, 'error' => 'The customer or invoice in the cart no longer exists.'];
        }

        foreach ($approvals as $token) {
            session()->forget('pos.approvals.'.$token);
        }

        return ['ok' => true] + $this->resultPayload($result);
    }

    /** @return list<User> */
    private function approvers(array $tokens): array
    {
        $ids = [];
        foreach (array_slice($tokens, 0, 5) as $token) {
            $approval = is_string($token) ? session("pos.approvals.{$token}") : null;
            if ($approval && $approval['expires'] >= now()->timestamp) {
                $ids[] = $approval['user_id'];
            }
        }

        return $ids === [] ? [] : User::query()->ofShop(CurrentShop::getOrFail())->where('is_active', true)->whereKey($ids)->get()->all();
    }

    private function resultPayload(array $result): array
    {
        $sale = $result['sale'];
        $return = $result['return'];
        $customer = ($sale ?? $return)->customer()->first();

        return [
            'change' => $result['change'],
            'customer' => $this->customerPayload($customer),
            'sale' => $sale ? [
                'id' => $sale->id,
                'number' => $sale->number,
                'total' => (string) $sale->total,
                'credit' => (string) $sale->credit,
                'show_url' => route('shop.sales.show', $sale),
                'receipt_url' => route('shop.sales.receipt', $sale),
                'invoice_url' => route('shop.sales.invoice', $sale),
                'whatsapp_url' => WhatsApp::forSale($sale),
            ] : null,
            'return' => $return ? [
                'id' => $return->id,
                'number' => $return->number,
                'total' => (string) $return->total,
                'refunded' => (string) $return->refunded,
                'credited' => (string) $return->credited,
                'show_url' => route('shop.sale-returns.show', $return),
                'receipt_url' => route('shop.sale-returns.receipt', $return),
            ] : null,
        ];
    }

    private function user(): User
    {
        return Auth::guard('web')->user();
    }

    public function render(): View
    {
        $shift = $this->shiftId ? Shift::query()->find($this->shiftId) : null;
        if ($shift && ! $shift->isOpen()) {
            $shift = null;
            $this->shiftId = null;
        }

        $user = $this->user();
        $shop = CurrentShop::getOrFail();

        return view('livewire.shop.pos.terminal', [
            'shift' => $shift,
            'config' => $shift ? [
                'walkIn' => $this->customerPayload(Customer::walkIn()),
                'options' => Account::paymentOptions()->map(fn ($option) => [
                    'key' => $option['key'],
                    'label' => $option['label'],
                    'method' => $option['method']->value,
                    'short' => match ($option['method']) {
                        PaymentMethod::Cash => 'Cash',
                        PaymentMethod::Card => 'Card',
                        PaymentMethod::Bank => 'Bank',
                    },
                ])->values()->all(),
                'taxInclusive' => (bool) $shop->setting('sales.tax_inclusive', false),
                'allowNegative' => $shop->allowsNegativeStock(),
                'blockCredit' => $shop->blocksOverCreditLimit(),
                'print' => PrintSettings::for($shop),
                'can' => [
                    'override' => $user->can('pos.override-price'),
                    'discount' => $user->can('pos.discount'),
                    'discountLimit' => Authority::discountLimit($user),
                    'credit' => $user->can('pos.credit-sale'),
                    'returns' => $user->can('sales.returns'),
                    'addCustomer' => $user->can('customers.manage'),
                ],
                'held' => HeldSale::query()->count(),
                'shift' => ['id' => $shift->id, 'title' => $shift->title(), 'url' => route('shop.shifts.show', $shift)],
                'returnNumber' => $this->returnNumber,
            ] : null,
        ]);
    }
}
