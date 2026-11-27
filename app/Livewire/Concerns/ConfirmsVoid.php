<?php

namespace App\Livewire\Concerns;

use App\Models\Expense;
use App\Models\Payment;
use App\Models\PurchaseBill;
use App\Models\PurchaseReturn;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\Transfer;
use App\Services\Inventory\InsufficientStock;
use App\Services\Money\VoidDocument;
use DomainException;

/**
 * "Void" with a reason for pages showing saved documents. Pair with the
 * livewire.shop.partials.void-modal view. On list pages pass the row's id to
 * confirmVoid(); on a document's own page call it without one.
 */
trait ConfirmsVoid
{
    public bool $showVoid = false;

    public ?int $voidingId = null;

    public string $voidReason = '';

    public bool $voidPayments = true;

    /** The document to void (on list pages, look it up by $voidingId). */
    abstract protected function voidable(): Payment|Transfer|Expense|PurchaseBill|PurchaseReturn|Sale|SaleReturn;

    abstract protected function voidPermission(): string;

    public function confirmVoid(?int $id = null): void
    {
        $this->authorize($this->voidPermission());
        $this->voidingId = $id;
        $this->voidReason = '';
        $this->voidPayments = true;
        $this->resetErrorBag();
        $this->showVoid = true;
    }

    public function closeVoid(): void
    {
        $this->showVoid = false;
        $this->voidingId = null;
    }

    public function void(VoidDocument $voider): void
    {
        $this->authorize($this->voidPermission());
        $this->validate(['voidReason' => ['required', 'string', 'max:255']], [], ['voidReason' => 'reason']);

        $document = $this->voidable();

        try {
            $voider->handle($document, $this->voidReason, $this->voidPayments);
        } catch (DomainException $e) {
            $this->addError('voidReason', $e->getMessage());

            return;
        } catch (InsufficientStock $e) {
            $this->addError('voidReason', 'Only '.qty($e->available)." of {$e->variant->displayName()} is left in stock: some has been sold or moved. Return what’s left to the supplier instead.");

            return;
        }

        $this->closeVoid();
        $this->dispatch('toast', message: "Voided {$document->number}.");
    }
}
