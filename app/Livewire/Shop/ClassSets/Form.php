<?php

namespace App\Livewire\Shop\ClassSets;

use App\Enums\CustomerType;
use App\Livewire\Concerns\WithItemPicker;
use App\Models\AcademicSession;
use App\Models\ClassSet;
use App\Models\Customer;
use App\Models\Grade;
use App\Models\ProductUnit;
use App\Models\ProductVariant;
use App\Support\Audit;
use App\Support\Decimal;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Create or edit a class set: its school, class, session and booklist (permission: products.manage). */
#[Layout('layouts::app', ['area' => 'shop'])]
class Form extends Component
{
    use WithItemPicker;

    public ?ClassSet $classSet = null;

    public string $academic_session_id = '';

    /** '' = any school */
    public string $school_id = '';

    public string $grade_id = '';

    public string $label = '';

    public string $notes = '';

    public bool $is_active = true;

    /** @var list<array{key: string, variant_id: int, quantity: string, is_optional: bool}> */
    public array $items = [];

    public function mount(?ClassSet $classSet = null): void
    {
        if ($classSet?->exists) {
            $this->classSet = $classSet;
            $this->academic_session_id = (string) $classSet->academic_session_id;
            $this->school_id = (string) $classSet->school_id;
            $this->grade_id = (string) $classSet->grade_id;
            $this->label = (string) $classSet->label;
            $this->notes = (string) $classSet->notes;
            $this->is_active = $classSet->is_active;
            $this->items = $classSet->items->map(fn ($item) => [
                'key' => Str::random(8),
                'variant_id' => $item->variant_id,
                'quantity' => Decimal::trim($item->quantity),
                'is_optional' => $item->is_optional,
            ])->all();

            return;
        }

        $session = (int) request()->query('session');
        $this->academic_session_id = (string) (AcademicSession::query()->whereKey($session)->value('id') ?? AcademicSession::current()?->id ?? '');
        $this->school_id = (string) (Customer::query()->schools()->whereKey((int) request()->query('school'))->value('id') ?? '');
        $this->grade_id = (string) (Grade::query()->whereKey((int) request()->query('class'))->value('id') ?? '');
    }

    protected function itemPicked(ProductVariant $variant, ?ProductUnit $unit = null): void
    {
        $factor = $unit && ! $unit->is_base ? $unit->factor : '1';

        foreach ($this->items as $i => $item) {
            if ($item['variant_id'] === $variant->id) {
                $this->items[$i]['quantity'] = Decimal::trim(Decimal::add(is_numeric($item['quantity']) ? $item['quantity'] : 0, $factor));

                return;
            }
        }

        $this->items[] = ['key' => Str::random(8), 'variant_id' => $variant->id, 'quantity' => Decimal::trim($factor), 'is_optional' => false];
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function moveItem(int $index, string $direction): void
    {
        $target = $direction === 'up' ? $index - 1 : $index + 1;

        if (isset($this->items[$index], $this->items[$target])) {
            [$this->items[$index], $this->items[$target]] = [$this->items[$target], $this->items[$index]];
        }
    }

    public function save(): void
    {
        $shopId = CurrentShop::id();

        $this->validate([
            'academic_session_id' => ['required', Rule::exists('academic_sessions', 'id')->where('shop_id', $shopId)],
            'school_id' => ['nullable', Rule::exists('customers', 'id')->where('shop_id', $shopId)->where('type', CustomerType::School->value)],
            'grade_id' => ['required', Rule::exists('grades', 'id')->where('shop_id', $shopId)],
            'label' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.variant_id' => ['required', 'integer', 'distinct', Rule::exists('product_variants', 'id')->where('shop_id', $shopId)],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:9999'],
            'items.*.is_optional' => ['boolean'],
        ], ['items.required' => 'Add the items on the booklist.', 'items.*.quantity.gt' => 'Enter more than zero.'],
            ['academic_session_id' => 'session', 'school_id' => 'school', 'grade_id' => 'class', 'items.*.quantity' => 'quantity']);

        $schoolId = $this->school_id !== '' ? (int) $this->school_id : null;
        $label = trim($this->label) !== '' ? trim($this->label) : null;

        $duplicate = ClassSet::query()
            ->where('academic_session_id', (int) $this->academic_session_id)
            ->where('grade_id', (int) $this->grade_id)
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId), fn ($q) => $q->whereNull('school_id'))
            ->when($label, fn ($q) => $q->where('label', $label), fn ($q) => $q->whereNull('label'))
            ->when($this->classSet, fn ($q) => $q->whereKeyNot($this->classSet->id))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages(['label' => 'This school already has a set for this class in this session. Give this one a label (e.g. “Science group”) or edit the existing set.']);
        }

        $isNew = $this->classSet === null;

        $set = DB::transaction(function () use ($schoolId, $label) {
            $set = $this->classSet ?? new ClassSet;
            $set->fill([
                'academic_session_id' => (int) $this->academic_session_id,
                'school_id' => $schoolId,
                'grade_id' => (int) $this->grade_id,
                'label' => $label,
                'notes' => trim($this->notes) !== '' ? trim($this->notes) : null,
                'is_active' => $this->is_active,
            ])->save();

            $set->items()->delete();
            foreach (array_values($this->items) as $order => $item) {
                $set->items()->create([
                    'variant_id' => (int) $item['variant_id'],
                    'quantity' => $item['quantity'],
                    'is_optional' => (bool) $item['is_optional'],
                    'sort_order' => $order,
                ]);
            }

            return $set->load(['grade', 'school']);
        });

        Audit::record($isNew ? 'class_set.created' : 'class_set.updated', ($isNew ? 'Added' : 'Updated')." class set {$set->title()} ({$set->schoolName()})", $set, ['items' => count($this->items)]);

        session()->flash('toast', ['message' => "Saved {$set->title()} for {$set->schoolName()}."]);
        $this->redirectRoute('shop.class-sets.index', ['session' => $set->academic_session_id], navigate: true);
    }

    public function render(): View
    {
        $variants = ProductVariant::query()->with(['product.baseUnit', 'baseUnit', 'stockLevels'])
            ->whereKey(collect($this->items)->pluck('variant_id')->unique())->get()->keyBy('id');

        $total = fn (bool $withOptional) => Decimal::sum(collect($this->items)
            ->filter(fn ($item) => ($withOptional || ! $item['is_optional']) && is_numeric($item['quantity']) && isset($variants[$item['variant_id']]))
            ->map(fn ($item) => Decimal::mul($item['quantity'], $variants[$item['variant_id']]->baseUnit?->retail_price ?? 0)));

        return view('livewire.shop.class-sets.form', [
            'variants' => $variants,
            'sessions' => AcademicSession::query()->newestFirst()->get(),
            'schools' => Customer::query()->schools()->where('is_active', true)->orderBy('name')->get(),
            'grades' => Grade::query()->ordered()->get(),
            'requiredTotal' => $total(false),
            'fullTotal' => $total(true),
        ])->title($this->classSet ? 'Edit class set' : 'New class set');
    }
}
