<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Shop;
use App\Services\Catalog\ProductImages;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves product and variant pictures to the shop's own staff (the route
 * sits behind shop sign-in, and the models only resolve inside the current
 * shop). The address carries ?v=, which changes with the picture, so
 * browsers may keep a picture for a year.
 */
class ProductImageController extends Controller
{
    public function product(Shop $shop, Product $product): Response
    {
        return $this->serve($product->image_path);
    }

    public function variant(Shop $shop, ProductVariant $variant): Response
    {
        return $this->serve($variant->image_path);
    }

    private function serve(?string $path): Response
    {
        abort_unless($path && Storage::disk(ProductImages::DISK)->exists($path), 404);

        return Storage::disk(ProductImages::DISK)->response($path, null, [
            'Cache-Control' => 'private, max-age=31536000, immutable',
            // Drawn (SVG) pictures are images only: nothing in them may run.
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
