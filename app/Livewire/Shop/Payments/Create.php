<?php

namespace App\Livewire\Shop\Payments;

use App\Enums\PaymentMethod;
use App\Models\Account;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\PurchaseBill;
use App\Models\SalesOrder;
use App\Models\Supplier;
use App\Services\Money\RecordPayment;
use App\Support\DateInput;
use App\Support\Decimal;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Receive a payment from a customer or school (permission: payments.receive)
 * or pay a supplier (suppliers.manage). The other way round is a refund:
 * paying back a customer's advance also needs accounts.manage.
 *
 * Query string: ?customer= or ?supplier= picks the party, ?bill= links a
 * supplier payment to a purchase bill, ?order= marks a customer payment as
 * an advance against a sales order, ?refund=1 starts as a refund.
 */
#[Layout('layouts::app', ['area' => 'shop'])]
class Create extends Component
{
    /** customer | supplier (fixed by the route) */
    #[Locked]
    public string $kind = 'customer';

    public string $partyId = '';

    public bool $refund = false;

    /** "accountId:method", from Account::paymentOptions() */
    public string $paidVia = '';

    public string $amount = '';

    public string $discount = '';

    public string $date = '';

    public string $referenceNo = '';

    public string $note = '';

    #[Locked]
    public ?int $billId = null;

    #[Locked]
    public ?int $orderId = null;

    public function mount(string $kind): void
    {
        $this->kind = $kind;
        $this->authorize($this->isSupplier() ? 'suppliers.manage' : 'payments.receive');

        $this->date = DateInput::today();
        $this->paidVia = (string) $this->paymentOptions()->first()['key'];

        $partyId = (int) request()->query($this->isSupplier() ? 'supplier' : 'customer');
        if ($partyId && $this->parties()->contains('id', $partyId)) {
            $this->partyId = (string) $partyId;
        }

        if ($this->isSupplier() && ($billId = (int) request()->query('bill'))) {
            $bill = PurchaseBill::query()->notVoided()->find($billId);
            if ($bill) {
                $this->billId = $bill->id;
                $this->partyId = (string) $bill->supplier_id;
            }
        }

        if (! $this->isSupplier() && ($orderId = (int) request()->query('order'))) {
            $order = SalesOrder::query()->find($orderId);
            if ($order && ! $order->isClosed()) {
                $this->orderId = $order->id;
                $this->partyId = (string) $order->customer_id;
            }
        }

        $this->refund = request()->boolean('refund') && $this->canRefund();
        $this->suggestAmount();
    }

    private function isSupplier(): bool
    {
        return $this->kind === 'supplier';
    }

    private function canRefund(): bool
    {
        $user = Auth::guard('web')->user();

        return $this->isSupplier() ? true : $user->can('accounts.manage');
    }

    public function updatedPartyId(): void
    {
        $this->billId = null;
        $this->orderId = null;
        $this->suggestAmount();
    }

    public function updatedRefund(): void
    {
        if ($this->refund && ! $this->canRefund()) {
            $this->refund = false;
        }
        $this->discount = '';
        if (! $this->paymentOptions()->contains('key', $this->paidVia)) {
            $this->paidVia = (string) $this->paymentOptions()->first()['key'];
        }
        $this->suggestAmount();
    }

    /** Fill in the balance (or the advance, for a refund) as a starting amount. */
    private function suggestAmount(): void
    {
        $party = $this->party();
        $this->amount = '';

        if (! $party) {
            return;
        }

        $balance = $party->balance;
        if (! $this->refund && Decimal::isPositive($balance)) {
            $this->amount = Decimal::trim($balance);
        } elseif ($this->refund && Decimal::isNegative($balance)) {
            $this->amount = Decimal::trim(Decimal::abs($balance));
        }
    }

