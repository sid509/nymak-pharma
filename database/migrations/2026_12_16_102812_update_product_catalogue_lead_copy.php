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
        $now = now();
        $lead = 'Every product we supply in this category, with the key specifications buyers need.';
        $translations = [
            'fr' => 'Chaque produit que nous fournissons dans cette catégorie, avec les spécifications essentielles pour les acheteurs.',
            'es' => 'Cada producto que suministramos en esta categoría, con las especificaciones clave para los compradores.',
        ];

        $row = DB::table('page_contents')
            ->where('page', 'products.catalogue')
            ->where('key', 'lead')
            ->first();
        $i18n = $row?->i18n ? json_decode($row->i18n, true) : [];
        $i18n = is_array($i18n) ? $i18n : [];

        foreach ($translations as $locale => $value) {
            if (! isset($i18n[$locale]) || ! is_array($i18n[$locale])) {
                $i18n[$locale] = [];
            }
            $i18n[$locale]['value'] = $value;
        }

        $attributes = [
            'value' => $lead,
            'i18n' => json_encode($i18n, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_at' => $now,
        ];

        if ($row) {
            DB::table('page_contents')->where('id', $row->id)->update($attributes);
        } else {
            DB::table('page_contents')->insert([
                'page' => 'products.catalogue',
                'key' => 'lead',
                'created_at' => $now,
                ...$attributes,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Copy corrections are intentionally not reversed.
    }
};
