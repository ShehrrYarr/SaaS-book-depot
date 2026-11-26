<?php

namespace App\Livewire\Admin\Shops;

use App\Enums\ShopStatus;
use App\Services\Shops\CreateShop;
use App\Services\Shops\ShopLogo;
use App\Support\Validation\ShopRules;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts::app', ['area' => 'admin'])]
#[Title('New shop')]
class Create extends Component
{
    use WithFileUploads;

    // Shop details
    public string $name = '';

    public string $slug = '';

    public bool $slugEdited = false;

    public string $phone = '';

    public string $email = '';

    public string $city = '';

    public string $address = '';

    public string $ntn = '';

    public string $strn = '';

    // Subscription
    public string $status = 'trial';

    public string $planName = 'Trial';

    public string $expiresAt = '';

    // First Shop Admin account
    public string $adminName = '';

    public string $adminEmail = '';

    public string $adminPassword = '';

    /** @var TemporaryUploadedFile|null */
    public $logo = null;

    /** Start the shop with the book-depot category tree. */
    public bool $starterCategories = true;

    public function mount(): void
    {
        $this->expiresAt = today()->addDays(14)->format('d/m/Y');
        $this->regeneratePassword();
    }

    public function updatedName(string $value): void
    {
        if (! $this->slugEdited) {
            $this->slug = Str::slug($value);
        }
    }

    public function updatedSlug(): void
    {
        $this->slugEdited = true;
        $this->slug = Str::slug($this->slug);
    }

    /** Sensible defaults when switching between a trial and a paid shop. */
    public function updatedStatus(string $value): void
    {
        if ($value === ShopStatus::Active->value) {
            $this->planName = $this->planName === 'Trial' ? 'Standard' : $this->planName;
            $this->expiresAt = today()->addYear()->format('d/m/Y');
        } elseif ($value === ShopStatus::Trial->value) {
            $this->planName = 'Trial';
            $this->expiresAt = today()->addDays(14)->format('d/m/Y');
        }
    }

    public function regeneratePassword(): void
    {
        $this->adminPassword = Str::password(12, symbols: false);
    }

    public function save(CreateShop $createShop): void
    {
        $this->validate(
            ShopRules::details() + ShopRules::subscription() + ShopRules::logo() + [
                'adminName' => ['required', 'string', 'max:120'],
                'adminEmail' => ['required', 'email', 'max:255'],
                'adminPassword' => ['required', 'string', Password::defaults()],
            ],
            ShopRules::messages(),
            ShopRules::attributes(),
        );

        $blankToNull = fn (string $value) => trim($value) === '' ? null : trim($value);

        $shop = $createShop->handle([
            'name' => trim($this->name),
            'slug' => $this->slug,
            'phone' => $blankToNull($this->phone),
            'email' => $blankToNull($this->email),
            'city' => $blankToNull($this->city),
            'address' => $blankToNull($this->address),
            'ntn' => $blankToNull($this->ntn),
            'strn' => $blankToNull($this->strn),
            'status' => $this->status,
            'plan_name' => $blankToNull($this->planName),
            'expires_at' => $this->expiresAt !== '' ? Carbon::createFromFormat('d/m/Y', $this->expiresAt)->toDateString() : null,
        ], [
            'name' => trim($this->adminName),
            'email' => Str::lower(trim($this->adminEmail)),
            'password' => $this->adminPassword,
        ], $this->starterCategories);

        if ($this->logo) {
            ShopLogo::replace($shop, $this->logo);
        }

        session()->flash('toast', ['message' => "{$shop->name} is ready."]);
        session()->flash('new_admin_credentials', [
            'email' => Str::lower(trim($this->adminEmail)),
            'password' => $this->adminPassword,
        ]);

        $this->redirectRoute('admin.shops.show', ['shop' => $shop], navigate: true);
    }

    public function render(): View
    {
        return view('livewire.admin.shops.create', [
            'statuses' => [ShopStatus::Trial, ShopStatus::Active],
            'plans' => config('bookdepot.plans'),
        ]);
    }
}
