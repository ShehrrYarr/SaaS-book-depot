<?php

namespace App\Support;

use App\Support\Tenancy\CurrentShop;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Per-shop counters (SKUs, barcodes, document numbers). The counter row is
 * locked until the surrounding transaction ends, so concurrent requests
 * never receive the same number.
 */
final class Sequence
{
    public static function next(string $name): int
    {
        $shopId = CurrentShop::getOrFail()->id;

        return DB::transaction(function () use ($shopId, $name) {
            $query = fn () => DB::table('sequences')->where('shop_id', $shopId)->where('name', $name)->lockForUpdate();

            $row = $query()->first();

            if (! $row) {
                try {
                    DB::table('sequences')->insert([
                        'shop_id' => $shopId, 'name' => $name, 'next_value' => 1,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                } catch (UniqueConstraintViolationException) {
                    // Another request created it first; fall through and lock it.
                }
                $row = $query()->first();
            }

            DB::table('sequences')->where('id', $row->id)->update([
                'next_value' => $row->next_value + 1,
                'updated_at' => now(),
            ]);

            return (int) $row->next_value;
        });
    }

    /** A formatted document number, e.g. ADJ-00042. */
    public static function nextNumber(string $name, string $prefix, int $pad = 5): string
    {
        return $prefix.str_pad((string) self::next($name), $pad, '0', STR_PAD_LEFT);
    }
}
