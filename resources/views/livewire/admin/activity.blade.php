<div>
    <x-page-header title="Activity" :breadcrumbs="['Super Admin' => route('admin.dashboard'), 'Activity' => null]" />

    <div class="card">
        <div class="card-header hstack flex-wrap gap-3" x-data>
            <div class="form-icon flex-grow-1" style="max-width: 20rem">
                <input type="search" class="form-control form-control-icon" placeholder="Search what happened or who" aria-label="Search activity" wire:model.live.debounce.300ms="search">
                <i class="ri-search-2-line text-muted"></i>
            </div>
            <select class="form-select w-auto" wire:model.live="shop" aria-label="Filter by shop">
                <option value="">Every shop and the platform</option>
                <option value="platform">Platform only</option>
                @foreach ($shops as $shopOption)
                    <option value="{{ $shopOption->id }}">{{ $shopOption->name }}</option>
                @endforeach
            </select>
            <select class="form-select w-auto" wire:model.live="kind" aria-label="Filter by kind">
                <option value="">Everything</option>
                @foreach ($kinds as $key => $kindInfo)
                    <option value="{{ $key }}">{{ $kindInfo['label'] }}</option>
                @endforeach
            </select>
            <div wire:ignore x-data="datePicker({ maxDate: new Date() })" style="width: 9.5rem">
                <input type="text" class="form-control" placeholder="From dd/mm/yyyy" aria-label="From date" autocomplete="off" data-date-filter wire:model.live="from">
            </div>
            <div wire:ignore x-data="datePicker({ maxDate: new Date() })" style="width: 9.5rem">
                <input type="text" class="form-control" placeholder="To dd/mm/yyyy" aria-label="To date" autocomplete="off" data-date-filter wire:model.live="to">
            </div>
            @if ($filtered)
                <button type="button" class="btn btn-link btn-sm text-decoration-none" wire:click="clearFilters"
                        x-on:click="$el.closest('.card-header').querySelectorAll('[data-date-filter]').forEach(input => input.value = '')">Clear filters</button>
            @endif
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="fs-13">
                            <th scope="col" class="ps-4" style="width: 11rem">When</th>
                            <th scope="col" style="width: 12rem">Shop</th>
                            <th scope="col" style="width: 14rem">Who</th>
                            <th scope="col">What happened</th>
                            <th scope="col" class="pe-4 text-end" style="width: 3rem"><span class="visually-hidden">Details</span></th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @forelse ($entries as $entry)
                            @php
                                $kindKey = \App\Support\ActivityKinds::of($entry->event);
                                $kindInfo = $kindKey ? $kinds[$kindKey] : null;
                            @endphp
                            <tr wire:key="entry-{{ $entry->id }}" class="fs-13" x-data="{ open: false }">
                                <td class="ps-4 text-nowrap align-top py-3">
                                    {{ $entry->created_at->format('j M Y') }}
                                    <div class="text-muted fs-12">{{ $entry->created_at->format('g:i a') }}</div>
                                </td>
                                <td class="align-top py-3">
                                    @if ($entry->shop)
                                        <a href="{{ route('admin.shops.show', $entry->shop) }}" wire:navigate>{{ $entry->shop->name }}</a>
                                    @else
                                        <span class="text-muted">Platform</span>
                                    @endif
                                </td>
                                <td class="align-top py-3 fw-semibold">{{ $entry->actor_name ?? 'System' }}</td>
                                <td class="align-top py-3">
                                    @if ($kindInfo)
                                        <span class="badge bg-{{ $kindInfo['color'] }}-subtle text-{{ $kindInfo['color'] }} me-1"><i class="{{ $kindInfo['icon'] }} me-1"></i>{{ $kindInfo['label'] }}</span>
                                    @endif
                                    {{ $entry->description }}
                                    <div x-show="open" x-cloak class="mt-2 text-muted fs-12 vstack gap-1">
                                        @foreach (\App\Support\ActivityKinds::details($entry) as $line)
                                            <div>{{ $line }}</div>
                                        @endforeach
                                        @if ($entry->ip_address)
                                            <div>From {{ $entry->ip_address }}@if ($entry->user_agent) · {{ \Illuminate\Support\Str::limit($entry->user_agent, 90) }}@endif</div>
                                        @endif
                                    </div>
                                </td>
                                <td class="pe-4 text-end align-top py-2">
                                    <button type="button" class="btn btn-sm btn-light" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-label="Show details">
                                        <i x-bind:class="open ? 'ri-arrow-up-s-line' : 'ri-arrow-down-s-line'"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-6">{{ $filtered ? 'Nothing matches these filters.' : 'Nothing recorded yet.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($entries->hasPages())
            <div class="card-footer">{{ $entries->links() }}</div>
        @endif
    </div>

    <p class="text-muted fs-12 mt-3 mb-0">
        Super Admin sign-ins, shop changes and everything done in support sessions. Each shop’s own staff activity is on that shop’s Activity log, which its Shop Admin sees.
    </p>
</div>
