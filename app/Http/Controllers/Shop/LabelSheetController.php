<?php

namespace App\Http\Controllers\Shop;

use App\Enums\PriceLevel;
use App\Http\Controllers\Controller;
use App\Models\ProductUnit;
use App\Services\Catalog\BarcodeSvg;
use App\Services\Catalog\LabelLayouts;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The printable label sheet, opened in a new tab from Print labels
 * (permission: products.view). The query string lists units and copies:
 * ?items=12x3,15x1&layout=a4-3x8&show=price,shop&level=retail
 */
final class LabelSheetController extends Controller
{
    public const MAX_LABELS = 1000;

    public function __invoke(Request $request): View
    {
        $copies = [];
        foreach (explode(',', (string) $request->query('items')) as $pair) {
            if (preg_match('/^(\d+)x(\d+)$/', trim($pair), $match)) {
                $copies[(int) $match[1]] = min(500, ($copies[(int) $match[1]] ?? 0) + (int) $match[2]);
            }
        }

        $units = ProductUnit::query()->with(['variant.product', 'unit'])->whereKey(array_keys($copies))->get()->keyBy('id');
        $level = PriceLevel::tryFrom((string) $request->query('level')) ?? PriceLevel::Retail;
        $show = array_flip(explode(',', (string) $request->query('show', 'price,shop')));

        $labels = [];
        $barcodes = [];
        foreach ($copies as $unitId => $count) {
            $unit = $units[$unitId] ?? null;
            if (! $unit) {
                continue;
            }

            $barcodes[$unit->id] ??= $unit->barcode ? BarcodeSvg::render($unit->barcode) : null;

            for ($i = 0; $i < $count && count($labels) < self::MAX_LABELS; $i++) {
                $labels[] = $unit;
            }
        }

        $layout = LabelLayouts::find($request->query('layout'));

        return view('labels.sheet', [
            'shop' => CurrentShop::getOrFail(),
            'labels' => $labels,
            'pages' => array_chunk($labels, $layout['cols'] * $layout['rows']),
            'barcodes' => $barcodes,
            'layout' => $layout,
            'level' => $level,
            'showPrice' => isset($show['price']),
            'showShop' => isset($show['shop']),
            'showSku' => isset($show['sku']),
            'truncated' => array_sum($copies) > self::MAX_LABELS,
        ]);
    }
}
