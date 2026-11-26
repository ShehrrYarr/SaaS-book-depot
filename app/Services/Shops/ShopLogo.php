<?php

namespace App\Services\Shops;

use App\Models\Shop;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Stores shop logos on the private "local" disk; ShopLogoController serves them. */
final class ShopLogo
{
    private const DISK = 'local';

    public static function replace(Shop $shop, UploadedFile $file): void
    {
        $old = $shop->logo_path;
        $shop->forceFill(['logo_path' => $file->store('shop-logos', self::DISK)])->save();

        if ($old) {
            Storage::disk(self::DISK)->delete($old);
        }
    }

    public static function remove(Shop $shop): void
    {
        if ($shop->logo_path) {
            Storage::disk(self::DISK)->delete($shop->logo_path);
            $shop->forceFill(['logo_path' => null])->save();
        }
    }
}
