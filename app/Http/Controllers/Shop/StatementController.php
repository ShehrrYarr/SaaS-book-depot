<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\PartyLedgerEntry;
use App\Models\Shop;
use App\Models\Supplier;
use App\Support\DateInput;
use App\Support\Decimal;
use App\Support\Printing\PrintSettings;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * A printable A4 statement of account for a customer, school or supplier:
 * the ledger between two dates (dd/mm/yyyy in ?from and ?to; all of it
 * when left out) with the balance before, each row's running balance and
 * the balance at the end. Permission: customers.view or suppliers.manage.
 */
final class StatementController extends Controller
{
    public function customer(Request $request, Shop $shop, Customer $customer): View
    {
        return $this->statement($request, $customer, supplier: false);
    }

    public function supplier(Request $request, Shop $shop, Supplier $supplier): View
    {
        return $this->statement($request, $supplier, supplier: true);
    }

    private function statement(Request $request, Customer|Supplier $party, bool $supplier): View
    {
        $from = DateInput::parse((string) $request->query('from'));
        $to = DateInput::parse((string) $request->query('to')) ?? today();
        if ($from && $from->greaterThan($to)) {
            [$from, $to] = [$to, $from];
        }

        $ledger = PartyLedgerEntry::query()
            ->where('party_type', $party->getMorphClass())->where('party_id', $party->id);

        $opening = $from ? Decimal::round((string) (clone $ledger)->where('entry_date', '<', $from->toDateString())->sum('amount')) : '0.00';

        $rows = (clone $ledger)->with('reference')
            ->when($from, fn ($q) => $q->where('entry_date', '>=', $from->toDateString()))
            ->where('entry_date', '<=', $to->toDateString())
            ->orderBy('entry_date')->orderBy('id')
            ->get();

        $balance = $opening;
        $charged = $credited = '0';
        foreach ($rows as $row) {
            $balance = Decimal::add($balance, $row->amount);
            $row->setAttribute('running_balance', Decimal::round($balance));
            if (Decimal::isPositive($row->amount)) {
                $charged = Decimal::add($charged, $row->amount);
            } else {
                $credited = Decimal::add($credited, Decimal::abs($row->amount));
            }
        }

        $shop = CurrentShop::getOrFail();

        return view('printing.statement', [
            'shop' => $shop,
            'settings' => PrintSettings::for($shop),
            'party' => $party,
            'supplier' => $supplier,
            'from' => $from,
            'to' => $to,
            'rows' => $rows,
            'opening' => $opening,
            'charged' => Decimal::round($charged),
            'credited' => Decimal::round($credited),
            'closing' => Decimal::round($balance),
        ]);
    }
}
