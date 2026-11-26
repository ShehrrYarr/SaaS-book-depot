<?php

namespace App\Services\Purchasing;

use RuntimeException;

/** A return line asks for more than is left of it on the bill. */
final class ReturnExceedsBill extends RuntimeException
{
    /** @param  string  $returnable  base units still returnable */
    public function __construct(public readonly int $lineIndex, public readonly string $returnable)
    {
        parent::__construct('Only '.qty($returnable).' of this item is left to return on the bill.');
    }
}
