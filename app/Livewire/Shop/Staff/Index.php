<?php

namespace App\Livewire\Shop\Staff;

use App\Livewire\Concerns\WithTable;
use App\Models\Role;
use App\Models\User;
use App\Support\Audit;
use App\Support\Demo;
use App\Support\Permissions\DefaultRoles;
use App\Support\Permissions\Delegation;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Staff accounts of the current shop (permission: users.manage). Anyone who
 * isn't a Shop Admin can only manage staff, and give roles, within their own
 * access (see Delegation).
 */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Staff')]
class Index extends Component
{
    use WithTable;

    #[Url(as: 'role', except: '')]
    public string $roleFilter = '';

    // Add / edit form
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public ?int $roleId = null;

    public string $password = '';

    public bool $isActive = true;

    // Password reset
    public ?int $resettingId = null;

    public string $newPassword = '';

    /** Shown once after creating an account or resetting a password. */
    public ?array $revealed = null;

    protected function sortableColumns(): array
    {
        return ['name' => 'name', 'email' => 'email', 'last_login' => 'last_login_at'];
    }

    public function updatedRoleFilter(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        if (Demo::refuses($this)) {
            return;
        }

        $this->resetForm();
        // Cashier by default, or the first role this person may give.
        $grantable = $this->shopRoles()->filter(fn (Role $role) => Delegation::canGrant($this->actor(), $role));
        $this->roleId = ($grantable->firstWhere('name', DefaultRoles::CASHIER) ?? $grantable->first())?->id;
        $this->password = Str::password(10, symbols: false);
        $this->showForm = true;
    }

    public function edit(int $userId): void
    {
        if (Demo::refuses($this)) {
            return;
        }

        $user = $this->findUser($userId);
        $this->guardAbove($user);

        $this->resetForm();
        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = (string) $user->phone;
        $this->roleId = $user->roles->first()?->id;
        $this->isActive = $user->is_active;
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function save(): void
    {
        if (Demo::refuses($this)) {
            return;
        }

        $shop = CurrentShop::getOrFail();
        $user = $this->editingId ? $this->findUser($this->editingId) : null;

        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->where('shop_id', $shop->id)->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'roleId' => ['required', 'integer', Rule::exists('roles', 'id')->where('shop_id', $shop->id)],
            'password' => [$user ? 'nullable' : 'required', 'string', Password::defaults()],
            'isActive' => ['boolean'],
        ], attributes: ['roleId' => 'role']);

        $role = Role::query()->where('shop_id', $shop->id)->findOrFail($this->roleId);

        if ($user) {
            $this->guardAbove($user, 'roleId');
        }
        if (! Delegation::canGrant($this->actor(), $role)) {
            $this->failWith('roleId', 'You can only give a role whose permissions you have yourself. Ask a Shop Admin.');
        }

        if ($user) {
            $this->guardOwnAccount($user, $role, $this->isActive);
            $this->guardLastShopAdmin($user, $role, $this->isActive);

            $previousRole = $user->roles->first()?->name;
            $user->fill([
                'name' => trim($this->name),
                'email' => Str::lower(trim($this->email)),
                'phone' => trim($this->phone) ?: null,
                'is_active' => $this->isActive,
            ]);
            $changed = array_keys($user->getDirty());
            $user->save();
            $user->syncRoles([$role]);

            if ($previousRole !== $role->name) {
                $changed[] = 'role';
            }
            if ($changed) {
                Audit::record('staff.updated', "Updated {$user->name}’s account", $user, [
                    'fields' => $changed,
                    'role' => $previousRole !== $role->name ? ['from' => $previousRole, 'to' => $role->name] : null,
                ]);
            }

            $this->dispatch('toast', message: "{$user->name}’s account was saved.");
        } else {
            $user = $shop->users()->create([
                'name' => trim($this->name),
                'email' => Str::lower(trim($this->email)),
                'phone' => trim($this->phone) ?: null,
                'password' => $this->password,
                'is_active' => $this->isActive,
            ]);
            $user->assignRole($role);

            Audit::record('staff.created', "Added {$user->name} as {$role->name}", $user, ['role' => $role->name]);

            $this->revealed = ['title' => "{$user->name} can now sign in", 'email' => $user->email, 'password' => $this->password];
        }

