<?php

namespace App\Livewire\Dev\Playground;

use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Local-only playground page: Choices.js and Air Datepicker bound to
 * Livewire properties, validation, a SweetAlert confirmation and a modal.
 */
#[Layout('layouts::app', ['area' => 'dev'])]
#[Title('Forms & widgets')]
class Forms extends Component
{
    private const CATEGORIES = ['Textbooks', 'Notebooks & registers', 'Pens & pencils', 'School uniforms', 'Art & craft'];

    private const CLASSES = ['Nursery', 'KG', 'Class 1', 'Class 2', 'Class 3', 'Class 4', 'Class 5', 'Class 6', 'Class 7', 'Class 8', 'Class 9', 'Class 10'];

    public string $category = '';

    /** @var list<string> */
    public array $classes = [];

    public string $date = '';

    public ?string $status = null;

    public function save(): void
    {
        $this->validate([
            'category' => ['required', Rule::in(self::CATEGORIES)],
            'classes' => ['array'],
            'classes.*' => [Rule::in(self::CLASSES)],
            'date' => ['required', 'date_format:d/m/Y'],
        ], attributes: ['date' => 'delivery date']);

        $classes = $this->classes ? implode(', ', $this->classes) : 'no classes';
        $this->status = "Saved on the server: {$this->category} for {$classes}, delivery {$this->date}.";
    }

    public function confirmDelete(): void
    {
        $this->status = 'Confirmed: the server ran confirmDelete() after the SweetAlert prompt.';
    }

    public function render(): View
    {
        return view('livewire.dev.playground.forms', [
            'categoryOptions' => self::CATEGORIES,
            'classOptions' => self::CLASSES,
        ]);
    }
}
