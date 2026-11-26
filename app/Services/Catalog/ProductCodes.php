<?php

namespace App\Services\Catalog;

use App\Models\Category;
use App\Models\ProductUnit;
use App\Models\ProductVariant;
use App\Support\Sequence;

/**
 * Generated SKUs and barcodes, unique within the shop.
 *
 * Barcodes are EAN-13 in GS1's in-store range (first digit 2), which every
 * scanner reads and which never clashes with a publisher's ISBN barcode.
 */
final class ProductCodes
{
    /** "NBK-00012": the category's code plus the shop's next SKU number. */
    public function nextSku(Category $category): string
    {
        $prefix = $category->skuPrefix();

        do {
            $sku = $prefix.'-'.str_pad((string) Sequence::next('sku'), 5, '0', STR_PAD_LEFT);
        } while (ProductVariant::query()->where('sku', $sku)->exists());

        return $sku;
    }

    public function nextBarcode(): string
    {
        do {
            $body = '2'.str_pad((string) Sequence::next('barcode'), 11, '0', STR_PAD_LEFT);
            $barcode = $body.self::ean13CheckDigit($body);
        } while (ProductUnit::query()->where('barcode', $barcode)->exists());

        return $barcode;
    }

    public static function ean13CheckDigit(string $twelveDigits): int
    {
        $sum = 0;
        foreach (str_split($twelveDigits) as $position => $digit) {
            $sum += (int) $digit * ($position % 2 === 0 ? 1 : 3);
        }

        return (10 - $sum % 10) % 10;
    }

    public static function isValidEan13(string $code): bool
    {
        return preg_match('/^\d{13}$/', $code) === 1
            && self::ean13CheckDigit(substr($code, 0, 12)) === (int) $code[12];
    }

    /** ISBN-10 or ISBN-13 with a correct check digit (input already normalised to digits/X). */
    public static function isValidIsbn(string $isbn): bool
    {
        if (preg_match('/^97[89]\d{10}$/', $isbn)) {
            return self::isValidEan13($isbn);
        }

        if (preg_match('/^\d{9}[\dX]$/', $isbn)) {
            $sum = 0;
            foreach (str_split($isbn) as $i => $char) {
                $sum += ($char === 'X' ? 10 : (int) $char) * (10 - $i);
            }

            return $sum % 11 === 0;
        }

        return false;
    }
}
