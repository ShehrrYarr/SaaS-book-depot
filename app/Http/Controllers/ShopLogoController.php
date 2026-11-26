<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves a shop's logo from private storage. A route instead of
 * `storage:link` because Windows symlinks are unreliable (and need admin
 * rights) on development machines. Public: login pages show the logo.
 */
class ShopLogoController extends Controller
{
    public function __invoke(Shop $shop): Response
    {
        abort_unless($shop->logo_path && Storage::disk('local')->exists($shop->logo_path), 404);

        return Storage::disk('local')->response($shop->logo_path, null, [
            'Cache-Control' => 'public, max-age=604800, immutable',
        ]);
    }
}
