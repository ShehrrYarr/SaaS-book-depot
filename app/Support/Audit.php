<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Shop;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Writes the audit trail. The actor is worked out from the request: the shop
 * user, the Super Admin, or — during a support session — the Super Admin
 * acting as a shop user.
 */
final class Audit
{
    /**
     * @param  string  $event  dotted name, e.g. "shop.suspended"
     * @param  array<string, mixed>  $properties
     */
    public static function record(string $event, string $description, ?Model $subject = null, array $properties = [], Shop|int|null $shop = null): AuditLog
    {
        [$actorType, $actorId, $actorName] = self::actor();
        $request = request();

        return AuditLog::create([
            'shop_id' => $shop instanceof Shop ? $shop->id : ($shop ?? CurrentShop::id()),
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'actor_name' => $actorName,
            'event' => $event,
            'description' => Str::limit($description, 250),
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'properties' => $properties ?: null,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 490, ''),
        ]);
    }

    /** @return array{0: string, 1: ?int, 2: string} */
    private static function actor(): array
    {
        $shopUser = Auth::guard('web')->user();
        $admin = Auth::guard('admin')->user();

        if (CurrentShop::has() && $shopUser) {
            $impersonation = Impersonation::current();

            return $impersonation
                ? ['admin', $impersonation['admin_id'], "{$impersonation['admin_name']} (as {$shopUser->name})"]
                : ['user', $shopUser->id, $shopUser->name];
        }

        return match (true) {
            $admin !== null => ['admin', $admin->id, $admin->name],
            $shopUser !== null => ['user', $shopUser->id, $shopUser->name],
            default => ['system', null, 'System'],
        };
    }
}
