<?php

namespace App\Livewire\Shop\Payments;

use App\Livewire\Concerns\ConfirmsVoid;
use App\Models\Payment;
use App\Support\DocumentLinks;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * One payment or refund. Voiding a customer's payment needs accounts.manage;
 * a supplier payment, suppliers.manage.
 */
#[Layout('layouts::app', ['area' => 'shop'])]
class Show extends Component
{
    use ConfirmsVoid;

    public Payment $payment;

    public function mount(): void
    {
        abort_unless(DocumentLinks::canSeePayment($this->payment), 403);
    }

    protected function voidable(): Payment
    {
        return $this->payment;
    }

    protected function voidPermission(): string
    {
        return $this->payment->isSupplierPayment() ? 'suppliers.manage' : 'accounts.manage';
    }

    public function render(): View
    {
        $this->payment->load(['party', 'account', 'user', 'voidedBy', 'document']);

        return view('livewire.shop.payments.show', [
            'kind' => $this->payment->isSupplierPayment() ? 'supplier' : 'customer',
            'documentUrl' => DocumentLinks::url($this->payment->document),
            'canVoid' => ! $this->payment->isVoided() && auth('web')->user()->can($this->voidPermission()),
        ])->title($this->payment->number);
    }
}
