{{--
    Labelled text input bound to a Livewire property, with its error message.
    <x-form.input name="phone" label="Phone" />
    <x-form.input name="name" label="Shop name" required live />   (sends on each pause in typing)
--}}
@props(['name', 'label', 'type' => 'text', 'hint' => null, 'required' => false, 'live' => false, 'prefix' => null])

@php($id = 'f-'.str($name)->replace('.', '-'))

<div>
    <label class="form-label" for="{{ $id }}">
        {{ $label }}@if ($required)<span class="text-danger ms-1">*</span>@endif
    </label>
    <div @class(['input-group has-validation' => $prefix])>
        @if ($prefix)
            <span class="input-group-text">{{ $prefix }}</span>
        @endif
        <input type="{{ $type }}" id="{{ $id }}"
               @if ($live) wire:model.live.debounce.400ms="{{ $name }}" @else wire:model="{{ $name }}" @endif
               {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($name)]) }}>
        @error($name) <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    @if ($hint)
        <div class="form-text">{{ $hint }}</div>
    @endif
</div>
