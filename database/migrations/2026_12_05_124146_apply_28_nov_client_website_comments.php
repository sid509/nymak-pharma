<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Apply the client's 28.11.2026 factual copy corrections. These are
     * direct corrections rather than editorial experiments, so the affected
     * slots are rewritten even when materialised by an earlier seeder.
     */
    public function up(): void
    {
        $now = now();
        $seedTranslations = require database_path('seeders/i18n/pages.php');

        $copy = [
            ['home', 'stats_containers_label', 'Containers per year'],
            ['home', 'about_p3', 'Among Indian pharmaceutical manufacturers, Nymak is a Government of India certified Star Export House shipping 200+ containers in FY 2023-24, where one team answers for the product, the regulatory, the packaging and the logistics.'],
            ['home', 'quality_body', 'Every batch is analysed by our in-house QC laboratory and released only after QA review. WHO-GMP and ISO 13485:2016 systems are maintained as living, audited processes. It is the discipline drug manufacturing companies in India are expected to show when products travel on documentation alone.'],
            ['about', 'credentials_body', ''],
            ['contact', 'hero_lead', 'Whether you are a distributor, hospital, NGO or health programme, share your requirement with our pharmaceutical company in India: a pharma supplier India relies on and a pharmaceutical exporter India works with across 24+ markets. The fastest way to contact pharmaceutical manufacturer India offices like ours is the enquiry form below.'],
            ['markets.index', 'map_lead', 'Each pin marks a market we supply today: gold for our own offices, blue for ethical markets, green for partner markets.'],
            ['ahmedabad', 'overview_p1', 'Among pharmaceutical companies in Ahmedabad, Nymak Pharma runs its corporate office at 507, The Empire, Sola, S G Highway: the commercial hub where our exports, regulatory affairs, design and accounts teams coordinate every consignment leaving our works at Mundra, around 90 kilometres to the south-west on the Kutch coast. It is the address partners write to, the team that answers, and the point where export orders become registered, documented shipments. Choosing Ahmedabad for the corporate office was deliberate: it places Nymak among the pharmaceutical companies in Gujarat closest to the state\'s export infrastructure, industry bodies and commercial talent, while the works stay minutes from the quayside.'],
        ];

        foreach ($copy as [$page, $key, $value]) {
            $translations = [];
            foreach (['fr', 'es'] as $locale) {
                $translated = $seedTranslations["{$page}.{$key}"][$locale] ?? null;
                if (is_string($translated) && $translated !== '') {
                    $translations[$locale] = ['value' => $translated];
                }
            }

            $attributes = [
                'value' => $value,
                'i18n' => $translations === [] ? null : json_encode($translations),
                'updated_at' => $now,
            ];

            if (DB::table('page_contents')->where('page', $page)->where('key', $key)->exists()) {
                DB::table('page_contents')->where('page', $page)->where('key', $key)->update($attributes);
            } else {
                DB::table('page_contents')->insert([
                    'page' => $page,
                    'key' => $key,
                    'created_at' => $now,
                    ...$attributes,
                ]);
            }
        }

        // Certification labels requested by the client. Rename the two rows
        // whose public names change, then update the canonical seeded rows.
        DB::table('certifications')->where('name', 'Pharmexcil RCMC')
            ->update(['name' => 'Registration cum Membership Certificate', 'updated_at' => $now]);
        DB::table('certifications')->where('name', 'GST Registration')
            ->update(['name' => 'Goods and Services Tax Registration', 'updated_at' => $now]);

        $certifications = [
            ['WHO-GMP Certificate', null, 'Good Manufacturing Practices certification for the pharmaceutical manufacturing facility, covering quality systems, premises and processes.', 'images/certifications/who-gmp.webp', 0],
            ['ISO 13485:2016', 'Quality Management Certificate', 'Quality management system certification covering medical devices and pharmaceutical manufacturing operations.', 'images/certifications/iso.webp', 1],
            ['Star Export House', 'Recognized by Government of India', 'Certificate of Recognition as a Star Export House, awarded for sustained export performance.', 'images/certifications/star-export-house.webp', 2],
            ['Registration cum Membership Certificate', 'Pharmaceuticals Export Promotion Council of India', 'Registration-cum-Membership Certificate with India\'s pharmaceutical export promotion council.', 'images/certifications/rx-india.webp', 3],
            ['Importer-Exporter Code (IEC)', 'Government of India', 'Importer-Exporter Code registration authorising international trade operations.', null, 4],
            ['Goods and Services Tax Registration', 'Government of India', 'Goods and Services Tax registration for Nymak Pharma Private Limited.', null, 5],
        ];

        foreach ($certifications as [$name, $issuer, $description, $image, $sortOrder]) {
            $attributes = [
                'issuer' => $issuer,
                'description' => $description,
                'image' => $image,
                'sort_order' => $sortOrder,
                'updated_at' => $now,
            ];

            if (DB::table('certifications')->where('name', $name)->exists()) {
                DB::table('certifications')->where('name', $name)->update($attributes);
            } else {
                DB::table('certifications')->insert([
                    'name' => $name,
                    'created_at' => $now,
                    ...$attributes,
                ]);
            }
        }

        // The client flagged these timeline visuals as irrelevant. Remove the
        // incorrect imagery now; replacement artwork is being supplied later.
        DB::table('journey_items')
            ->whereIn('title', [
                'Expanding across markets',
                'Diversifying beyond pharmaceuticals',
                'Acquisition of Vifor Pharma',
                'Establishing our African presence',
                'Strengthening our infrastructure',
                'Ahmedabad corporate office',
            ])
            ->update(['image' => null, 'image_2' => null, 'updated_at' => $now]);
    }

    public function down(): void
    {
        // Content corrections are intentionally not reversed.
    }
};
