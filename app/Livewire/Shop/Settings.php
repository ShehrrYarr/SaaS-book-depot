<?php

namespace App\Livewire\Shop;

use App\Services\Shops\ShopLogo;
use App\Support\Audit;
use App\Support\Demo;
use App\Support\Tenancy\CurrentShop;
use App\Support\Validation\ShopRules;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * The shop's business profile (permission: settings.manage). The shop code
 * is set by the Super Admin, since changing it changes the sign-in address.
 * Print and invoice settings have their own page (PrintSettings).
 */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Shop settings')]
class Settings extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $city = '';

    public string $address = '';

    public string $ntn = '';

    public string $strn = '';

    /** @var TemporaryUploadedFile|null */
    public $logo = null;

    // Inventory
    public bool $allowNegativeStock = false;

    public string $lowStockThreshold = '';

    // Sales and customers
    public bool $blockOverCreditLimit = false;

    public bool $taxInclusive = false;

    public function mount(): void
    {
        $shop = CurrentShop::getOrFail();
        foreach (['name', 'phone', 'email', 'city', 'address', 'ntn', 'strn'] as $field) {
            $this->{$field} = (string) $shop->{$field};
        }

        $this->allowNegativeStock = $shop->allowsNegativeStock();
        $this->lowStockThreshold = (string) $shop->lowStockThreshold();
        $this->blockOverCreditLimit = $shop->blocksOverCreditLimit();
        $this->taxInclusive = (bool) $shop->setting('sales.tax_inclusive', false);
    }

    public function save(): void
    {
        if (Demo::refuses($this)) {
            return;
        }

        $shop = CurrentShop::getOrFail();

        $this->validate(
            Arr::except(ShopRules::details($shop), 'slug') + ShopRules::logo() + [
                'allowNegativeStock' => ['boolean'],
                'lowStockThreshold' => ['required', 'integer', 'min:0', 'max:100000'],
                'blockOverCreditLimit' => ['boolean'],
                'taxInclusive' => ['boolean'],
            ],
            ShopRules::messages(),
            ShopRules::attributes() + ['lowStockThreshold' => 'default low-stock alert'],
        );

        $shop->fill(collect(['name', 'phone', 'email', 'city', 'address', 'ntn', 'strn'])
            ->mapWithKeys(fn (string $field) => [$field => trim($this->{$field}) === '' ? null : trim($this->{$field})])
            ->all());
        $shop->putSettings([
            'inventory.allow_negative_stock' => $this->allowNegativeStock,
            'inventory.low_stock_threshold' => (int) $this->lowStockThreshold,
            'sales.credit_limit_action' => $this->blockOverCreditLimit ? 'block' : 'warn',
            'sales.tax_inclusive' => $this->taxInclusive,
        ]);
        $changed = array_keys($shop->getDirty());
        $shop->save();

        if ($this->logo) {
            ShopLogo::replace($shop, $this->logo);
            $this->logo = null;
            $changed[] = 'logo';
        }

        if ($changed) {
            Audit::record('shop.updated', 'Updated the shop profile', $shop, ['fields' => $changed]);
        }

        $this->dispatch('toast', message: 'Shop settings saved.');
    }

    public function removeLogo(): void
    {
        if (Demo::refuses($this)) {
            return;
        }

        $shop = CurrentShop::getOrFail();
        ShopLogo::remove($shop);
        Audit::record('shop.updated', 'Removed the shop logo', $shop, ['fields' => ['logo']]);
        $this->dispatch('toast', message: 'Logo removed.');
    }

    public function render(): View
    {
        return view('livewire.shop.settings', ['shop' => CurrentShop::getOrFail()]);
    }
}
