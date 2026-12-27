<?php

namespace App\Support;

/**
 * Build-time and upload-time responsive WebP derivatives.
 *
 * The public vite bundle carries a manifest for committed/current images.
 * Images uploaded later are too new for that bundle, so their much smaller
 * metadata map is kept in storage and shared as a lightweight Inertia prop.
 */
class ResponsiveImages
{
    /** @var array<int, int> */
    public const WIDTHS = [320, 640, 960, 1280, 1600];

    private const QUALITY = 80;

    private const MANIFEST = 'responsive-images.json';

    /**
     * Generate missing derivatives for an image and return its manifest entry.
     *
     * @return array{0:int,1:int,2:array<int,int>}|null [width,height,derivativeWidths]
     */
    public static function generate(string $absolutePath): ?array
    {
        if (! is_file($absolutePath) || ! preg_match('/\.(webp|png|jpe?g)$/i', $absolutePath)) {
            return null;
        }

        $size = @getimagesize($absolutePath);
        if (! $size || $size[0] < 1 || $size[1] < 1) {
            return null;
        }

        [$width, $height] = $size;
        $available = [];

        foreach (self::widthsFor($width) as $target) {
            $derivative = self::derivativePath($absolutePath, $target);
            if (! is_file($derivative) || filemtime($derivative) < filemtime($absolutePath)) {
                if (! self::resize($absolutePath, $derivative, $target)) {
                    continue;
                }
            }

            $derivativeSize = @getimagesize($derivative);
            if ($derivativeSize) {
                $available[] = $derivativeSize[0];
            }
        }

        return [$width, $height, array_values(array_unique($available))];
    }

    /** Derivative widths for a source width; never upscale or near-duplicate. */
    public static function widthsFor(int $width): array
    {
        return array_values(array_filter(
            self::WIDTHS,
            fn (int $target) => $target < $width * 0.9
        ));
    }

    public static function derivativePath(string $absolutePath, int $width): string
    {
        return preg_replace('/\.(webp|png|jpe?g)$/i', "-{$width}w.webp", $absolutePath);
    }

    /** Generate derivatives and remember metadata for a newly uploaded image. */
    public static function rememberUpload(string $webPath): void
    {
        if (! str_starts_with($webPath, 'images/')) {
            return;
        }

        $entry = self::generate(public_path($webPath));
        if (! $entry) {
            return;
        }

        $manifest = self::uploadedManifest();
        $manifest[$webPath] = $entry;
        self::writeManifest($manifest);
    }

    /** Delete derivative files and metadata belonging to an uploaded image. */
    public static function forgetUpload(string $webPath): void
    {
        if (! str_starts_with($webPath, 'images/')) {
            return;
        }

        $absolute = public_path($webPath);
        foreach (self::WIDTHS as $width) {
            $derivative = self::derivativePath($absolute, $width);
            if (is_file($derivative)) {
                unlink($derivative);
            }
        }

        $manifest = self::uploadedManifest();
        if (array_key_exists($webPath, $manifest)) {
            unset($manifest[$webPath]);
            self::writeManifest($manifest);
        }
    }

    /** Metadata for images uploaded after the frontend bundle was built. */
    public static function uploadedManifest(): array
    {
        $path = storage_path('app/'.self::MANIFEST);
        if (! is_file($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }

    private static function writeManifest(array $manifest): void
    {
        ksort($manifest);
        $path = storage_path('app/'.self::MANIFEST);
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        file_put_contents($path, json_encode($manifest, JSON_UNESCAPED_SLASHES), LOCK_EX);
    }

    private static function resize(string $source, string $derivative, int $targetWidth): bool
    {
        if (self::resizeWithCwebp($source, $derivative, $targetWidth)) {
            return true;
        }

        if (extension_loaded('imagick')) {
            try {
                $image = new \Imagick($source);
                $image->autoOrient();
                $image->setImageFormat('webp');
                $image->setImageCompressionQuality(self::QUALITY);
                $image->thumbnailImage($targetWidth, 0);
                $image->stripImage();
                $written = $image->writeImage($derivative);
                $image->destroy();

                return $written && is_file($derivative);
            } catch (\Throwable) {
                return false;
            }
        }

        return self::resizeWithGd($source, $derivative, $targetWidth);
    }

    private static function resizeWithCwebp(string $source, string $derivative, int $targetWidth): bool
    {
        if (! function_exists('shell_exec') || ! function_exists('exec')) {
            return false;
        }

        static $hasCwebp = null;
        if ($hasCwebp === null) {
            $hasCwebp = (bool) trim((string) shell_exec('command -v cwebp 2>/dev/null'));
        }
        if (! $hasCwebp) {
            return false;
        }

        $cmd = sprintf(
            'cwebp -quiet -mt -q %d -resize %d 0 %s -o %s',
            self::QUALITY,
            $targetWidth,
            escapeshellarg($source),
            escapeshellarg($derivative)
        );
        exec($cmd, $_, $code);

        return $code === 0 && is_file($derivative);
    }

    private static function resizeWithGd(string $source, string $derivative, int $targetWidth): bool
    {
        if (! extension_loaded('gd')) {
            return false;
        }

        $image = match (mime_content_type($source)) {
            'image/jpeg' => @imagecreatefromjpeg($source),
            'image/png' => @imagecreatefrompng($source),
            'image/webp' => @imagecreatefromwebp($source),
            default => false,
        };
        if (! $image instanceof \GdImage) {
            return false;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $targetHeight = max(1, (int) round($height * $targetWidth / $width));
        $resized = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        $written = imagewebp($resized, $derivative, self::QUALITY);
        imagedestroy($image);
        imagedestroy($resized);

        return $written && is_file($derivative);
    }
}
