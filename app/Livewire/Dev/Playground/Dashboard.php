<?php

namespace App\Livewire\Dev\Playground;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Local-only playground page: ApexCharts that survive navigation and
 * re-render on theme change, a Livewire round trip and tooltips.
 */
#[Layout('layouts::app', ['area' => 'dev'])]
#[Title('Dashboard & charts')]
class Dashboard extends Component
{
    public int $counter = 0;

    /** @var list<int> */
    public array $sales = [];

    public function mount(): void
    {
        $this->sales = $this->randomSales();
    }

    public function increment(): void
    {
        $this->counter++;
    }

    public function shuffle(): void
    {
        $this->sales = $this->randomSales();

        $this->dispatch('playground-sales-updated', series: [['name' => 'Sales', 'data' => $this->sales]]);
    }

    public function render(): View
    {
        return view('livewire.dev.playground.dashboard');
    }

    /** @return list<int> */
    private function randomSales(): array
    {
        return array_map(fn () => random_int(20, 90) * 1000, range(1, 12));
    }
}
