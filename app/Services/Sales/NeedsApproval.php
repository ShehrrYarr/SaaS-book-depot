<?php

namespace App\Services\Sales;

use RuntimeException;

/**
 * The cashier's role doesn't allow something in this sale. The till asks for
 * the PIN of someone whose role does, and checks out again with it.
 */
final class NeedsApproval extends RuntimeException
{
    /** @param  array<string, string>  $reasons  permission => what needs approving, e.g. 'pos.discount' => 'A 15% discount (your limit is 10%)' */
    public function __construct(
        public readonly array $reasons,
        public readonly ?string $discountPercent = null,
    ) {
        parent::__construct('Needs approval: '.implode('; ', $reasons));
    }
}
