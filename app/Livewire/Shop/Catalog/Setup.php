<?php

namespace App\Livewire\Shop\Catalog;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** The small lists the catalog uses: publishers/brands, units, classes and sessions (permission: products.manage). */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Catalog setup')]
class Setup extends Component
{
    public const TABS = [
        'brands' => ['label' => 'Publishers & brands', 'icon' => 'ri-building-4-line', 'component' => Setup\Brands::class],
        'units' => ['label' => 'Units & packs', 'icon' => 'ri-ruler-2-line', 'component' => Setup\Units::class],
        'classes' => ['label' => 'Classes', 'icon' => 'ri-graduation-cap-line', 'component' => Setup\Grades::class],
        'sessions' => ['label' => 'Academic sessions', 'icon' => 'ri-calendar-2-line', 'component' => Setup\Sessions::class],
    ];

    #[Url(except: 'brands')]
    public string $tab = 'brands';

    public function render(): View
    {
        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'brands';
        }

        return view('livewire.shop.catalog.setup', ['tabs' => self::TABS]);
    }
}
