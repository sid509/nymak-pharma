<?php

namespace Tests\Unit;

use App\Support\ImageUpload;
use App\Support\ResponsiveImages;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ImageUploadTest extends TestCase
{
    #[Test]
    public function delete_preserves_committed_seed_assets(): void
    {
        ImageUpload::delete('images/hero/facility-aerial.webp');

        $this->assertFileExists(public_path('images/hero/facility-aerial.webp'));
    }

    #[Test]
    public function delete_removes_uploaded_pattern_files(): void
    {
        $path = public_path('images/test-upload-Ab12Cd.webp');
        touch($path);

        ImageUpload::delete('images/test-upload-Ab12Cd.webp');

        $this->assertFileDoesNotExist($path);
    }

    #[Test]
    public function store_generates_responsive_derivatives_and_delete_cleans_them(): void
    {
        $webPath = ImageUpload::store(UploadedFile::fake()->image('pipeline.jpg', 1200, 800), 'test');

        try {
            $entry = ResponsiveImages::uploadedManifest()[$webPath] ?? null;
            $this->assertNotNull($entry, 'upload metadata should be shared with ResponsiveImage');
            $this->assertSame([1200, 800], array_slice($entry, 0, 2));
            $this->assertContains(320, $entry[2]);
            $this->assertContains(640, $entry[2]);
            $this->assertContains(960, $entry[2]);
            $this->assertFileExists(public_path(str_replace('.webp', '-320w.webp', $webPath)));
        } finally {
            ImageUpload::delete($webPath);
        }

        $this->assertFileDoesNotExist(public_path($webPath));
        $this->assertFileDoesNotExist(public_path(str_replace('.webp', '-320w.webp', $webPath)));
        $this->assertArrayNotHasKey($webPath, ResponsiveImages::uploadedManifest());
    }

    #[Test]
    public function delete_ignores_paths_outside_managed_dirs_and_nulls(): void
    {
        ImageUpload::delete(null);
        ImageUpload::delete('../secret.webp');
        ImageUpload::delete('other/foo.webp');

        $this->addToAssertionCount(1);
    }
}
