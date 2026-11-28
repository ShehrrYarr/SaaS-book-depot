<?php

namespace App\Support\Permissions;

use App\Models\Role;
use App\Models\User;
use App\Support\Decimal;

/**
 * Who may hand out which access. A Shop Admin can give any role. Anyone else
 * who manages staff or roles can only give, edit or manage the holders of
 * roles whose permissions (and till discount limit) they have themselves, so
 * nobody can raise their own access or take over an account above theirs.
 */
final class Delegation
{
    public static function isShopAdmin(User $actor): bool
    {
        return $actor->hasRole(DefaultRoles::SHOP_ADMIN);
    }

    /** @return list<string> */
    public static function held(User $actor): array
    {
        return $actor->getAllPermissions()->pluck('name')->values()->all();
    }

    /** May the actor give this role, edit it, or manage the staff who have it? */
    public static function canGrant(User $actor, ?Role $role): bool
    {
        if (self::isShopAdmin($actor) || $role === null) {
            return true;
        }

        if ($role->isProtected()) {
            return false;
        }

        $role->loadMissing('permissions');

        return self::withinOwn($actor, $role->permissions->pluck('name')->all(), $role->max_discount_percent);
    }

    /** May the actor manage this staff account (edit, deactivate, reset its password)? */
    public static function canManage(User $actor, User $staff): bool
    {
        $staff->loadMissing('roles');

        return self::canGrant($actor, $staff->primaryRole());
    }

    /**
     * Are these permissions, and this discount limit (null = no limit), within
     * the actor's own? The limit only matters when the role can give discounts.
     *
     * @param  list<string>  $permissions
     */
    public static function withinOwn(User $actor, array $permissions, string|float|int|null $maxDiscount): bool
    {
        if (self::isShopAdmin($actor)) {
            return true;
        }

        if (array_diff($permissions, self::held($actor)) !== []) {
            return false;
        }

        if (! in_array('pos.discount', $permissions, true)) {
            return true;
        }

        $own = $actor->primaryRole()?->max_discount_percent;

        return $own === null || ($maxDiscount !== null && Decimal::cmp((string) $maxDiscount, (string) $own) <= 0);
    }
}
