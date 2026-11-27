<?php

namespace App\Support\Permissions;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Every permission a shop role can be given, grouped for the permission
 * matrix. Permissions are global; roles (per shop) choose from them.
 *
 * Adding one: add it here, then run `php artisan bookdepot:sync-permissions`
 * (also runs on every shop provision), which creates it and gives it to
 * every shop's Shop Admin role.
 */
final class PermissionRegistry
{
    public const GUARD = 'web';

    /** @return array<string, array{label: string, icon: string, permissions: array<string, string>}> */
    public static function groups(): array
    {
        return [
            'pos' => [
                'label' => 'Point of sale',
                'icon' => 'ri-shopping-cart-2-line',
                'permissions' => [
                    'pos.access' => 'Use the POS and make sales',
                    'pos.override-price' => 'Change item prices at the till',
                    'pos.discount' => 'Give discounts (up to the role’s maximum)',
                    'pos.credit-sale' => 'Sell on credit (udhaar)',
                    'sales.returns' => 'Process returns, exchanges and refunds',
                    'sales.void' => 'Void completed sales',
                    'sales.view-all' => 'See every cashier’s sales, not only their own',
                    'shifts.manage' => 'View and close other cashiers’ shifts',
                ],
            ],
            'catalog' => [
                'label' => 'Catalog & stock',
                'icon' => 'ri-book-2-line',
                'permissions' => [
                    'products.view' => 'View products and stock levels',
                    'products.manage' => 'Add and edit products, prices and class sets',
                    'products.view-cost' => 'See cost prices and profit',
                    'products.import' => 'Import products from Excel/CSV',
                    'stock.adjust' => 'Adjust stock and record write-offs',
                ],
            ],
            'customers' => [
                'label' => 'Customers & schools',
                'icon' => 'ri-community-line',
                'permissions' => [
                    'customers.view' => 'View customers, schools and their balances',
                    'customers.manage' => 'Add and edit customers and schools, credit limits and price levels',
                    'orders.manage' => 'Quotations and school orders',
                    'payments.receive' => 'Receive payments from customers and schools',
                ],
            ],
            'purchasing' => [
                'label' => 'Suppliers & purchasing',
                'icon' => 'ri-truck-line',
                'permissions' => [
                    'suppliers.manage' => 'Suppliers, purchase bills, supplier payments and returns',
                ],
            ],
            'money' => [
                'label' => 'Accounts & expenses',
                'icon' => 'ri-bank-line',
                'permissions' => [
                    'accounts.view' => 'View Cash in Hand, bank balances and ledgers',
                    'accounts.manage' => 'Manage bank accounts, transfers and expenses',
                ],
            ],
            'reports' => [
                'label' => 'Reports',
                'icon' => 'ri-bar-chart-2-line',
                'permissions' => [
                    'reports.view' => 'Sales, payment-method, stock movement and reorder reports',
                    'reports.financial' => 'Profit & loss, aging and stock valuation (shows costs and profit)',
                ],
            ],
            'admin' => [
                'label' => 'Administration',
                'icon' => 'ri-settings-3-line',
                'permissions' => [
                    'users.manage' => 'Manage staff accounts',
                    'roles.manage' => 'Manage roles and permissions',
                    'settings.manage' => 'Shop profile, print and invoice settings',
                    'audit.view' => 'View the activity log',
                ],
            ],
        ];
    }

    /** @return list<string> */
    public static function all(): array
    {
        return collect(self::groups())->flatMap(fn (array $group) => array_keys($group['permissions']))->values()->all();
    }

    public static function exists(string $permission): bool
    {
        return in_array($permission, self::all(), true);
    }

    /** Create any permission rows that don't exist yet. */
    public static function sync(): void
    {
        foreach (self::all() as $name) {
            Permission::findOrCreate($name, self::GUARD);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
