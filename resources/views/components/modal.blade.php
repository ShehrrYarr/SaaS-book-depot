{{--
    Livewire-driven modal: render it inside @if ($showSomething) … @endif and
    close it from the component. Bootstrap's look without Bootstrap's modal
    JavaScript, which would fight Livewire's DOM updates. Escape closes it.

    <x-modal title="Add staff member" close="closeForm" size="modal-lg">
        <form wire:submit="save"> <div class="modal-body">…</div> <div class="modal-footer">…</div> </form>
    </x-modal>
--}}
@props(['title', 'close' => 'closeModal', 'size' => ''])

<div class="modal d-block" tabindex="-1" role="dialog" aria-modal="true" aria-label="{{ $title }}"
     style="background: rgba(15, 23, 42, .45)"
     x-data x-on:keydown.escape.window="$wire.{{ $close }}()"
     x-init="$nextTick(() => $el.querySelector('input:not([type=hidden]):not([readonly]), select, textarea')?.focus())">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable {{ $size }}">
        <div class="modal-content shadow-lg">
            <div class="modal-header">
                <h5 class="modal-title">{{ $title }}</h5>
                <button type="button" class="btn-close" wire:click="{{ $close }}" aria-label="Close"></button>
            </div>
            {{ $slot }}
        </div>
    </div>
</div>
