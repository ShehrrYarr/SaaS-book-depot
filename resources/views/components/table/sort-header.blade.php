{{-- Sortable column header for tables using App\Livewire\Concerns\WithTable. --}}
@props(['column', 'active', 'direction', 'align' => 'start'])

<th scope="col" @class(['text-end' => $align === 'end', 'text-center' => $align === 'center'])
    aria-sort="{{ $active === $column ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' }}">
    <button type="button" class="btn btn-link p-0 text-reset fw-semibold text-decoration-none text-nowrap" wire:click="sortBy('{{ $column }}')">
        {{ $slot }}
        @if ($active === $column)
            <i class="ri-arrow-{{ $direction === 'asc' ? 'up' : 'down' }}-s-line"></i>
        @else
            <i class="ri-expand-up-down-line text-muted opacity-50 fs-12"></i>
        @endif
    </button>
</th>
