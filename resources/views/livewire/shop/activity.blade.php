<div>
    <x-page-header title="Activity log" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Activity log' => null]" />

    <div class="card">
        <div class="card-header hstack flex-wrap gap-3" x-data>
            <div class="form-icon flex-grow-1" style="max-width: 20rem">
                <input type="search" class="form-control form-control-icon" placeholder="Search what happened or who" aria-label="Search the activity log" wire:model.live.debounce.300ms="search">
                <i class="ri-search-2-line text-muted"></i>
            </div>
            <select class="form-select w-auto" wire:model.live="kind" aria-label="Filter by kind">
                <option value="">Everything</option>
                @foreach ($kinds as $key => $kindInfo)
                    <option value="{{ $key }}">{{ $kindInfo['label'] }}</option>
                @endforeach
            </select>
            <select class="form-select w-auto" wire:model.live="who" aria-label="Filter by who">
                <option value="">Anyone</option>
                @foreach ($staff as $member)
                    <option value="u{{ $member->id }}">{{ $member->name }}</option>
                @endforeach
                <option value="support">Super Admin (support)</option>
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
                                $details = \App\Support\ActivityKinds::details($entry);
                                $link = $entry->subject_id ? ($links[$entry->subject_type.':'.$entry->subject_id] ?? null) : null;
                            @endphp
                            <tr wire:key="entry-{{ $entry->id }}" class="fs-13" x-data="{ open: false }">
                                <td class="ps-4 text-nowrap align-top py-3">
                                    {{ $entry->created_at->format('j M Y') }}
                                    <div class="text-muted fs-12">{{ $entry->created_at->format('g:i a') }}</div>
                                </td>
                                <td class="align-top py-3">
                                    <span class="fw-semibold">{{ $entry->actor_name ?? 'System' }}</span>
                                    @if ($entry->actor_type === 'admin')
                                        <span class="badge bg-primary-subtle text-primary ms-1">Super Admin</span>
                                    @endif
                                </td>
                                <td class="align-top py-3">
                                    @if ($kindInfo)
                                        <span class="badge bg-{{ $kindInfo['color'] }}-subtle text-{{ $kindInfo['color'] }} me-1"><i class="{{ $kindInfo['icon'] }} me-1"></i>{{ $kindInfo['label'] }}</span>
                                    @endif
                                    @if ($link)
                                        <a href="{{ $link }}" wire:navigate class="text-body">{{ $entry->description }}</a>
                                    @else
                                        {{ $entry->description }}
                                    @endif
                                    <div x-show="open" x-cloak class="mt-2 text-muted fs-12 vstack gap-1">
                                        @foreach ($details as $line)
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
                            <tr><td colspan="4" class="text-center text-muted py-6">{{ $filtered ? 'Nothing matches these filters.' : 'Nothing recorded yet.' }}</td></tr>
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
        The log records voids, discounts and price changes, PIN approvals, returns, stock adjustments, payments, purchases, staff and role changes, sign-ins and Super Admin support sessions. Entries can’t be edited or deleted.
    </p>
</div>
