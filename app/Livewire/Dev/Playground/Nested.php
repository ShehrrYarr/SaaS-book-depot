<?php

namespace App\Livewire\Dev\Playground;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Local-only playground page: checks that links inside a collapsed sidebar
 * group get highlighted and their group opens after wire:navigate.
 */
#[Layout('layouts::app', ['area' => 'dev'])]
class Nested extends Component
{
    public string $page = 'one';

    public function mount(string $page): void
    {
        $this->page = $page;
    }

    public function render(): View
    {
        return view('livewire.dev.playground.nested')->title('Nested page '.$this->page);
    }
}
