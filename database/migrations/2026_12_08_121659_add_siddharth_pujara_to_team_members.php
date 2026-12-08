<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add the supplied Digital Marketing Executive profile to existing installs.
     */
    public function up(): void
    {
        $now = now();

        $attributes = [
            'slug' => 'siddharth-pujara',
            'role' => 'Digital Marketing Executive',
            'photo' => 'images/team/siddharth-pujara.webp',
            'bio' => 'Siddharth Pujara is a Digital Marketing Executive at Nymak Pharma, handling the company\'s social media presence, content creation, and brand communication across digital platforms. He focuses on building brand visibility, creating engaging content, managing social media activities, and driving digital lead generation to support the company\'s marketing and business growth objectives.',
            'is_leadership' => false,
            'sort_order' => 12,
            'updated_at' => $now,
        ];

        if (DB::table('team_members')->where('slug', 'siddharth-pujara')->exists()) {
            DB::table('team_members')->where('slug', 'siddharth-pujara')->update($attributes);
        } else {
            DB::table('team_members')->insert([
                'name' => 'Mr. Siddharth Pujara',
                'created_at' => $now,
                ...$attributes,
            ]);
        }
    }

    public function down(): void
    {
        // Content additions are intentionally not reversed.
    }
};
