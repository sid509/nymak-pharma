<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Converts an uploaded image to WebP and stores it under public/images/.
 *
 * Matches the site's existing asset convention (committed WebP files served
 * directly from public/). Width is capped for performance; EXIF orientation
 * is honoured in both the Imagick and GD paths.
 */
class ImageUpload
{
    public const MAX_WIDTH = 1600;

    public const MAX_UPLOAD_KB = 20480;

    private const WEBP_QUALITY = 80;

    /**
     * @return string web-relative path, e.g. "images/products/foo.webp"
     */
    public static function store(UploadedFile $file, string $subdir, ?string $name = null): string
    {
        $dir = public_path("images/{$subdir}");
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $slug = Str::slug(str_replace('/', '-', $name ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)));
        $filename = $slug.'-'.Str::random(6).'.webp';
        $path = $dir.'/'.$filename;

        self::toWebp($file->getRealPath(), $path);
        $webPath = trim("images/{$subdir}/{$filename}", '/');
        ResponsiveImages::rememberUpload($webPath);

        return $webPath;
    }

    /**
     * Store a non-image upload (e.g. brochure PDF) under public/files/ as-is.
     *
     * @return string web-relative path, e.g. "files/brochure-abc123.pdf"
     */
    public static function storeFile(UploadedFile $file, string $subdir = '', ?string $name = null): string
    {
        $dir = public_path('files'.($subdir ? "/{$subdir}" : ''));
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $slug = Str::slug(str_replace('/', '-', $name ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)));
        $filename = $slug.'-'.Str::random(6).'.'.$file->getClientOriginalExtension();
        $file->move($dir, $filename);

        return trim("files/{$subdir}/{$filename}", '/');
    }

    public static function delete(?string $webPath): void
    {
        if (! $webPath || ! (str_starts_with($webPath, 'images/') || str_starts_with($webPath, 'files/'))) {
            return;
        }

        // New uploads are tracked in the responsive-image manifest. Older ones
        // predate that map and are recognised by the slug-<random6>.ext shape.
        // Committed seed assets (all-lowercase slugs) are referenced by many
        // slots plus the SEO fallback; removing them 404s the rest of the site.
        $hasUploadMetadata = array_key_exists($webPath, ResponsiveImages::uploadedManifest());
        $matchesUploadPattern = preg_match('/-([A-Za-z0-9]{6})\.[^.]+$/', basename($webPath), $m)
            && preg_match('/[A-Z0-9]/', $m[1]);
        if (! $hasUploadMetadata && ! $matchesUploadPattern) {
            return;
        }

        $abs = public_path($webPath);
        if (is_file($abs)) {
            unlink($abs);
        }
        ResponsiveImages::forgetUpload($webPath);
    }

    private static function toWebp(string $src, string $dest): void
    {
        // Admin uploads can be large camera/source files; decoding them needs
        // more headroom than the web-facing PHP default on some servers.
        ini_set('memory_limit', '256M');

        if (extension_loaded('imagick')) {
            $img = new \Imagick($src);
            $img->autoOrient();
            $img->setImageFormat('webp');
            $img->setImageCompressionQuality(self::WEBP_QUALITY);
            if ($img->getImageWidth() > self::MAX_WIDTH) {
                $img->resizeImage(self::MAX_WIDTH, 0, \Imagick::FILTER_LANCZOS, 1);
            }
            $img->stripImage();
            $img->writeImage($dest);
            $img->destroy();

            return;
        }

        // GD fallback.
        $srcImg = match (mime_content_type($src)) {
            'image/jpeg' => imagecreatefromjpeg($src),
            'image/png' => imagecreatefrompng($src),
            'image/webp' => imagecreatefromwebp($src),
            default => null,
        };
        if (! $srcImg) {
            throw new \RuntimeException('Unsupported image type');
        }

        $srcImg = self::orientGdImage($srcImg, $src);
        if (! imageistruecolor($srcImg)) {
            imagepalettetotruecolor($srcImg);
        }
        imagesavealpha($srcImg, true);

        $w = imagesx($srcImg);
        $h = imagesy($srcImg);
        if ($w > self::MAX_WIDTH) {
            $h = (int) round($h * self::MAX_WIDTH / $w);
            $w = self::MAX_WIDTH;
            $resized = imagecreatetruecolor($w, $h);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $srcImg, 0, 0, 0, 0, $w, $h, imagesx($srcImg), imagesy($srcImg));
            imagedestroy($srcImg);
            $srcImg = $resized;
        }
        imagewebp($srcImg, $dest, self::WEBP_QUALITY);
        imagedestroy($srcImg);
    }

    private static function orientGdImage(\GdImage $img, string $src): \GdImage
    {
        if (mime_content_type($src) !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $img;
        }

        $orientation = (int) (@exif_read_data($src)['Orientation'] ?? 1);
        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => null,
        };
        if ($angle === null) {
            return $img;
        }

        $rotated = imagerotate($img, $angle, 0);
        if ($rotated instanceof \GdImage) {
            imagedestroy($img);

            return $rotated;
        }

        return $img;
    }
}
