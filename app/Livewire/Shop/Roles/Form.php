<?php

namespace App\Livewire\Shop\Roles;

use App\Models\Role;
use App\Models\User;
use App\Support\Audit;
use App\Support\Demo;
use App\Support\Permissions\DefaultRoles;
use App\Support\Permissions\Delegation;
use App\Support\Permissions\PermissionRegistry;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Create or edit a role and its permission matrix (permission: roles.manage).
 * Anyone who isn't a Shop Admin can only tick permissions they have
 * themselves, and can't change roles above their own access.
 */
#[Layout('layouts::app', ['area' => 'shop'])]
class Form extends Component
{
    public ?Role $role = null;

    public string $name = '';

    public string $description = '';

    /** Empty string means "no limit". */
    public string $maxDiscount = '';

    /** @var list<string> */
    public array $permissions = [];

    public function mount(?Role $role = null): void
    {
        if (! $role?->exists) {
            $this->maxDiscount = '0';

            return;
        }

        // Route binding finds roles by id alone; make sure it's this shop's.
        abort_unless((int) $role->shop_id === CurrentShop::id(), 404);

        $this->role = $role;
        $this->name = $role->name;
        $this->description = (string) $role->description;
        $this->maxDiscount = $role->max_discount_percent === null
            ? ''
            : rtrim(rtrim(number_format((float) $role->max_discount_percent, 2, '.', ''), '0'), '.');
        $this->permissions = $role->permissions->pluck('name')->values()->all();
    }

    public function isProtected(): bool
    {
        return (bool) $this->role?->isProtected();
    }

    /** Read-only: the Shop Admin role, or a role with access the editor doesn't have. */
    public function isLocked(): bool
    {
        return $this->isProtected() || ($this->role && ! Delegation::canGrant($this->actor(), $this->role));
    }

    private function actor(): User
    {
        return Auth::guard('web')->user();
    }

    /** Tick every permission in a group, or clear them all if they're all ticked. */
    public function toggleGroup(string $group): void
    {
        $groupPermissions = array_keys(PermissionRegistry::groups()[$group]['permissions'] ?? []);
        if (! Delegation::isShopAdmin($this->actor())) {
            $groupPermissions = array_values(array_intersect($groupPermissions, Delegation::held($this->actor())));
        }
        $allSelected = array_diff($groupPermissions, $this->permissions) === [];

        $this->permissions = $allSelected
            ? array_values(array_diff($this->permissions, $groupPermissions))
            : array_values(array_unique([...$this->permissions, ...$groupPermissions]));
    }

    public function save(): void
    {
        if (Demo::refuses($this)) {
            return;
        }

        abort_if($this->isLocked(), 403);

        $shopId = CurrentShop::id();

        $this->validate([
            'name' => [
                'required', 'string', 'max:60',
                Rule::notIn([DefaultRoles::SHOP_ADMIN]),
                Rule::unique('roles', 'name')->where('shop_id', $shopId)->where('guard_name', PermissionRegistry::GUARD)->ignore($this->role?->id),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'maxDiscount' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'permissions' => ['array'],
            'permissions.*' => ['string', Rule::in(PermissionRegistry::all())],
        ], [
            'name.not_in' => 'That name belongs to the protected Shop Admin role.',
        ], [
            'maxDiscount' => 'maximum discount',
        ]);

        $actor = $this->actor();
        if (! Delegation::isShopAdmin($actor) && array_diff($this->permissions, Delegation::held($actor)) !== []) {
            throw ValidationException::withMessages(['permissions' => 'You can only give permissions you have yourself. Ask a Shop Admin for the others.']);
        }
        if (! Delegation::withinOwn($actor, $this->permissions, $this->maxDiscount === '' ? null : $this->maxDiscount)) {
            $own = $actor->primaryRole()?->max_discount_percent;
            throw ValidationException::withMessages(['maxDiscount' => 'You can’t set a limit above your own ('.rtrim(rtrim((string) $own, '0'), '.').'%).']);
        }

        $attributes = [
            'name' => trim($this->name),
            'description' => trim($this->description) ?: null,
            'max_discount_percent' => $this->maxDiscount === '' ? null : round((float) $this->maxDiscount, 2),
        ];

        if ($this->role) {
            $before = $this->role->permissions->pluck('name')->all();
            $this->role->fill($attributes)->save();
            $this->role->syncPermissions($this->permissions);

            Audit::record('role.updated', "Updated the role “{$this->role->name}”", $this->role, [
                'added' => array_values(array_diff($this->permissions, $before)),
                'removed' => array_values(array_diff($before, $this->permissions)),
                'max_discount' => $attributes['max_discount_percent'],
            ]);
        } else {
            $role = Role::create($attributes + [
                'guard_name' => PermissionRegistry::GUARD,
                'shop_id' => $shopId,
                'is_system' => false,
            ]);
            $role->syncPermissions($this->permissions);

            Audit::record('role.created', "Created the role “{$role->name}”", $role, [
                'permissions' => $this->permissions,
                'max_discount' => $attributes['max_discount_percent'],
            ]);
        }

        session()->flash('toast', ['message' => 'Role saved. Staff with this role get the changes on their next click.']);
        $this->redirectRoute('shop.roles.index', navigate: true);
    }

    public function render(): View
    {
        $title = match (true) {
            $this->role === null => 'New role',
            $this->isLocked() => $this->role->name,
            default => 'Edit '.$this->role->name,
        };

        $actor = $this->actor();

        return view('livewire.shop.roles.form', [
            'groups' => PermissionRegistry::groups(),
            // Permissions this editor may tick (null: all of them).
            'held' => Delegation::isShopAdmin($actor) ? null : Delegation::held($actor),
            'pageTitle' => $title,
        ])->title($title);
    }
}
