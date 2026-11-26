<?php

namespace App\Livewire\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * Server-side table controls for Livewire list pages: search, sorting and
 * pagination, all kept in the URL so a refresh or a shared link shows the
 * same view. Pair with <x-table.sort-header>.
 */
trait WithTable
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $sort = '';

    #[Url(except: 'asc')]
    public string $direction = 'asc';

    /** @return array<string, string> sort key => database column */
    abstract protected function sortableColumns(): array;

    protected function defaultSort(): string
    {
        return array_key_first($this->sortableColumns());
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $column): void
    {
        if (! array_key_exists($column, $this->sortableColumns())) {
            return;
        }

        $this->direction = $this->activeSort() === $column && $this->direction === 'asc' ? 'desc' : 'asc';
        $this->sort = $column;
        $this->resetPage();
    }

    public function activeSort(): string
    {
        return array_key_exists($this->sort, $this->sortableColumns()) ? $this->sort : $this->defaultSort();
    }

    protected function applySorting(Builder $query): Builder
    {
        return $query->orderBy(
            $this->sortableColumns()[$this->activeSort()],
            $this->direction === 'desc' ? 'desc' : 'asc',
        );
    }

    /** Escape LIKE wildcards in the search term. */
    protected function searchTerm(): string
    {
        return '%'.addcslashes(trim($this->search), '%_\\').'%';
    }
}
