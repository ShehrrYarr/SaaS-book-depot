<?php

namespace App\Services\Sales;

use App\Enums\PaymentMethod;
use App\Enums\PriceLevel;
use App\Models\Account;
use App\Models\Customer;
use App\Models\ProductUnit;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\Shift;
use App\Models\User;
use App\Support\Audit;
use App\Support\Decimal;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The till's checkout: takes the whole cart the browser built and records it
 * as a sale, a return, or both (an exchange) in one transaction.
 *
 * The cart carries an ID made in the browser, so a checkout retried after a
 * network error returns the sale already made instead of selling twice.
 * Prices, discounts and tax are worked out again here (SaleMath); if the
 * till's total differs because a price changed, nothing is saved.
 *
 * Cart: uuid, customer_id, price_level, lines[unit_id, quantity, unit_price,
 * list_price, discount, class_set_id], discount, tax_rate, return_sale_id,
 * returns[sale_item_id | unit_id + unit_price + list_price, quantity],
 * payments[option "accountId:method", amount, reference], credit,
 * expected_total (sale total − returns), note.
 *
 * price_level is the till's Retail / Wholesale / School switch; it starts at
 * the customer's own level. A level that makes any item cheaper than the
 * customer's own prices counts as a price change.
 *
 * When the cart needs more than the cashier's role allows (a changed price,
 * a cheaper price level, a discount over their limit, credit, a return), NeedsApproval says what;
 * the till asks for an approver's PIN and checks out again with them in the
 * Authority.
 */
final class Checkout
{
    public function __construct(
        private readonly RecordSale $sales,
        private readonly RecordSaleReturn $returns,
    ) {}

