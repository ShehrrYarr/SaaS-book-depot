<?php

namespace App\Services\Sales;

use App\Models\User;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Support\Facades\Hash;

/**
 * Admin PIN override: someone whose role allows an action approves it at
 * the till by typing their PIN (set on their My account page). PINs are
 * stored hashed; the till limits wrong attempts.
 */
final class PinApprovals
{
    public const MIN_LENGTH = 4;

    public const MAX_LENGTH = 8;

    /** The active staff member in this shop with this PIN, if any. */
    public function find(string $pin): ?User
    {
        $pin = trim($pin);
        if (! preg_match('/^\d{'.self::MIN_LENGTH.','.self::MAX_LENGTH.'}$/', $pin)) {
            return null;
        }

        return User::query()->ofShop(CurrentShop::getOrFail())->where('is_active', true)->whereNotNull('pin')->get()
            ->first(fn (User $user) => Hash::check($pin, $user->pin));
    }

    /** Is this PIN already someone else's in the shop? (PINs identify the approver, so they must differ.) */
    public function takenByAnother(string $pin, User $user): bool
    {
        $owner = $this->find($pin);

        return $owner !== null && ! $owner->is($user);
    }
}
