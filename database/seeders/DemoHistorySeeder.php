<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Enums\PriceLevel;
use App\Models\Account;
use App\Models\Customer;
use App\Models\ExpenseCategory;
use App\Models\Payment;
use App\Models\ProductUnit;
use App\Models\Sale;
use App\Models\Shop;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Money\RecordExpense;
use App\Services\Money\RecordPayment;
use App\Services\Money\RecordTransfer;
use App\Services\Purchasing\RecordPurchaseBill;
use App\Services\Sales\RecordSale;
use App\Services\Sales\Shifts;
use App\Support\Decimal;
use App\Support\Tenancy\CurrentShop;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Throwable;

/**
 * About three months of everyday trading for a demo shop, so the
 * dashboard, charts and reports have history: a cashier's shift six days
 * a week (counter sales in cash or by card), schools buying class sets on
 * account and paying about half of it by bank each month, weekly restocks
 * on credit from the book distributor and the paper mill (half paid monthly),
 * monthly rent and bills, and Saturday bank deposits. Uniforms and
 * geometry boxes aren't restocked, so a few items run low. Each event is
 * recorded at its own date and time, as if it happened then. A fixed
 * random seed keeps every run much the same.
 */
class DemoHistorySeeder
{
    /** How many days back the history starts. */
    public const DAYS = 90;

    public function seed(Shop $shop, bool $evenIfSold = false): void
    {
        CurrentShop::runAs($shop, function () use ($shop, $evenIfSold) {
            if (! $evenIfSold && Sale::query()->exists()) {
                return;
            }

            mt_srand(2026);
            $owner = $shop->primaryAdmin();
            $cashier = User::query()->ofShop($shop)->where('email', 'like', 'cashier@%')->first() ?? $owner;
            $cash = Account::cashInHand();
            $bank = Account::query()->where('name', 'Meezan Bank')->first();
            $walkIn = Customer::walkIn();
            $schools = Customer::query()->schools()->where('is_active', true)->get();
            $bookSupplier = Supplier::query()->where('name', 'Urdu Bazaar Book Distributors')->first();
            $paperSupplier = Supplier::query()->where('name', 'Noor Paper Mills')->first();
            $expense = fn (string $name) => ExpenseCategory::query()->where('name', $name)->first();

            $units = ProductUnit::query()->where('is_base', true)->whereNotNull('retail_price')
                ->whereHas('variant', fn ($v) => $v->where('is_active', true)->whereHas('product', fn ($p) => $p->where('is_active', true)))
                ->with('variant.product.category')->get();
            if ($units->isEmpty() || $bank === null) {
                return;
            }

            $name = fn (ProductUnit $unit) => strtolower($unit->variant->product->name);
            $isBook = fn (ProductUnit $unit) => str_contains(strtolower($unit->variant->product->category->name), 'primary');
            $schoolUnits = $units->filter(fn (ProductUnit $unit) => $isBook($unit) || str_contains($name($unit), 'register'))->values();
            // Counter sales: anything but single sheets of printing paper.
            $counterUnits = $units->reject(fn (ProductUnit $unit) => str_contains($name($unit), 'printing paper'))->values();
            $restocked = $units->filter(fn (ProductUnit $unit) => $unit->variant->product->track_stock
                && ! str_contains($name($unit), 'shirt') && ! str_contains($name($unit), 'geometry'))->values();

            $shifts = app(Shifts::class);
            $sell = app(RecordSale::class);
            $pick = fn ($list) => $list[mt_rand(0, count($list) - 1)];

            // Worked out once: each event below moves the clock to its own time.
            $today = CarbonImmutable::today();

            for ($back = self::DAYS; $back >= 1; $back--) {
                $day = $today->subDays($back);
                if ($day->isSunday()) {
                    continue;
                }
                $at = fn (int $hour, int $minute = 0) => Carbon::setTestNow($day->setTime($hour, $minute));
                Auth::guard('web')->setUser($owner);

                // Monday morning: reorder what's running low, on credit.
                if ($day->isMonday()) {
                    $at(9);
                    $this->restock($restocked, $bookSupplier, $paperSupplier, $isBook, $day);
                }

                // The cashier's day at the counter.
                $at(9, 30);
                Auth::guard('web')->setUser($cashier);
                $shift = $this->quietly(fn () => $shifts->open($cashier, '2000'));
                if ($shift) {
                    $count = mt_rand(3, 7);
                    for ($i = 0; $i < $count; $i++) {
                        $at(10 + intdiv($i * 9, $count), mt_rand(0, 59));
                        $lines = [];
                        foreach (range(1, mt_rand(1, 3)) as $n) {
                            $unit = $pick($counterUnits);
                            $lines[$unit->id] = ['product_unit_id' => $unit->id, 'quantity' => (string) mt_rand(1, 2), 'unit_price' => (string) $unit->retail_price];
                        }
                        $total = Decimal::sum(array_map(fn ($line) => Decimal::mul($line['quantity'], $line['unit_price']), $lines));
                        $byCard = mt_rand(1, 10) <= 3;
                        $this->quietly(fn () => $sell->handle($walkIn, array_values($lines), payments: [[
                            'account' => $byCard ? $bank : $cash, 'method' => $byCard ? PaymentMethod::Card : PaymentMethod::Cash, 'amount' => $total,
                        ]], date: $day, shift: $shift));
                    }

                    // Close with the drawer counted (now and then a little out).
                    $at(20);
                    $expected = $shifts->summary($shift)['expected'];
                    $off = [0, 0, 0, 0, 0, -10, 20, -50][mt_rand(0, 7)];
                    $shifts->close($shift, Decimal::add($expected, (string) $off), $off === 0 ? null : 'Counted at closing.', $cashier);
                }

                Auth::guard('web')->setUser($owner);

                // A school takes a class's books on account every few days.
                if ($schools->isNotEmpty() && $schoolUnits->isNotEmpty() && $back % 5 === 2) {
                    $at(12);
                    $school = $pick($schools->all());
                    $lines = $schoolUnits->shuffle(mt_rand())->take(mt_rand(2, 3))->map(fn (ProductUnit $unit) => [
                        'product_unit_id' => $unit->id, 'quantity' => (string) mt_rand(10, 20), 'unit_price' => $unit->priceFor(PriceLevel::School),
                    ])->values()->all();
                    $this->quietly(fn () => $sell->handle($school, $lines, date: $day, note: 'Delivered to the school office.'));
                }

                // Schools pay about half of what they owe by bank once a month.
                if ($back % 30 === 7) {
                    $at(13);
                    foreach ($schools as $school) {
                        $owed = (string) $school->fresh()->balance;
                        if (Decimal::cmp($owed, '5000') > 0) {
                            $amount = Decimal::round(Decimal::mul($owed, '0.5'), 0);
                            $this->quietly(fn () => app(RecordPayment::class)->handle($school, Payment::IN, $bank, PaymentMethod::Bank, $amount, $day, referenceNo: 'IBFT '.(80000 + $back)));
                        }
                    }
                }

                // Pay the suppliers about half of what's owed once a month.
                if ($back % 30 === 4) {
                    $at(15);
                    foreach (array_filter([$bookSupplier, $paperSupplier]) as $supplier) {
                        $owed = (string) $supplier->fresh()->balance;
                        if (Decimal::cmp($owed, '10000') > 0) {
                            $amount = $this->thousands(Decimal::mul($owed, '0.5'));
                            $this->quietly(fn () => app(RecordPayment::class)->handle($supplier, Payment::OUT, $bank, PaymentMethod::Bank, $amount, $day, referenceNo: 'IBFT '.(55000 + $back)));
                        }
                    }
                }

                // Running costs.
                $at(17);
                if ($day->day === 5 && ($rent = $expense('Rent'))) {
                    $this->quietly(fn () => app(RecordExpense::class)->handle($rent, $bank, '15000', $day, 'Landlord'));
                }
                if ($day->day === 12 && ($bills = $expense('Electricity & utilities'))) {
                    $this->quietly(fn () => app(RecordExpense::class)->handle($bills, $cash, (string) mt_rand(4500, 6500), $day, 'LESCO'));
                }
                if ($day->isSaturday() && ($tea = $expense('Tea & refreshments'))) {
                    $this->quietly(fn () => app(RecordExpense::class)->handle($tea, $cash, (string) (mt_rand(3, 8) * 100), $day));
                }

                // Saturday: the week's cash, less a float, goes to the bank.
                $inHand = (string) $cash->fresh()->balance;
                if ($day->isSaturday() && Decimal::cmp($inHand, '25000') > 0) {
                    $at(18);
                    $this->quietly(fn () => app(RecordTransfer::class)->handle($cash, $bank, $this->thousands(Decimal::sub($inHand, '15000')), $day, 'Weekly deposit'));
                }
            }

            // Yesterday evening: top everything up, so today's demo sales and deliveries have stock.
            Carbon::setTestNow($today->subDay()->setTime(19, 0));
            Auth::guard('web')->setUser($owner);
            $this->restock($restocked, $bookSupplier, $paperSupplier, $isBook, $today->subDay(), topUp: true);

            Carbon::setTestNow();
            Auth::guard('web')->forgetUser();
        });
    }

