<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Materialise the replacement artwork and certificate scans supplied by
     * the client. Seeder updates keep fresh installs consistent; this migration
     * applies the same canonical assets to existing production rows.
     */
    public function up(): void
    {
        $now = now();

        $teamPhotos = [
            'ranjit-advani' => 'images/team/ranjit-advani.webp',
            'haresh-advani' => 'images/team/haresh-advani.webp',
            'dimendra-patel' => 'images/team/dimendra-patel.webp',
            'murtuza-naqvi' => 'images/team/murtuza-naqvi.webp',
            'jobe-john' => 'images/team/jobe-john.webp',
            'narendra-hirani' => 'images/team/narendra-hirani.webp',
            'vishal-lalwani' => 'images/team/vishal-lalwani.webp',
            'shivaksh-somani' => 'images/team/shivaksh-somani.webp',
            'dolat-pokar' => 'images/team/dolat-pokar.webp',
            'mehul-j-vaghela' => 'images/team/mehul-j-vaghela.webp',
            'chintan-patel' => 'images/team/chintan-patel.webp',
        ];

        foreach ($teamPhotos as $slug => $photo) {
            DB::table('team_members')->where('slug', $slug)->update([
                'photo' => $photo,
                'updated_at' => $now,
            ]);
        }

        $journeyImages = [
            'Expanding across markets' => [null, null, 'contain'],
            'Expanding our portfolio' => ['images/journey/expanding-our-portfolio.webp', null, 'contain'],
            'Diversifying beyond pharmaceuticals' => ['images/journey/diversifying-beyond-pharmaceuticals.webp', null, 'contain'],
            'Acquisition of Vifor Pharma' => ['images/journey/vifor-pharma.webp', null, 'cover'],
            'Establishing our African presence' => [null, null, 'contain'],
            'Strengthening our infrastructure' => ['images/journey/ahmedabad-office-reception.webp', null, 'cover'],
            'Ahmedabad corporate office' => ['images/journey/ahmedabad-corporate-office.webp', null, 'contain'],
        ];

        foreach ($journeyImages as $title => [$image, $image2, $fit]) {
            DB::table('journey_items')->where('title', $title)->update([
                'image' => $image,
                'image_2' => $image2,
                'fit' => $fit,
                'updated_at' => $now,
            ]);
        }

        $certifications = [
            ['WHO-GMP Certificate', 'Food Safety and Drug Administration, Uttarakhand', 'Good Manufacturing Practices certification covering tablets, capsules, oral liquids, external preparations, injectables, dry syrups and ophthalmic products.', 'images/certifications/who-gmp-certificate.webp', 0],
            ['ISO 13485:2016', 'MQA Certification Services', 'Quality management system certification for medical devices and medical disposables.', 'images/certifications/iso-13485-2016-certificate.webp', 1],
            ['Star Export House', 'Recognized by Government of India', 'Certificate of Recognition as a Star Export House, awarded for sustained export performance.', 'images/certifications/star-export-house.webp', 2],
            ['Registration cum Membership Certificate', 'Pharmaceuticals Export Promotion Council of India', 'Registration-cum-Membership Certificate with India\'s pharmaceutical export promotion council.', 'images/certifications/registration-cum-membership-certificate.webp', 3],
            ['Importer-Exporter Code (IEC)', 'Directorate General of Foreign Trade', 'Importer-Exporter Code registration authorising international trade operations.', 'images/certifications/importer-exporter-code-certificate.webp', 4],
            ['Goods and Services Tax Registration', 'Government of India', 'Goods and Services Tax registration for Nymak Pharma Private Limited.', 'images/certifications/gst-registration-certificate.webp', 5],
            ['Good Distribution Practices (GDP)', 'MQA Certification Services', 'Good Distribution Practices compliance for finished formulations, medical devices and disposables, rapid diagnostic kits, nutraceutical and cosmetic products.', 'images/certifications/gdp-certificate.webp', 6],
            ['FSSAI Central License', 'Food Safety and Standards Authority of India', 'Central license under the FSS Act, 2006 for trading and export operations, valid up to 29 November 2029.', 'images/certifications/fssai-license.webp', 7],
            ['Udyam Registration (MSME)', 'Ministry of Micro, Small and Medium Enterprises', 'Udyam registration certificate recognising Nymak Pharma Private Limited as a micro enterprise.', 'images/certifications/udyam-registration-certificate.webp', 8],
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

        $coreAfrica = [
            'image' => 'images/clients/core-africa-sl-ltd.webp',
            'sort_order' => 12,
            'updated_at' => $now,
        ];

        if (DB::table('client_logos')->where('name', 'Core Africa (SL) Ltd')->exists()) {
            DB::table('client_logos')->where('name', 'Core Africa (SL) Ltd')->update($coreAfrica);
        } else {
            DB::table('client_logos')->insert([
                'name' => 'Core Africa (SL) Ltd',
                'created_at' => $now,
                ...$coreAfrica,
            ]);
        }

        $certificateScans = [
            'cert_who_gmp_image' => 'images/certifications/who-gmp-certificate.webp',
            'cert_iso_image' => 'images/certifications/iso-13485-2016-certificate.webp',
            'cert_gdp_image' => 'images/certifications/gdp-certificate.webp',
            'cert_star_image' => 'images/certifications/star-export-house-certificate.webp',
            'cert_rcmc_image' => 'images/certifications/registration-cum-membership-certificate.webp',
            'cert_iec_image' => 'images/certifications/importer-exporter-code-certificate.webp',
            'cert_gst_image' => 'images/certifications/gst-registration-certificate.webp',
            'cert_udyam_image' => 'images/certifications/udyam-registration-certificate.webp',
            'cert_fssai_image' => 'images/certifications/fssai-license.webp',
        ];

        foreach ($certificateScans as $key => $image) {
            $attributes = [
                'value' => $image,
                'updated_at' => $now,
            ];

            if (DB::table('page_contents')->where('page', 'quality')->where('key', $key)->exists()) {
                DB::table('page_contents')->where('page', 'quality')->where('key', $key)->update($attributes);
            } else {
                DB::table('page_contents')->insert([
                    'page' => 'quality',
                    'key' => $key,
                    'created_at' => $now,
                    ...$attributes,
                ]);
            }
        }

        $partners = json_encode([
            ['name' => 'Coral Marketing'],
            ['name' => 'Core Africa Liberia Inc.', 'image' => 'images/clients/core-africa-liberia-inc.webp'],
            ['name' => 'Core Africa (SL) Ltd', 'image' => 'images/clients/core-africa-sl-ltd.webp'],
        ]);

        $partnerAttributes = [
            'value' => $partners,
            'updated_at' => $now,
        ];

        if (DB::table('page_contents')->where('page', 'about')->where('key', 'journey_partners')->exists()) {
            DB::table('page_contents')->where('page', 'about')->where('key', 'journey_partners')->update($partnerAttributes);
        } else {
            DB::table('page_contents')->insert([
                'page' => 'about',
                'key' => 'journey_partners',
                'created_at' => $now,
                ...$partnerAttributes,
            ]);
        }
    }

    public function down(): void
    {
        // Supplied asset corrections are intentionally not reversed.
    }
};
