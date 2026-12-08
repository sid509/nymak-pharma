<?php

namespace Database\Seeders;

use App\Models\Certification;
use Illuminate\Database\Seeder;

class CertificationSeeder extends Seeder
{
    public function run(): void
    {
        $certifications = [
            ['WHO-GMP Certificate', 'Food Safety and Drug Administration, Uttarakhand',
                'Good Manufacturing Practices certification covering tablets, capsules, oral liquids, external preparations, injectables, dry syrups and ophthalmic products.',
                'images/certifications/who-gmp-certificate.webp'],
            ['ISO 13485:2016', 'MQA Certification Services',
                'Quality management system certification for medical devices and medical disposables.',
                'images/certifications/iso-13485-2016-certificate.webp'],
            ['Star Export House', 'Recognized by Government of India',
                'Certificate of Recognition as a Star Export House, awarded for sustained export performance.',
                'images/certifications/star-export-house.webp'],
            ['Registration cum Membership Certificate', 'Pharmaceuticals Export Promotion Council of India',
                'Registration-cum-Membership Certificate with India\'s pharmaceutical export promotion council.',
                'images/certifications/registration-cum-membership-certificate.webp'],
            ['Importer-Exporter Code (IEC)', 'Directorate General of Foreign Trade',
                'Importer-Exporter Code registration authorising international trade operations.',
                'images/certifications/importer-exporter-code-certificate.webp'],
            ['Goods and Services Tax Registration', 'Government of India',
                'Goods and Services Tax registration for Nymak Pharma Private Limited.',
                'images/certifications/gst-registration-certificate.webp'],
            ['Good Distribution Practices (GDP)', 'MQA Certification Services',
                'Good Distribution Practices compliance for finished formulations, medical devices and disposables, rapid diagnostic kits, nutraceutical and cosmetic products.',
                'images/certifications/gdp-certificate.webp'],
            ['FSSAI Central License', 'Food Safety and Standards Authority of India',
                'Central license under the FSS Act, 2006 for trading and export operations, valid up to 29 November 2029.',
                'images/certifications/fssai-license.webp'],
            ['Udyam Registration (MSME)', 'Ministry of Micro, Small and Medium Enterprises',
                'Udyam registration certificate recognising Nymak Pharma Private Limited as a micro enterprise.',
                'images/certifications/udyam-registration-certificate.webp'],
        ];

        // Keyed on name so re-seeding updates in place instead of duplicating.
        foreach ($certifications as $i => [$name, $issuer, $description, $image]) {
            Certification::updateOrCreate(['name' => $name], [
                'issuer' => $issuer,
                'description' => $description,
                'image' => $image,
                'sort_order' => $i,
            ]);
        }
    }
}
