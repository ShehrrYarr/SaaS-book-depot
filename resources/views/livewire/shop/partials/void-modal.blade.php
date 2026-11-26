{{--
    Void confirmation for components using App\Livewire\Concerns\ConfirmsVoid.
    @include('livewire.shop.partials.void-modal', ['number' => 'PB-00012', 'effect' => 'Its items come out of stock…', 'payments' => $bill->payments])
--}}
@if ($showVoid)
    <x-modal :title="'Void '.$number.'?'" close="closeVoid">
        <form wire:submit="void" novalidate>
            <div class="modal-body vstack gap-3">
                <p class="mb-0">{{ $effect }} Nothing is deleted: the document stays in the records, marked void, and its effects are reversed today.</p>
                @if (! empty($payments) && count($payments))
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="f-voidPayments" wire:model="voidPayments">
                        <label class="form-check-label" for="f-voidPayments">
                            Also void the {{ Str::plural('payment', count($payments)) }} made with it
                            ({{ collect($payments)->map(fn ($p) => $p->number.', '.money($p->amount))->implode('; ') }})
                        </label>
                        <div class="form-text">Leave this ticked if the money never really changed hands.</div>
                    </div>
                @endif
                <div>
                    <label class="form-label" for="f-voidReason">Reason<span class="text-danger ms-1">*</span></label>
                    <input type="text" id="f-voidReason" wire:model="voidReason" maxlength="255" placeholder="e.g. Entered twice"
                           @class(['form-control', 'is-invalid' => $errors->has('voidReason')])>
                    @error('voidReason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" wire:click="closeVoid">Keep it</button>
                <button type="submit" class="btn btn-danger" wire:loading.attr="disabled" wire:target="void">
                    <span wire:loading wire:target="void" class="spinner-border spinner-border-sm me-1" role="status"></span>Void {{ $number }}
                </button>
            </div>
        </form>
    </x-modal>
@endif
