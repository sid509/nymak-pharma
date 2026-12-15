<?php

use App\Support\ProductCatalogTranslations;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Rebuild product translations after replacing the catalogue so stale
     * names/groups from the removed products cannot leak into FR/ES pages.
     */
    public function up(): void
    {
        if (DB::table('products')->count() > 0) {
            DB::table('products')->update(['i18n' => null]);
            ProductCatalogTranslations::apply();
        }
    }

    public function down(): void
    {
        // Content corrections are intentionally not reversed.
    }
};
