<?php

namespace App\Livewire\Shop\Catalog\Setup;

use App\Models\AcademicSession;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** Academic sessions (2026–27, …). Class sets belong to one; the current one is the default everywhere. */
class Sessions extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $startsOn = '';

    public string $endsOn = '';

    public function create(): void
    {
        $this->resetForm();

        // Suggest the year after the newest session.
        $latest = AcademicSession::query()->newestFirst()->first();
        $suggestion = AcademicSession::suggestFor($latest?->starts_on ? $latest->starts_on->copy()->addYear() : today());
        $this->name = $suggestion['name'];
        $this->startsOn = Carbon::parse($suggestion['starts_on'])->format('d/m/Y');
        $this->endsOn = Carbon::parse($suggestion['ends_on'])->format('d/m/Y');
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $session = AcademicSession::query()->findOrFail($id);
        $this->resetForm();
        $this->editingId = $session->id;
        $this->name = $session->name;
        $this->startsOn = (string) $session->starts_on?->format('d/m/Y');
        $this->endsOn = (string) $session->ends_on?->format('d/m/Y');
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:20', Rule::unique('academic_sessions', 'name')->where('shop_id', CurrentShop::id())->ignore($this->editingId)],
            'startsOn' => ['nullable', 'date_format:d/m/Y'],
            'endsOn' => ['nullable', 'date_format:d/m/Y'],
        ], ['name.unique' => 'There’s already a session with this name.'], ['startsOn' => 'start date', 'endsOn' => 'end date']);

        $values = [
            'name' => trim($this->name),
            'starts_on' => $this->startsOn !== '' ? Carbon::createFromFormat('d/m/Y', $this->startsOn)->toDateString() : null,
            'ends_on' => $this->endsOn !== '' ? Carbon::createFromFormat('d/m/Y', $this->endsOn)->toDateString() : null,
        ];

        if ($values['starts_on'] && $values['ends_on'] && $values['ends_on'] <= $values['starts_on']) {
            $this->addError('endsOn', 'The session has to end after it starts.');

            return;
        }

        if ($this->editingId) {
            AcademicSession::query()->findOrFail($this->editingId)->update($values);
        } else {
            $session = AcademicSession::create($values);
            if (! AcademicSession::query()->where('is_current', true)->exists()) {
                $session->makeCurrent();
            }
        }

        $this->dispatch('toast', message: "Saved session {$values['name']}.");
        $this->closeForm();
    }

    public function makeCurrent(int $id): void
    {
        $session = AcademicSession::query()->findOrFail($id);
        $session->makeCurrent();
        $this->dispatch('toast', message: "{$session->name} is now the current session.");
    }

    public function delete(int $id): void
    {
        $session = AcademicSession::query()->withCount('classSets')->findOrFail($id);

        if ($session->class_sets_count > 0) {
            $this->dispatch('toast', type: 'error', message: "{$session->name} has class sets, so it’s kept as history.");

            return;
        }

        if ($session->is_current) {
            $this->dispatch('toast', type: 'error', message: 'Make another session current first.');

            return;
        }

        $session->delete();
        $this->dispatch('toast', message: "Deleted session {$session->name}.");
    }

    private function resetForm(): void
    {
        $this->reset('editingId', 'name', 'startsOn', 'endsOn');
        $this->resetErrorBag();
    }

    public function render(): View
    {
        return view('livewire.shop.catalog.setup.sessions', [
            'sessions' => AcademicSession::query()->withCount('classSets')->newestFirst()->get(),
        ]);
    }
}
