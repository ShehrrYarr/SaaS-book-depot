<?php

namespace App\Livewire\Shop\Roles;

use App\Models\Role;
use App\Support\Audit;
use App\Support\Permissions\PermissionRegistry;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** The current shop's roles (permission: roles.manage). */
#[Layout('layouts::app', ['area' => 'shop'])]
#[Title('Roles & permissions')]
class Index extends Component
{
    public function delete(int $roleId): void
    {
        $role = Role::query()->where('shop_id', CurrentShop::id())->withCount('users')->findOrFail($roleId);

        if ($role->is_system) {
            $this->dispatch('toast', message: 'The Shop Admin role can’t be deleted.', type: 'error');

            return;
        }

        if ($role->users_count > 0) {
            $this->dispatch('toast', message: "Move its {$role->users_count} staff to another role first.", type: 'error');

            return;
        }

        $name = $role->name;
        $role->delete();

        Audit::record('role.deleted', "Deleted the role “{$name}”", null, ['role' => $name]);
        $this->dispatch('toast', message: "Role “{$name}” deleted.");
    }

    public function render(): View
    {
        return view('livewire.shop.roles.index', [
            'roles' => Role::query()
                ->where('shop_id', CurrentShop::id())
                ->withCount(['users', 'permissions'])
                ->orderByDesc('is_system')
                ->orderBy('name')
                ->get(),
            'totalPermissions' => count(PermissionRegistry::all()),
        ]);
    }
}