    /**
     * Buys what's running low: textbooks from the book distributor at 25%
     * off retail, everything else from the paper mill at its cost price.
     * Normally only items under a third of their usual stock; $topUp fills
     * every item back to its usual stock.
     *
     * @param  Collection<int, ProductUnit>  $units
     */
    private function restock(Collection $units, ?Supplier $books, ?Supplier $paper, callable $isBook, CarbonImmutable $day, bool $topUp = false): void
    {
        $lines = ['books' => [], 'paper' => []];

        foreach ($units as $unit) {
            $variant = $unit->variant->fresh();
            $onHand = $variant->onHand();
            $price = (string) $unit->retail_price;
            $target = Decimal::cmp($price, '50') < 0 ? '150' : '40';
            if (Decimal::cmp($onHand, $topUp ? $target : Decimal::div($target, '3')) >= 0) {
                continue;
            }

            $quantity = Decimal::round(Decimal::sub($target, $onHand), 0);
            if ($isBook($unit)) {
                $lines['books'][] = ['product_unit_id' => $unit->id, 'quantity' => $quantity, 'unit_cost' => $price, 'discount_percent' => '25'];
            } else {
                $lines['paper'][] = ['product_unit_id' => $unit->id, 'quantity' => $quantity, 'unit_cost' => (string) ($variant->cost_price ?? $variant->avg_cost)];
            }
        }

        $bills = app(RecordPurchaseBill::class);
        if ($books && $lines['books'] !== []) {
            $this->quietly(fn () => $bills->handle($books, $day, $lines['books'], 'UBD-'.$day->format('md')));
        }
        if ($paper && $lines['paper'] !== []) {
            $this->quietly(fn () => $bills->handle($paper, $day, $lines['paper'], 'NPM-'.$day->format('md')));
        }
    }

    /** Rounded to the nearest thousand rupees. */
    private function thousands(string $amount): string
    {
        return Decimal::mul(Decimal::round(Decimal::div($amount, '1000'), 0), '1000');
    }

    /** Runs one demo event; one that can't happen (an item ran out, say) is simply skipped. */
    private function quietly(callable $event): mixed
    {
        try {
            return $event();
        } catch (Throwable) {
            return null;
        }
    }
}
