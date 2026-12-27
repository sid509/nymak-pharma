#!/usr/bin/env php
<?php

/**
 * Generate downscaled WebP derivatives and a compact image manifest for the
 * responsive-image helper. Derivatives are deterministic (`name-320w.webp`)
 * so the manifest only needs to store intrinsic dimensions and widths.
 *
 * Usage: php scripts/generate-responsive-images.php
 */

use App\Support\ResponsiveImages;

require dirname(__DIR__).'/vendor/autoload.php';

$root = dirname(__DIR__);
$sourceRoot = $root.'/public/images';
$manifestPath = $root.'/resources/js/generated/responsive-images.json';

if (! is_dir(dirname($manifestPath))) {
    mkdir(dirname($manifestPath), 0755, true);
}

// Build-time image metadata must be deterministic on the git-deployed server.
// Tracked source assets go into the committed manifest. Untracked files under
// public/images are genuine admin uploads on the server (and disposable test
// files locally); scan them into the runtime overlay so existing production
// uploads become responsive without making the committed manifest machine-
// or test-dependent.
$scanImages = function () use ($sourceRoot): array {
    if (! is_dir($sourceRoot)) {
        return [];
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($sourceRoot, FilesystemIterator::SKIP_DOTS)
    );

    return array_map(fn ($file) => str_replace('\\', '/', $file->getPathname()), iterator_to_array($iterator));
};

$generateEntries = function (array $paths, int &$skipped) use ($root): array {
    $entries = [];

    foreach ($paths as $path) {
        if (! preg_match('/\.(webp|png|jpe?g)$/i', $path) || preg_match('/-\d+w\.webp$/i', $path)) {
            continue;
        }

        $relative = str_replace('\\', '/', substr($path, strlen($root.'/public/')));
        $entry = ResponsiveImages::generate($path);
        if (! $entry) {
            $skipped++;

            continue;
        }

        $entries[$relative] = $entry;
    }

    ksort($entries);

    return $entries;
};

$trackedFiles = [];
exec(sprintf('git -C %s ls-files -- public/images 2>/dev/null', escapeshellarg($root)), $trackedFiles, $trackedExit);

$trackedPaths = [];
if ($trackedExit === 0) {
    foreach ($trackedFiles as $file) {
        $trackedPaths[$root.'/'.$file] = true;
    }
}

$allPaths = $scanImages();
$trackedImagePaths = $trackedPaths !== []
    ? array_keys($trackedPaths)
    : $allPaths;

$skipped = 0;
$manifest = $generateEntries($trackedImagePaths, $skipped);

$runtimeManifest = [];
if ($trackedPaths !== []) {
    $untrackedPaths = array_values(array_filter(
        $allPaths,
        fn (string $path) => ! isset($trackedPaths[$path])
    ));
    $runtimeManifest = $generateEntries($untrackedPaths, $skipped);

    $runtimeManifestPath = $root.'/storage/app/responsive-images.json';
    if (! is_dir(dirname($runtimeManifestPath))) {
        mkdir(dirname($runtimeManifestPath), 0755, true);
    }
    file_put_contents(
        $runtimeManifestPath,
        json_encode($runtimeManifest, JSON_UNESCAPED_SLASHES)."\n"
    );
}

ksort($manifest);
file_put_contents(
    $manifestPath,
    json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)."\n"
);

printf(
    "%d tracked images synchronized · %d runtime uploads synchronized · %d skipped · manifest %s\n",
    count($manifest),
    count($runtimeManifest),
    $skipped,
    str_replace($root.'/', '', $manifestPath)
);
