<?php

namespace App\Livewire\Shop\Schools;

use App\Enums\CustomerType;
use App\Livewire\Concerns\WithTable;
use App\Models\Customer;
use App\Support\Audit;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Schools the shop supplies or sells booklists for (permission:
 * customers.view; changes need customers.manage). Phase 3 adds their price
 * level, credit limit and ledger.
 */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Schools')]
class Index extends Component
{
    use WithTable;

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $contactPerson = '';

    public string $phone = '';

    public string $email = '';

    public string $city = '';

    public string $address = '';

    public string $notes = '';

    public bool $isActive = true;

    protected function sortableColumns(): array
    {
        return ['name' => 'name', 'city' => 'city', 'sets' => 'class_sets_count'];
    }

    public function create(): void
    {
        $this->authorize('customers.manage');
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorize('customers.manage');
        $school = $this->findSchool($id);

        $this->resetForm();
        $this->editingId = $school->id;
        $this->name = $school->name;
        $this->contactPerson = (string) $school->contact_person;
        $this->phone = (string) $school->phone;
        $this->email = (string) $school->email;
        $this->city = (string) $school->city;
        $this->address = (string) $school->address;
        $this->notes = (string) $school->notes;
        $this->isActive = $school->is_active;
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function save(): void
    {
        $this->authorize('customers.manage');

        $this->validate([
            'name' => ['required', 'string', 'max:160'],
            'contactPerson' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'isActive' => ['boolean'],
        ], [], ['contactPerson' => 'contact person']);

        $values = collect([
            'name' => $this->name, 'contact_person' => $this->contactPerson, 'phone' => $this->phone, 'email' => $this->email,
            'city' => $this->city, 'address' => $this->address, 'notes' => $this->notes,
        ])->map(fn ($value) => trim($value) === '' ? null : trim($value))->all() + ['is_active' => $this->isActive];

        if ($this->editingId) {
            $school = $this->findSchool($this->editingId);
            $school->update($values);
            Audit::record('school.updated', "Updated school {$school->name}", $school);
        } else {
            $school = Customer::create($values + ['type' => CustomerType::School]);
            Audit::record('school.created', "Added school {$school->name}", $school);
        }

        $this->dispatch('toast', message: "Saved {$school->name}.");
        $this->closeForm();
    }

    public function delete(int $id): void
    {
        $this->authorize('customers.manage');
        $school = $this->findSchool($id);

        if ($school->classSets()->exists()) {
            $this->dispatch('toast', type: 'error', message: "{$school->name} has class sets. Mark the school inactive instead.");

            return;
        }

        Audit::record('school.deleted', "Deleted school {$school->name}", $school);
        $school->delete();
        $this->dispatch('toast', message: "Deleted {$school->name}.");
    }

    private function findSchool(int $id): Customer
    {
        return Customer::query()->schools()->findOrFail($id);
    }

    private function resetForm(): void
    {
        $this->reset('editingId', 'name', 'contactPerson', 'phone', 'email', 'city', 'address', 'notes');
        $this->isActive = true;
        $this->resetErrorBag();
    }

    public function render(): View
    {
        $schools = Customer::query()->schools()->withCount('classSets')
            ->when(trim($this->search) !== '', function ($query) {
                $term = $this->searchTerm();
                $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('contact_person', 'like', $term)
                    ->orWhere('phone', 'like', $term)->orWhere('city', 'like', $term));
            });

        return view('livewire.shop.schools.index', [
            'schools' => $this->applySorting($schools)->paginate(20),
            'canManage' => auth('web')->user()->can('customers.manage'),
        ]);
    }
}
