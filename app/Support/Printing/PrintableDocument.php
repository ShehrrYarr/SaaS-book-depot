<?php

namespace App\Support\Printing;

use App\Models\Customer;
use App\Models\PartyLedgerEntry;
use App\Models\Quotation;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\SalesOrder;
use App\Support\Decimal;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * What a receipt or A4 page prints, whatever the document: a sale, a
 * customer return, a quotation or a sales order. The print templates
 * (resources/views/printing) only read this, so the live preview on the
 * settings page uses the same templates with sample().
 */
final class PrintableDocument
{
    /** @var list<array{name: string, detail: ?string, quantity: string, unit: string, price: string, discount: string, tax_rate: string, amount: string, note: ?string}> */
    public array $lines = [];

    /** @var list<array{name: string, detail: ?string, quantity: string, unit: string, price: string, discount: string, tax_rate: string, amount: string, note: ?string}> */
    public array $returned = [];

    /** @var list<array{0: string, 1: string, 2?: bool}> label, amount, bold */
    public array $totals = [];

    /** @var list<array{0: string, 1: string}> */
    public array $payments = [];

    /** @var list<array{0: string, 1: string}> label, value */
    public array $meta = [];

    /** @var array{name: string, phone: ?string, address: ?string}|null */
    public ?array $customer = null;

    /** @var array{before: string, after: string}|null */
    public ?array $balance = null;

    public ?string $staff = null;

    public ?string $note = null;

    public bool $voided = false;

    public bool $hasDiscounts = false;

    public bool $hasTax = false;

    public bool $showOrdered = false;

    public function __construct(
        public string $kind,
        public string $title,
        public string $receiptTitle,
        public string $number,
        public CarbonInterface $date,
        public ?CarbonInterface $time = null,
    ) {}

    public static function fromSale(Sale $sale): self
    {
        $sale->loadMissing(['customer', 'user', 'items', 'payments.account', 'exchangeReturn.items', 'salesOrder']);

        $doc = new self('sale', Decimal::isPositive($sale->tax) ? 'Sales tax invoice' : 'Invoice', 'Receipt', $sale->number, $sale->sale_date, $sale->created_at);
        $doc->customer = self::customer($sale->customer);
        $doc->staff = $sale->user?->name;
        $doc->voided = $sale->isVoided();
        $doc->note = $sale->note;
        if ($sale->salesOrder) {
            $doc->meta[] = ['Order', $sale->salesOrder->number];
        }

        foreach ($sale->items as $item) {
            $doc->lines[] = self::line($item->item_name, $item->quantity, $item->unit_label, $item->unit_price, $item->discount, $item->tax_rate, $item->line_total,
                Decimal::isPositive($item->returned_quantity) ? qty(Decimal::div($item->returned_quantity, $item->factor)).' returned' : null);
        }
        if ($sale->exchangeReturn) {
            foreach ($sale->exchangeReturn->items as $item) {
                $doc->returned[] = self::line($item->item_name, $item->quantity, $item->unit_label, $item->unit_price, '0', '0', $item->line_total);
            }
        }

        $doc->hasDiscounts = $sale->items->contains(fn (SaleItem $item) => Decimal::isPositive($item->discount));
        $doc->hasTax = Decimal::isPositive($sale->tax);

        $doc->totals[] = ['Subtotal', $sale->subtotal];
        if (Decimal::isPositive($sale->discount)) {
            $doc->totals[] = ['Discount', Decimal::negate($sale->discount)];
        }
        if ($doc->hasTax) {
            $doc->totals[] = [$sale->tax_inclusive ? 'GST included' : 'GST', $sale->tax];
        }
        $doc->totals[] = ['Total', $sale->total, true];
        if (Decimal::isPositive($sale->exchange_credit)) {
            $doc->totals[] = ["Returned goods ({$sale->exchangeReturn?->number})", Decimal::negate($sale->exchange_credit)];
            $doc->totals[] = ['To pay', Decimal::sub($sale->total, $sale->exchange_credit), true];
        }

        foreach ($sale->payments as $payment) {
            $isCash = $payment->method->value === 'cash';
            $doc->payments[] = [$payment->label(), $isCash && $sale->tendered !== null ? $sale->tendered : $payment->amount];
        }
        if ($sale->tendered !== null && $sale->payments->isEmpty() && Decimal::isPositive($sale->tendered)) {
            $doc->payments[] = ['Cash', $sale->tendered];
        }
        if (Decimal::isPositive($sale->change_due)) {
            $doc->payments[] = ['Change', $sale->change_due];
        }
        if (Decimal::isPositive($sale->credit)) {
            $doc->payments[] = ['On account', $sale->credit];
        }

        $doc->balance = self::balance($sale->customer, $sale);

        return $doc;
    }