    /** @return array{sale: ?Sale, return: ?SaleReturn, change: string} */
    public function handle(array $cart, Authority $authority, ?Shift $shift): array
    {
        $uuid = (string) ($cart['uuid'] ?? '');
        if ($done = $this->alreadyDone($uuid)) {
            return $done;
        }

        $customer = filled($cart['customer_id'] ?? null)
            ? Customer::query()->where('is_active', true)->findOrFail((int) $cart['customer_id'])
            : Customer::walkIn();
        $taxRate = filled($cart['tax_rate'] ?? null) ? Decimal::round($cart['tax_rate'], 2) : null;
        if ($taxRate !== null && (Decimal::isNegative($taxRate) || Decimal::cmp($taxRate, 100) > 0)) {
            throw new InvalidArgumentException('Enter a GST rate between 0 and 100%.');
        }

        $level = filled($cart['price_level'] ?? null)
            ? (PriceLevel::tryFrom((string) $cart['price_level']) ?? throw new InvalidArgumentException('Choose Retail, Wholesale or School prices.'))
            : $customer->price_level;
        [$lines, $cheaperLevel] = $this->saleLines($cart['lines'] ?? [], $customer, $level, $taxRate);
        $returnSale = null;
        if (filled($cart['return_sale_id'] ?? null)) {
            $returnSale = Sale::query()->findOrFail((int) $cart['return_sale_id']);
            if ($returnSale->customer_id !== $customer->id) {
                throw new InvalidArgumentException("Items from {$returnSale->number} go back to the customer on it.");
            }
        }
        $returnLines = $this->returnLines($cart['returns'] ?? [], $customer);

        if ($lines === [] && $returnLines === []) {
            throw new InvalidArgumentException('The cart is empty.');
        }

        $inclusive = (bool) CurrentShop::getOrFail()->setting('sales.tax_inclusive', false);
        $math = $lines !== [] ? SaleMath::totals($lines, Decimal::round($cart['discount'] ?? '0', 2), $inclusive) : null;
        $saleTotal = $math['total'] ?? '0';
        $returnValue = $returnLines !== [] ? $this->returns->value($returnSale, $returnLines) : null;
        $returnTotal = $returnValue['total'] ?? '0';

        if (isset($cart['expected_total']) && Decimal::cmp(Decimal::sub($saleTotal, $returnTotal), Decimal::round($cart['expected_total'], 2)) !== 0) {
            throw new SaleRefused('The total worked out here is '.money(Decimal::sub($saleTotal, $returnTotal)).', not '.money($cart['expected_total']).'. Check the cart and try again.');
        }

        $exchanged = Decimal::cmp($returnTotal, $saleTotal) < 0 ? $returnTotal : $saleTotal;
        $settlement = $this->settle($cart, $customer, Decimal::sub($saleTotal, $returnTotal));

        $approvers = $this->checkAuthority($authority, $lines, $returnLines, $math, $customer, $settlement, $cheaperLevel ? $level : null);

        try {
            $result = DB::transaction(function () use ($customer, $lines, $cart, $taxRate, $shift, $uuid, $returnSale, $returnLines, $exchanged, $settlement, $level) {
                // Lock every item involved in id order up front: the return brings stock in and the sale takes it out.
                $variantIds = ProductUnit::query()->whereKey(collect($lines)->pluck('product_unit_id')->merge(collect($returnLines)->pluck('product_unit_id'))->filter())
                    ->pluck('variant_id');
                ProductVariant::query()->whereKey($variantIds->unique())->orderBy('id')->lockForUpdate()->get();

                $note = filled($cart['note'] ?? null) ? mb_substr(trim($cart['note']), 0, 500) : null;

                $return = $returnLines === [] ? null : $this->returns->handle(
                    $customer, $returnLines, $returnSale,
                    refunds: $settlement['refunds'], credited: $settlement['credited'], exchanged: $exchanged,
                    shift: $shift, note: $lines === [] ? $note : null, clientUuid: $uuid !== '' ? $uuid : null,
                );

                $sale = $lines === [] ? null : $this->sales->handle(
                    $customer, $lines, Decimal::round($cart['discount'] ?? '0', 2), $taxRate,
                    payments: $settlement['payments'], shift: $shift, tendered: $settlement['tendered'], change: $settlement['change'],
                    exchangeCredit: $exchanged, clientUuid: $uuid !== '' ? $uuid : null, note: $note, priceLevel: $level,
                );

                if ($sale && $return) {
                    $return->update(['exchange_sale_id' => $sale->id]);
                }

                return ['sale' => $sale, 'return' => $return, 'change' => $settlement['change']];
            });
        } catch (UniqueConstraintViolationException $e) {
            // The same checkout arrived twice at once; the other one saved it.
            return $this->alreadyDone($uuid) ?? throw $e;
        }

        $this->audit($result['sale'], $lines, $math, $approvers, $level !== $customer->price_level ? $customer : null);

        return $result;
    }

    /** @return array{sale: ?Sale, return: ?SaleReturn, change: string}|null */
    private function alreadyDone(string $uuid): ?array
    {
        if ($uuid === '') {
            return null;
        }

        $sale = Sale::query()->where('client_uuid', $uuid)->first();
        if ($sale) {
            return ['sale' => $sale, 'return' => $sale->exchangeReturn, 'change' => (string) $sale->change_due];
        }

        $return = SaleReturn::query()->where('client_uuid', $uuid)->first();

        return $return ? ['sale' => null, 'return' => $return, 'change' => '0'] : null;
    }

