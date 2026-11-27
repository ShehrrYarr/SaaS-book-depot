<?php

namespace App\Livewire\Concerns;

use App\Support\DateInput;
use App\Support\Reports\Period;
use Livewire\Attributes\Url;

/**
 * The period a report page covers: a preset (this month by default) or
 * custom dates, kept in the URL so a refresh or a shared link shows the
 * same figures. Pair with the reports.partials.period view.
 */
trait WithReportPeriod
{
    #[Url(except: Period::DEFAULT)]
    public string $period = Period::DEFAULT;

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    /** Switching to custom dates starts from the range that was showing. */
    public function updatingPeriod(string $value): void
    {
        if ($value === 'custom' && $this->from === '' && $this->to === '') {
            $current = $this->reportPeriod();
            $this->from = DateInput::format($current->from);
            $this->to = DateInput::format($current->to);
        }
    }

    public function updatedPeriod(): void
    {
        if ($this->period !== 'custom') {
            $this->reset('from', 'to');
        }
        $this->periodChanged();
    }

    public function updatedFrom(): void
    {
        $this->periodChanged();
    }

    public function updatedTo(): void
    {
        $this->periodChanged();
    }

    /** Pages with pagination go back to the first page. */
    protected function periodChanged(): void
    {
        if (method_exists($this, 'resetPage')) {
            $this->resetPage();
        }
    }

    protected function reportPeriod(): Period
    {
        return Period::make($this->period, $this->from, $this->to);
    }
}
