{{--
    The till, full screen (layout without the app's header and sidebar).
    Left: search / scan, category chips (with Class sets) and the picture
    grid. Right: the sale, with the payment panel over it. Everything inside
    is drawn by the posTerminal Alpine component (pos.js), so it sits under
    wire:ignore.
--}}
<div>
    <style>
        .pos-shell { display: flex; flex-direction: column; height: 100vh; height: 100dvh; background: var(--bs-tertiary-bg); }
        .pos-top { display: flex; align-items: center; gap: .75rem; padding: .55rem 1rem; background: var(--bs-body-bg); border-bottom: 1px solid var(--bs-border-color); flex-shrink: 0; }
        .pos-brand { display: flex; align-items: center; gap: .65rem; min-width: 0; }
        .pos-logo { display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; width: 2.6rem; height: 2.6rem; border-radius: .7rem; background: var(--bs-primary); color: #fff; font-weight: 700; font-size: 1.1rem; }
        img.pos-logo { object-fit: contain; background: #fff; border: 1px solid var(--bs-border-color); }
        .pos-shop { font-weight: 700; font-size: 1.1rem; line-height: 1.2; }
        .pos-sub { font-size: .8rem; color: var(--bs-secondary-color); }
        .pos-top-actions { display: flex; align-items: center; gap: .4rem; margin-left: auto; }
        .pos-keys { align-items: center; gap: .3rem; font-size: .8rem; color: var(--bs-secondary-color); margin-right: .5rem; }
        .pos-keys kbd { font-size: .68rem; padding: .1rem .3rem; }
        .pos-notices:empty { display: none; }
        .pos-notices .alert { margin: .75rem 1rem 0; }

        .pos-body { flex: 1; min-height: 0; display: grid; grid-template-columns: minmax(0, 1fr) 27rem; }
        .pos-catalog { display: flex; flex-direction: column; min-height: 0; min-width: 0; padding: 1rem 0 0 1rem; }
        .pos-searchbar { display: flex; gap: .6rem; align-items: center; padding-right: 1rem; }
        .pos-search { position: relative; flex: 1; }
        .pos-search input { height: 3.25rem; padding-left: 3rem; border-radius: .85rem; font-size: 1.05rem; border: 1.5px solid rgba(var(--bs-primary-rgb), .45); background: var(--bs-body-bg); }
        .pos-search input:focus { border-color: var(--bs-primary); box-shadow: 0 0 0 .2rem rgba(var(--bs-primary-rgb), .15); }
        .pos-search > i { position: absolute; left: 1.05rem; top: 50%; transform: translateY(-50%); font-size: 1.35rem; color: var(--bs-secondary-color); pointer-events: none; }
        .pos-chips { display: flex; gap: .5rem; overflow-x: auto; padding: .85rem 1rem .2rem 0; scrollbar-width: thin; }
        .pos-chip { flex-shrink: 0; display: inline-flex; align-items: center; gap: .35rem; padding: .45rem 1.1rem; border: 1px solid var(--bs-border-color); border-radius: 999px; background: var(--bs-body-bg); color: var(--bs-body-color); font-size: .95rem; font-weight: 500; white-space: nowrap; }
        .pos-chip:hover { border-color: var(--bs-primary); }
        .pos-chip.active { background: var(--bs-primary); border-color: var(--bs-primary); color: #fff; }
        .pos-chip-sets { background: var(--bs-success-bg-subtle); border-color: var(--bs-success-border-subtle); color: var(--bs-success-text-emphasis); }
        .pos-chip-sets:hover { border-color: var(--bs-success); }
        .pos-chip-sets.active { background: var(--bs-success); border-color: var(--bs-success); color: #fff; }
        .pos-subchips .pos-chip { padding: .28rem .85rem; font-size: .85rem; }
        .pos-grid-wrap { flex: 1; min-height: 0; overflow-y: auto; padding: .75rem 1rem 1.25rem 0; }
        .pos-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(10.75rem, 1fr)); gap: .9rem; }
        .pos-card { display: flex; flex-direction: column; padding: 0; overflow: hidden; text-align: left; color: inherit; background: var(--bs-body-bg); border: 1px solid var(--bs-border-color); border-radius: .9rem; transition: border-color .15s, box-shadow .15s, transform .1s; }
        .pos-card:hover { border-color: rgba(var(--bs-primary-rgb), .45); box-shadow: 0 6px 18px rgba(15, 23, 42, .08); }
        .pos-card:active { transform: scale(.98); }
        .pos-card:focus-visible, .pos-variant:focus-visible, .pos-chip:focus-visible { outline: 3px solid rgba(var(--bs-primary-rgb), .45); outline-offset: 2px; }
        .pos-card-pic { position: relative; display: block; aspect-ratio: 4 / 3; background: #f1f3f6; }
        .pos-card-pic > img { display: block; width: 100%; height: 100%; object-fit: contain; }
        .pos-card-pic > .bd-standin { border-radius: 0; }
        .pos-card.is-out .pos-card-pic > img, .pos-card.is-out .pos-card-pic > .bd-standin { opacity: .45; }
        .pos-badge { position: absolute; top: .5rem; z-index: 1; padding: .2rem .5rem; border-radius: .4rem; font-size: .72rem; font-weight: 600; line-height: 1.25; }
        .pos-stock { right: .5rem; background: var(--bs-success-bg-subtle); color: var(--bs-success-text-emphasis); }
        .pos-stock.is-low { background: var(--bs-warning-bg-subtle); color: var(--bs-warning-text-emphasis); }
        .pos-stock.is-out { background: var(--bs-danger-bg-subtle); color: var(--bs-danger-text-emphasis); }
        .pos-tag { left: .5rem; background: var(--bs-success); color: #fff; }
        .pos-card-body { display: flex; flex-direction: column; gap: .15rem; padding: .7rem .8rem .8rem; }
        .pos-card-name { display: -webkit-box; overflow: hidden; font-weight: 600; font-size: .95rem; line-height: 1.25; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
        .pos-card-price { font-weight: 700; font-size: 1.05rem; color: var(--bs-primary); }
        .pos-card-sub { overflow: hidden; font-size: .8rem; color: var(--bs-secondary-color); white-space: nowrap; text-overflow: ellipsis; }
        .pos-card-set { border-color: var(--bs-success-border-subtle); }
        .pos-card-set .pos-card-price { color: var(--bs-success); }
        .pos-collage { display: grid; grid-template-columns: 1fr 1fr; grid-template-rows: 1fr 1fr; gap: 3px; padding: 3px; background: var(--bs-success-bg-subtle); }
        .pos-collage img, .pos-collage .bd-standin { width: 100%; height: 100%; min-height: 0; border-radius: .4rem; }
        .pos-collage img { object-fit: cover; background: #fff; }
        .pos-collage .bd-standin { font-size: .9rem; }
        .pos-grid-note { padding: 2.5rem 1rem; text-align: center; color: var(--bs-secondary-color); }

        .pos-sale { position: relative; display: flex; flex-direction: column; min-height: 0; background: var(--bs-body-bg); border-left: 1px solid var(--bs-border-color); }
        .pos-sale-head { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; padding: .9rem 1rem .7rem; }
        .pos-levels .btn { padding: .3rem .6rem; font-size: .8rem; }
        .pos-customer-wrap { position: relative; margin: 0 1rem .8rem; }
        .pos-customer { display: flex; align-items: center; gap: .75rem; width: 100%; padding: .65rem 2.4rem .65rem .8rem; text-align: left; color: inherit; background: var(--bs-body-bg); border: 1px solid var(--bs-border-color); border-radius: .8rem; }
        .pos-customer:hover:not(:disabled) { border-color: rgba(var(--bs-primary-rgb), .45); }
        .pos-customer-end { position: absolute; top: 50%; right: .6rem; transform: translateY(-50%); }
        .pos-lines { flex: 1; min-height: 0; overflow-y: auto; border-top: 1px solid var(--bs-border-color); }
        .pos-empty { display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; min-height: 12rem; padding: 2rem; text-align: center; color: var(--bs-secondary-color); }
        .pos-empty i { font-size: 3rem; opacity: .5; }
        .pos-line { display: flex; gap: .65rem; padding: .7rem 1rem; border-bottom: 1px solid var(--bs-border-color-translucent); }
        .pos-line.is-off { opacity: .5; }
        .pos-line .bd-pic { width: 2.75rem; height: 2.75rem; font-size: .8rem; }
        .pos-line-main { flex: 1; min-width: 0; }
        .pos-line-name { font-weight: 600; font-size: .9rem; line-height: 1.25; }
        .pos-line-meta { font-size: .75rem; color: var(--bs-secondary-color); }
        .pos-line-row { display: flex; flex-wrap: wrap; align-items: center; gap: .45rem; margin-top: .4rem; }
        .pos-qty { flex-wrap: nowrap; width: 6.4rem; }
        .pos-qty input { padding-left: .2rem; padding-right: .2rem; text-align: center; }
        .pos-qty .btn { padding-left: .45rem; padding-right: .45rem; }
        .pos-unit { width: auto; max-width: 8.5rem; }
        .pos-line-price { padding: 0; border: 0; background: none; font-size: .8rem; color: var(--bs-secondary-color); text-decoration: underline dotted; text-underline-offset: 3px; }
        .pos-line-price.is-changed { color: var(--bs-warning-text-emphasis); font-weight: 600; }
        .pos-line-amount { margin-left: auto; font-weight: 700; white-space: nowrap; }
        .pos-line-edit { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; margin-top: .5rem; }
        .pos-line-edit label { font-size: .72rem; color: var(--bs-secondary-color); margin-bottom: .15rem; }
        .pos-return-head { padding: .45rem 1rem; font-size: .8rem; font-weight: 600; background: var(--bs-warning-bg-subtle); color: var(--bs-warning-text-emphasis); }
        .pos-line-return { background: rgba(var(--bs-warning-rgb), .06); }
        .pos-flash { animation: pos-flash .6s ease-out; }
        @keyframes pos-flash { from { background: rgba(var(--bs-success-rgb), .18); } to { background: transparent; } }
        .pos-sale-foot { padding: .7rem 1rem 1rem; border-top: 1px solid var(--bs-border-color); }
        .pos-sum { display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: .12rem 0; font-size: .9rem; }
        .pos-sum .pos-disc { width: 7rem; }
        .pos-sum-total { margin-top: .4rem; padding-top: .5rem; border-top: 1px solid var(--bs-border-color); font-size: 1.15rem; font-weight: 700; }
        .pos-total { font-size: 1.7rem; line-height: 1.1; }
        .pos-actions { display: flex; gap: .5rem; margin-top: .75rem; }
        .pos-actions .btn { min-height: 3.25rem; border-radius: .8rem; }
        .pos-pay-btn { flex: 1; font-size: 1.15rem; font-weight: 700; }
        .pos-pay { position: absolute; inset: 0; z-index: 5; display: flex; flex-direction: column; background: var(--bs-body-bg); }
        .pos-pay-head { display: flex; align-items: center; gap: .5rem; padding: .8rem 1rem; border-bottom: 1px solid var(--bs-border-color); }
        .pos-pay-body { flex: 1; min-height: 0; overflow-y: auto; padding: 1rem; display: flex; flex-direction: column; gap: .75rem; }
        .pos-due { padding: .5rem 0 .25rem; text-align: center; }
        .pos-due-amount { font-size: 2.4rem; font-weight: 700; line-height: 1.1; }
        .pos-tender .btn { min-width: 5rem; }
        .pos-pay-foot { padding: .8rem 1rem 1rem; border-top: 1px solid var(--bs-border-color); }
        .pos-complete { min-height: 3.5rem; border-radius: .8rem; font-size: 1.15rem; font-weight: 700; }
        .pos-modal { background: rgba(15, 23, 42, .45); }
        .pos-variants { display: grid; grid-template-columns: repeat(auto-fill, minmax(8.5rem, 1fr)); gap: .75rem; }
        .pos-variant { display: flex; flex-direction: column; gap: .15rem; padding: 0 0 .6rem; overflow: hidden; text-align: left; color: inherit; background: var(--bs-body-bg); border: 1px solid var(--bs-border-color); border-radius: .8rem; }
        .pos-variant:hover { border-color: var(--bs-primary); }
        .pos-variant > .bd-pic { width: 100%; height: auto; aspect-ratio: 4 / 3; border-radius: 0; margin-bottom: .35rem; font-size: 1.2rem; }
        .pos-variant > span:not(.bd-pic) { padding: 0 .65rem; }
        .pos-variant.is-out > .bd-pic { opacity: .45; }
        .pos-open { flex: 1; overflow-y: auto; padding: 3rem 1rem; }
        .pos-mobilebar { display: none; }

        @media (max-width: 1399.98px) { .pos-body { grid-template-columns: minmax(0, 1fr) 24rem; } }
        @media (max-width: 1199.98px) {
            .pos-body { grid-template-columns: minmax(0, 1fr) 21.5rem; }
            .pos-grid { grid-template-columns: repeat(auto-fill, minmax(9.25rem, 1fr)); gap: .7rem; }
        }
        @media (max-width: 991.98px) {
            .pos-shell { height: auto; min-height: 100vh; }
            .pos-body { display: block; }
            .pos-grid-wrap { max-height: 65vh; }
            .pos-sale { min-height: 80vh; border-left: 0; border-top: 1px solid var(--bs-border-color); }
            .pos-mobilebar { position: sticky; bottom: 0; z-index: 6; display: flex; align-items: center; gap: .75rem; padding: .6rem 1rem; background: var(--bs-body-bg); border-top: 1px solid var(--bs-border-color); box-shadow: 0 -4px 14px rgba(15, 23, 42, .08); }
        }
        @media (prefers-reduced-motion: reduce) {
            .pos-flash { animation: none; }
            .pos-card, .pos-card:active { transition: none; transform: none; }
        }
    </style>

    @if (! $shift)
        <div class="pos-shell" wire:key="pos-closed">
            @include('livewire.shop.pos.top-bar')
            <div class="pos-notices">@include('layouts.partials.notices', ['area' => 'shop'])</div>

            {{-- No open shift yet --}}
            <div class="pos-open">
                <div class="row justify-content-center g-0">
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
            </div>
        </div>
    @else
        <div class="pos-shell" wire:key="pos-open" x-data="posTerminal(@js($config))" x-effect="recalc(); persist()"
             x-on:pos-add.window="add($event.detail.line)" x-on:keydown.window="hotkey($event)">
            @include('livewire.shop.pos.top-bar')
            <div class="pos-notices">@include('layouts.partials.notices', ['area' => 'shop'])</div>

            <div class="pos-body" wire:ignore>
                {{-- Items --}}
                <section class="pos-catalog" aria-label="Items">
                    <div class="pos-searchbar">
                        <div class="pos-search">
                            <i class="ri-barcode-line" aria-hidden="true"></i>
                            <input type="search" class="form-control" x-model="search" x-on:input.debounce.250ms="loadGrid()"
                                   x-on:keydown.enter.prevent="scan()" x-on:keydown.escape.prevent="clearSearch()"
                                   placeholder="Scan a barcode or search name, ISBN, SKU…" autocomplete="off" spellcheck="false" aria-label="Scan a barcode or search items (F2)">
                        </div>
                    </div>
                    <div class="alert alert-warning py-2 px-3 mt-3 mb-0 me-3 hstack gap-2" x-show="returnMode" x-cloak>
                        <i class="ri-arrow-go-back-line"></i>
                        <span class="flex-grow-1">Scanning items brought back <strong>without a receipt</strong>. They’re refunded at today’s price.</span>
                        <button type="button" class="btn btn-sm btn-warning" x-on:click="returnMode = false; focusSearch()">Done</button>
                    </div>

                    <div class="pos-chips" role="toolbar" aria-label="Show">
                        <button type="button" class="pos-chip" :class="{ active: tab === 'all' }" :aria-pressed="tab === 'all'" x-on:click="setTab('all')">All</button>
                        <button type="button" class="pos-chip pos-chip-sets" :class="{ active: tab === 'sets' }" :aria-pressed="tab === 'sets'" x-on:click="setTab('sets')">
                            <i class="ri-git-repository-line"></i>Class sets
                        </button>
                        <template x-for="category in config.categories" :key="category.id">
                            <button type="button" class="pos-chip" :class="{ active: isChipActive(category.id) }" :aria-pressed="isChipActive(category.id)"
                                    x-on:click="setTab(category.id)" x-text="category.name"></button>
                        </template>
                    </div>
                    <div class="pos-chips pos-subchips" x-show="subChips.length" x-cloak role="toolbar" aria-label="Narrow down">
                        <template x-for="child in subChips" :key="child.id">
                            <button type="button" class="pos-chip" :class="{ active: tab === child.id }" :aria-pressed="tab === child.id"
                                    x-on:click="setTab(child.id)" x-text="child.name"></button>
                        </template>
                    </div>

                    <div class="pos-grid-wrap" x-on:scroll.passive="onGridScroll($event)">
                        <div class="pos-grid">
                            {{-- Class sets: under their chip, and first under All when they're the customer's school's (or few) --}}
                            <template x-for="set in (tab === 'sets' ? sets : featuredSets)" :key="'set-' + set.id">
                                <button type="button" class="pos-card pos-card-set" x-on:click="loadSet(set.id)" :disabled="setsBusy"
                                        :aria-label="'Add the ' + set.title + ' set for ' + set.school + ', ' + set.items + ' items, ' + rs(set.total)">
                                    <span class="pos-card-pic pos-collage">
                                        <span class="pos-badge pos-tag"><i class="ri-git-repository-line me-1"></i>Class set</span>
                                        <span class="pos-badge pos-stock" x-text="set.items + ' items'"></span>
                                        <template x-for="(picture, i) in set.pictures" :key="i">
                                            <span style="display: contents">
                                                <template x-if="picture.image"><img :src="picture.image" alt="" loading="lazy"></template>
                                                <template x-if="! picture.image"><span class="bd-pic bd-standin" :class="'bd-tone-' + picture.tone" x-text="picture.initials"></span></template>
                                            </span>
                                        </template>
                                    </span>
                                    <span class="pos-card-body">
                                        <span class="pos-card-name" x-text="set.title"></span>
                                        <span class="pos-card-price" x-text="rs(set.total)"></span>
                                        <span class="pos-card-sub" x-text="set.school + (set.optional ? ' · ' + set.optional + ' optional' : '')"></span>
                                    </span>
                                </button>
                            </template>

                            <template x-for="item in (tab === 'sets' ? [] : items)" :key="item.id">
                                <button type="button" class="pos-card" :class="{ 'is-out': item.stock !== null && Number(item.stock) <= 0 }" x-on:click="tapItem(item)">
                                    <span class="pos-card-pic">
                                        <span class="pos-badge pos-stock" :class="stockClass(item)" x-show="item.stock !== null" x-text="stockLabel(item)"></span>
                                        <template x-if="item.image"><img :src="item.image" alt="" loading="lazy"></template>
                                        <template x-if="! item.image">
                                            <span class="bd-pic bd-pic-lg bd-standin" :class="'bd-tone-' + item.tone">
                                                <span class="bd-standin-cover"><span class="bd-standin-title" x-text="item.name"></span></span>
                                            </span>
                                        </template>
                                    </span>
                                    <span class="pos-card-body">
                                        <span class="pos-card-name" x-text="item.name"></span>
                                        <span class="pos-card-price" x-text="cardPrice(item)"></span>
                                        <span class="pos-card-sub" x-text="item.variants > 1 ? item.variants + ' ' + (item.options ? item.options.toLowerCase() + 's' : 'variants') : (item.sub || ' ')"></span>
                                    </span>
                                </button>
                            </template>
                        </div>

                        <div class="pos-grid-note" x-show="tab === 'sets' && ! setsBusy && ! sets.length" x-cloak>
                            No class sets for this session yet. Add them under Class sets in the menu.
                        </div>
                        <div class="pos-grid-note" x-show="tab !== 'sets' && ! gridBusy && gridLoaded !== null && ! items.length" x-cloak>
                            <span x-show="search.trim()">Nothing matches “<span x-text="search.trim()"></span>”. </span>
                            <span x-show="! search.trim()">No items to sell here yet.</span>
                        </div>
                        <div class="pos-grid-note py-3" x-show="gridBusy || (tab === 'sets' && setsBusy)"><span class="spinner-border spinner-border-sm" role="status"></span></div>
                        <div class="text-center pt-3" x-show="more && ! gridBusy && tab !== 'sets'" x-cloak>
                            <button type="button" class="btn btn-light" x-on:click="loadMore()">Show more</button>
                        </div>
                    </div>
                </section>

                {{-- The sale --}}
                <aside class="pos-sale" aria-label="Current sale">
                    <div class="pos-sale-head">
                        <h2 class="h6 fw-bold mb-0">Current sale</h2>
                        <span class="badge bg-primary-subtle text-primary" x-text="calc.items + (calc.items === 1 ? ' item' : ' items')"></span>
                        <div class="btn-group pos-levels ms-auto" role="group" aria-label="Price list for this sale">
                            <template x-for="level in config.levels" :key="level.value">
                                <button type="button" class="btn" :class="priceLevel === level.value ? 'btn-primary' : 'btn-light'" :aria-pressed="priceLevel === level.value"
                                        x-on:click="setLevel(level.value)" x-text="level.label" :title="level.label + ' prices'"></button>
                            </template>
                        </div>
                    </div>

                    <div class="pos-customer-wrap">
                        <button type="button" class="pos-customer" x-on:click="openCustomer()" :disabled="!! returnSale">
                            <span class="avatar avatar-sm rounded-circle flex-shrink-0 d-inline-flex align-items-center justify-content-center" :class="customer.is_walk_in ? 'bg-light text-muted' : 'bg-primary-subtle text-primary'">
                                <i :class="customer.is_school ? 'ri-community-line' : 'ri-user-3-line'"></i>
                            </span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold text-truncate" x-text="customer.name"></div>
                                <div class="fs-12 text-muted text-truncate" x-show="customer.is_walk_in">Tap to choose a customer or school (F4)</div>
                                <div class="fs-12 text-truncate" x-show="! customer.is_walk_in">
                                    <span class="text-muted" x-text="customer.kind + ' · ' + customer.level_label + ' prices · '"></span><span :class="Number(customer.balance) > 0 ? 'text-danger' : 'text-success'"
                                          x-text="Number(customer.balance) > 0 ? 'owes ' + rs(customer.balance) : (Number(customer.balance) < 0 ? 'advance ' + rs(customer.balance.replace('-', '')) : 'nothing owed')"></span>
                                </div>
                            </div>
                        </button>
                        <span class="pos-customer-end">
                            <button type="button" class="btn btn-sm btn-link text-muted p-0" x-show="! customer.is_walk_in && ! returnSale" x-on:click="setCustomer(config.walkIn)"
                                    aria-label="Back to Walk-in" title="Back to Walk-in"><i class="ri-close-line fs-18"></i></button>
                            <i class="ri-arrow-down-s-line text-muted fs-18" x-show="customer.is_walk_in" aria-hidden="true"></i>
                        </span>
                    </div>

                    <div class="pos-lines">
                        <template x-if="isEmpty">
                            <div class="pos-empty">
                                <i class="ri-shopping-basket-2-line mb-2"></i>
                                <div class="fw-semibold">Cart is empty</div>
                                <div class="fs-13">Scan a barcode, tap an item or a class set.</div>
                            </div>
                        </template>

                        <template x-for="(line, index) in lines" :key="line.key">
                            <div class="pos-line" :data-line="line.key" :class="{ 'is-off': ! line.included }">
                                <template x-if="line.class_set_id">
                                    <input type="checkbox" class="form-check-input mt-3 flex-shrink-0" x-model="line.included" :aria-label="'Include ' + line.name" :title="line.optional ? 'Optional in the set' : 'In the set'">
                                </template>
                                <template x-if="line.image"><img :src="line.image" alt="" class="bd-pic border"></template>
                                <template x-if="! line.image"><span class="bd-pic bd-standin" :class="'bd-tone-' + line.tone" x-text="line.initials" aria-hidden="true"></span></template>
                                <div class="pos-line-main">
                                    <div class="d-flex align-items-start gap-2">
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="pos-line-name" x-text="line.name"></div>
                                            <div class="pos-line-meta" x-show="line.label || line.set_title" x-text="[line.label, line.set_title].filter(Boolean).join(' · ')"></div>
                                        </div>
                                        <button type="button" class="btn btn-link text-muted p-0 lh-1" x-on:click="remove(index)" :aria-label="'Remove ' + line.name"><i class="ri-close-line fs-18"></i></button>
                                    </div>
                                    <div class="pos-line-row">
                                        <div class="input-group input-group-sm pos-qty">
                                            <button type="button" class="btn btn-light" x-on:click="step(line, -1)" aria-label="One less"><i class="ri-subtract-line"></i></button>
                                            <input type="text" inputmode="decimal" class="form-control" x-model="line.quantity" data-qty aria-label="Quantity"
                                                   x-on:keydown.enter.prevent="focusSearch(true)" x-on:focus="$el.select()">
                                            <button type="button" class="btn btn-light" x-on:click="step(line, 1)" aria-label="One more"><i class="ri-add-line"></i></button>
                                        </div>
                                        <template x-if="line.units.length > 1">
                                            <select class="form-select form-select-sm pos-unit" x-model.number="line.unit_id" x-on:change="changeUnit(line)" aria-label="Unit">
                                                <template x-for="unit in line.units" :key="unit.id">
                                                    <option :value="unit.id" x-text="unit.label" :selected="unit.id === line.unit_id"></option>
                                                </template>
                                            </select>
                                        </template>
                                        <button type="button" class="pos-line-price" :class="{ 'is-changed': isPriceChanged(line) || line.discount }" x-on:click="line.edit = ! line.edit"
                                                :aria-expanded="!! line.edit" title="Change the price or give a discount"
                                                x-text="'@ ' + rs(line.price, false) + (line.discount ? ' − ' + line.discount : '')"></button>
                                        <span class="pos-line-amount" x-text="rowAmount(line)"></span>
                                    </div>
                                    <div class="pos-line-edit" x-show="line.edit" x-cloak>
                                        <div>
                                            <label class="d-block" :for="'price-' + line.key">Price each</label>
                                            <input type="text" inputmode="decimal" class="form-control form-control-sm" :id="'price-' + line.key" x-model="line.price"
                                                   :class="{ 'border-warning bg-warning-subtle': isPriceChanged(line) }"
                                                   x-on:input="line.custom = true" x-on:keydown.enter.prevent="line.edit = false; focusSearch(true)" x-on:focus="$el.select()">
                                            <button type="button" class="btn btn-link btn-sm p-0 fs-11" x-show="isPriceChanged(line)" x-on:click="resetPrice(line)"
                                                    x-text="'Back to ' + linePrice(line)"></button>
                                        </div>
                                        <div>
                                            <label class="d-block" :for="'disc-' + line.key">Discount</label>
                                            <input type="text" class="form-control form-control-sm" :id="'disc-' + line.key" x-model="line.discount" placeholder="0 or %"
                                                   x-on:keydown.enter.prevent="line.edit = false; focusSearch(true)">
                                        </div>
                                    </div>
                                    <div class="fs-12 text-danger mt-1" x-show="stockWarning(line)" x-text="stockWarning(line)"></div>
                                </div>
                            </div>
                        </template>

                        <template x-if="returns.length">
                            <div class="pos-return-head">
                                <i class="ri-arrow-go-back-line me-1"></i>Coming back
                                <span x-show="returnSale" x-text="'from ' + returnSale?.number"></span>
                                <span x-show="! returnSale">(no receipt)</span>
                                <div class="text-danger fw-normal" x-show="returnValue.error" x-text="returnValue.error"></div>
                            </div>
                        </template>
                        <template x-for="(line, index) in returns" :key="line.key">
                            <div class="pos-line pos-line-return">
                                <span class="bd-pic bg-warning-subtle text-warning" aria-hidden="true"><i class="ri-arrow-go-back-line fs-18"></i></span>
                                <div class="pos-line-main">
                                    <div class="d-flex align-items-start gap-2">
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="pos-line-name" x-text="line.name"></div>
                                            <div class="pos-line-meta" x-show="line.max" x-text="'Up to ' + line.max + ' can come back · paid ' + rs(line.unit_paid) + ' each'"></div>
                                        </div>
                                        <button type="button" class="btn btn-link text-muted p-0 lh-1" x-on:click="removeReturn(index)" aria-label="Remove"><i class="ri-close-line fs-18"></i></button>
                                    </div>
                                    <div class="pos-line-row">
                                        <input type="text" inputmode="decimal" class="form-control form-control-sm text-center" style="width: 4.5rem" x-model="line.quantity"
                                               x-on:input.debounce.300ms="refreshReturns()" aria-label="Quantity coming back">
                                        <span class="fs-12 text-muted" x-text="line.unit"></span>
                                        <template x-if="! line.sale_item_id">
                                            <input type="text" inputmode="decimal" class="form-control form-control-sm" style="width: 6rem" x-model="line.unit_price"
                                                   x-on:input.debounce.300ms="refreshReturns()" aria-label="Refund each">
                                        </template>
                                        <span class="pos-line-amount text-danger">
                                            <span x-show="returnValue.pending" class="spinner-border spinner-border-sm"></span>
                                            <span x-show="! returnValue.pending" x-text="returnValue.amounts[index] !== undefined ? '−' + rs(returnValue.amounts[index], false) : ''"></span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="pos-sale-foot">
                        <div class="pos-sum"><span class="text-muted">Subtotal</span><span x-text="money(calc.subtotal)"></span></div>
                        <div class="pos-sum">
                            <label for="pos-discount" class="text-muted mb-0">Discount</label>
                            <span class="d-flex align-items-center gap-2">
                                <span class="text-danger text-nowrap fs-13" x-show="calc.discount > 0n" x-text="'−' + money(calc.discount)"></span>
                                <input type="text" id="pos-discount" class="form-control form-control-sm text-end pos-disc" x-model="discountInput" placeholder="0 or 10%">
                            </span>
                        </div>
                        <div class="pos-sum" x-show="showTax || calc.tax > 0n">
                            <span class="input-group input-group-sm" style="max-width: 8.5rem">
                                <span class="input-group-text">GST</span>
                                <input type="text" class="form-control text-end" x-model="taxRate" placeholder="items" aria-label="GST % for this sale">
                                <span class="input-group-text">%</span>
                            </span>
                            <span x-text="(config.taxInclusive ? 'incl. ' : '') + money(calc.tax)"></span>
                        </div>
                        <div class="pos-sum" x-show="! showTax && calc.tax === 0n">
                            <button type="button" class="btn btn-link btn-sm p-0 fs-12" x-on:click="showTax = true">Add GST to this sale</button>
                        </div>
                        <template x-if="returns.length">
                            <div>
                                <div class="pos-sum"><span class="text-muted">Sale total</span><span x-text="money(calc.total)"></span></div>
                                <div class="pos-sum text-warning"><span>Coming back</span><span x-text="'−' + money(returnValue.total)"></span></div>
                            </div>
                        </template>
                        <div class="pos-sum pos-sum-total">
                            <span x-text="isRefund ? 'To pay back' : 'Total'"></span>
                            <span class="pos-total" :class="isRefund ? 'text-warning' : 'text-body'" x-text="money(isRefund ? -calc.net : calc.net)"></span>
                        </div>
                        <div class="text-danger fs-12 mt-1" x-show="calc.error" x-text="calc.error"></div>
                        <div class="alert alert-danger py-2 px-3 fs-13 mt-2 mb-0" x-show="error && ! paying" x-cloak x-text="error"></div>

                        <div class="pos-actions">
                            <button type="button" class="btn btn-light" x-on:click="openHold()" title="Hold this cart (F8)" aria-label="Hold this cart"><i class="ri-pause-line fs-18"></i></button>
                            <button type="button" class="btn btn-light text-danger" x-on:click="clearAll()" title="Clear the cart" aria-label="Clear the cart"><i class="ri-delete-bin-line fs-18"></i></button>
                            <button type="button" class="btn btn-primary pos-pay-btn" x-on:click="pay()" :disabled="calc.empty || !! calc.error">
                                <i class="ri-secure-payment-line me-1"></i><span x-text="payLabel"></span>
                            </button>
                        </div>
                    </div>

                    {{-- Payment, over the sale --}}
                    <div class="pos-pay" x-show="paying" x-cloak x-transition.opacity.duration.150ms role="region" aria-label="Payment">
                        <div class="pos-pay-head">
                            <button type="button" class="btn btn-light icon-btn" x-on:click="closePay()" aria-label="Back to the sale" title="Back to the sale (Esc)"><i class="ri-arrow-left-line fs-18"></i></button>
                            <h2 class="h6 fw-bold mb-0" x-text="isRefund ? 'Pay back' : 'Payment'"></h2>
                        </div>
                        <div class="pos-pay-body">
                            <div class="pos-due">
                                <div class="text-muted fs-13" x-text="isRefund ? 'To pay back' : 'To pay'"></div>
                                <div class="pos-due-amount" :class="isRefund ? 'text-warning' : 'text-primary'" x-text="money(isRefund ? -calc.net : calc.net)"></div>
                                <div class="fs-12 text-muted" x-text="customer.name + ' · ' + levelLabel + ' prices · ' + calc.items + (calc.items === 1 ? ' item' : ' items')"></div>
                            </div>

                            <div class="hstack flex-wrap gap-2">
                                <template x-for="option in payOptions" :key="option.key">
                                    <button type="button" class="btn btn-outline-primary" x-on:click="addPayment(option)"
                                            x-text="option.method === 'cash' ? (isRefund ? 'Cash back' : 'Cash') : option.label"></button>
                                </template>
                                <button type="button" class="btn btn-outline-secondary" x-show="! customer.is_walk_in" x-on:click="onAccount()"
                                        x-text="isRefund ? 'Credit to account' : 'On account'"></button>
                            </div>

                            <template x-for="(payment, index) in payments" :key="index">
                                <div class="hstack gap-2">
                                    <span class="fs-13 flex-grow-1 text-truncate" x-text="config.options.find((option) => option.key === payment.option)?.label"></span>
                                    <template x-if="methodOf(payment.option) !== 'cash'">
                                        <input type="text" class="form-control form-control-sm" style="width: 6rem" x-model="payment.reference" placeholder="Ref." aria-label="Reference">
                                    </template>
                                    <div class="input-group" style="width: 10rem">
                                        <span class="input-group-text">Rs.</span>
                                        <input type="text" inputmode="decimal" class="form-control text-end fw-semibold" x-model="payment.amount" data-payment-amount aria-label="Amount"
                                               x-on:keydown.enter.prevent="complete()" x-on:focus="$el.select()">
                                    </div>
                                    <button type="button" class="btn btn-sm btn-light text-danger" x-on:click="removePayment(index)" aria-label="Remove payment"><i class="ri-close-line"></i></button>
                                </div>
                            </template>
                            <div class="hstack gap-2" x-show="calc.credit > 0n">
                                <span class="fs-13 flex-grow-1" x-text="isRefund ? 'Credited to their account' : 'On their account'"></span>
                                <div class="input-group" style="width: 10rem">
                                    <span class="input-group-text">Rs.</span>
                                    <input type="text" inputmode="decimal" class="form-control text-end" x-model="credit" aria-label="On account">
                                </div>
                                <button type="button" class="btn btn-sm btn-light text-danger" x-on:click="credit = ''" aria-label="Remove"><i class="ri-close-line"></i></button>
                            </div>
                            <div class="text-warning fs-12" x-show="creditWarning()" x-text="creditWarning()"></div>

                            <div class="pos-tender hstack flex-wrap gap-2" x-show="! isRefund && tenderSuggestions.length > 0">
                                <span class="fs-12 text-muted w-100">Cash given</span>
                                <template x-for="amount in tenderSuggestions" :key="String(amount)">
                                    <button type="button" class="btn btn-light border" x-on:click="tender(amount)" x-text="money(amount, false)"></button>
                                </template>
                            </div>

                            <div class="fs-13 border-top pt-2">
                                <span class="text-danger fw-semibold" x-show="calc.remaining > 0n && (calc.payCount > 0 || calc.credit > 0n)"
                                      x-text="(isRefund ? 'Still to pay back ' : 'Still to pay ') + money(calc.remaining)"></span>
                                <span class="text-success fw-bold fs-4" x-show="calc.remaining === 0n && calc.change > 0n" x-text="'Change ' + money(calc.change)"></span>
                                <span class="text-success" x-show="calc.remaining === 0n && calc.change === 0n && calc.payCount > 0"><i class="ri-check-line"></i> Paid in full</span>
                                <span class="text-muted" x-show="calc.payCount === 0 && calc.credit === 0n"
                                      x-text="isRefund ? 'Nothing entered: Complete pays it all back in cash.' : 'Nothing entered: Complete takes it all in cash.'"></span>
                            </div>

                            <div>
                                <button type="button" class="btn btn-link btn-sm p-0 fs-12" x-show="! showNote" x-on:click="showNote = true">Add a note</button>
                                <textarea class="form-control form-control-sm" rows="2" maxlength="500" x-show="showNote" x-model="note" placeholder="Note on the receipt" aria-label="Note"></textarea>
                            </div>
                        </div>
                        <div class="pos-pay-foot">
                            <div class="alert alert-danger py-2 px-3 fs-13" x-show="error" x-cloak x-text="error"></div>
                            <button type="button" class="btn btn-primary w-100 pos-complete" x-on:click="complete()" :disabled="busy || isEmpty">
                                <span x-show="busy" class="spinner-border spinner-border-sm me-1"></span>
                                <span x-text="completeLabel"></span>
                                <kbd class="ms-2 d-none d-lg-inline fs-11 fw-normal">Ctrl+Enter</kbd>
                            </button>
                        </div>
                    </div>
                </aside>
            </div>

            {{-- Small screens: the total stays in view while picking items --}}
            <div class="pos-mobilebar" wire:ignore x-show="! isEmpty" x-cloak>
                <span class="flex-grow-1"><span x-text="calc.items + (calc.items === 1 ? ' item' : ' items')"></span> · <strong x-text="money(calc.net)"></strong></span>
                <button type="button" class="btn btn-primary" x-on:click="document.querySelector('.pos-sale').scrollIntoView({ behavior: 'smooth' })">View sale</button>
            </div>

            {{-- Modals (Alpine) --}}
            <div wire:ignore>
                {{-- Sizes, colours… --}}
                <template x-if="modal === 'variants' && chooser">
                    <div class="modal d-block pos-modal" tabindex="-1" role="dialog" aria-modal="true" :aria-label="'Choose ' + chooser.item.name">
                        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
                            <div class="modal-content shadow-lg">
                                <div class="modal-header">
                                    <div class="min-w-0">
                                        <h5 class="modal-title text-truncate" x-text="chooser.item.name"></h5>
                                        <div class="fs-13 text-muted" x-text="'Choose the ' + (chooser.item.options || 'variant').toLowerCase()"></div>
                                    </div>
                                    <button type="button" class="btn-close" x-on:click="modal = null; chooser = null" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="text-center py-4" x-show="chooser.busy"><span class="spinner-border spinner-border-sm" role="status"></span></div>
                                    <div class="pos-variants" x-show="! chooser.busy">
                                        <template x-for="variant in chooser.variants" :key="variant.variant_id">
                                            <button type="button" class="pos-variant" :class="{ 'is-out': variant.track_stock && Number(variant.on_hand) <= 0 }" x-on:click="chooseVariant(variant)">
                                                <template x-if="variant.image"><img :src="variant.image" alt="" class="bd-pic"></template>
                                                <template x-if="! variant.image"><span class="bd-pic bd-standin" :class="'bd-tone-' + variant.tone" x-text="variant.label || variant.initials"></span></template>
                                                <span class="fw-semibold" x-text="variant.label || variant.name"></span>
                                                <span class="fw-bold text-primary" x-text="linePrice(variant)"></span>
                                                <span class="fs-12" x-show="variant.track_stock" :class="Number(variant.on_hand) <= 0 ? 'text-danger' : 'text-muted'"
                                                      x-text="Number(variant.on_hand) <= 0 ? 'Out of stock' : qty(variant.on_hand) + ' ' + variant.base_short + ' in stock'"></span>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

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
                                        <div class="my-3"><div class="text-muted fs-13">Change to give</div><div class="display-6 fw-bold text-success" x-text="rs(result.change)"></div></div>
                                    </template>
                                    <template x-if="result.return && BookDepot.PosMath.units(result.return.refunded, 2) > 0n && ! result.sale">
                                        <div class="my-3"><div class="text-muted fs-13">Pay back</div><div class="display-6 fw-bold text-warning" x-text="rs(result.return.refunded)"></div></div>
                                    </template>
                                    <template x-if="result.sale && BookDepot.PosMath.units(result.sale.credit, 2) > 0n">
                                        <p class="text-muted fs-13" x-text="rs(result.sale.credit) + ' went on ' + result.customer.name + '’s account.'"></p>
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
                                                          x-text="Number(item.balance) > 0 ? 'owes ' + rs(item.balance) : 'advance'"></span>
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
                                                    <span x-text="rs(foundSale.total)"></span>
                                                </div>
                                                <button type="button" class="btn btn-link btn-sm p-0" x-on:click="pickAll()">All of it</button>
                                            </div>
                                            <table class="table table-sm align-middle mb-0">
                                                <thead class="table-light"><tr class="fs-12"><th>Item</th><th class="text-end">Paid each</th><th class="text-end">Can return</th><th style="width: 6rem">Coming back</th></tr></thead>
                                                <tbody>
                                                    <template x-for="item in foundSale.items" :key="item.sale_item_id">
                                                        <tr class="fs-13">
                                                            <td x-text="item.name"></td>
                                                            <td class="text-end" x-text="rs(item.unit_paid, false)"></td>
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
                                                    <div class="fs-12 text-muted" x-text="item.items + ' items · ' + rs(item.total) + ' · ' + item.when + (item.by ? ' by ' + item.by : '')"></div>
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
