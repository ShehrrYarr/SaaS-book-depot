<?php

namespace App\Livewire\Shop\Suppliers\Concerns;

use App\Models\Supplier;
use App\Services\Parties\SaveSupplier;
use App\Support\Decimal;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Validation\Rule;

/**
 * The add/edit supplier modal, shared by the supplier list and a supplier's
 * page. Pair with livewire.shop.suppliers.partials.form-modal.
 */
trait EditsSupplier
{
    public bool $showSupplierForm = false;

    public ?int $editingSupplierId = null;

    /** Keys match App\Services\Parties\SaveSupplier's input. */
    public array $supplierForm = [];

    public function openSupplierForm(?int $id = null): void
    {
        $this->authorize('suppliers.manage');
        $this->resetErrorBag();
        $this->editingSupplierId = null;
        $this->supplierForm = [
            'name' => '', 'contact_person' => '', 'phone' => '', 'email' => '', 'city' => '', 'address' => '', 'ntn' => '',
            'notes' => '', 'opening_balance' => '', 'is_active' => true,
        ];

        if ($id) {
            $supplier = Supplier::query()->findOrFail($id);
            $this->editingSupplierId = $supplier->id;
            $this->supplierForm = collect(['name', 'contact_person', 'phone', 'email', 'city', 'address', 'ntn', 'notes'])
                ->mapWithKeys(fn ($field) => [$field => (string) $supplier->{$field}])
                ->all() + [
                    'opening_balance' => Decimal::isZero($supplier->opening_balance) ? '' : Decimal::trim($supplier->opening_balance),
                    'is_active' => $supplier->is_active,
                ];
        }

        $this->showSupplierForm = true;
    }

    public function closeSupplierForm(): void
    {
        $this->showSupplierForm = false;
        $this->editingSupplierId = null;
    }

    public function saveSupplier(SaveSupplier $saver): void
    {
        $this->authorize('suppliers.manage');

        $fields = [
            'name' => ['required', 'string', 'max:160', Rule::unique('suppliers', 'name')->where('shop_id', CurrentShop::id())->ignore($this->editingSupplierId)],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'ntn' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'opening_balance' => ['nullable', 'numeric', 'min:-99999999', 'max:99999999'],
            'is_active' => ['boolean'],
        ];

        $data = $this->validate(
            collect($fields)->mapWithKeys(fn ($rules, $key) => ["supplierForm.$key" => $rules])->all(),
            ['supplierForm.name.unique' => 'You already have a supplier with this name.'],
            collect($fields)->mapWithKeys(fn ($rules, $key) => ["supplierForm.$key" => $key === 'ntn' ? 'NTN' : str_replace('_', ' ', $key)])->all(),
        )['supplierForm'];

        $supplier = $saver->handle($this->editingSupplierId ? Supplier::query()->findOrFail($this->editingSupplierId) : null, $data);

        $this->dispatch('toast', message: "Saved {$supplier->name}.");
        $this->closeSupplierForm();
        $this->supplierSaved($supplier);
    }

    protected function supplierSaved(Supplier $supplier): void {}
}
