<?php

namespace App\Livewire\Shop;

use App\Services\Catalog\BarcodeSvg;
use App\Support\Audit;
use App\Support\Demo;
use App\Support\DocumentNumbers;
use App\Support\Printing\PrintableDocument;
use App\Support\Printing\PrintSettings as Settings;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Print & invoice settings (permission: settings.manage): what receipts and
 * A4 invoices show, what the till prints after a sale, and the prefixes of
 * document numbers. The preview beside the form updates as you type.
 */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Print & invoice settings')]
class PrintSettings extends Component
{
    /** @var array<string, mixed> */
    public array $print = [];

    /** @var array<string, string> */
    public array $prefixes = [];

    public string $preview = 'receipt';

    public function mount(): void
    {
        $shop = CurrentShop::getOrFail();
        $this->print = Settings::for($shop);
        foreach (DocumentNumbers::LABELS as $kind => $label) {
            $this->prefixes[$kind] = DocumentNumbers::prefix($kind);
        }
    }

    public function save(): void
    {
        if (Demo::refuses($this)) {
            return;
        }

        $this->authorize('settings.manage');

        $this->validate([
            'print.receipt_width' => ['required', Rule::in(array_keys(Settings::WIDTHS))],
            'print.after_sale' => ['required', Rule::in(array_keys(Settings::AFTER_SALE))],
            'print.header_text' => ['nullable', 'string', 'max:300'],
            'print.receipt_footer' => ['nullable', 'string', 'max:500'],
            'print.invoice_footer' => ['nullable', 'string', 'max:1000'],
            'print.receipt_logo' => ['boolean'],
            'print.invoice_logo' => ['boolean'],
            'print.show_tax_numbers' => ['boolean'],
            'print.show_balance' => ['boolean'],
            'print.show_barcode' => ['boolean'],
            'print.auto_print' => ['boolean'],
            'prefixes.*' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9\-\/]+$/'],
        ], [
            'prefixes.*.regex' => 'Letters, numbers, - and / only.',
            'prefixes.*.required' => 'Enter a prefix.',
        ], ['print.header_text' => 'header text', 'print.receipt_footer' => 'receipt footer', 'print.invoice_footer' => 'invoice footer', 'prefixes.*' => 'prefix']);

        $prefixes = array_map(fn ($prefix) => strtoupper(trim($prefix)), $this->prefixes);
        if (count(array_unique($prefixes)) !== count($prefixes)) {
            $this->addError('prefixes', 'Each kind of document needs its own prefix, so numbers never clash.');

            return;
        }

        $shop = CurrentShop::getOrFail();
        $values = ['print' => array_intersect_key($this->print, Settings::DEFAULTS)];
        foreach ($prefixes as $kind => $prefix) {
            if (array_key_exists($kind, DocumentNumbers::LABELS)) {
                $values["numbering.{$kind}"] = $prefix;
            }
        }
        foreach (['header_text', 'receipt_footer', 'invoice_footer'] as $text) {
            $values['print'][$text] = trim((string) $values['print'][$text]);
        }
        $shop->putSettings($values);
        $shop->save();
        $this->prefixes = $prefixes;

        Audit::record('shop.print_settings', 'Updated the print and invoice settings', $shop);
        $this->dispatch('toast', message: 'Print settings saved.');
    }

    public function render(): View
    {
        $shop = CurrentShop::getOrFail();
        $settings = array_replace(Settings::DEFAULTS, $this->print);
        $doc = PrintableDocument::sample();
        $doc->number = strtoupper(trim($this->prefixes['sale'] ?? 'INV-')).'00123';

        return view('livewire.shop.print-settings', [
            'shop' => $shop,
            'settings' => $settings,
            'doc' => $doc,
            'barcode' => $settings['show_barcode'] ? BarcodeSvg::render($doc->number, 300, 50) : null,
        ]);
    }
}
