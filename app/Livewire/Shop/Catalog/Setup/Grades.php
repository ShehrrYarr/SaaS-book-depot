<?php

namespace App\Livewire\Shop\Catalog\Setup;

use App\Models\ClassSet;
use App\Models\Grade;
use App\Models\Product;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** Classes (grades), in teaching order. Used on books and for class sets. */
class Grades extends Component
{
    public string $newName = '';

    public ?int $editingId = null;

    public string $editingName = '';

    public function add(): void
    {
        $this->newName = trim($this->newName);
        $this->validate(['newName' => ['required', 'string', 'max:40', Rule::unique('grades', 'name')->where('shop_id', CurrentShop::id())]],
            ['newName.unique' => 'That class is already in the list.'], ['newName' => 'class']);

        Grade::create(['name' => $this->newName, 'sort_order' => (int) Grade::query()->max('sort_order') + 1]);
        $this->newName = '';
    }

    public function startEdit(int $id): void
    {
        $grade = Grade::query()->findOrFail($id);
        $this->editingId = $grade->id;
        $this->editingName = $grade->name;
        $this->resetErrorBag();
    }

    public function cancelEdit(): void
    {
        $this->reset('editingId', 'editingName');
    }

    public function saveEdit(): void
    {
        $this->editingName = trim($this->editingName);
        $this->validate(['editingName' => ['required', 'string', 'max:40', Rule::unique('grades', 'name')->where('shop_id', CurrentShop::id())->ignore($this->editingId)]],
            ['editingName.unique' => 'That class is already in the list.'], ['editingName' => 'class']);

        Grade::query()->findOrFail($this->editingId)->update(['name' => $this->editingName]);
        $this->cancelEdit();
    }

    public function move(int $id, string $direction): void
    {
        $order = Grade::query()->ordered()->pluck('id')->all();
        $index = array_search($id, $order, true);
        $target = $direction === 'up' ? $index - 1 : $index + 1;

        if ($index === false || ! isset($order[$target])) {
            return;
        }

        [$order[$index], $order[$target]] = [$order[$target], $order[$index]];

        DB::transaction(function () use ($order) {
            foreach ($order as $position => $gradeId) {
                Grade::query()->whereKey($gradeId)->update(['sort_order' => $position]);
            }
        });
    }

    public function delete(int $id): void
    {
        $grade = Grade::query()->findOrFail($id);

        if ($grade->isInUse()) {
            $this->dispatch('toast', type: 'error', message: "Items or class sets use “{$grade->name}”, so it can’t be deleted.");

            return;
        }

        $grade->delete();
        $this->dispatch('toast', message: "Deleted “{$grade->name}”.");
    }

    public function render(): View
    {
        return view('livewire.shop.catalog.setup.grades', [
            'grades' => Grade::query()->ordered()->get(),
            'productCounts' => Product::query()->whereNotNull('grade_id')->selectRaw('grade_id, COUNT(*) AS total')->groupBy('grade_id')->pluck('total', 'grade_id'),
            'setCounts' => ClassSet::query()->selectRaw('grade_id, COUNT(*) AS total')->groupBy('grade_id')->pluck('total', 'grade_id'),
        ]);
    }
}
