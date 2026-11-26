<div>
    <x-page-header title="Livewire table" :breadcrumbs="['Playground' => route('dev.playground'), 'Livewire table' => null]" />

    @include('livewire.dev.playground.partials.spa-stats')

    <div class="card">
        <div class="card-header hstack flex-wrap gap-3">
            <h5 class="card-title mb-0 flex-grow-1">
                Sample catalogue <span class="badge bg-light text-muted ms-1">{{ $rows->total() }}</span>
            </h5>
            <div class="form-icon">
                <input type="search" class="form-control form-control-icon" placeholder="Search title, class, publisher" aria-label="Search the catalogue" wire:model.live.debounce.300ms="search">
                <i class="ri-search-2-line text-muted"></i>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            @foreach ($columns as $column => $label)
                                <th scope="col" @class(['text-end' => in_array($column, ['price', 'stock'])])>
                                    <button type="button" class="btn btn-link p-0 text-reset fw-semibold text-decoration-none" wire:click="sortBy('{{ $column }}')">
                                        {{ $label }}
                                        @if ($sort === $column)
                                            <i class="ri-arrow-{{ $direction === 'asc' ? 'up' : 'down' }}-s-line"></i>
                                        @endif
                                    </button>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody wire:loading.class="opacity-50">
                        @forelse ($rows as $row)
                            <tr wire:key="row-{{ $row['sku'] }}">
                                <td class="text-muted">{{ $row['sku'] }}</td>
                                <td class="fw-medium">{{ $row['title'] }}</td>
                                <td>{{ $row['class'] }}</td>
                                <td>{{ $row['publisher'] }}</td>
                                <td class="text-end">Rs {{ number_format($row['price']) }}</td>
                                <td class="text-end">
                                    @if ($row['stock'] <= 5)
                                        <span class="badge bg-danger-subtle text-danger">{{ $row['stock'] }} · low</span>
                                    @else
                                        {{ $row['stock'] }}
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($columns) }}" class="text-center text-muted py-6">No items match “{{ $search }}”.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($rows->hasPages())
            <div class="card-footer">
                {{ $rows->links() }}
            </div>
        @endif
    </div>
</div>