    public static function fromSaleReturn(SaleReturn $return): self
    {
        $return->loadMissing(['customer', 'user', 'items', 'refunds.account', 'sale', 'exchangeSale']);

        $doc = new self('sale_return', 'Credit note', 'Return', $return->number, $return->return_date, $return->created_at);
        $doc->customer = self::customer($return->customer);
        $doc->staff = $return->user?->name;
        $doc->voided = $return->isVoided();
        $doc->note = $return->note;
        $doc->meta[] = ['Against', $return->sale?->number ?? 'No invoice'];
        if ($return->exchangeSale) {
            $doc->meta[] = ['Exchanged on', $return->exchangeSale->number];
        }

        foreach ($return->items as $item) {
            $doc->lines[] = self::line($item->item_name, $item->quantity, $item->unit_label, $item->unit_price, '0', '0', $item->line_total);
        }

        $doc->totals[] = ['Returned', $return->total, true];
        foreach ($return->refunds as $refund) {
            $doc->payments[] = ['Refund · '.$refund->label(), $refund->amount];
        }
        if (Decimal::isPositive($return->credited)) {
            $doc->payments[] = ['Taken off account', $return->credited];
        }
        if (Decimal::isPositive($return->exchanged)) {
            $doc->payments[] = ['Put towards '.($return->exchangeSale?->number ?? 'the exchange'), $return->exchanged];
        }

        $doc->balance = self::balance($return->customer, $return);

        return $doc;
    }

    public static function fromQuotation(Quotation $quotation): self
    {
        $quotation->loadMissing(['customer', 'user', 'items']);

        $doc = new self('quotation', 'Quotation', 'Quotation', $quotation->number, $quotation->quote_date);
        $doc->customer = self::customer($quotation->customer);
        $doc->staff = $quotation->user?->name;
        $doc->note = $quotation->note;
        if ($quotation->valid_until) {
            $doc->meta[] = ['Valid until', $quotation->valid_until->format('d/m/Y')];
        }
        $doc->meta[] = ['Prices', $quotation->price_level->label()];

        foreach ($quotation->items as $item) {
            $doc->lines[] = self::line($item->item_name, $item->quantity, $item->unit_label, $item->unit_price, $item->discount, $item->tax_rate, $item->line_total,
                Decimal::isPositive($item->discount_percent) ? Decimal::trim($item->discount_percent).'% off' : null);
        }
        self::documentTotals($doc, $quotation);

        return $doc;
    }

