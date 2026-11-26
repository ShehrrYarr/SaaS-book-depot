<?php

namespace App\Livewire\Shop\ClassSets;

use App\Models\AcademicSession;
use App\Models\ClassSet;
use App\Models\Customer;
use App\Models\Grade;
use App\Services\ClassSets\CopyClassSets;
use App\Support\Audit;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Class sets of one academic session, by school and class (permission: products.view; editing: products.manage). */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Class sets')]
class Index extends Component
{
    #[Url(as: 'session', except: '')]
    public string $sessionFilter = '';

    /** '' all · 'any' sets for any school · a school id */
    #[Url(as: 'school', except: '')]
    public string $schoolFilter = '';

    #[Url(as: 'class', except: '')]
    public string $gradeFilter = '';

    // Copy sets into another session
    public bool $showCopy = false;

    public string $copyFrom = '';

    public string $copyTo = '';

    public string $newSessionName = '';

    public function openCopy(): void
    {
        $this->authorize('products.manage');

        $current = $this->selectedSession();
        $this->copyFrom = (string) $current?->id;
        $next = AcademicSession::query()->where('starts_on', '>', $current?->starts_on ?? today())->orderBy('starts_on')->first();
        $this->copyTo = $next ? (string) $next->id : 'new';
        $this->newSessionName = $next ? '' : AcademicSession::suggestFor(($current?->starts_on ?? today())->copy()->addYear())['name'];
        $this->resetErrorBag();
        $this->showCopy = true;
    }

    public function closeCopy(): void
    {
        $this->showCopy = false;
    }

    public function copy(CopyClassSets $copier): void
    {
        $this->authorize('products.manage');
        $shopId = CurrentShop::id();

        $this->validate([
            'copyFrom' => ['required', Rule::exists('academic_sessions', 'id')->where('shop_id', $shopId)],
            'copyTo' => ['required', 'different:copyFrom'],
            'newSessionName' => [$this->copyTo === 'new' ? 'required' : 'nullable', 'string', 'max:20', Rule::unique('academic_sessions', 'name')->where('shop_id', $shopId)],
        ], ['copyTo.different' => 'Choose a different session to copy into.', 'newSessionName.unique' => 'That session already exists; choose it from the list.'],
            ['copyFrom' => 'session to copy from', 'copyTo' => 'session to copy into', 'newSessionName' => 'new session name']);

        $from = AcademicSession::query()->findOrFail((int) $this->copyFrom);

        if ($this->copyTo === 'new') {
            $start = ($from->starts_on ?? today())->copy()->addYear();
            $to = AcademicSession::create([
                'name' => trim($this->newSessionName),
                'starts_on' => $from->starts_on ? $start->toDateString() : null,
                'ends_on' => $from->ends_on ? $from->ends_on->copy()->addYear()->toDateString() : null,
            ]);
        } else {
            $to = AcademicSession::query()->findOrFail((int) $this->copyTo);
        }

        $result = $copier->handle($from, $to);

        $this->showCopy = false;
        $this->sessionFilter = (string) $to->id;
        $this->dispatch('toast', message: "Copied {$result['copied']} set(s) into {$to->name}."
            .($result['skipped'] ? " {$result['skipped']} already there." : '')
            .($result['droppedItems'] ? " {$result['droppedItems']} archived item(s) left out." : ''));
    }

    public function toggleActive(int $id): void
    {
        $this->authorize('products.manage');
        $set = ClassSet::query()->findOrFail($id);
        $set->update(['is_active' => ! $set->is_active]);
    }

    public function delete(int $id): void
    {
        $this->authorize('products.manage');
        $set = ClassSet::query()->with(['grade', 'school'])->findOrFail($id);
        Audit::record('class_set.deleted', "Deleted class set {$set->title()} ({$set->schoolName()})", $set);
        $set->delete();
        $this->dispatch('toast', message: 'Class set deleted.');
    }

    private function selectedSession(): ?AcademicSession
    {
        return ($this->sessionFilter !== '' ? AcademicSession::query()->find((int) $this->sessionFilter) : null)
            ?? AcademicSession::current();
    }

    public function render(): View
    {
        $session = $this->selectedSession();

        $sets = $session ? ClassSet::query()
            ->where('academic_session_id', $session->id)
            ->with(['school', 'grade', 'items.variant.baseUnit', 'items.variant.stockLevels', 'items.variant.product'])
            ->when($this->schoolFilter === 'any', fn ($q) => $q->whereNull('school_id'))
            ->when(ctype_digit($this->schoolFilter), fn ($q) => $q->where('school_id', (int) $this->schoolFilter))
            ->when($this->gradeFilter !== '', fn ($q) => $q->where('grade_id', (int) $this->gradeFilter))
            ->get()
            ->sortBy(fn (ClassSet $set) => [$set->school?->name ?? '', $set->grade->sort_order, (string) $set->label])
            ->values() : collect();

        return view('livewire.shop.class-sets.index', [
            'session' => $session,
            'sessions' => AcademicSession::query()->newestFirst()->get(),
            'schools' => Customer::query()->schools()->orderBy('name')->get(),
            'grades' => Grade::query()->ordered()->get(),
            'sets' => $sets,
            'canManage' => auth('web')->user()->can('products.manage'),
        ]);
    }
}