        $this->closeForm();
    }

    public function toggleActive(int $userId): void
    {
        if (Demo::refuses($this)) {
            return;
        }

        $user = $this->findUser($userId);
        $this->guardAbove($user);
        $activate = ! $user->is_active;

        $this->guardOwnAccount($user, $user->roles->first(), $activate, field: null);
        $this->guardLastShopAdmin($user, $user->roles->first(), $activate, field: null);

        $user->forceFill(['is_active' => $activate])->save();

        Audit::record($activate ? 'staff.activated' : 'staff.deactivated', ($activate ? 'Reactivated ' : 'Deactivated ').$user->name, $user);

        $this->dispatch('toast', message: $activate
            ? "{$user->name} can sign in again."
            : "{$user->name} is deactivated and signed out on their next click.");
    }

    public function startReset(int $userId): void
    {
        if (Demo::refuses($this)) {
            return;
        }

        $user = $this->findUser($userId);
        $this->guardAbove($user);
        $this->resettingId = $user->id;
        $this->newPassword = Str::password(10, symbols: false);
        $this->resetErrorBag();
    }

    public function closeReset(): void
    {
        $this->resettingId = null;
        $this->newPassword = '';
    }

    public function resetPassword(): void
    {
        if (Demo::refuses($this)) {
            return;
        }

        $user = $this->findUser((int) $this->resettingId);
        $this->guardAbove($user, 'newPassword');
        $this->validate(['newPassword' => ['required', 'string', Password::defaults()]], attributes: ['newPassword' => 'new password']);

        // A new remember token signs them out of "keep me signed in" devices.
        $user->forceFill(['password' => $this->newPassword, 'remember_token' => Str::random(60)])->save();

        Audit::record('staff.password_reset', "Reset {$user->name}’s password", $user);

        $this->revealed = ['title' => "New password for {$user->name}", 'email' => $user->email, 'password' => $this->newPassword];
        $this->closeReset();
    }

    public function dismissRevealed(): void
    {
        $this->revealed = null;
    }

    private function findUser(int $id): User
    {
        return User::query()->ofShop(CurrentShop::getOrFail())->with('roles')->findOrFail($id);
    }

    private function actor(): User
    {
        return Auth::guard('web')->user();
    }

    /** Accounts above the actor's own access (a Shop Admin's, say) are left to a Shop Admin. */
    private function guardAbove(User $user, ?string $field = null): void
    {
        if (! Delegation::canManage($this->actor(), $user)) {
            $this->failWith($field, "Only a Shop Admin can change {$user->name}’s account.");
        }
    }

    private function shopRoles()
    {
        return Role::query()->where('shop_id', CurrentShop::id())->orderBy('name')->get();
    }

    /** You can't lock yourself out: no deactivating yourself or changing your own role here. */
    private function guardOwnAccount(User $user, ?Role $role, bool $active, ?string $field = 'roleId'): void
    {
        if ($user->id !== Auth::guard('web')->id()) {
            return;
        }

        $message = match (true) {
            ! $active => 'You can’t deactivate your own account.',
            $role?->id !== $user->roles->first()?->id => 'You can’t change your own role. Ask another Shop Admin.',
            default => null,
        };

        if ($message) {
            $this->failWith($field, $message);
        }
    }

    /** The shop must always keep at least one active Shop Admin. */
    private function guardLastShopAdmin(User $user, ?Role $role, bool $active, ?string $field = 'roleId'): void
    {
        if (! $user->hasRole(DefaultRoles::SHOP_ADMIN) || ($role?->name === DefaultRoles::SHOP_ADMIN && $active)) {
            return;
        }

        $otherActiveAdmins = User::query()->ofShop(CurrentShop::getOrFail())
            ->whereKeyNot($user->id)
            ->where('is_active', true)
            ->role(DefaultRoles::SHOP_ADMIN)
            ->count();

        if ($otherActiveAdmins === 0) {
            $this->failWith($field, 'The shop needs at least one active Shop Admin. Make someone else a Shop Admin first.');
        }
    }

    private function failWith(?string $field, string $message): never
    {
        if ($field === null) {
            $this->dispatch('toast', message: $message, type: 'error');
        }

        throw ValidationException::withMessages([$field ?? 'staff' => $message]);
    }

    private function resetForm(): void
    {
        $this->reset('editingId', 'name', 'email', 'phone', 'roleId', 'password');
        $this->isActive = true;
        $this->resetErrorBag();
    }

    public function render(): View
    {
        $roles = $this->shopRoles();

        $users = User::query()->ofShop(CurrentShop::getOrFail())->with('roles')
            ->when(trim($this->search) !== '', function ($query) {
                $term = $this->searchTerm();
                $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term)->orWhere('phone', 'like', $term));
            })
            ->when($this->roleFilter !== '' && $roles->contains('id', (int) $this->roleFilter),
                fn ($query) => $query->whereHas('roles', fn ($r) => $r->where('roles.id', (int) $this->roleFilter)));

        $actor = $this->actor();

        return view('livewire.shop.staff.index', [
            'users' => $this->applySorting($users)->paginate(15),
            'roles' => $roles,
            // Roles the actor may give: the form offers only these.
            'grantable' => $roles->filter(fn (Role $role) => Delegation::canGrant($actor, $role))->values(),
            'canManage' => fn (User $user) => Delegation::canManage($actor, $user),
            'me' => $actor->id,
        ]);
    }
}