    public static function fromSalesOrder(SalesOrder $order): self
    {
        $order->loadMissing(['customer', 'user', 'items', 'payments']);

        $doc = new self('sales_order', 'Sales order', 'Order', $order->number, $order->order_date);
        $doc->customer = self::customer($order->customer);
        $doc->staff = $order->user?->name;
        $doc->note = $order->note;
        $doc->showOrdered = true;
        if ($order->delivery_date) {
            $doc->meta[] = ['Delivery by', $order->delivery_date->format('d/m/Y')];
        }
        $doc->meta[] = ['Status', $order->status->label()];

        foreach ($order->items as $item) {
            $doc->lines[] = self::line($item->item_name, $item->quantity, $item->unit_label, $item->unit_price, $item->discount, $item->tax_rate, $item->line_total,
                Decimal::isPositive($item->delivered_quantity) ? qty($item->delivered_quantity).' delivered' : null);
        }
        self::documentTotals($doc, $order);

        $advances = $order->payments->reject->isVoided();
        if ($advances->isNotEmpty()) {
            $doc->payments[] = ['Advance received', Decimal::sum($advances->pluck('amount'))];
        }

        return $doc;
    }

    /** Made-up content for the settings page's live preview. */
    public static function sample(): self
    {
        $doc = new self('sale', 'Invoice', 'Receipt', 'INV-00123', today(), now());
        $doc->customer = ['name' => 'Green Valley School', 'phone' => '0300-1234567', 'address' => 'Model Town, Lahore'];
        $doc->staff = 'Cashier';
        $doc->lines = [
            self::line('English Reader 5 (Oxford)', '2', 'Piece', '950', '0', '0', '1900'),
            self::line('Register 200 pages — Single line', '1', 'Dozen', '2000', '100', '0', '1900'),
            self::line('Book covering', '3', 'Piece', '30', '0', '0', '90'),
        ];
        $doc->hasDiscounts = true;
        $doc->totals = [['Subtotal', '3890'], ['Discount', '-90'], ['Total', '3800', true]];
        $doc->payments = [['Cash', '2000'], ['On account', '1800']];
        $doc->balance = ['before' => '25000', 'after' => '26800'];

        return $doc;
    }

    private static function line(string $name, string $quantity, string $unit, string $price, string $discount, string $taxRate, string $amount, ?string $note = null): array
    {
        return [
            'name' => $name,
            'quantity' => Decimal::trim($quantity),
            'unit' => $unit,
            'price' => $price,
            'discount' => $discount,
            'tax_rate' => $taxRate,
            'amount' => $amount,
            'note' => $note,
        ];
    }

    private static function customer(?Customer $customer): ?array
    {
        if (! $customer || $customer->is_walk_in) {
            return null;
        }

        return [
            'name' => $customer->name,
            'phone' => $customer->phone,
            'address' => collect([$customer->address, $customer->city])->filter()->implode(', ') ?: null,
        ];
    }

    private static function documentTotals(self $doc, Quotation|SalesOrder $document): void
    {
        $doc->hasDiscounts = Decimal::isPositive($document->discount);
        $doc->hasTax = Decimal::isPositive($document->tax);
        $doc->totals[] = ['Subtotal', Decimal::add($document->subtotal, $document->discount)];
        if ($doc->hasDiscounts) {
            $doc->totals[] = ['Discount', Decimal::negate($document->discount)];
        }
        if ($doc->hasTax) {
            $doc->totals[] = [$document->tax_inclusive ? 'GST included' : 'GST', $document->tax];
        }
        $doc->totals[] = ['Total', $document->total, true];
    }

    /** The customer's balance just before and just after this document, from their account. */
    private static function balance(?Customer $customer, Model $document): ?array
    {
        if (! $customer || $customer->is_walk_in) {
            return null;
        }

        $entries = PartyLedgerEntry::query()->where('party_type', 'customer')->where('party_id', $customer->id);
        $own = (clone $entries)->where('reference_type', $document->getMorphClass())->where('reference_id', $document->getKey())
            ->where('is_reversal', false)->get();

        $before = $own->isNotEmpty()
            ? (string) (clone $entries)->where('id', '<', $own->min('id'))->sum('amount')
            : (string) (clone $entries)->where('created_at', '<=', $document->created_at)->sum('amount');

        return ['before' => Decimal::round($before, 2), 'after' => Decimal::round(Decimal::add($before, Decimal::sum($own->pluck('amount'))), 2)];
    }
}