    /**
     * The cart's lines with today's prices at the chosen level, and the tax
     * rate each pays; and whether that level makes anything cheaper than the
     * customer's own prices.
     *
     * @return array{0: list<array<string, mixed>>, 1: bool}
     */
    private function saleLines(array $cartLines, Customer $customer, PriceLevel $level, ?string $taxRate): array
    {
        $units = ProductUnit::query()->with(['variant.product'])->whereKey(collect($cartLines)->pluck('unit_id'))->get()->keyBy('id');

        $lines = [];
        $changed = [];
        $cheaper = false;
        foreach ($cartLines as $line) {
            $unit = $units[(int) ($line['unit_id'] ?? 0)] ?? throw new InvalidArgumentException('An item in the cart no longer exists.');
            if (! $unit->variant->is_active || ! $unit->variant->product->is_active) {
                throw new SaleRefused("{$unit->variant->displayName()} is no longer sold. Remove it from the cart.");
            }
            foreach (['quantity', 'unit_price'] as $field) {
                if (! is_numeric($line[$field] ?? null) || Decimal::isNegative($line[$field]) || ($field === 'quantity' && ! Decimal::isPositive($line[$field]))) {
                    throw new InvalidArgumentException("Check the quantity and price of {$unit->variant->displayName()}.");
                }
            }
            $discount = filled($line['discount'] ?? null) ? $line['discount'] : '0';
            if (! is_numeric($discount) || Decimal::isNegative($discount)) {
                throw new InvalidArgumentException("Check the discount on {$unit->variant->displayName()}.");
            }

            $listPrice = $unit->priceFor($level);
            if (isset($line['list_price']) && Decimal::cmp($line['list_price'], $listPrice) !== 0) {
                $changed[$unit->id] = Decimal::round($listPrice, 2);
            }
            if ($level !== $customer->price_level && Decimal::cmp($listPrice, $unit->priceFor($customer->price_level)) < 0) {
                $cheaper = true;
            }

            $lines[] = [
                'product_unit_id' => $unit->id,
                'quantity' => Decimal::trim(Decimal::round($line['quantity'], 3)),
                'unit_price' => Decimal::round($line['unit_price'], 2),
                'list_price' => Decimal::round($listPrice, 2),
                'discount' => Decimal::round($discount, 2),
                'tax_rate' => $taxRate ?? ($unit->variant->product->tax_rate !== null ? (string) $unit->variant->product->tax_rate : '0'),
                'class_set_id' => filled($line['class_set_id'] ?? null) ? (int) $line['class_set_id'] : null,
            ];
        }

        if ($changed !== []) {
            throw new PricesChanged($changed);
        }

        return [$lines, $cheaper];
    }

    private function returnLines(array $cartReturns, Customer $customer): array
    {
        $units = ProductUnit::query()->whereKey(collect($cartReturns)->pluck('unit_id')->filter())->get()->keyBy('id');

        return array_map(function (array $line) use ($units, $customer) {
            if (filled($line['sale_item_id'] ?? null)) {
                return ['sale_item_id' => (int) $line['sale_item_id'], 'quantity' => (string) ($line['quantity'] ?? '')];
            }

            $unit = $units[(int) ($line['unit_id'] ?? 0)] ?? throw new InvalidArgumentException('An item being returned no longer exists.');

            return [
                'product_unit_id' => $unit->id,
                'quantity' => (string) ($line['quantity'] ?? ''),
                'unit_price' => (string) ($line['unit_price'] ?? ''),
                'list_price' => Decimal::round($unit->priceFor($customer->price_level), 2),
            ];
        }, array_values($cartReturns));
    }

