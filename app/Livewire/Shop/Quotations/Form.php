<?php

namespace App\Livewire\Shop\Quotations;

use App\Livewire\Shop\Orders\Concerns\EditsDocument;
use App\Models\Customer;
use App\Models\Quotation;
use App\Services\Orders\SaveQuotation;
use App\Services\Sales\SaleRefused;
use App\Support\DateInput;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** New or edit quotation (permission: orders.manage). ?customer=ID picks the customer. */
#[Layout('layouts::app', ['area' => 'shop'])]
class Form extends Component
{
    use EditsDocument;

    #[Locked]
    public ?int $quotationId = null;

    public function mount(?Quotation $quotation = null): void
    {
        if ($quotation?->exists) {
            abort_unless($quotation->isOpen(), 403, 'Only open quotations can be edited.');
            $this->quotationId = $quotation->id;
            $this->customerId = (string) $quotation->customer_id;
            $this->date = DateInput::format($quotation->quote_date);
            $this->secondDate = $quotation->valid_until ? DateInput::format($quotation->valid_until) : '';
            $this->taxRate = $quotation->tax_rate !== null ? (string) $quotation->tax_rate : '';
            $this->note = (string) $quotation->note;
            $this->loadLines($quotation->items, keepIds: false);

            return;
        }

        $this->date = DateInput::today();
        $this->secondDate = DateInput::format(today()->addDays(15));
        $customerId = (int) request()->query('customer');
        if ($customerId && Customer::query()->listed()->whereKey($customerId)->exists()) {
            $this->customerId = (string) $customerId;
        }
    }

    public function save(SaveQuotation $saver): void
    {
        $this->authorize('orders.manage');
        $this->validate($this->lineRules() + [
            'date' => DateInput::rules(),
            'secondDate' => ['nullable', 'date_format:d/m/Y'],
        ], $this->lineMessages(), $this->lineAttributes() + ['secondDate' => 'valid until']);

        $customer = $this->customer() ?? throw ValidationException::withMessages(['customerId' => 'Choose the customer or school.']);

        try {
            $quotation = $saver->handle(
                $this->quotationId ? Quotation::query()->findOrFail($this->quotationId) : null,
                $customer, DateInput::parse($this->date), DateInput::parse($this->secondDate),
                $this->linesForSaving(), $this->taxRate, $this->note,
            );
        } catch (SaleRefused|InvalidArgumentException $e) {
            throw ValidationException::withMessages(['lines' => $e->getMessage()]);
        }

        session()->flash('toast', ['message' => "Saved {$quotation->number}."]);
        $this->redirectRoute('shop.quotations.show', ['quotation' => $quotation], navigate: true);
    }

    public function render(): View
    {
        $quotation = $this->quotationId ? Quotation::query()->find($this->quotationId) : null;

        return view('livewire.shop.orders.form', $this->viewData() + [
            'kind' => 'quotation',
            'heading' => $quotation ? "Edit {$quotation->number}" : 'New quotation',
            'listRoute' => route('shop.quotations.index'),
            'listLabel' => 'Quotations',
            'secondDateLabel' => 'Valid until',
            'cancelUrl' => $quotation ? route('shop.quotations.show', $quotation) : route('shop.quotations.index'),
        ])->title($quotation ? "Edit {$quotation->number}" : 'New quotation');
    }
}
