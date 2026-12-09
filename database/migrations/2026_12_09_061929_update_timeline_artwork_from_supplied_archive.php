<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Apply the newly supplied journey artwork to existing installs. */
    public function up(): void
    {
        $rows = [
            'Expanding across markets' => ['images/journey/expanding-across-markets.webp', null, 'contain'],
            'Establishing our African presence' => ['images/journey/sl-office.webp', 'images/journey/liberia-office.webp', 'cover'],
            'Strengthening our infrastructure' => ['images/journey/strengthening-our-infrastructure.webp', null, 'cover'],
            'Building our own brands' => ['images/journey/building-our-own-brands.webp', null, 'contain'],
        ];

        foreach ($rows as $title => [$image, $image2, $fit]) {
            DB::table('journey_items')->where('title', $title)->update([
                'image' => $image,
                'image_2' => $image2,
                'fit' => $fit,
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Supplied artwork corrections are intentionally not reversed.
    }
};
