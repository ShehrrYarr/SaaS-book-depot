<?php

namespace App\Services\Catalog;

use Picqer\Barcode\Renderers\SvgRenderer;
use Picqer\Barcode\Types\TypeCode128;
use Picqer\Barcode\Types\TypeEan13;
use Picqer\Barcode\Types\TypeEan8;
use Throwable;

/**
 * Barcode images for labels, as inline SVG (sharp at any print size).
 * Valid EAN-13/EAN-8 codes (our generated ones, ISBNs) print as EAN;
 * anything else as Code 128, which every scanner reads too.
 */
final class BarcodeSvg
{
    public static function render(string $code, float $width = 200, float $height = 40): ?string
    {
        try {
            $type = match (true) {
                ProductCodes::isValidEan13($code) => new TypeEan13,
                self::isValidEan8($code) => new TypeEan8,
                default => new TypeCode128,
            };

            $svg = (new SvgRenderer)
                ->setSvgType(SvgRenderer::TYPE_SVG_INLINE)
                ->render($type->getBarcode($code), $width, $height);

            // Stretch to the label's box instead of a fixed pixel size.
            return preg_replace('/<svg width="[^"]*" height="[^"]*"/', '<svg width="100%" height="100%" preserveAspectRatio="none" role="img" aria-label="Barcode '.e($code).'"', $svg, 1);
        } catch (Throwable) {
            return null;
        }
    }

    private static function isValidEan8(string $code): bool
    {
        if (! preg_match('/^\d{8}$/', $code)) {
            return false;
        }

        $sum = 0;
        foreach (str_split(substr($code, 0, 7)) as $i => $digit) {
            $sum += (int) $digit * ($i % 2 === 0 ? 3 : 1);
        }

        return (10 - $sum % 10) % 10 === (int) $code[7];
    }
}
