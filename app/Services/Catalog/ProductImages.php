<?php

namespace App\Services\Catalog;

use App\Models\Product;
use App\Models\ProductVariant;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Product and variant pictures, kept on the private "local" disk under
 * product-images/{shop id}/ and served by ProductImageController.
 *
 * An upload is redrawn with GD as a WebP at most 800 px on its long side, so
 * a 4 MB phone photo becomes a few dozen kilobytes. The photo is turned the
 * right way up, and only its pixels are kept (no location or camera data).
 * The browser usually shrinks photos before sending them (image-picker in
 * alpine-components.js); this is the safety net.
 */
final class ProductImages
{
    public const DISK = 'local';

    public const FOLDER = 'product-images';

    public const MAX_SIDE = 800;

    /** Validation for an uploaded picture (10 MB before the browser shrinks it). */
    public const RULES = ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'];

    public static function replace(Product|ProductVariant $model, UploadedFile $file): void
    {
        self::swap($model, self::store($file, (int) $model->shop_id));
    }

    public static function remove(Product|ProductVariant $model): void
    {
        if ($model->image_path) {
            self::delete($model->image_path);
            $model->forceFill(['image_path' => null])->save();
        }
    }

    /** A picture drawn by code (the demo shops' items). Never used for uploads: SVG can carry scripts. */
    public static function putDrawing(Product|ProductVariant $model, string $svg): void
    {
        $path = self::FOLDER.'/'.$model->shop_id.'/'.Str::random(32).'.svg';
        Storage::disk(self::DISK)->put($path, $svg);
        self::swap($model, $path);
    }

    /** Removes a product's pictures and its variants' (when the product is deleted). */
    public static function forget(Product $product): void
    {
        self::delete($product->image_path);
        $product->variants()->whereNotNull('image_path')->pluck('image_path')->each(fn ($path) => self::delete($path));
    }

    public static function delete(?string $path): void
    {
        if ($path && str_starts_with($path, self::FOLDER.'/')) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    private static function swap(Product|ProductVariant $model, string $path): void
    {
        $old = $model->image_path;
        $model->forceFill(['image_path' => $path])->save();
        if ($old !== $path) {
            self::delete($old);
        }
    }

    private static function store(UploadedFile $file, int $shopId): string
    {
        $bytes = @file_get_contents($file->getRealPath());
        $image = $bytes !== false && $bytes !== '' ? @imagecreatefromstring($bytes) : false;
        if (! $image instanceof GdImage) {
            throw new InvalidArgumentException('That picture couldn’t be read. Try a JPG, PNG or WebP photo.');
        }

        $image = self::upright($image, $file);
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, self::MAX_SIDE / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 255, 255, 255, 127));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagewebp($canvas, null, 82);
        $webp = (string) ob_get_clean();
        imagedestroy($canvas);
        imagedestroy($image);

        $path = self::FOLDER.'/'.$shopId.'/'.Str::random(32).'.webp';
        Storage::disk(self::DISK)->put($path, $webp);

        return $path;
    }

    /** Phone cameras save photos sideways with an EXIF note saying which way is up. */
    private static function upright(GdImage $image, UploadedFile $file): GdImage
    {
        if (! function_exists('exif_read_data') || $file->getMimeType() !== 'image/jpeg') {
            return $image;
        }

        $orientation = (int) (@exif_read_data($file->getRealPath())['Orientation'] ?? 1);
        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $turned = imagerotate($image, $angle, 0);
        if ($turned === false) {
            return $image;
        }
        imagedestroy($image);

        return $turned;
    }
}
