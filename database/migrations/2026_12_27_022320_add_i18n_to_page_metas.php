<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('page_metas', function (Blueprint $table) {
            $table->json('i18n')->nullable()->after('secondary_keywords');
        });

        // Existing production rows are seeded in English. Fill only missing
        // translation fields so admin-edited base SEO copy is never overwritten.
        $translations = require database_path('seeders/i18n/page-metas.php');

        foreach ($translations as $key => $fields) {
            $row = DB::table('page_metas')->where('key', $key)->first(['id', 'i18n']);
            if (! $row) {
                continue;
            }

            $i18n = json_decode($row->i18n ?: '[]', true) ?: [];
            foreach (['fr', 'es'] as $locale) {
                foreach (['meta_title', 'meta_description'] as $field) {
                    if (($i18n[$locale][$field] ?? null) || empty($fields[$field][$locale])) {
                        continue;
                    }
                    $i18n[$locale][$field] = $fields[$field][$locale];
                }
                if (($i18n[$locale] ?? []) === []) {
                    unset($i18n[$locale]);
                }
            }

            DB::table('page_metas')->where('id', $row->id)->update([
                'i18n' => $i18n === [] ? null : json_encode($i18n, JSON_UNESCAPED_UNICODE),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('page_metas', function (Blueprint $table) {
            $table->dropColumn('i18n');
        });
    }
};
