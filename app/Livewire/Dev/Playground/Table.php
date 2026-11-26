<?php

namespace App\Livewire\Dev\Playground;

use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Local-only playground page: the server-side table pattern the real modules
 * will use (search, sorting and pagination handled by Livewire, kept in the
 * URL, styled with Herozi's table classes). Uses sample rows, not the database.
 */
#[Layout('layouts::app', ['area' => 'dev'])]
#[Title('Livewire table')]
class Table extends Component
{
    use WithPagination;

    private const SORTABLE = ['sku', 'title', 'class', 'publisher', 'price', 'stock'];

    private const PER_PAGE = 10;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: 'title')]
    public string $sort = 'title';

    #[Url(except: 'asc')]
    public string $direction = 'asc';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $column): void
    {
        if (! in_array($column, self::SORTABLE, true)) {
            return;
        }

        $this->direction = $this->sort === $column && $this->direction === 'asc' ? 'desc' : 'asc';
        $this->sort = $column;
        $this->resetPage();
    }

    public function render(): View
    {
        $sort = in_array($this->sort, self::SORTABLE, true) ? $this->sort : 'title';
        $needle = mb_strtolower(trim($this->search));

        $rows = collect(self::sampleRows())
            ->when($needle !== '', fn ($rows) => $rows->filter(
                fn (array $row) => str_contains(mb_strtolower("{$row['title']} {$row['class']} {$row['publisher']} {$row['sku']}"), $needle)
            ))
            ->sortBy($sort, SORT_NATURAL | SORT_FLAG_CASE, $this->direction === 'desc')
            ->values();

        $page = $this->getPage();

        return view('livewire.dev.playground.table', [
            'rows' => new LengthAwarePaginator($rows->forPage($page, self::PER_PAGE)->values(), $rows->count(), self::PER_PAGE, $page),
            'columns' => ['sku' => 'SKU', 'title' => 'Title', 'class' => 'Class', 'publisher' => 'Publisher', 'price' => 'Price', 'stock' => 'Stock'],
        ]);
    }

    /**
     * Fictional catalogue rows (subjects × classes).
     *
     * @return list<array{sku: string, title: string, class: string, publisher: string, price: int, stock: int}>
     */
    private static function sampleRows(): array
    {
        $subjects = ['English', 'Urdu', 'Mathematics', 'General Science', 'Social Studies', 'Islamiat', 'Computer Studies'];
        $publishers = ['Iqra Publishers', 'Noor Books', 'Crescent Education', 'Sunrise Books', 'Al-Huda Press'];
        $rows = [];
        $i = 0;

        foreach (range(1, 7) as $class) {
            foreach ($subjects as $subject) {
                $i++;
                $rows[] = [
                    'sku' => sprintf('BK-%04d', $i),
                    'title' => "{$subject} Book {$class}",
                    'class' => "Class {$class}",
                    'publisher' => $publishers[$i % count($publishers)],
                    'price' => 250 + ($i * 37) % 900,
                    'stock' => ($i * 13) % 60,
                ];
            }
        }

        return $rows;
    }
}
