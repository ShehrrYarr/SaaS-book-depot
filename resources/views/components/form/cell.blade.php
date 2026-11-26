{{--
    Compact input for table cells, bound to a Livewire property, with its error.
    <x-form.cell name="variants.0.retail_price" label="Retail price" inputmode="decimal" />
    <x-form.cell name="lines.0.quantity" label="Quantity" live />   (sends on each pause in typing)
--}}
@props(['name', 'type' => 'text', 'label' => null, 'live' => false])

<input type="{{ $type }}" @if ($live) wire:model.live.debounce.400ms="{{ $name }}" @else wire:model="{{ $name }}" @endif
       @if ($label) aria-label="{{ $label }}" @endif
       {{ $attributes->class(['form-control form-control-sm', 'is-invalid' => $errors->has($name)]) }}>
@error($name) <div class="invalid-feedback">{{ $message }}</div> @enderror
