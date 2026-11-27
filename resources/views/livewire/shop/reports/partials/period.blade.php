{{--
    The period picker for report pages (WithReportPeriod): a preset, or two
    date fields when "Choose dates" is picked. $period is the resolved Period.
--}}
<select class="form-select w-auto" wire:model.live="period" aria-label="Period">
    @foreach (\App\Support\Reports\Period::PRESETS as $value => $label)
        <option value="{{ $value }}">{{ $label }}</option>
    @endforeach
</select>
@if ($this->period === 'custom')
    <div wire:ignore x-data="datePicker({ maxDate: new Date() })" style="width: 9.5rem" wire:key="period-from">
        <input type="text" class="form-control" placeholder="From dd/mm/yyyy" aria-label="From date" autocomplete="off" wire:model.live="from">
    </div>
    <div wire:ignore x-data="datePicker({ maxDate: new Date() })" style="width: 9.5rem" wire:key="period-to">
        <input type="text" class="form-control" placeholder="To dd/mm/yyyy" aria-label="To date" autocomplete="off" wire:model.live="to">
    </div>
@else
    <span class="text-muted fs-13 text-nowrap"><i class="ri-calendar-line me-1"></i>{{ $range->label() }}</span>
@endif