    /** @return Collection<int, Customer|Supplier> active parties for the picker */
    private function parties(): Collection
    {
        return $this->isSupplier()
            ? Supplier::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'balance', 'city'])
            : Customer::query()->listed()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'type', 'balance', 'city']);
    }

    private function party(): Customer|Supplier|null
    {
        if ($this->partyId === '') {
            return null;
        }

        return $this->isSupplier()
            ? Supplier::query()->where('is_active', true)->find((int) $this->partyId)
            : Customer::query()->listed()->where('is_active', true)->find((int) $this->partyId);
    }

    /** Money in can come by card; money out goes as cash or a bank transfer. */
    private function paymentOptions(): Collection
    {
        $incoming = $this->direction() === Payment::IN;

        return Account::paymentOptions()->reject(fn ($option) => ! $incoming && $option['method'] === PaymentMethod::Card)->values();
    }

    private function direction(): string
    {
        $usual = $this->isSupplier() ? Payment::OUT : Payment::IN;

        return $this->refund ? ($usual === Payment::IN ? Payment::OUT : Payment::IN) : $usual;
    }

    public function save(RecordPayment $recorder): void
    {
        $this->authorize($this->isSupplier() ? 'suppliers.manage' : 'payments.receive');
        if ($this->refund && ! $this->canRefund()) {
            abort(403);
        }

        $this->validate([
            'partyId' => ['required'],
            'paidVia' => ['required', Rule::in($this->paymentOptions()->pluck('key'))],
            'amount' => [$this->refund || $this->discount === '' ? 'required' : 'nullable', 'numeric', 'min:0', 'max:99999999'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'date' => DateInput::rules(),
            'referenceNo' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'partyId.required' => $this->isSupplier() ? 'Choose the supplier.' : 'Choose who paid.',
            'paidVia.in' => 'Choose an account.',
        ], ['paidVia' => 'account', 'referenceNo' => 'reference']);

        $party = $this->party() ?? throw ValidationException::withMessages(['partyId' => 'Choose someone from the list.']);
        $option = $this->paymentOptions()->firstWhere('key', $this->paidVia);
        $bill = $this->billId ? PurchaseBill::query()->notVoided()->where('supplier_id', $party->id)->find($this->billId) : null;
        $order = $this->orderId && ! $this->refund ? SalesOrder::query()->where('customer_id', $party->id)->find($this->orderId) : null;

        try {
            $payment = $recorder->handle(
                $party,
                $this->direction(),
                Account::query()->findOrFail($option['account_id']),
                $option['method'],
                $this->amount === '' ? '0' : $this->amount,
                DateInput::parse($this->date),
                $this->refund ? '0' : ($this->discount === '' ? '0' : $this->discount),
                $this->referenceNo,
                $this->note,
                $bill ?? $order,
            );
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['amount' => $e->getMessage()]);
        }

        session()->flash('toast', ['message' => "Saved {$payment->number}."]);
        $this->redirectRoute('shop.payments.show', ['payment' => $payment], navigate: true);
    }

    public function render(): View
    {
        $party = $this->party();
        $settled = Decimal::add($this->amount === '' || ! is_numeric($this->amount) ? '0' : $this->amount,
            $this->refund || $this->discount === '' || ! is_numeric($this->discount) ? '0' : $this->discount);
        $after = $party ? ($this->refund ? Decimal::add($party->balance, $settled) : Decimal::sub($party->balance, $settled)) : null;

        $title = match (true) {
            $this->isSupplier() && $this->refund => 'Refund from supplier',
            $this->isSupplier() => 'Pay a supplier',
            $this->refund => 'Refund a customer',
            default => 'Receive a payment',
        };

        return view('livewire.shop.payments.create', [
            'parties' => $this->parties(),
            'party' => $party,
            'options' => $this->paymentOptions(),
            'bill' => $this->billId ? PurchaseBill::query()->find($this->billId) : null,
            'order' => $this->orderId ? SalesOrder::query()->find($this->orderId) : null,
            'balanceAfter' => $after,
            'isSupplier' => $this->isSupplier(),
            'canRefund' => $this->canRefund(),
            'pageTitle' => $title,
        ])->title($title);
    }
}
