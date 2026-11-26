<?php

namespace App\Models\Concerns;

use LogicException;

/** Ledger rows: written once, never updated or deleted. Corrections are new rows. */
trait AppendOnly
{
    public static function bootAppendOnly(): void
    {
        static::updating(fn () => throw new LogicException(class_basename(static::class).' rows are append-only.'));
        static::deleting(fn () => throw new LogicException(class_basename(static::class).' rows are append-only.'));
    }
}
