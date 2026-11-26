<?php

namespace App\Livewire\Shop\Catalog;

use App\Services\Catalog\CatalogImport;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Import items from Excel or CSV (permission: products.import). Uploading
 * checks the file straight away; nothing is saved until "Import" is pressed.
 * The file is read again at that point, so the page never holds the rows.
 */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Import items')]
class Import extends Component
{
    use WithFileUploads;

    /** @var TemporaryUploadedFile|null */
    public $file = null;

    public ?array $summary = null;

    public ?array $result = null;

    public function updatedFile(): void
    {
        $this->summary = null;
        $this->result = null;
        $this->check(app(CatalogImport::class));
    }

    public function check(CatalogImport $import): void
    {
        $this->resetErrorBag();
        [$read, $plan] = $this->analyse($import);

        if ($plan === null) {
            return;
        }

        $this->summary = [
            'file' => $this->file->getClientOriginalName(),
            'rows' => count($read['rows']),
            'tooMany' => $read['tooMany'],
            'unknown' => $read['unknown'],
            'creates' => count($plan['creates']),
            'variants' => array_sum(array_column($plan['creates'], 'variants')),
            'updates' => count($plan['updates']),
            'problemRows' => count($plan['errors']),
            'problems' => array_slice(array_values($plan['errors']), 0, 100),
            'newCategories' => $plan['newCategories'],
            'preview' => array_slice(array_map(fn ($item) => [
                'line' => $item['lines'][0],
                'name' => $item['name'],
                'variants' => $item['variants'],
                'category' => implode(' › ', array_filter($item['category'])),
            ], $plan['creates']), 0, 50),
            'priceUpdates' => array_slice(array_map(fn ($update) => [
                'line' => $update['line'], 'name' => $update['name'], 'sku' => $update['sku'],
                'fields' => array_merge(
                    array_map(fn ($field) => str_replace('_', ' ', $field), array_keys(array_diff_key($update['changes'], ['pack' => true]))),
                    isset($update['changes']['pack']) ? ['pack prices'] : [],
                ),
            ], $plan['updates']), 0, 50),
        ];
    }

    public function runImport(CatalogImport $import): void
    {
        [, $plan] = $this->analyse($import);

        if ($plan === null) {
            return;
        }

        if ($plan['creates'] === [] && $plan['updates'] === []) {
            $this->addError('file', 'There’s nothing to import yet: fix the rows with problems and upload the file again.');

            return;
        }

        $result = $import->import($plan, $this->canSeeCost());

        $this->result = $result + ['skipped' => count($plan['errors'])];
        $this->reset('file', 'summary');
        $this->dispatch('toast', message: "Imported {$result['created']} item(s) and updated {$result['updated']} price(s).");
    }

    /** All problem rows as a CSV the user can open in Excel next to their file. */
    public function downloadProblems(CatalogImport $import): ?StreamedResponse
    {
        [, $plan] = $this->analyse($import);

        if ($plan === null) {
            return null;
        }

        return response()->streamDownload(function () use ($plan) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel reads Urdu text as UTF-8
            fputcsv($out, ['Row', 'Item', 'Problems']);
            foreach ($plan['errors'] as $error) {
                fputcsv($out, [$error['line'], $error['name'], implode(' ', $error['messages'])]);
            }
            fclose($out);
        }, 'import-problems.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function startOver(): void
    {
        $this->reset('file', 'summary', 'result');
        $this->resetErrorBag();
    }

    /** @return array{0: ?array, 1: ?array} */
    private function analyse(CatalogImport $import): array
    {
        $this->validate(
            ['file' => ['required', 'file', 'max:5120', 'extensions:xlsx,csv,txt']],
            ['file.extensions' => 'Upload an Excel file (.xlsx) or a CSV file.', 'file.required' => 'Choose a file first.'],
            ['file' => 'file'],
        );

        try {
            $read = $import->read($this->file->getRealPath(), $this->file->getClientOriginalExtension());
        } catch (Throwable $e) {
            report($e);
            $this->addError('file', 'This file couldn’t be read. Save it from Excel as .xlsx (or CSV UTF-8) and try again.');

            return [null, null];
        }

        if ($read['missing'] !== []) {
            $columns = implode(', ', array_map(fn ($key) => CatalogImport::COLUMNS[$key], $read['missing']));
            $this->addError('file', "The file needs these columns: {$columns}. Start from the template.");

            return [null, null];
        }

        if ($read['rows'] === []) {
            $this->addError('file', 'The file has no item rows below the column headings.');

            return [null, null];
        }

        return [$read, $import->analyse($read['rows'], $this->canSeeCost())];
    }

    private function canSeeCost(): bool
    {
        return (bool) Auth::guard('web')->user()?->can('products.view-cost');
    }

    public function render(): View
    {
        return view('livewire.shop.catalog.import', ['maxRows' => CatalogImport::MAX_ROWS]);
    }
}