    /**
     * How the difference is settled. $net > 0: the customer pays it (money,
     * and/or on account); cash beyond what's due is change. $net < 0: the
     * shop pays it back (cash or bank) or credits the customer's account.
     *
     * @return array{payments: list<array>, refunds: list<array>, credited: string, change: string, tendered: ?string, credit: string, cash: string}
     */
    private function settle(array $cart, Customer $customer, string $net): array
    {
        $options = Account::paymentOptions()->keyBy('key');
        $accounts = Account::query()->whereKey($options->pluck('account_id'))->get()->keyBy('id');
        $credit = filled($cart['credit'] ?? null) ? Decimal::round($cart['credit'], 2) : '0.00';
        if (Decimal::isNegative($credit)) {
            throw new InvalidArgumentException('The amount on account can’t be negative.');
        }

        $rows = collect($cart['payments'] ?? [])->map(function ($row) use ($options, $accounts) {
            $option = $options[$row['option'] ?? ''] ?? throw new InvalidArgumentException('Choose how each payment was made.');
            if (! is_numeric($row['amount'] ?? null) || ! Decimal::isPositive($row['amount'])) {
                throw new InvalidArgumentException('Each payment needs an amount above zero.');
            }

            return [
                'account' => $accounts[$option['account_id']],
                'method' => $option['method'],
                'amount' => Decimal::round($row['amount'], 2),
                'reference_no' => filled($row['reference'] ?? null) ? mb_substr(trim($row['reference']), 0, 60) : null,
            ];
        })->values();

        $paid = Decimal::sum($rows->pluck('amount'));

        if (! Decimal::isNegative($net)) {
            $cash = Decimal::sum($rows->where('method', PaymentMethod::Cash)->pluck('amount'));
            $change = Decimal::round(Decimal::sub(Decimal::add($paid, $credit), $net), 2);

            if (Decimal::isNegative($change)) {
                throw new SaleRefused(money(Decimal::negate($change)).' is still to pay. Take more, or put it on the customer’s account.');
            }
            if (Decimal::cmp($change, $cash) > 0 || Decimal::cmp($credit, $net) > 0) {
                throw new SaleRefused('The payments come to more than is due. Only cash can be more than the bill (the rest is change).');
            }
            if (Decimal::isPositive($credit) && $customer->is_walk_in) {
                throw new SaleRefused('Choose the customer to put '.money($credit).' on their account, or take the full amount.');
            }
            if (Decimal::isPositive($credit) && CurrentShop::getOrFail()->blocksOverCreditLimit() && $customer->isOverCreditLimit($credit)) {
                throw new SaleRefused("{$customer->name} would go over their credit limit of ".money($customer->credit_limit).' (they owe '.money($customer->balance).' now).');
            }

            return [
                'payments' => $this->keptPayments($rows, $change),
                'refunds' => [],
                'credited' => '0',
                'credit' => $credit,
                'change' => $change,
                'tendered' => Decimal::isPositive($cash) ? $cash : null,
                'cash' => $cash,
            ];
        }

        $due = Decimal::negate($net);
        if ($rows->contains('method', PaymentMethod::Card)) {
            throw new SaleRefused('Refunds are paid in cash or by bank transfer, not to a card.');
        }
        if (Decimal::cmp(Decimal::add($paid, $credit), $due) !== 0) {
            throw new SaleRefused('The refund comes to '.money(Decimal::add($paid, $credit)).' but '.money($due).' is due back.');
        }
        if (Decimal::isPositive($credit) && $customer->is_walk_in) {
            throw new SaleRefused('The Walk-in Customer has no account to credit; pay the refund instead.');
        }

        return ['payments' => [], 'refunds' => $rows->all(), 'credited' => $credit, 'credit' => '0', 'change' => '0', 'tendered' => null, 'cash' => '0'];
    }

    /** Cash rows become one cash payment of what's kept after change. */
    private function keptPayments(Collection $rows, string $change): array
    {
        $kept = $rows->reject(fn ($row) => $row['method'] === PaymentMethod::Cash)->values()->all();
        $cashRows = $rows->where('method', PaymentMethod::Cash);

        if ($cashRows->isNotEmpty()) {
            $amount = Decimal::round(Decimal::sub(Decimal::sum($cashRows->pluck('amount')), $change), 2);
            if (Decimal::isPositive($amount)) {
                array_unshift($kept, ['account' => $cashRows->first()['account'], 'method' => PaymentMethod::Cash, 'amount' => $amount, 'reference_no' => null]);
            }
        }

        return $kept;
    }

