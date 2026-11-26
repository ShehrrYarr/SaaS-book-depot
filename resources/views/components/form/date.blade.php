{{--
    Date field (dd/mm/yyyy) with Herozi's date picker, bound to a Livewire
    property. Future dates can't be picked unless :future="true".
    <x-form.date name="billDate" label="Bill date" required />
--}}
@props(['name', 'label', 'required' => false, 'hint' => null, 'future' => false])

@php($id = 'f-'.str($name)->replace('.', '-'))

<div>
    <label class="form-label" for="{{ $id }}">
        {{ $label }}@if ($required)<span class="text-danger ms-1">*</span>@endif
    </label>
    <div wire:ignore x-data="datePicker({{ $future ? '{}' : '{ maxDate: new Date() }' }})">
        <input type="text" id="{{ $id }}" wire:model="{{ $name }}" autocomplete="off" placeholder="dd/mm/yyyy" inputmode="numeric"
               {{ $attributes->class(['form-control']) }}>
    </div>
    @error($name) <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
    @if ($hint)
        <div class="form-text">{{ $hint }}</div>
    @endif
</div>
