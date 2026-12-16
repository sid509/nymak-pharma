<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $logo = 'images/clients/coral-marketing.webp';
        $defaultPartners = [
            ['name' => 'Coral Marketing', 'image' => $logo],
            ['name' => 'Core Africa Liberia Inc.', 'image' => 'images/clients/core-africa-liberia-inc.webp'],
            ['name' => 'Core Africa (SL) Ltd', 'image' => 'images/clients/core-africa-sl-ltd.webp'],
        ];

        $row = DB::table('page_contents')
            ->where('page', 'about')
            ->where('key', 'journey_partners')
            ->first();

        if (! $row) {
            DB::table('page_contents')->insert([
                'page' => 'about',
                'key' => 'journey_partners',
                'value' => json_encode($defaultPartners, JSON_UNESCAPED_SLASHES),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return;
        }

        $partners = json_decode((string) $row->value, true);
        if (! is_array($partners)) {
            $partners = $defaultPartners;
        }

        $found = false;
        foreach ($partners as &$partner) {
            if (is_array($partner) && ($partner['name'] ?? null) === 'Coral Marketing') {
                $partner['image'] = $logo;
                $found = true;
            }
        }
        unset($partner);

        if (! $found) {
            array_unshift($partners, ['name' => 'Coral Marketing', 'image' => $logo]);
        }

        DB::table('page_contents')->where('id', $row->id)->update([
            'value' => json_encode(array_values($partners), JSON_UNESCAPED_SLASHES),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Supplied logo corrections are intentionally not reversed.
    }
};
