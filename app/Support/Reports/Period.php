<?php

namespace App\Support\Reports;

use App\Support\DateInput;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;

/**
 * The dates a report covers: a preset (today, this month, this financial
 * year…) or custom dates. Days run Monday-first; Pakistan's financial year
 * runs 1 July to 30 June.
 */
final class Period
{
    public const PRESETS = [
        'today' => 'Today',
        'yesterday' => 'Yesterday',
        'this_week' => 'This week',
        'last_7' => 'Last 7 days',
        'this_month' => 'This month',
        'last_month' => 'Last month',
        'last_30' => 'Last 30 days',
        'this_year' => 'This year',
        'this_fy' => 'This financial year',
        'last_fy' => 'Last financial year',
        'custom' => 'Choose dates',
    ];

    public const DEFAULT = 'this_month';

    /** Longest custom range shown day by day; longer ones are grouped by month. */
    public const MAX_DAILY_DAYS = 62;

    private function __construct(
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
        public readonly string $preset,
    ) {}

    public static function between(CarbonImmutable|string $from, CarbonImmutable|string $to): self
    {
        $from = CarbonImmutable::parse($from)->startOfDay();
        $to = CarbonImmutable::parse($to)->startOfDay();

        return $from->greaterThan($to) ? new self($to, $from, 'custom') : new self($from, $to, 'custom');
    }

    /** From the page's filter: a preset, or custom dd/mm/yyyy dates (blank ones fall back to this month). */
    public static function make(string $preset, string $from = '', string $to = ''): self
    {
        $today = CarbonImmutable::today();

        if ($preset === 'custom') {
            $start = DateInput::parse($from)?->toImmutable();
            $end = DateInput::parse($to)?->toImmutable();

            if ($start === null && $end === null) {
                return self::make(self::DEFAULT);
            }

            $period = self::between($start ?? $end, $end ?? $today);

            return new self($period->from, $period->to, 'custom');
        }

        $fyStart = $today->month >= 7 ? $today->setDate($today->year, 7, 1) : $today->setDate($today->year - 1, 7, 1);

        [$start, $end] = match ($preset) {
            'today' => [$today, $today],
            'yesterday' => [$today->subDay(), $today->subDay()],
            'this_week' => [$today->startOfWeek(CarbonImmutable::MONDAY), $today],
            'last_7' => [$today->subDays(6), $today],
            'last_month' => [$today->subMonthNoOverflow()->startOfMonth(), $today->subMonthNoOverflow()->endOfMonth()->startOfDay()],
            'last_30' => [$today->subDays(29), $today],
            'this_year' => [$today->startOfYear(), $today],
            'this_fy' => [$fyStart, $today],
            'last_fy' => [$fyStart->subYear(), $fyStart->subDay()],
            default => [$today->startOfMonth(), $today],
        };

        return new self($start, $end, array_key_exists($preset, self::PRESETS) ? $preset : self::DEFAULT);
    }

    public function fromDate(): string
    {
        return $this->from->toDateString();
    }

    public function toDate(): string
    {
        return $this->to->toDateString();
    }

    /** For timestamp columns (stock movements): the first and last moment of the range. */
    public function startsAt(): CarbonImmutable
    {
        return $this->from->startOfDay();
    }

    public function endsAt(): CarbonImmutable
    {
        return $this->to->endOfDay();
    }

    public function days(): int
    {
        return (int) $this->from->diffInDays($this->to) + 1;
    }

    /** day or month: how a chart or table over this period is best grouped. */
    public function grouping(): string
    {
        return $this->days() > self::MAX_DAILY_DAYS ? 'month' : 'day';
    }

    /**
     * Every day or month in the period, oldest first, keyed as the database
     * groups them (Y-m-d or Y-m).
     *
     * @return array<string, string> key => label
     */
    public function buckets(?string $grouping = null): array
    {
        $grouping ??= $this->grouping();
        $buckets = [];

        if ($grouping === 'month') {
            foreach (CarbonPeriod::create($this->from->startOfMonth(), '1 month', $this->to->startOfMonth()) as $month) {
                $buckets[$month->format('Y-m')] = $month->format('M Y');
            }

            return $buckets;
        }

        foreach (CarbonPeriod::create($this->from, '1 day', $this->to) as $day) {
            $buckets[$day->format('Y-m-d')] = $day->format('D j M');
        }

        return $buckets;
    }

    /** The same number of days just before this period, for comparisons. */
    public function previous(): self
    {
        $days = $this->days();

        return new self($this->from->subDays($days), $this->from->subDay(), 'custom');
    }

    /** "1 Nov – 27 Nov 2026", "Today, 27 Nov 2026" */
    public function label(): string
    {
        if ($this->from->equalTo($this->to)) {
            return $this->from->format('j M Y');
        }

        $sameYear = $this->from->year === $this->to->year;

        return $this->from->format($sameYear ? 'j M' : 'j M Y').' – '.$this->to->format('j M Y');
    }

    /** For a file name: 2026-11-01_to_2026-11-27 */
    public function slug(): string
    {
        return $this->from->equalTo($this->to) ? $this->fromDate() : $this->fromDate().'_to_'.$this->toDate();
    }
}
