<?php

namespace App\Support\Permissions;

/**
 * Roles every new shop starts with. Shop admins can edit Cashier and
 * Inventory Manager (or add their own roles); Shop Admin is protected and
 * always holds every permission.
 */
final class DefaultRoles
{
    public const SHOP_ADMIN = 'Shop Admin';

    public const CASHIER = 'Cashier';

    public const INVENTORY_MANAGER = 'Inventory Manager';

    /** @return array<string, array{description: string, system: bool, max_discount: ?int, permissions: list<string>}> */
    public static function definitions(): array
    {
        return [
            self::SHOP_ADMIN => [
                'description' => 'Full access to everything in this shop.',
                'system' => true,
                'max_discount' => null, // no limit
                'permissions' => PermissionRegistry::all(),
            ],
            self::CASHIER => [
                'description' => 'Runs the till: sales, discounts, returns and credit sales.',
                'system' => false,
                'max_discount' => 10,
                'permissions' => [
                    'pos.access', 'pos.override-price', 'pos.discount', 'pos.credit-sale', 'sales.returns',
                    'products.view', 'customers.view', 'payments.receive',
                ],
            ],
            self::INVENTORY_MANAGER => [
                'description' => 'Looks after products, stock and suppliers.',
                'system' => false,
                'max_discount' => 0,
                'permissions' => [
                    'products.view', 'products.manage', 'products.view-cost', 'products.import', 'stock.adjust',
                    'suppliers.manage', 'reports.view',
                ],
            ],
        ];
    }
}
