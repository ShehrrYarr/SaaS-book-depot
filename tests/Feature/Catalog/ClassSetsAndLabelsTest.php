<?php

namespace Tests\Feature\Catalog;

use App\Enums\CustomerType;
use App\Livewire\Shop\ClassSets\Form as ClassSetForm;
use App\Models\AcademicSession;
use App\Models\ClassSet;
use App\Models\Customer;
use App\Models\Grade;
use App\Services\ClassSets\CopyClassSets;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesCatalog;
use Tests\Concerns\CreatesShops;
use Tests\TestCase;

class ClassSetsAndLabelsTest extends TestCase
{
    use CreatesCatalog, CreatesShops, RefreshDatabase;

    public function test_a_class_5_set_is_built_by_scanning_its_items(): void
    {
        $shop = $this->createShop();
        $reader = $this->product($shop, ['name' => 'English Reader 5', 'variants' => [['retail_price' => '950']]])->variants->first();
        $register = $this->product($shop, ['name' => 'Register', 'variants' => [['retail_price' => '180']]])->variants->first();
        CurrentShop::set($shop);
        $school = Customer::create(['type' => CustomerType::School, 'name' => 'Green Valley School']);
        $class5 = Grade::query()->where('name', 'Class 5')->firstOrFail();

        $form = Livewire::actingAs($shop->primaryAdmin(), 'web')
            ->test(ClassSetForm::class)
            ->assertSet('academic_session_id', (string) AcademicSession::current()->id)
            ->set('school_id', (string) $school->id)
            ->set('grade_id', (string) $class5->id)
            ->call('pickFirst', $reader->baseUnit->barcode)
            ->call('pickFirst', $register->baseUnit->barcode)
            ->call('pickFirst', $register->baseUnit->barcode)
            ->assertCount('items', 2)
            ->assertSet('items.1.quantity', '2')
            ->set('items.1.is_optional', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect();

        $set = ClassSet::query()->with('items.variant.baseUnit')->sole();
        $this->assertSame('Class 5', $set->title());
        $this->assertSame('Green Valley School', $set->schoolName());
        $this->assertSame('950.00', $set->total(), 'Optional items are left out of the set price.');
        $this->assertSame('1310.00', $set->total(includeOptional: true));

        // The same school, class and session can't get a second unlabelled set.
        Livewire::actingAs($shop->primaryAdmin(), 'web')
            ->test(ClassSetForm::class)
            ->set('school_id', (string) $school->id)
            ->set('grade_id', (string) $class5->id)
            ->call('pickFirst', $reader->baseUnit->barcode)
            ->call('save')
            ->assertHasErrors('label');
        $this->assertNotNull($form);
    }

    public function test_copying_a_session_copies_each_set_once_and_leaves_out_archived_items(): void
    {
        $shop = $this->createShop();
        $kept = $this->product($shop, ['name' => 'Kept book'])->variants->first();
        $archived = $this->product($shop, ['name' => 'Old edition'])->variants->first();
        CurrentShop::set($shop);

        $from = AcademicSession::current();
        $to = AcademicSession::create(['name' => '2099–00']);
        $set = ClassSet::create(['academic_session_id' => $from->id, 'grade_id' => Grade::query()->value('id'), 'label' => 'Science']);
        $set->items()->create(['variant_id' => $kept->id, 'quantity' => 1]);
        $set->items()->create(['variant_id' => $archived->id, 'quantity' => 1]);
        $archived->product->update(['is_active' => false]);

        $first = app(CopyClassSets::class)->handle($from, $to);
        $second = app(CopyClassSets::class)->handle($from, $to);

        $this->assertSame(['copied' => 1, 'skipped' => 0, 'droppedItems' => 1], $first);
        $this->assertSame(1, $second['skipped']);
        $copy = ClassSet::query()->where('academic_session_id', $to->id)->sole();
        $this->assertSame([$kept->id], $copy->items->pluck('variant_id')->all());
        $this->assertSame($set->id, $copy->copied_from_id);
        $this->assertSame(2, $set->items()->count(), 'The original set is kept as history.');
    }

    public function test_the_label_sheet_prints_barcodes_for_the_shops_own_items_only(): void
    {
        $shop = $this->createShop();
        $other = $this->createShop();
        $ours = $this->product($shop, ['name' => 'Our register'])->variants->first()->units->firstWhere('is_base', true);
        $theirs = $this->product($other, ['name' => 'Their register'])->variants->first()->units->firstWhere('is_base', true);

        $response = $this->actingAs($shop->primaryAdmin(), 'web')
            ->get(route('shop.labels.print', ['shop' => $shop, 'items' => "{$ours->id}x3,{$theirs->id}x2", 'layout' => 'roll-50x25']));

        $response->assertOk()
            ->assertSee('Print 3 labels')
            ->assertSee('Our register')
            ->assertDontSee('Their register')
            ->assertSee('aria-label="Barcode '.$ours->barcode.'"', false)
            ->assertSee('size: 50mm 25mm', false);
    }
}
