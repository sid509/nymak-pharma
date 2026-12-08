<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Remove the team profile requested by the client from existing installs.
     */
    public function up(): void
    {
        DB::table('team_members')->where('slug', 'hitesh-asnani')->delete();
    }

    public function down(): void
    {
        // Content removals are intentionally not reversed.
    }
};
