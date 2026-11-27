<div>
    <x-page-header title="Print & invoice settings" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Shop settings' => route('shop.settings'), 'Print & invoices' => null]" />

    @include('printing.styles')
    <style>
        .print-preview { background: #e9ecef; border-radius: .5rem; padding: 1rem; overflow: auto; max-height: calc(100vh - 220px); }
        .print-preview .paper { background: #fff; box-shadow: 0 1px 4px rgba(0, 0, 0, .15); margin: 0 auto; }
        .print-preview .paper.receipt { width: fit-content; padding: 4mm; }
        .print-preview .paper.a4 { width: 210mm; padding: 12mm; transform: scale(.5); transform-origin: top left; margin: 0; }
        .print-preview .a4-holder { width: 105mm; height: 150mm; margin: 0 auto; overflow: hidden; }
        [data-bs-theme="dark"] .print-preview { background: #2a2f36; }
    </style>

    <form wire:submit="save" novalidate>
        <div class="row g-4">
            <div class="col-xl-6">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Header &amp; footer</h5></div>
                    <div class="card-body vstack gap-4">
                        <p class="text-muted fs-13 mb-0">Your shop’s name, address, phone and logo come from <a href="{{ route('shop.settings') }}" wire:navigate>Shop settings</a>. Urdu text prints in Nastaliq.</p>
                        <div>
                            <label class="form-label" for="f-header">Line under the shop’s name</label>
                            <textarea id="f-header" rows="2" wire:model.live.debounce.400ms="print.header_text" maxlength="300" dir="auto"
                                      @class(['form-control', 'is-invalid' => $errors->has('print.header_text')]) placeholder="e.g. Books, uniforms and stationery · کتابیں، یونیفارم، اسٹیشنری"></textarea>
                            @error('print.header_text') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="f-receipt-footer">Receipt footer</label>
                            <textarea id="f-receipt-footer" rows="2" wire:model.live.debounce.400ms="print.receipt_footer" maxlength="500" dir="auto"
                                      @class(['form-control', 'is-invalid' => $errors->has('print.receipt_footer')])></textarea>
                            @error('print.receipt_footer') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="f-invoice-footer">A4 invoice terms</label>
                            <textarea id="f-invoice-footer" rows="3" wire:model.live.debounce.400ms="print.invoice_footer" maxlength="1000" dir="auto"
                                      @class(['form-control', 'is-invalid' => $errors->has('print.invoice_footer')])></textarea>
                            @error('print.invoice_footer') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="row g-3">
                            @foreach ([
                                'receipt_logo' => 'Logo on receipts',
                                'invoice_logo' => 'Logo on A4 invoices',
                                'show_tax_numbers' => 'NTN and STRN',
                                'show_balance' => 'Customer’s balance (account customers)',
                                'show_barcode' => 'Invoice barcode on receipts (scan it for returns)',
                            ] as $key => $label)
                                <div class="col-md-6">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch" id="f-{{ $key }}" wire:model.live="print.{{ $key }}">
                                        <label class="form-check-label" for="f-{{ $key }}">{{ $label }}</label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">At the till</h5></div>
                    <div class="card-body row g-4">
                        <div class="col-md-6">
                            <label class="form-label" for="f-width">Receipt printer</label>
                            <select id="f-width" class="form-select" wire:model.live="print.receipt_width">
                                @foreach (\App\Support\Printing\PrintSettings::WIDTHS as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="f-after">After a sale, print</label>
                            <select id="f-after" class="form-select" wire:model="print.after_sale">
                                @foreach (\App\Support\Printing\PrintSettings::AFTER_SALE as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="f-auto" wire:model="print.auto_print">
                                <label class="form-check-label" for="f-auto">Print straight after each sale</label>
                            </div>
                            <div class="form-text">Off: the till offers a Print button (or F9). To skip Chrome’s print dialog too, start Chrome on the till computer with <code>--kiosk-printing</code> and set the receipt printer as its default.</div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Document numbers</h5>
                        <p class="text-muted fs-13 mb-0 mt-1">Each kind counts on from where it is; changing a prefix only changes the letters, e.g. INV-00124 becomes BD-00124.</p>
                    </div>
                    <div class="card-body">
                        @error('prefixes') <div class="alert alert-danger py-2 fs-13">{{ $message }}</div> @enderror
                        <div class="row g-3">
                            @foreach (\App\Support\DocumentNumbers::LABELS as $kind => $label)
                                <div class="col-sm-6 col-md-4">
                                    <label class="form-label fs-13" for="f-prefix-{{ $kind }}">{{ $label }}</label>
                                    <input type="text" id="f-prefix-{{ $kind }}" wire:model.blur="prefixes.{{ $kind }}" maxlength="10"
                                           @class(['form-control form-control-sm font-monospace text-uppercase', 'is-invalid' => $errors->has("prefixes.$kind")])>
                                    @error("prefixes.$kind") <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="text-end">
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-1" role="status"></span>Save settings
                    </button>
                </div>
            </div>

            <div class="col-xl-6">
                <div class="card position-sticky" style="top: 90px">
                    <div class="card-header hstack">
                        <h5 class="card-title mb-0 flex-grow-1">Preview</h5>
                        <div class="btn-group btn-group-sm" role="group" aria-label="Preview">
                            <button type="button" @class(['btn', 'btn-primary' => $preview === 'receipt', 'btn-light' => $preview !== 'receipt']) wire:click="$set('preview', 'receipt')">Receipt</button>
                            <button type="button" @class(['btn', 'btn-primary' => $preview === 'a4', 'btn-light' => $preview !== 'a4']) wire:click="$set('preview', 'a4')">A4 invoice</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="print-preview">
                            @if ($preview === 'receipt')
                                <div class="paper receipt">@include('printing.receipt')</div>
                            @else
                                <div class="a4-holder"><div class="paper a4">@include('printing.a4')</div></div>
                            @endif
                        </div>
                        <p class="text-muted fs-12 mt-2 mb-0">Sample content. Unsaved changes show here straight away.</p>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
