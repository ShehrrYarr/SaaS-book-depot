<?php

namespace App\Services\Catalog;

/**
 * Label sizes: common A4 sticker sheets and single thermal labels.
 * Measurements in millimetres. A sheet's margins and gaps place each label
 * on the sticker; roll labels print one label per page.
 */
final class LabelLayouts
{
    public const DEFAULT = 'a4-3x8';

    /** @return array<string, array{name: string, roll: bool, cols: int, rows: int, width: float, height: float, top: float, left: float, gap_x: float, gap_y: float}> */
    public static function all(): array
    {
        return [
            'a4-3x8' => ['name' => 'A4 sheet, 24 labels (70 × 37 mm)', 'roll' => false, 'cols' => 3, 'rows' => 8, 'width' => 70, 'height' => 37, 'top' => 0.5, 'left' => 0, 'gap_x' => 0, 'gap_y' => 0],
            'a4-4x10' => ['name' => 'A4 sheet, 40 labels (48.5 × 25.4 mm)', 'roll' => false, 'cols' => 4, 'rows' => 10, 'width' => 48.5, 'height' => 25.4, 'top' => 21.5, 'left' => 8, 'gap_x' => 0, 'gap_y' => 0],
            'a4-5x13' => ['name' => 'A4 sheet, 65 labels (38.1 × 21.2 mm)', 'roll' => false, 'cols' => 5, 'rows' => 13, 'width' => 38.1, 'height' => 21.2, 'top' => 10.7, 'left' => 4.75, 'gap_x' => 2.5, 'gap_y' => 0],
            'roll-50x25' => ['name' => 'Thermal label, 50 × 25 mm', 'roll' => true, 'cols' => 1, 'rows' => 1, 'width' => 50, 'height' => 25, 'top' => 0, 'left' => 0, 'gap_x' => 0, 'gap_y' => 0],
            'roll-38x25' => ['name' => 'Thermal label, 38 × 25 mm', 'roll' => true, 'cols' => 1, 'rows' => 1, 'width' => 38, 'height' => 25, 'top' => 0, 'left' => 0, 'gap_x' => 0, 'gap_y' => 0],
        ];
    }

    public static function find(?string $key): array
    {
        return self::all()[$key] ?? self::all()[self::DEFAULT];
    }
}
