<?php

namespace App\Livewire\Shop\Customers\Concerns;

use App\Enums\CustomerType;
use App\Enums\PriceLevel;
use App\Models\Customer;
use App\Services\Parties\SaveCustomer;
use App\Support\Decimal;
use Illuminate\Validation\Rule;

/**
 * The add/edit customer modal, shared by the customer list and a customer's
 * page. Pair with livewire.shop.customers.partials.form-modal.
 */
trait EditsCustomer
{
    public bool $showCustomerForm = false;

    public ?int $editingCustomerId = null;

    /** Keys match App\Services\Parties\SaveCustomer's input. */
    public array $customerForm = [];

    public function openCustomerForm(?int $id = null, string $type = 'individual'): void
    {
        $this->authorize('customers.manage');
        $this->resetErrorBag();
        $this->editingCustomerId = null;
        $this->customerForm = [
            'type' => CustomerType::tryFrom($type)?->value ?? CustomerType::Individual->value,
            'name' => '', 'contact_person' => '', 'phone' => '', 'email' => '', 'city' => '', 'address' => '', 'notes' => '',
            'price_level' => $type === CustomerType::School->value ? PriceLevel::School->value : PriceLevel::Retail->value,
            'credit_limit' => '', 'opening_balance' => '', 'is_active' => true,
        ];

        if ($id) {
            $customer = Customer::query()->listed()->findOrFail($id);
            $this->editingCustomerId = $customer->id;
            $this->customerForm = [
                'type' => $customer->type->value,
                'name' => $customer->name,
                'contact_person' => (string) $customer->contact_person,
                'phone' => (string) $customer->phone,
                'email' => (string) $customer->email,
                'city' => (string) $customer->city,
                'address' => (string) $customer->address,
                'notes' => (string) $customer->notes,
                'price_level' => $customer->price_level->value,
                'credit_limit' => $customer->credit_limit === null ? '' : Decimal::trim($customer->credit_limit),
                'opening_balance' => Decimal::isZero($customer->opening_balance) ? '' : Decimal::trim($customer->opening_balance),
                'is_active' => $customer->is_active,
            ];
        }

        $this->showCustomerForm = true;
    }

    /** A new school starts on school prices, a new customer on retail. */
    public function updatedCustomerForm(mixed $value, string $key): void
    {
        if ($key === 'type' && ! $this->editingCustomerId) {
            $this->customerForm['price_level'] = $value === CustomerType::School->value ? PriceLevel::School->value : PriceLevel::Retail->value;
        }
    }

    public function closeCustomerForm(): void
    {
        $this->showCustomerForm = false;
        $this->editingCustomerId = null;
    }

    public function saveCustomer(SaveCustomer $saver): void
    {
        $this->authorize('customers.manage');

        $fields = [
            'type' => ['required', Rule::enum(CustomerType::class)],
            'name' => ['required', 'string', 'max:160'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'price_level' => ['required', Rule::enum(PriceLevel::class)],
            'credit_limit' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'opening_balance' => ['nullable', 'numeric', 'min:-99999999', 'max:99999999'],
            'is_active' => ['boolean'],
        ];

        $data = $this->validate(
            collect($fields)->mapWithKeys(fn ($rules, $key) => ["customerForm.$key" => $rules])->all(),
            [],
            collect($fields)->mapWithKeys(fn ($rules, $key) => ["customerForm.$key" => str_replace('_', ' ', $key)])->all(),
        )['customerForm'];

        $customer = $saver->handle($this->editingCustomerId ? Customer::query()->listed()->findOrFail($this->editingCustomerId) : null, $data);

        $this->dispatch('toast', message: "Saved {$customer->name}.");
        $this->closeCustomerForm();
        $this->customerSaved($customer);
    }

    protected function customerSaved(Customer $customer): void {}
}
