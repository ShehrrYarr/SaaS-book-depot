<?php

namespace App\Services\Sales;

use App\Models\User;
use App\Support\Decimal;

/**
 * Who is acting at the till: the cashier, plus anyone who approved this
 * sale with their PIN. A permission the cashier lacks counts when an
 * approver has it; the discount limit is the highest among those allowed
 * to discount (no limit for roles without one, like Shop Admin).
 */
final class Authority
{
    /** @param  list<User>  $approvers */
    public function __construct(
        public readonly User $user,
        private readonly array $approvers = [],
    ) {}

    public function allows(string $permission): bool
    {
        return $this->approverFor($permission) !== false;
    }

    /** null when the cashier may do it themselves, the approving user otherwise, false when nobody may. */
    public function approverFor(string $permission): User|false|null
    {
        if ($this->user->can($permission)) {
            return null;
        }

        foreach ($this->approvers as $approver) {
            if ($approver->can($permission)) {
                return $approver;
            }
        }

        return false;
    }

    /** Can someone here give a discount of $percent? Returns who (null = the cashier), or false. */
    public function discountApprover(string $percent): User|false|null
    {
        foreach ([$this->user, ...$this->approvers] as $person) {
            if ($person->can('pos.discount') && self::withinLimit($person, $percent)) {
                return $person->is($this->user) ? null : $person;
            }
        }

        return false;
    }

    /** The cashier's own discount limit in % (null = no limit, '0' = none allowed). */
    public static function discountLimit(User $user): ?string
    {
        if (! $user->can('pos.discount')) {
            return '0';
        }

        $limit = $user->primaryRole()?->max_discount_percent;

        return $limit === null ? null : (string) $limit;
    }

    public function hasApprovers(): bool
    {
        return $this->approvers !== [];
    }

    private static function withinLimit(User $user, string $percent): bool
    {
        $limit = self::discountLimit($user);

        return $limit === null || Decimal::cmp($percent, $limit) <= 0;
    }
}
