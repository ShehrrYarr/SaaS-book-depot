<?php

namespace App\Models;

use App\Support\Permissions\DefaultRoles;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * A staff role inside one shop (shop_id is Spatie's team key). The Shop Admin
 * role is a protected system role that always holds every permission.
 */
class Role extends SpatieRole
{
    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'max_discount_percent' => 'decimal:2',
        ];
    }

    public function isProtected(): bool
    {
        return $this->is_system && $this->name === DefaultRoles::SHOP_ADMIN;
    }
}
