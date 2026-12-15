<?php

use App\Support\ClientProductCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Existing installations receive the same client-approved catalogue as
     * fresh seeds. The removed pre-list catalogue is intentionally not
     * reversible because the client file is now the canonical source.
     */
    public function up(): void
    {
        // Production/staging already have their categories. On a fresh install
        // this migration runs before seeding, so the seeder performs the sync
        // immediately after creating those categories.
        if (DB::table('product_categories')->count() > 0) {
            ClientProductCatalog::sync();
        }
    }

    public function down(): void
    {
        // Content corrections are intentionally not reversed.
    }
};
