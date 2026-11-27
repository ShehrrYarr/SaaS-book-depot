{{--
    Search box with a results list for components using
    App\Livewire\Concerns\WithItemPicker. Arrow keys move through the
    results, Enter picks; a scanned barcode is picked straight away.

    <x-item-picker placeholder="Scan or search items to add" />
--}}
@props(['placeholder' => 'Scan a barcode or search by name, SKU or ISBN', 'showStock' => true])

@php($results = $this->pickerResults)

<div class="position-relative" x-data="{
        move(step) {
            const items = [...$refs.list?.querySelectorAll('button') ?? []];
            if (! items.length) return;
            const index = items.indexOf(document.activeElement);
            const next = index + step;
            if (next < 0) { $refs.input.focus(); return; }
            items[Math.min(next, items.length - 1)].focus();
        }
     }"
     x-on:keydown.arrow-down.prevent="move(1)" x-on:keydown.arrow-up.prevent="move(-1)"
     x-on:keydown.escape="$wire.resetPicker(); $refs.input.focus()">
    <div class="form-icon">
        <input type="search" x-ref="input" class="form-control form-control-icon" autocomplete="off"
               placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}"
               wire:model.live.debounce.250ms="pickerSearch"
               wire:keydown.enter.prevent="pickFirst($event.target.value)"
               {{ $attributes }}>
        <i class="ri-barcode-line text-muted"></i>
    </div>

    @if (mb_strlen(trim($this->pickerSearch)) >= 2)
        <div class="list-group position-absolute w-100 shadow-lg mt-1 overflow-auto bg-body rounded-2" style="z-index: 1060; max-height: 22rem" x-ref="list" role="listbox">
            @forelse ($results as $variant)
                <button type="button" class="list-group-item list-group-item-action py-2" role="option"
                        wire:key="pick-{{ $variant->id }}" wire:click="pick({{ $variant->id }})">
                    <div class="hstack gap-3">
                        <div class="flex-grow-1 text-truncate">
                            <span class="fw-semibold">{{ $variant->product->name }}</span>
                            @if ($variant->label() !== '') <span class="text-muted">— {{ $variant->label() }}</span> @endif
                            <div class="fs-12 text-muted">{{ $variant->sku }} · {{ money($variant->units->firstWhere('is_base', true)?->retail_price) }}</div>
                        </div>
                        @if ($showStock && $variant->product->track_stock)
                            <span class="badge bg-light text-body fs-12">{{ qty($variant->onHand()) }} {{ $variant->product->baseUnit->short_name }}</span>
                        @endif
                    </div>
                </button>
            @empty
                <div class="list-group-item text-muted fs-13">No items match “{{ trim($this->pickerSearch) }}”.</div>
            @endforelse
        </div>
    @endif
</div>
