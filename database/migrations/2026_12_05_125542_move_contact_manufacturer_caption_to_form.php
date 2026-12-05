<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $rows = [
            'hero_lead' => [
                'Whether you are a distributor, hospital, NGO or health programme, share your requirement with our pharmaceutical company in India: a pharma supplier India relies on and a pharmaceutical exporter India works with across 24+ markets.',
                'Distributeur, hôpital, ONG ou programme de santé : partagez votre besoin avec notre société pharmaceutique en Inde, un fournisseur pharma sur lequel l’Inde compte et un exportateur pharmaceutique avec lequel l’Inde travaille sur plus de 24 marchés.',
                'Distribuidor, hospital, ONG o programa de salud: comparta su requisito con nuestra compañía farmacéutica en la India, un proveedor farma en el que la India confía y un exportador farmacéutico con el que la India trabaja en más de 24 mercados.',
            ],
            'form_lead' => [
                'The fastest way to contact pharmaceutical manufacturer in India is the enquiry form below.',
                'Le moyen le plus rapide de contacter un fabricant pharmaceutique en Inde est le formulaire ci-dessous.',
                'La forma más rápida de contactar con un fabricante farmacéutico en la India es el formulario de abajo.',
            ],
        ];

        foreach ($rows as $key => [$value, $fr, $es]) {
            $attributes = [
                'value' => $value,
                'i18n' => json_encode([
                    'fr' => ['value' => $fr],
                    'es' => ['value' => $es],
                ]),
                'updated_at' => $now,
            ];

            if (DB::table('page_contents')->where('page', 'contact')->where('key', $key)->exists()) {
                DB::table('page_contents')->where('page', 'contact')->where('key', $key)->update($attributes);
            } else {
                DB::table('page_contents')->insert([
                    'page' => 'contact',
                    'key' => $key,
                    'created_at' => $now,
                    ...$attributes,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Copy placement correction is intentionally not reversed.
    }
};
