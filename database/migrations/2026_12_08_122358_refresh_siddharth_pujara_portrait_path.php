<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Move the corrected portrait to a fresh URL so cached copies of the
     * off-centre crop are not reused by the CDN.
     */
    public function up(): void
    {
        DB::table('team_members')->where('slug', 'siddharth-pujara')->update([
            'photo' => 'images/team/siddharth-pujara-v2.webp',
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Content corrections are intentionally not reversed.
    }
};
