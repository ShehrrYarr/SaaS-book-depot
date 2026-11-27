<?php

namespace App\Livewire\Shop\Shifts;

use App\Models\Shift;
use App\Models\User;
use App\Services\Sales\SaleRefused;
use App\Services\Sales\Shifts;
use App\Support\Decimal;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * One shift's summary, and closing it by counting the cash (the cashier
 * themselves, or someone with shifts.manage).
 */
#[Layout('layouts::app', ['area' => 'shop'])]
class Show extends Component
{
    public Shift $shift;

    public string $counted = '';

    public string $note = '';

    public function mount(): void
    {
        abort_unless($this->canSee(), 403);
    }

    private function user(): User
    {
        return Auth::guard('web')->user();
    }

    private function canSee(): bool
    {
        return $this->shift->user_id === $this->user()->id || $this->user()->can('shifts.manage');
    }

    public function close(Shifts $shifts): void
    {
        abort_unless($this->canSee(), 403);
        $this->validate([
            'counted' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'note' => ['nullable', 'string', 'max:500'],
        ], ['counted.required' => 'Count the cash in the drawer and enter it.'], ['counted' => 'cash counted']);

        try {
            $shifts->close($this->shift, $this->counted, $this->note, $this->user());
        } catch (SaleRefused|InvalidArgumentException $e) {
            $this->addError('counted', $e->getMessage());

            return;
        }

        $this->dispatch('toast', message: "{$this->shift->title()} closed.");
    }

    public function render(): View
    {
        $this->shift->load(['user', 'closedBy']);
        $summary = app(Shifts::class)->summary($this->shift);

        return view('livewire.shop.shifts.show', [
            'summary' => $summary,
            'difference' => is_numeric($this->counted) && $this->shift->isOpen()
                ? Decimal::round(Decimal::sub($this->counted, $summary['expected']), 2)
                : null,
        ])->title($this->shift->title());
    }
}
