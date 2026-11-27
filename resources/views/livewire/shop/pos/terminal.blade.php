<div>
    @if (! $shift)
        <x-page-header title="Point of sale" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Point of sale' => null]" />

        <div class="row justify-content-center">
            <div class="col-md-7 col-xl-5">
                <div class="card">
                    <div class="card-body p-6 text-center">
                        <span class="avatar avatar-xl rounded-circle bg-primary-subtle text-primary mb-4 mx-auto"><i class="ri-safe-2-line fs-2"></i></span>
                        <h5 class="fw-semibold mb-1">Open your shift</h5>
                        <p class="text-muted mb-4">Count the cash in the drawer before your first sale. When you close the shift, you’ll count it again and see whether it matches.</p>
                        <form wire:submit="openShift" novalidate class="text-start">
                            <x-form.input name="openingFloat" label="Cash in the drawer now" prefix="Rs." inputmode="decimal" placeholder="0" autofocus />
                            <button type="submit" class="btn btn-primary w-100 mt-4" wire:loading.attr="disabled" wire:target="openShift">
                                <span wire:loading wire:target="openShift" class="spinner-border spinner-border-sm me-1" role="status"></span>
                                Open shift
                            </button>
                        </form>
                    </div>
                </div>
                <p class="text-center text-muted fs-13">Past shifts are on the <a href="{{ route('shop.shifts.index') }}" wire:navigate>Shifts</a> page.</p>
            </div>
        </div>
    @else
        <style>
            .pos-screen .pos-cart { max-height: calc(100vh - 290px); min-height: 320px; overflow-y: auto; }
            .pos-screen .pos-cart thead th { position: sticky; top: 0; z-index: 1; }
            .pos-screen .pos-qty { width: 6.75rem; flex-wrap: nowrap; }
            .pos-screen .pos-qty input { text-align: center; padding-left: .25rem; padding-right: .25rem; }
            .pos-screen .pos-qty .btn { padding-left: .4rem; padding-right: .4rem; }
            .pos-screen .pos-price { width: 6.25rem; }
            .pos-screen .pos-disc { width: 4.75rem; }
            .pos-screen .pos-unit { min-width: 7.5rem; }
            .pos-screen .pos-item { min-width: 9rem; }
            .pos-screen .pos-flash { animation: pos-flash .6s ease-out; }
            @keyframes pos-flash { from { background: rgba(var(--bs-success-rgb), .18); } to { background: transparent; } }
            .pos-screen .pos-total { font-size: 2rem; line-height: 1.1; }
            .pos-screen .pos-keys kbd { font-size: .7rem; padding: .1rem .3rem; }
            .pos-screen .btn-pos { min-height: 3rem; }
            .pos-screen .pos-modal { background: rgba(15, 23, 42, .45); }
            .pos-screen .table > :not(caption) > * > * { padding-top: .45rem; padding-bottom: .45rem; }
            .pos-screen .pos-search-card { position: relative; z-index: 20; }
        </style>

        <div class="pos-screen" x-data="posTerminal(@js($config))" x-effect="recalc(); persist()"
             x-on:pos-add.window="add($event.detail.line)" x-on:keydown.window="hotkey($event)">

            <div class="hstack flex-wrap gap-2 mb-3">
                <h5 class="mb-0 fw-semibold flex-grow-1">Point of sale</h5>
                <div class="pos-keys text-muted fs-12 d-none d-xl-block">
                    <kbd>F2</kbd> Search · <kbd>F4</kbd> Customer · <kbd>F7</kbd> Quantity · <kbd>F8</kbd> Hold · <kbd>F9</kbd> Pay · <kbd>Ctrl</kbd>+<kbd>Enter</kbd> Complete
                </div>
                <a href="{{ $config['shift']['url'] }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-safe-2-line me-1"></i>{{ $config['shift']['title'] }}</a>
                <a href="{{ route('shop.sales.index') }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-file-list-3-line me-1"></i>Sales</a>
            </div>

            <div class="row g-3">
                {{-- Items --}}
                <div class="col-lg-7 col-xxl-8">
                    <div class="card mb-3 pos-search-card">
                        <div class="card-body p-3">
                            <div class="hstack flex-wrap gap-2">
                                <div class="flex-grow-1 pos-search" style="min-width: 15rem">
                                    <x-item-picker placeholder="Scan a barcode or search items (F2)" />
                                </div>
                                <div class="hstack gap-2" wire:ignore>
                                    <button type="button" class="btn btn-light" x-on:click="openSets()"><i class="ri-git-repository-line me-1"></i>Class set</button>
                                    <button type="button" class="btn btn-light" x-on:click="openReturn()"><i class="ri-arrow-go-back-line me-1"></i>Return</button>
                                    <button type="button" class="btn btn-light position-relative" x-on:click="openHeld()">
                                        <i class="ri-pause-circle-line me-1"></i>Held
                                        <span class="badge rounded-pill bg-warning text-dark ms-1" x-show="held > 0" x-text="held"></span>
                                    </button>
                                </div>
                            </div>
                            <div wire:ignore>
                                <div class="alert alert-warning py-2 px-3 mt-3 mb-0 hstack gap-2" x-show="returnMode" x-cloak>
                                    <i class="ri-arrow-go-back-line"></i>
                                    <span class="flex-grow-1">Scanning items brought back <strong>without a receipt</strong>. They’re refunded at today’s price.</span>
                                    <button type="button" class="btn btn-sm btn-warning" x-on:click="returnMode = false; focusSearch()">Done</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-0" wire:ignore>
                        <div class="pos-cart">
                            <table class="table align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="fs-12">
                                        <th class="ps-3">Item</th>
                                        <th>Unit</th>
                                        <th class="text-center">Qty</th>
                                        <th>Price</th>
                                        <th>Disc.</th>
                                        <th class="text-end">Amount</th>
                                        <th class="pe-3"><span class="visually-hidden">Remove</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="(line, index) in lines" :key="line.key">
                                        <tr :data-line="line.key" :class="{ 'opacity-50': ! line.included }">
                                            <td class="ps-3">
                                                <div class="hstack gap-2 align-items-start">
                                                    <template x-if="line.class_set_id">
                                                        <input type="checkbox" class="form-check-input mt-1" x-model="line.included" :aria-label="'Include ' + line.name" :title="line.optional ? 'Optional in the set' : 'In the set'">
                                                    </template>
                                                    <div class="pos-item">
                                                        <div class="fw-semibold lh-sm" x-text="line.name + (line.label ? ' — ' + line.label : '')"></div>
                                                        <div class="fs-12 text-muted">
                                                            <span class="font-monospace" x-text="line.sku"></span>
                                                            <template x-if="line.set_title"><span> · <i class="ri-git-repository-line"></i> <span x-text="line.set_title"></span></span></template>
                                                        </div>
                                                        <div class="fs-12 text-danger" x-show="stockWarning(line)" x-text="stockWarning(line)"></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <template x-if="line.units.length > 1">
                                                    <select class="form-select form-select-sm pos-unit" x-model.number="line.unit_id" x-on:change="changeUnit(line)" aria-label="Unit">
                                                        <template x-for="unit in line.units" :key="unit.id">
                                                            <option :value="unit.id" x-text="unit.label" :selected="unit.id === line.unit_id"></option>
                                                        </template>
                                                    </select>
                                                </template>
                                                <template x-if="line.units.length <= 1">
                                                    <span class="fs-13 text-muted" x-text="unitOf(line).name"></span>
                                                </template>
                                            </td>
                                            <td>
                                                <div class="input-group input-group-sm pos-qty">
                                                    <button type="button" class="btn btn-light" x-on:click="step(line, -1)" aria-label="One less"><i class="ri-subtract-line"></i></button>
                                                    <input type="text" inputmode="decimal" class="form-control" x-model="line.quantity" data-qty aria-label="Quantity"
                                                           x-on:keydown.enter.prevent="focusSearch()" x-on:focus="$el.select()">
                                                    <button type="button" class="btn btn-light" x-on:click="step(line, 1)" aria-label="One more"><i class="ri-add-line"></i></button>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="pos-price">
                                                    <input type="text" inputmode="decimal" class="form-control form-control-sm" x-model="line.price" aria-label="Price"
                                                           :class="{ 'border-warning bg-warning-subtle': isPriceChanged(line) }"
                                                           x-on:input="line.custom = true" x-on:keydown.enter.prevent="focusSearch()" x-on:focus="$el.select()">
                                                    <button type="button" class="btn btn-link btn-sm p-0 fs-11" x-show="isPriceChanged(line)" x-on:click="resetPrice(line)"
                                                            x-text="'List ' + money(BookDepot.PosMath.units(listPrice(line), 2), false)"></button>
                                                </div>
                                            </td>
                                            <td>
                                                <input type="text" class="form-control form-control-sm pos-disc" x-model="line.discount" placeholder="0 or %" aria-label="Discount"
                                                       x-on:keydown.enter.prevent="focusSearch()">
                                            </td>
                                            <td class="text-end text-nowrap fw-semibold" x-text="rowAmount(line)"></td>
                                            <td class="pe-3 text-end">
                                                <button type="button" class="btn btn-sm btn-light text-danger" x-on:click="remove(index)" aria-label="Remove item"><i class="ri-close-line"></i></button>
                                            </td>
                                        </tr>
                                    </template>

                                    <template x-if="returns.length">
                                        <tr class="table-warning">
                                            <td colspan="7" class="ps-3 fs-13 fw-semibold">
                                                <i class="ri-arrow-go-back-line me-1"></i>Coming back
                                                <span x-show="returnSale" x-text="'from ' + returnSale?.number"></span>
                                                <span x-show="! returnSale">(no receipt)</span>
                                                <span class="text-danger fw-normal ms-2" x-show="returnValue.error" x-text="returnValue.error"></span>
                                            </td>
                                        </tr>
                                    </template>
                                    <template x-for="(line, index) in returns" :key="line.key">
                                        <tr class="bg-warning-subtle">
                                            <td class="ps-3">
                                                <div class="fw-semibold" x-text="line.name"></div>
                                                <div class="fs-12 text-muted" x-show="line.max" x-text="'Up to ' + line.max + ' can come back · paid ' + money(BookDepot.PosMath.units(line.unit_paid, 2)) + ' each'"></div>
                                            </td>
                                            <td class="fs-13 text-muted" x-text="line.unit"></td>
                                            <td>
                                                <input type="text" inputmode="decimal" class="form-control form-control-sm text-center mx-auto" style="width: 5rem" x-model="line.quantity"
                                                       x-on:input.debounce.300ms="refreshReturns()" aria-label="Quantity coming back">
                                            </td>
                                            <td>
                                                <template x-if="! line.sale_item_id">
                                                    <input type="text" inputmode="decimal" class="form-control form-control-sm pos-price" x-model="line.unit_price" x-on:input.debounce.300ms="refreshReturns()" aria-label="Refund each">
                                                </template>
                                            </td>
                                            <td></td>
                                            <td class="text-end text-nowrap fw-semibold text-danger">
                                                <span x-show="returnValue.pending" class="spinner-border spinner-border-sm"></span>
                                                <span x-show="! returnValue.pending" x-text="returnValue.amounts[index] !== undefined ? '−' + money(BookDepot.PosMath.units(returnValue.amounts[index], 2), false) : ''"></span>
                                            </td>
                                            <td class="pe-3 text-end">
                                                <button type="button" class="btn btn-sm btn-light text-danger" x-on:click="removeReturn(index)" aria-label="Remove"><i class="ri-close-line"></i></button>
                                            </td>
                                        </tr>
                                    </template>

                                    <template x-if="isEmpty">
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-6">
                                                <i class="ri-barcode-line fs-1 d-block mb-2"></i>
                                                Scan items or search by name, SKU or ISBN. Scanning again adds one more.
                                                <div class="fs-12 mt-1">Use <strong>Class set</strong> for a school booklist and <strong>Return</strong> for returns and exchanges.</div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Customer, totals and payment --}}
                <div class="col-lg-5 col-xxl-4" wire:ignore>
                    <div class="card mb-3">
                        <div class="card-body p-3">
                            <div class="hstack gap-3">
                                <span class="avatar avatar-md rounded-circle" :class="customer.is_walk_in ? 'bg-light text-muted' : 'bg-primary-subtle text-primary'">
                                    <i :class="customer.is_school ? 'ri-community-line' : 'ri-user-3-line'"></i>
                                </span>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="fw-semibold text-truncate" x-text="customer.name"></div>
                                    <div class="fs-12 text-muted">
                                        <span x-text="customer.kind"></span> ·
                                        <span x-text="customer.level_label + ' prices'"></span>
                                        <template x-if="! customer.is_walk_in">
                                            <span> · <span :class="Number(customer.balance) > 0 ? 'text-danger' : 'text-success'"
                                                          x-text="Number(customer.balance) > 0 ? 'owes ' + money(BookDepot.PosMath.units(customer.balance, 2)) : (Number(customer.balance) < 0 ? 'advance ' + money(BookDepot.PosMath.units(customer.balance.replace('-', ''), 2)) : 'nothing owed')"></span></span>
                                        </template>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-sm btn-light" x-on:click="openCustomer()" x-show="! returnSale">Change <kbd class="ms-1 d-none d-xl-inline">F4</kbd></button>
                                <button type="button" class="btn btn-sm btn-link text-muted px-1" x-show="! customer.is_walk_in && ! returnSale" x-on:click="setCustomer(config.walkIn)" aria-label="Back to Walk-in" title="Back to Walk-in"><i class="ri-close-line"></i></button>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-body p-3">
                            <dl class="row mb-0 fs-13 gy-1 align-items-center">
                                <dt class="col-6 text-muted fw-normal">Items (<span x-text="calc.items"></span>)</dt>
                                <dd class="col-6 text-end mb-0" x-text="money(calc.subtotal)"></dd>
                                <dt class="col-6 text-muted fw-normal"><label for="pos-discount" class="mb-0">Bill discount</label></dt>
                                <dd class="col-6 mb-0">
                                    <input type="text" id="pos-discount" class="form-control form-control-sm text-end" x-model="discountInput" placeholder="0 or 10%">
                                </dd>
                                <dd x-show="calc.discount > 0n" class="col-12 text-end text-muted fs-12 mb-0" x-text="'−' + money(calc.discount)"></dd>
                                <dt x-show="showTax || calc.tax > 0n" class="col-6 text-muted fw-normal">
                                        <div class="input-group input-group-sm" style="max-width: 8.5rem">
                                            <span class="input-group-text">GST</span>
                                            <input type="text" class="form-control text-end" x-model="taxRate" placeholder="items" aria-label="GST % for this sale">
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </dt>
                                <dd x-show="showTax || calc.tax > 0n" class="col-6 text-end mb-0" x-text="(config.taxInclusive ? 'incl. ' : '') + money(calc.tax)"></dd>
                                <dd x-show="! showTax && calc.tax === 0n" class="col-12 mb-0"><button type="button" class="btn btn-link btn-sm p-0 fs-12" x-on:click="showTax = true">Add GST to this sale</button></dd>
                                <dt x-show="returns.length" class="col-6 text-muted fw-normal">Sale total</dt>
                                <dd x-show="returns.length" class="col-6 text-end mb-0" x-text="money(calc.total)"></dd>
                                <dt x-show="returns.length" class="col-6 text-warning fw-normal">Coming back</dt>
                                <dd x-show="returns.length" class="col-6 text-end text-warning mb-0" x-text="'−' + money(returnValue.total)"></dd>
                                <dt class="col-5 fw-semibold border-top pt-2" x-text="isRefund ? 'To pay back' : 'Total'"></dt>
                                <dd class="col-7 text-end fw-bold border-top pt-2 mb-0 pos-total" :class="isRefund ? 'text-warning' : 'text-primary'"
                                    x-text="money(isRefund ? -calc.net : calc.net)"></dd>
                            </dl>
                            <div class="text-danger fs-12 mt-1" x-show="calc.error" x-text="calc.error"></div>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-body p-3 vstack gap-2">
                            <div class="hstack flex-wrap gap-2">
                                <template x-for="option in payOptions" :key="option.key">
                                    <button type="button" class="btn btn-sm btn-outline-primary" x-on:click="addPayment(option)"
                                            x-text="option.method === 'cash' ? (isRefund ? 'Cash back' : 'Cash') : option.label"></button>
                                </template>
                                <button type="button" class="btn btn-sm btn-outline-secondary" x-show="! customer.is_walk_in" x-on:click="onAccount()"
                                        x-text="isRefund ? 'Credit to account' : 'On account'"></button>
                            </div>

                            <template x-for="(payment, index) in payments" :key="index">
                                <div class="hstack gap-2">
                                    <span class="fs-13 flex-grow-1 text-truncate" x-text="config.options.find((option) => option.key === payment.option)?.label"></span>
                                    <template x-if="methodOf(payment.option) !== 'cash'">
                                        <input type="text" class="form-control form-control-sm" style="width: 6.5rem" x-model="payment.reference" placeholder="Ref." aria-label="Reference">
                                    </template>
                                    <div class="input-group input-group-sm" style="width: 9rem">
                                        <span class="input-group-text">Rs.</span>
                                        <input type="text" inputmode="decimal" class="form-control text-end" x-model="payment.amount" data-payment-amount aria-label="Amount"
                                               x-on:keydown.enter.prevent="complete()" x-on:focus="$el.select()">
                                    </div>
                                    <button type="button" class="btn btn-sm btn-light text-danger" x-on:click="removePayment(index)" aria-label="Remove payment"><i class="ri-close-line"></i></button>
                                </div>
                            </template>
                            <div class="hstack gap-2" x-show="calc.credit > 0n">
                                    <span class="fs-13 flex-grow-1" x-text="isRefund ? 'Credited to their account' : 'On their account'"></span>
                                    <div class="input-group input-group-sm" style="width: 9rem">
                                        <span class="input-group-text">Rs.</span>
                                        <input type="text" inputmode="decimal" class="form-control text-end" x-model="credit" aria-label="On account">
                                    </div>
                                    <button type="button" class="btn btn-sm btn-light text-danger" x-on:click="credit = ''" aria-label="Remove"><i class="ri-close-line"></i></button>
                                </div>
                            <div class="text-warning fs-12" x-show="creditWarning()" x-text="creditWarning()"></div>

                            <div class="hstack flex-wrap gap-1" x-show="! isRefund && tenderSuggestions.length > 0 && ! isEmpty">
                                    <span class="fs-12 text-muted me-1">Cash given:</span>
                                    <template x-for="amount in tenderSuggestions" :key="String(amount)">
                                        <button type="button" class="btn btn-xs btn-light border" x-on:click="tender(amount)" x-text="money(amount, false)"></button>
                                    </template>
                                </div>

                            <div class="hstack gap-2 fs-13 border-top pt-2" x-show="! isEmpty">
                                <span class="text-danger fw-semibold" x-show="calc.remaining > 0n && (payments.length > 0 || calc.credit > 0n)"
                                      x-text="(isRefund ? 'Still to pay back ' : 'Still to pay ') + money(calc.remaining)"></span>
                                <span class="text-success fw-semibold fs-5" x-show="calc.remaining === 0n && calc.change > 0n" x-text="'Change ' + money(calc.change)"></span>
                                <span class="text-success" x-show="calc.remaining === 0n && calc.change === 0n && payments.length > 0"><i class="ri-check-line"></i> Paid in full</span>
                                <span class="text-muted" x-show="payments.length === 0 && calc.credit === 0n"
                                      x-text="isRefund ? 'Nothing entered: Complete pays it all back in cash.' : 'Nothing entered: Complete takes it all in cash.'"></span>
                            </div>

                            <div>
                                <button type="button" class="btn btn-link btn-sm p-0 fs-12" x-show="! showNote" x-on:click="showNote = true">Add a note</button>
                                <textarea class="form-control form-control-sm" rows="2" maxlength="500" x-show="showNote" x-model="note" placeholder="Note on the receipt" aria-label="Note"></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-danger py-2 px-3 fs-13" x-show="error" x-cloak x-text="error"></div>

                    <div class="hstack gap-2">
                        <button type="button" class="btn btn-light btn-pos" x-on:click="openHold()" title="Hold (F8)"><i class="ri-pause-circle-line"></i><span class="d-none d-xxl-inline ms-1">Hold</span></button>
                        <button type="button" class="btn btn-light btn-pos text-danger" x-on:click="clearAll()" title="Clear"><i class="ri-delete-bin-line"></i></button>
                        <button type="button" class="btn btn-primary btn-pos flex-grow-1 fs-5" x-on:click="complete()" :disabled="busy || isEmpty">
                            <span x-show="busy" class="spinner-border spinner-border-sm me-1"></span>
                            <span x-text="isRefund ? 'Complete refund' : (returns.length && lines.length ? 'Complete exchange' : 'Complete sale')"></span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Modals (Alpine) --}}
            <div wire:ignore>
                {{-- Sale finished --}}
                <template x-if="result">
                    <div class="modal d-block pos-modal" tabindex="-1" role="dialog" aria-modal="true" aria-label="Sale complete">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content shadow-lg">
                                <div class="modal-body p-5 text-center">
                                    <span class="avatar avatar-xl rounded-circle bg-success-subtle text-success mb-3 mx-auto"><i class="ri-check-line fs-1"></i></span>
                                    <h5 class="fw-semibold mb-1">
                                        <span x-show="result.sale" x-text="'Saved ' + result.sale?.number"></span>
                                        <span x-show="result.sale && result.return"> and </span>
                                        <span x-show="result.return" x-text="(result.sale ? '' : 'Saved ') + result.return?.number"></span>
                                    </h5>
                                    <template x-if="BookDepot.PosMath.units(result.change, 2) > 0n">
                                        <div class="my-3"><div class="text-muted fs-13">Change to give</div><div class="display-6 fw-bold text-success" x-text="money(BookDepot.PosMath.units(result.change, 2))"></div></div>
                                    </template>
                                    <template x-if="result.return && BookDepot.PosMath.units(result.return.refunded, 2) > 0n && ! result.sale">
                                        <div class="my-3"><div class="text-muted fs-13">Pay back</div><div class="display-6 fw-bold text-warning" x-text="money(BookDepot.PosMath.units(result.return.refunded, 2))"></div></div>
                                    </template>
                                    <template x-if="result.sale && BookDepot.PosMath.units(result.sale.credit, 2) > 0n">
                                        <p class="text-muted fs-13" x-text="money(BookDepot.PosMath.units(result.sale.credit, 2)) + ' went on ' + result.customer.name + '’s account.'"></p>
                                    </template>
                                    <div class="d-grid gap-2 mt-4">
                                        <template x-if="result.sale">
                                            <div class="hstack gap-2">
                                                <button type="button" class="btn btn-primary flex-grow-1" x-on:click="printResult()">
                                                    <i class="ri-printer-line me-1"></i><span x-text="config.print.after_sale === 'invoice' ? 'Print A4 invoice' : 'Print receipt'"></span> <kbd class="ms-1">F9</kbd>
                                                </button>
                                                <button type="button" class="btn btn-light" x-on:click="printResult(true)"
                                                        x-text="config.print.after_sale === 'invoice' ? 'Receipt' : 'A4'"></button>
                                                <a :href="result.sale.whatsapp_url" target="_blank" rel="noopener" class="btn btn-success" title="Share on WhatsApp"><i class="ri-whatsapp-line"></i></a>
                                            </div>
                                        </template>
                                        <template x-if="! result.sale && result.return">
                                            <button type="button" class="btn btn-primary" x-on:click="printResult()"><i class="ri-printer-line me-1"></i>Print return receipt <kbd class="ms-1">F9</kbd></button>
                                        </template>
                                        <button type="button" class="btn btn-outline-primary" x-on:click="newSale()">New sale <kbd class="ms-1">Enter</kbd></button>
                                        <div class="fs-12 text-muted">Scanning the next item starts a new sale.</div>
                                        <a :href="result.sale ? result.sale.show_url : result.return.show_url" class="btn btn-link btn-sm" wire:navigate>Open the document</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- Customer --}}
                <template x-if="modal === 'customer'">
                    <div class="modal d-block pos-modal" tabindex="-1" role="dialog" aria-modal="true" aria-label="Choose the customer" x-init="$nextTick(() => ($el.querySelector('input:not([type=checkbox])') ?? $el).focus())">
                        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                            <div class="modal-content shadow-lg">
                                <div class="modal-header">
                                    <h5 class="modal-title">Customer</h5>
                                    <button type="button" class="btn-close" x-on:click="modal = null" aria-label="Close"></button>
                                </div>
                                <template x-if="! newCustomer">
                                    <div class="modal-body">
                                        <div class="form-icon mb-3">
                                            <input type="search" class="form-control form-control-icon" x-ref="customerSearch" x-model="customerSearch"
                                                   x-on:input.debounce.300ms="searchCustomers()" placeholder="Name, phone or city" aria-label="Search customers"
                                                   x-on:keydown.enter.prevent="customerResults.length && setCustomer(customerResults[0])">
                                            <i class="ri-search-2-line text-muted"></i>
                                        </div>
                                        <div class="list-group">
                                            <button type="button" class="list-group-item list-group-item-action" x-on:click="setCustomer(config.walkIn)">
                                                <span class="fw-semibold">Walk-in Customer</span> <span class="text-muted fs-12">· cash sale, retail prices</span>
                                            </button>
                                            <template x-for="item in customerResults" :key="item.id">
                                                <button type="button" class="list-group-item list-group-item-action hstack gap-2" x-on:click="setCustomer(item)">
                                                    <i :class="item.is_school ? 'ri-community-line text-primary' : 'ri-user-3-line text-muted'"></i>
                                                    <div class="flex-grow-1 text-start">
                                                        <div class="fw-semibold" x-text="item.name"></div>
                                                        <div class="fs-12 text-muted" x-text="[item.phone, item.level_label + ' prices'].filter(Boolean).join(' · ')"></div>
                                                    </div>
                                                    <span class="fs-12" :class="Number(item.balance) > 0 ? 'text-danger' : 'text-muted'" x-show="Number(item.balance) !== 0"
                                                          x-text="Number(item.balance) > 0 ? 'owes ' + money(BookDepot.PosMath.units(item.balance, 2)) : 'advance'"></span>
                                                </button>
                                            </template>
                                        </div>
                                        <div class="text-muted fs-13 mt-3" x-show="! customerBusy && customerSearch && ! customerResults.length">No customer matches.</div>
                                        <template x-if="config.can.addCustomer">
                                            <button type="button" class="btn btn-link btn-sm px-0 mt-2" x-on:click="startNewCustomer()"><i class="ri-add-line me-1"></i>New customer or school</button>
                                        </template>
                                    </div>
                                </template>
                                <template x-if="newCustomer">
                                    <div class="modal-body vstack gap-3">
                                        <div>
                                            <label class="form-label" for="pos-new-name">Name<span class="text-danger ms-1">*</span></label>
                                            <input type="text" id="pos-new-name" class="form-control" x-ref="newCustomerName" x-model="newCustomer.name" maxlength="160">
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-7">
                                                <label class="form-label" for="pos-new-phone">Phone</label>
                                                <input type="tel" id="pos-new-phone" class="form-control" x-model="newCustomer.phone" maxlength="30" placeholder="0300-1234567">
                                            </div>
                                            <div class="col-5">
                                                <label class="form-label" for="pos-new-type">Kind</label>
                                                <select id="pos-new-type" class="form-select" x-model="newCustomer.type">
                                                    <option value="individual">Customer</option>
                                                    <option value="school">School</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="text-danger fs-13" x-show="newCustomer.error" x-text="newCustomer.error"></div>
                                        <div class="hstack gap-2 justify-content-end">
                                            <button type="button" class="btn btn-light" x-on:click="newCustomer = null">Back</button>
                                            <button type="button" class="btn btn-primary" x-on:click="saveNewCustomer()">Add and use</button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- Class sets --}}
                <template x-if="modal === 'sets'">
                    <div class="modal d-block pos-modal" tabindex="-1" role="dialog" aria-modal="true" aria-label="Add a class set" x-init="$nextTick(() => ($el.querySelector('input:not([type=checkbox])') ?? $el).focus())">
                        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
                            <div class="modal-content shadow-lg">
                                <div class="modal-header">
                                    <h5 class="modal-title">Add a class set</h5>
                                    <button type="button" class="btn-close" x-on:click="modal = null" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="text-center py-4" x-show="setsBusy"><span class="spinner-border spinner-border-sm"></span></div>
                                    <div class="list-group" x-show="! setsBusy">
                                        <template x-for="set in sets" :key="set.id">
                                            <button type="button" class="list-group-item list-group-item-action hstack gap-3" x-on:click="loadSet(set.id)">
                                                <div class="flex-grow-1 text-start">
                                                    <div class="fw-semibold" x-text="set.title"></div>
                                                    <div class="fs-12 text-muted" x-text="set.school + ' · ' + set.items + ' items' + (set.optional ? ' (' + set.optional + ' optional)' : '')"></div>
                                                </div>
                                                <span class="fw-semibold" x-text="money(BookDepot.PosMath.units(set.total, 2))"></span>
                                            </button>
                                        </template>
                                    </div>
                                    <p class="text-muted mb-0" x-show="! setsBusy && ! sets.length">No class sets for this session yet. Add them under Class sets.</p>
                                    <p class="text-muted fs-12 mt-3 mb-0">Optional items start unticked; tick the ones the student needs.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- Return / exchange --}}
                <template x-if="modal === 'return'">
                    <div class="modal d-block pos-modal" tabindex="-1" role="dialog" aria-modal="true" aria-label="Return or exchange" x-init="$nextTick(() => ($el.querySelector('input:not([type=checkbox])') ?? $el).focus())">
                        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
                            <div class="modal-content shadow-lg">
                                <div class="modal-header">
                                    <h5 class="modal-title">Return or exchange</h5>
                                    <button type="button" class="btn-close" x-on:click="modal = null" aria-label="Close"></button>
                                </div>
                                <div class="modal-body vstack gap-3">
                                    <div>
                                        <label class="form-label" for="pos-invoice">Invoice number</label>
                                        <div class="input-group">
                                            <input type="text" id="pos-invoice" class="form-control" x-ref="invoiceNumber" x-model="invoiceNumber" placeholder="Scan the receipt or type e.g. INV-00012"
                                                   x-on:keydown.enter.prevent="findInvoice()" autocomplete="off">
                                            <button type="button" class="btn btn-primary" x-on:click="findInvoice()">Find</button>
                                        </div>
                                        <div class="text-danger fs-13 mt-1" x-show="foundError" x-text="foundError"></div>
                                    </div>

                                    <template x-if="foundSale && foundSale.items.length">
                                        <div>
                                            <div class="hstack mb-2">
                                                <div class="flex-grow-1 fs-13">
                                                    <span class="fw-semibold" x-text="foundSale.number"></span> ·
                                                    <span x-text="foundSale.date"></span> ·
                                                    <span x-text="foundSale.customer.name"></span> ·
                                                    <span x-text="money(BookDepot.PosMath.units(foundSale.total, 2))"></span>
                                                </div>
                                                <button type="button" class="btn btn-link btn-sm p-0" x-on:click="pickAll()">All of it</button>
                                            </div>
                                            <table class="table table-sm align-middle mb-0">
                                                <thead class="table-light"><tr class="fs-12"><th>Item</th><th class="text-end">Paid each</th><th class="text-end">Can return</th><th style="width: 6rem">Coming back</th></tr></thead>
                                                <tbody>
                                                    <template x-for="item in foundSale.items" :key="item.sale_item_id">
                                                        <tr class="fs-13">
                                                            <td x-text="item.name"></td>
                                                            <td class="text-end" x-text="money(BookDepot.PosMath.units(item.unit_paid, 2), false)"></td>
                                                            <td class="text-end" x-text="item.returnable + ' ' + item.unit"></td>
                                                            <td><input type="text" inputmode="decimal" class="form-control form-control-sm text-center" x-model="returnPick[item.sale_item_id]" placeholder="0" :aria-label="'Returning ' + item.name"></td>
                                                        </tr>
                                                    </template>
                                                </tbody>
                                            </table>
                                            <div class="text-end mt-3"><button type="button" class="btn btn-primary" x-on:click="addInvoiceReturns()">Add to cart</button></div>
                                        </div>
                                    </template>

                                    <div class="border-top pt-3 fs-13 text-muted">
                                        No receipt? <button type="button" class="btn btn-link btn-sm p-0 align-baseline" x-on:click="startFreeReturn()">Scan the items instead</button>; they’re refunded at today’s price.
                                        For an exchange, add the new items to the cart as usual: the customer pays or gets back the difference.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- Held carts --}}
                <template x-if="modal === 'held'">
                    <div class="modal d-block pos-modal" tabindex="-1" role="dialog" aria-modal="true" aria-label="Held carts" x-init="$nextTick(() => ($el.querySelector('input:not([type=checkbox])') ?? $el).focus())">
                        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                            <div class="modal-content shadow-lg">
                                <div class="modal-header">
                                    <h5 class="modal-title">Held carts</h5>
                                    <button type="button" class="btn-close" x-on:click="modal = null" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="list-group">
                                        <template x-for="item in heldList" :key="item.id">
                                            <div class="list-group-item hstack gap-2">
                                                <button type="button" class="btn btn-link text-start text-body flex-grow-1 p-0" x-on:click="resume(item.id)">
                                                    <div class="fw-semibold" x-text="item.label"></div>
                                                    <div class="fs-12 text-muted" x-text="item.items + ' items · ' + money(BookDepot.PosMath.units(item.total, 2)) + ' · ' + item.when + (item.by ? ' by ' + item.by : '')"></div>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-light text-danger" x-on:click="discardHeld(item.id)" aria-label="Discard"><i class="ri-delete-bin-line"></i></button>
                                            </div>
                                        </template>
                                    </div>
                                    <p class="text-muted mb-0" x-show="! heldList.length">No carts on hold.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- Hold --}}
                <template x-if="modal === 'hold'">
                    <div class="modal d-block pos-modal" tabindex="-1" role="dialog" aria-modal="true" aria-label="Hold this cart" x-init="$nextTick(() => ($el.querySelector('input:not([type=checkbox])') ?? $el).focus())">
                        <div class="modal-dialog modal-dialog-centered modal-sm">
                            <div class="modal-content shadow-lg">
                                <div class="modal-header">
                                    <h5 class="modal-title">Hold this cart</h5>
                                    <button type="button" class="btn-close" x-on:click="modal = null" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <label class="form-label" for="pos-hold-label">Name it (optional)</label>
                                    <input type="text" id="pos-hold-label" class="form-control" x-ref="holdLabel" x-model="holdLabel" maxlength="80" placeholder="e.g. Lady in blue, Class 3 set"
                                           x-on:keydown.enter.prevent="confirmHold()">
                                    <div class="form-text">Any till can resume it from Held.</div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light" x-on:click="modal = null">Cancel</button>
                                    <button type="button" class="btn btn-primary" x-on:click="confirmHold()">Hold</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- PIN approval --}}
                <template x-if="modal === 'pin'">
                    <div class="modal d-block pos-modal" tabindex="-1" role="dialog" aria-modal="true" aria-label="Approval needed" x-init="$nextTick(() => ($el.querySelector('input:not([type=checkbox])') ?? $el).focus())">
                        <div class="modal-dialog modal-dialog-centered modal-sm">
                            <div class="modal-content shadow-lg">
                                <div class="modal-header">
                                    <h5 class="modal-title"><i class="ri-shield-keyhole-line me-1"></i>Approval needed</h5>
                                    <button type="button" class="btn-close" x-on:click="modal = null" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <p class="fs-13 mb-2">Your role doesn’t allow:</p>
                                    <ul class="fs-13 ps-3 mb-3">
                                        <template x-for="reason in approval.reasons"><li x-text="reason"></li></template>
                                    </ul>
                                    <label class="form-label" for="pos-pin">Approver’s PIN</label>
                                    <input type="password" id="pos-pin" class="form-control form-control-lg text-center" x-ref="pin" x-model="pin" inputmode="numeric" maxlength="8" autocomplete="off"
                                           x-on:keydown.enter.prevent="submitPin()">
                                    <div class="text-danger fs-13 mt-1" x-show="pinError" x-text="pinError"></div>
                                    <div class="form-text">Someone whose role allows it types their PIN (set on their My account page).</div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light" x-on:click="modal = null">Cancel</button>
                                    <button type="button" class="btn btn-primary" x-on:click="submitPin()">Approve</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    @endif
</div>
