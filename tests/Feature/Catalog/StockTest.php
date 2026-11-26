<?php

namespace Tests\Feature\Catalog;

use App\Enums\AdjustmentReason;
use App\Enums\StockMovementType;
use App\Livewire\Shop\Inventory\Adjustments\Create as AdjustmentForm;
use App\Livewire\Shop\Inventory\Stock as StockLevels;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Services\Inventory\InsufficientStock;
use App\Services\Inventory\RecordAdjustment;
use App\Services\Inventory\StockChange;
use App\Services\Inventory\StockService;
use App\Support\Decimal;
use App\Support\Permissions\DefaultRoles;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use LogicException;
use Tests\Concerns\CreatesCatalog;
use Tests\Concerns\CreatesShops;
use Tests\TestCase;

class StockTest extends TestCase
{
    use CreatesCatalog, CreatesShops, RefreshDatabase;

    public function test_average_cost_is_weighted_by_quantity_and_stock_out_is_valued_at_it(): void
    {
        $shop = $this->createShop();
        $variant = $this->product($shop, ['variants' => [['retail_price' => '180', 'cost_price' => '120', 'opening_stock' => '24']]])->variants->first();
        CurrentShop::set($shop);

        app(StockService::class)->apply([new StockChange($variant->id, '12', '130')], StockMovementType::Adjustment);
        $this->assertSame('123.3333', $variant->fresh()->avg_cost); // (24 × 120 + 12 × 130) / 36

        $writeOff = app(RecordAdjustment::class)->handle(AdjustmentReason::OUT, AdjustmentReason::Damaged, [
            ['product_unit_id' => $variant->baseUnit->id, 'quantity' => '2'],
        ]);

        $this->assertSame('123.3333', $variant->fresh()->avg_cost, 'Stock going out leaves the average alone.');
        $this->assertSame('246.67', $writeOff->total_cost);
        $this->assertSame('34', Decimal::trim($variant->onHand()));
        $this->assertSame(StockMovementType::WriteOff, $writeOff->movements->sole()->type);
        $this->assertDatabaseHas('audit_logs', ['event' => 'stock.written_off', 'subject_id' => $writeOff->id]);
    }

    public function test_stock_cannot_go_below_zero_unless_the_shop_allows_it(): void
    {
        $shop = $this->createShop();
        $variant = $this->product($shop, ['variants' => [['retail_price' => '450', 'opening_stock' => '3']]])->variants->first();
        CurrentShop::set($shop);
        $remove = fn () => app(StockService::class)->apply([new StockChange($variant->id, '-5')], StockMovementType::Adjustment);

        try {
            $remove();
            $this->fail('Negative stock was allowed.');
        } catch (InsufficientStock $e) {
            $this->assertSame('3.000', $e->available);
        }
        $this->assertSame('3', Decimal::trim($variant->onHand()));

        $shop->putSettings(['inventory.allow_negative_stock' => true]);
        $shop->save();

        $remove();
        $this->assertSame('-2', Decimal::trim($variant->fresh()->onHand()));
    }

    public function test_the_stock_ledger_is_append_only(): void
    {
        $shop = $this->createShop();
        $variant = $this->product($shop, ['variants' => [['retail_price' => '10', 'opening_stock' => '5']]])->variants->first();
        CurrentShop::set($shop);
        $movement = StockMovement::query()->where('variant_id', $variant->id)->firstOrFail();

        $this->expectException(LogicException::class);
        $movement->update(['quantity' => 50]);
    }

    public function test_scanning_adds_items_and_rescanning_adds_one_more(): void
    {
        $shop = $this->createShop();
        $variant = $this->product($shop, [
            'variants' => [['retail_price' => '180', 'cost_price' => '125', 'opening_stock' => '10']],
            'packs' => [['unit_id' => $this->unitId($shop, 'Dozen'), 'factor' => '12', 'retail_price' => '2000']],
        ])->variants->first();
        $other = $this->createShop();
        // Each shop numbers its own barcodes, so give the other shop's item one we don't have.
        $otherBarcode = $this->product($other, ['name' => 'Not ours', 'variants' => [['retail_price' => '5', 'barcode' => '9789690000018']]])
            ->variants->first()->units->firstWhere('is_base', true)->barcode;
        CurrentShop::set($shop);
        $piece = $variant->units->firstWhere('is_base', true);
        $dozen = $variant->units->firstWhere('is_base', false);

        Livewire::actingAs($shop->primaryAdmin(), 'web')
            ->test(AdjustmentForm::class)
            ->call('pickFirst', $piece->barcode)
            ->call('pickFirst', $piece->barcode)
            ->call('pickFirst', $dozen->barcode)
            ->call('pickFirst', $otherBarcode)
            ->assertCount('lines', 2)
            ->assertSet('lines.0.quantity', '2')
            ->assertSet('lines.0.unit_cost', '125')
            ->assertSet('lines.1.unit_id', $dozen->id)
            ->assertSet('lines.1.unit_cost', '1500')
            ->set('reason', AdjustmentReason::Found->value)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect();

        $this->assertSame('24', Decimal::trim($variant->fresh()->onHand())); // 10 + 2 + 12
        $this->assertSame('1 Dozen', StockMovement::query()->latest('id')->first()->enteredAs());
    }

    public function test_a_write_off_larger_than_the_stock_shows_an_error_on_the_line(): void
    {
        $shop = $this->createShop();
        $variant = $this->product($shop, ['variants' => [['retail_price' => '450', 'opening_stock' => '3']]])->variants->first();
        CurrentShop::set($shop);

        Livewire::withQueryParams(['variant' => $variant->id, 'direction' => 'out', 'reason' => 'damaged'])
            ->actingAs($shop->primaryAdmin(), 'web')
            ->test(AdjustmentForm::class)
            ->assertSet('reason', 'damaged')
            ->set('lines.0.quantity', '5')
            ->call('save')
            ->assertHasErrors('lines.0.quantity');

        $this->assertSame(0, StockAdjustment::query()->count());
    }

    public function test_inventory_managers_can_adjust_stock_and_cashiers_cannot(): void
    {
        $shop = $this->createShop();
        $manager = $this->addStaff($shop, DefaultRoles::INVENTORY_MANAGER);
        $cashier = $this->addStaff($shop, DefaultRoles::CASHIER);

        $this->actingAs($manager, 'web')->get(route('shop.adjustments.create', $shop))->assertOk();
        $this->actingAs($cashier, 'web')->get(route('shop.adjustments.create', $shop))->assertForbidden();
        $this->actingAs($cashier, 'web')->get(route('shop.stock.index', $shop))->assertOk();
    }

    public function test_the_low_stock_filter_lists_items_at_or_below_their_alert_level(): void
    {
        $shop = $this->createShop();
        $this->product($shop, ['name' => 'Plenty', 'variants' => [['retail_price' => '10', 'opening_stock' => '50']]]);
        $this->product($shop, ['name' => 'Running low', 'variants' => [['retail_price' => '10', 'opening_stock' => '4', 'low_stock_threshold' => '5']]]);
        $this->product($shop, ['name' => 'Sold out', 'variants' => [['retail_price' => '10']]]);
        CurrentShop::set($shop);

        Livewire::actingAs($shop->primaryAdmin(), 'web')
            ->test(StockLevels::class)
            ->set('stockFilter', 'low')
            ->assertSee('Running low')->assertDontSee('Plenty')->assertDontSee('Sold out')
            ->set('stockFilter', 'reorder')
            ->assertSee('Running low')->assertSee('Sold out')->assertDontSee('Plenty');
    }
}