    /**
     * What the cart needs beyond the cashier's role, with who approved each.
     *
     * @return array<string, User>
     *
     * @throws NeedsApproval
     */
    private function checkAuthority(Authority $authority, array $lines, array $returnLines, ?array $math, Customer $customer, array $settlement, ?PriceLevel $cheaperLevel = null): array
    {
        $needed = [];
        $approvers = [];
        $check = function (string $permission, string $reason) use ($authority, &$needed, &$approvers) {
            $approver = $authority->approverFor($permission);
            if ($approver === false) {
                $needed[$permission] = $reason;
            } elseif ($approver !== null) {
                $approvers[$permission] = $approver;
            }
        };

        $changedPrices = collect($lines)->filter(fn ($line) => Decimal::cmp($line['unit_price'], $line['list_price']) !== 0)->count()
            + collect($returnLines)->filter(fn ($line) => isset($line['list_price']) && Decimal::cmp($line['unit_price'], $line['list_price']) !== 0)->count();
        $reasons = [];
        if ($cheaperLevel) {
            $reasons[] = "{$cheaperLevel->label()} prices for {$customer->name} (their own: {$customer->price_level->label()})";
        }
        if ($changedPrices > 0) {
            $reasons[] = $changedPrices === 1 ? 'A changed price' : "{$changedPrices} changed prices";
        }
        if ($reasons !== []) {
            $check('pos.override-price', implode('; ', $reasons));
        }

        $percent = null;
        if ($math !== null && Decimal::isPositive($discount = Decimal::add(Decimal::sum(array_column($math['lines'], 'discount')), $math['discount']))) {
            $percent = Decimal::isPositive($math['gross']) ? Decimal::round(Decimal::div(Decimal::mul($discount, 100), $math['gross']), 2) : '100.00';
            $approver = $authority->discountApprover($percent);
            if ($approver === false) {
                $limit = Authority::discountLimit($authority->user);
                $needed['pos.discount'] = 'A discount of '.money($discount).' ('.Decimal::trim($percent).'%)'
                    .($limit === '0' ? '' : ($limit !== null ? '; your limit is '.Decimal::trim($limit).'%' : ''));
            } elseif ($approver !== null) {
                $approvers['pos.discount'] = $approver;
            }
        }

        // Credit the customer's advance already covers isn't really credit.
        if (Decimal::isPositive($settlement['credit']) && Decimal::isPositive(Decimal::add($customer->balance, $settlement['credit']))) {
            $check('pos.credit-sale', money($settlement['credit']).' on '.$customer->name.'’s account');
        }

        if ($returnLines !== []) {
            $check('sales.returns', 'Taking items back');
        }

        if ($needed !== []) {
            throw new NeedsApproval($needed, $percent);
        }

        return $approvers;
    }

    /** $levelChangedFor: the customer, when the sale used another price level than theirs. */
    private function audit(?Sale $sale, array $lines, ?array $math, array $approvers, ?Customer $levelChangedFor = null): void
    {
        if (! $sale) {
            if ($approvers) {
                Audit::record('pos.approved', 'PIN approval for a return by '.collect($approvers)->unique('id')->pluck('name')->implode(', '), null,
                    ['approved' => array_keys($approvers)]);
            }

            return;
        }

        $changed = collect($lines)->filter(fn ($line) => Decimal::cmp($line['unit_price'], $line['list_price']) !== 0);
        $discount = $math ? Decimal::add(Decimal::sum(array_column($math['lines'], 'discount')), $math['discount']) : '0';
        $approvedBy = collect($approvers)->map(fn ($user, $permission) => "{$user->name} ({$permission})")->implode(', ');

        if ($changed->isNotEmpty()) {
            Audit::record('sale.price_changed', "{$sale->number}: price changed on {$changed->count()} item(s)".($approvedBy ? "; approved by {$approvedBy}" : ''), $sale,
                ['items' => $changed->map(fn ($line) => ['product_unit_id' => $line['product_unit_id'], 'list' => $line['list_price'], 'charged' => $line['unit_price']])->values()->all()]);
        }
        if (Decimal::isPositive($discount)) {
            Audit::record('sale.discount', "{$sale->number}: discount ".money($discount).' on '.money($math['gross']).($approvedBy ? "; approved by {$approvedBy}" : ''), $sale,
                ['discount' => $discount, 'gross' => $math['gross']]);
        }
        if ($levelChangedFor) {
            Audit::record('sale.price_level', "{$sale->number}: sold at {$sale->price_level->label()} prices to {$levelChangedFor->name} (their own: {$levelChangedFor->price_level->label()})"
                .(isset($approvers['pos.override-price']) ? "; approved by {$approvers['pos.override-price']->name}" : ''), $sale,
                ['level' => $sale->price_level->value, 'customer_level' => $levelChangedFor->price_level->value]);
        }
        if ($approvers && $changed->isEmpty() && ! Decimal::isPositive($discount) && ! $levelChangedFor) {
            Audit::record('pos.approved', "{$sale->number}: approved by {$approvedBy}", $sale, ['approved' => array_keys($approvers)]);
        }
    }
}
