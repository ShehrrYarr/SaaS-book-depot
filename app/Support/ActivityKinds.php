<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Groups the audit trail's event names (see Audit::record) into the kinds the
 * activity log pages filter by, and turns an entry's stored properties into
 * short readable lines. A pattern ending in "." matches every event starting
 * with it; anything else is an exact event name.
 */
final class ActivityKinds
{
    /** @return array<string, array{label: string, icon: string, color: string, events: list<string>}> */
    public static function all(): array
    {
        return [
            'sales' => ['label' => 'Sales & till', 'icon' => 'ri-shopping-cart-2-line', 'color' => 'primary',
                'events' => ['sale.', 'sale_return.', 'pos.', 'shift.']],
            'orders' => ['label' => 'Quotations & orders', 'icon' => 'ri-file-list-3-line', 'color' => 'info',
                'events' => ['quotation.', 'order.']],
            'stock' => ['label' => 'Catalog & stock', 'icon' => 'ri-book-2-line', 'color' => 'warning',
                'events' => ['product.', 'stock.', 'catalog.', 'class_set.', 'class_sets.']],
            'money' => ['label' => 'Money & purchasing', 'icon' => 'ri-bank-line', 'color' => 'success',
                'events' => ['payment.', 'refund.', 'expense.', 'expense_category.', 'money.', 'transfer.', 'purchase.', 'purchase_bill.', 'purchase_return.',
                    'account.created', 'account.updated', 'account.deleted']],
            'parties' => ['label' => 'Customers & suppliers', 'icon' => 'ri-community-line', 'color' => 'secondary',
                'events' => ['customer.', 'school.', 'supplier.']],
            'staff' => ['label' => 'Staff, roles & sign-ins', 'icon' => 'ri-team-line', 'color' => 'danger',
                'events' => ['staff.', 'role.', 'auth.', 'account.password_changed', 'account.pin_set', 'account.pin_removed']],
            'shop' => ['label' => 'Shop & support', 'icon' => 'ri-store-3-line', 'color' => 'dark',
                'events' => ['shop.', 'impersonation.', 'admin.']],
        ];
    }

    /** The kind an event belongs to, if any. */
    public static function of(string $event): ?string
    {
        foreach (self::all() as $key => $kind) {
            foreach ($kind['events'] as $pattern) {
                if (str_ends_with($pattern, '.') ? str_starts_with($event, $pattern) : $event === $pattern) {
                    return $key;
                }
            }
        }

        return null;
    }

    /** Limits a query to one kind's events (an unknown kind is ignored). */
    public static function filter(Builder $query, string $kind): Builder
    {
        $patterns = self::all()[$kind]['events'] ?? null;
        if ($patterns === null) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($patterns) {
            foreach ($patterns as $pattern) {
                str_ends_with($pattern, '.')
                    ? $q->orWhere('event', 'like', addcslashes($pattern, '%_\\').'%')
                    : $q->orWhere('event', $pattern);
            }
        });
    }

    /**
     * The entry's stored details as "Label: value" lines, for the expandable
     * row. Ids and values already in the description are left out.
     *
     * @return list<string>
     */
    public static function details(AuditLog $entry): array
    {
        $lines = [];
        foreach ((array) $entry->properties as $key => $value) {
            if ($value === null || $value === [] || $value === '' || str_ends_with((string) $key, '_id') || $key === 'approved') {
                continue;
            }
            $lines[] = Str::headline((string) $key).': '.self::value($value);
        }

        return $lines;
    }

    private static function value(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'yes' : 'no';
        }
        if (! is_array($value)) {
            return (string) $value;
        }
        if (array_key_exists('from', $value) && array_key_exists('to', $value) && count($value) === 2) {
            return self::value($value['from'] ?? '—').' → '.self::value($value['to'] ?? '—');
        }
        if (array_is_list($value) && collect($value)->every(fn ($item) => is_scalar($item))) {
            return implode(', ', array_map(fn ($item) => self::value($item), $value));
        }

        return collect($value)->map(fn ($item, $key) => (is_int($key) ? '' : Str::headline((string) $key).' ').(is_array($item) ? json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : self::value($item)))
            ->implode('; ');
    }
}
