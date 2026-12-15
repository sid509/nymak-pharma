<?php

namespace App\Support;

use App\Models\Product;

class ProductCatalogTranslations
{
    /**
     * Seed baseline FR/ES product translations. English base values remain the
     * canonical client-approved catalogue data.
     */
    public static function apply(): void
    {
        $data = require database_path('seeders/i18n/products.php');
        [$groups, $descriptions, $names] = [$data['groups'], $data['descriptions'], $data['names']];

        foreach (Product::all() as $product) {
            foreach (['fr', 'es'] as $locale) {
                $fields = [
                    'name' => $names[$product->name][$locale] ?? static::pharmaName($product->name, $locale),
                    'therapeutic_group' => $groups[$product->therapeutic_group][$locale] ?? null,
                ];
                if (isset($descriptions[$product->slug])) {
                    $fields['description'] = $descriptions[$product->slug][$locale];
                }
                $product->setTranslations($locale, array_filter($fields));
            }
            $product->save();
        }
    }

    // ── Pharma name rule translator ─────────────────────────────────
    // "<Molecule(s)> <Form>" → local convention. Molecule stems are
    // substituted per INN spelling; anything unmapped stays in English INN
    // (internationally understood). Salt names flip to "<salt> de <molecule>".

    private static function pharmaName(string $en, string $locale): string
    {
        // Explicit multi-word compounds first.
        foreach (static::compounds($locale) as $needle => $out) {
            if (stripos($en, $needle) !== false) {
                return $out;
            }
        }

        foreach (static::forms($locale) as $suffix => $tpl) {
            if (preg_match('/\b'.preg_quote($suffix, '/').'$/i', $en)) {
                $mol = trim(substr($en, 0, strlen($en) - strlen($suffix)));

                return sprintf($tpl, static::molecule($mol, $locale));
            }
        }

        return static::molecule($en, $locale); // no form suffix; translate stems only
    }

    private static function forms(string $locale): array
    {
        return $locale === 'fr' ? [
            'Ophthalmic Solution' => 'Solution ophtalmique de %s',
            'Ophthalmic Suspension' => 'Suspension ophtalmique de %s',
            'Respiratory Solution' => 'Solution respiratoire de %s',
            'Respiratory Suspension' => 'Suspension respiratoire de %s',
            'Inhalation Preparation' => 'Préparation pour inhalation de %s',
            'Cream' => 'Crème de %s',
            'Gel' => 'Gel de %s',
            'Ointment' => 'Pommade de %s',
            'Sublingual Tablets' => 'Comprimés sublinguaux de %s',
            'Dispersible Tablets' => 'Comprimés dispersibles de %s',
            'Extended-Release Tablets' => 'Comprimés à libération prolongée de %s',
            'Paediatric Tablets' => 'Comprimés pédiatriques de %s',
            'SR Capsules' => 'Gélules à libération prolongée de %s',
            'Intravenous Infusion' => 'Perfusion intraveineuse de %s',
            'Infusion' => 'Perfusion de %s',
            'for Oral Suspension' => '%s pour suspension orale',
            'Oral Suspension' => 'Suspension orale de %s',
            'Oral Solution' => 'Solution orale de %s',
            'for Injection' => '%s pour injection',
            'Injection' => 'Injection de %s',
            'Tablets' => 'Comprimés de %s',
            'Capsules' => 'Gélules de %s',
            'Suspension' => 'Suspension de %s',
            'Syrup' => 'Sirop de %s',
            'Drops' => 'Gouttes de %s',
            'Sachet' => 'Sachet de %s',
        ] : [
            'Ophthalmic Solution' => 'Solución oftálmica de %s',
            'Ophthalmic Suspension' => 'Suspensión oftálmica de %s',
            'Respiratory Solution' => 'Solución respiratoria de %s',
            'Respiratory Suspension' => 'Suspensión respiratoria de %s',
            'Inhalation Preparation' => 'Preparación para inhalación de %s',
            'Cream' => 'Crema de %s',
            'Gel' => 'Gel de %s',
            'Ointment' => 'Pomada de %s',
            'Sublingual Tablets' => 'Comprimidos sublinguales de %s',
            'Dispersible Tablets' => 'Comprimidos dispersables de %s',
            'Extended-Release Tablets' => 'Comprimidos de liberación prolongada de %s',
            'Paediatric Tablets' => 'Comprimidos pediátricos de %s',
            'SR Capsules' => 'Cápsulas de liberación prolongada de %s',
            'Intravenous Infusion' => 'Perfusión intravenosa de %s',
            'Infusion' => 'Perfusión de %s',
            'for Oral Suspension' => '%s para suspensión oral',
            'Oral Suspension' => 'Suspensión oral de %s',
            'Oral Solution' => 'Solución oral de %s',
            'for Injection' => '%s para inyección',
            'Injection' => 'Inyección de %s',
            'Tablets' => 'Comprimidos de %s',
            'Capsules' => 'Cápsulas de %s',
            'Suspension' => 'Suspensión de %s',
            'Syrup' => 'Jarabe de %s',
            'Drops' => 'Gotas de %s',
            'Sachet' => 'Sobre de %s',
        ];
    }

    private static function compounds(string $locale): array
    {
        // Whole-phrase replacements: order matters (longest first).
        return $locale === 'fr' ? [
            "Multiple Electrolytes 'P' & Dextrose Intravenous Infusion" => 'Perfusion intraveineuse de multi-électrolytes « P » et glucose',
            "Multiple Electrolytes 'G' & Dextrose Intravenous Infusion" => 'Perfusion intraveineuse de multi-électrolytes « G » et glucose',
            "Multiple Electrolytes 'M' & Dextrose Intravenous Infusion" => 'Perfusion intraveineuse de multi-électrolytes « M » et glucose',
            "Multiple Electrolytes 'E' & Dextrose Intravenous Infusion" => 'Perfusion intraveineuse de multi-électrolytes « E » et glucose',
            'Multiple electrolytes ‘P’ & Dextrose Intravenous Infusion' => 'Perfusion intraveineuse de multi-électrolytes « P » et glucose',
            'Multiple electrolyte ‘G’ & Dextrose Intravenous Infusion' => 'Perfusion intraveineuse de multi-électrolytes « G » et glucose',
            'Multiple electrolyte ‘M’ & Dextrose Intravenous Infusion' => 'Perfusion intraveineuse de multi-électrolytes « M » et glucose',
            'Multiple electrolytes ‘E’ & Dextrose Intravenous Infusion' => 'Perfusion intraveineuse de multi-électrolytes « E » et glucose',
            'Sodium chloride Intravenous Infusion' => 'Perfusion intraveineuse de chlorure de sodium',
            'α - ß Arteether Injection' => "Injection d'α-β arteether",
            'Quinine Dihydrochloride Sterile Concentrate' => 'Concentré stérile de dichlorhydrate de quinine',
            'Menadione Sodium Bisulphite Injection' => 'Injection de bisulfite sodique de ménadione',
            'Sodium Feredetate Oral Solution' => 'Solution orale de férédétate de sodium',
            'Dexamethasone Sodium Phosphate Injection' => 'Injection de phosphate sodique de dexaméthasone',
            'Atropine Sulphate Injection' => "Injection de sulfate d'atropine",
            'Sodium Chloride and Dextrose Intravenous Infusion' => 'Perfusion intraveineuse de chlorure de sodium et glucose',
            'Ferrous Sulphate + Folic Acid Syrup' => 'Sirop de sulfate ferreux + acide folique',
            'Dextromethorphan, Phenylephrine & Chlorpheniramine Syrup' => 'Sirop de dextrométhorphane, phényléphrine et chlorphéniramine',
            'Aluminium Hydroxide + Magnesium Trisilicate Tablets' => "Comprimés d'hydroxyde d'aluminium + trisilicate de magnésium",
            'Enteric Coated Rabeprazole and Domperidone SR Capsules' => 'Gélules LP de rabéprazole gastrorésistant et dompéridone',
            'Bupivacaine Hydrochloride in Dextrose Injection' => 'Injection de chlorhydrate de bupivacaïne dans le glucose',
            'Vitamin B Complex Injection' => 'Injection de complexe vitamine B',
            'Multivitamin Mineral Syrup' => 'Sirop multivitamines-minéraux',
            'Multivitamin Mineral Lysine Drops' => 'Gouttes de multivitamines-minéraux-lysine',
            'α-β Arteether Injection' => "Injection d'α-β arteether",
            'Cetirizine Di-hydrochloride Tablets' => 'Comprimés de dichlorhydrate de cétirizine',
        ] : [
            "Multiple Electrolytes 'P' & Dextrose Intravenous Infusion" => 'Perfusión intravenosa de multielectrolitos « P » y glucosa',
            "Multiple Electrolytes 'G' & Dextrose Intravenous Infusion" => 'Perfusión intravenosa de multielectrolitos « G » y glucosa',
            "Multiple Electrolytes 'M' & Dextrose Intravenous Infusion" => 'Perfusión intravenosa de multielectrolitos « M » y glucosa',
            "Multiple Electrolytes 'E' & Dextrose Intravenous Infusion" => 'Perfusión intravenosa de multielectrolitos « E » y glucosa',
            'Multiple electrolytes ‘P’ & Dextrose Intravenous Infusion' => 'Perfusión intravenosa de multielectrolitos « P » y glucosa',
            'Multiple electrolyte ‘G’ & Dextrose Intravenous Infusion' => 'Perfusión intravenosa de multielectrolitos « G » y glucosa',
            'Multiple electrolyte ‘M’ & Dextrose Intravenous Infusion' => 'Perfusión intravenosa de multielectrolitos « M » y glucosa',
            'Multiple electrolytes ‘E’ & Dextrose Intravenous Infusion' => 'Perfusión intravenosa de multielectrolitos « E » y glucosa',
            'Sodium chloride Intravenous Infusion' => 'Perfusión intravenosa de cloruro de sodio',
            'α - ß Arteether Injection' => 'Inyección de α-β arteéter',
            'Quinine Dihydrochloride Sterile Concentrate' => 'Concentrado estéril de diclorhidrato de quinina',
            'Menadione Sodium Bisulphite Injection' => 'Inyección de bisulfito sódico de menadiona',
            'Sodium Feredetate Oral Solution' => 'Solución oral de feredetato de sodio',
            'Dexamethasone Sodium Phosphate Injection' => 'Inyección de fosfato sódico de dexametasona',
            'Atropine Sulphate Injection' => 'Inyección de sulfato de atropina',
            'Sodium Chloride and Dextrose Intravenous Infusion' => 'Perfusión intravenosa de cloruro de sodio y glucosa',
            'Ferrous Sulphate + Folic Acid Syrup' => 'Jarabe de sulfato ferroso + ácido fólico',
            'Dextromethorphan, Phenylephrine & Chlorpheniramine Syrup' => 'Jarabe de dextrometorfano, fenilefrina y clorfeniramina',
            'Aluminium Hydroxide + Magnesium Trisilicate Tablets' => 'Comprimidos de hidróxido de aluminio + trisilicato de magnesio',
            'Enteric Coated Rabeprazole and Domperidone SR Capsules' => 'Cápsulas LP de rabeprazol con cubierta entérica y domperidona',
            'Bupivacaine Hydrochloride in Dextrose Injection' => 'Inyección de clorhidrato de bupivacaína en glucosa',
            'Vitamin B Complex Injection' => 'Inyección de complejo de vitamina B',
            'Multivitamin Mineral Syrup' => 'Jarabe de multivitaminas-minerales',
            'Multivitamin Mineral Lysine Drops' => 'Gotas de multivitaminas-minerales-lisina',
            'α-β Arteether Injection' => 'Inyección de α-β arteéter',
            'Cetirizine Di-hydrochloride Tablets' => 'Comprimidos de diclorhidrato de cetirizina',
        ];
    }

    private static function molecule(string $en, string $locale): string
    {
        // Salt flips: "Quinine Sulphate" → "Sulfate de quinine".
        foreach (static::salts($locale) as $salt => $tpl) {
            if (preg_match('/\b'.preg_quote($salt, '/').'$/i', $en)) {
                $mol = trim(substr($en, 0, strlen($en) - strlen($salt)));
                if ($mol !== '' && ! preg_match('/\d/', $mol)) {
                    return sprintf($tpl, static::stems($mol, $locale));
                }
            }
        }

        return static::stems($en, $locale);
    }

    private static function salts(string $locale): array
    {
        return $locale === 'fr' ? [
            'Dihydrochloride' => 'Dichlorhydrate de %s',
            'Hydrochloride' => 'Chlorhydrate de %s',
            'Phosphate' => 'Phosphate de %s',
            'Sulphate' => 'Sulfate de %s',
            'Citrate' => 'Citrate de %s',
            'Stearate' => 'Stéarate de %s',
            'Potassium' => 'Potassium de %s',
            'Sodium' => '%s sodique',
            'Magnesium' => 'Magnésium %s',
        ] : [
            'Dihydrochloride' => 'Diclorhidrato de %s',
            'Hydrochloride' => 'Clorhidrato de %s',
            'Phosphate' => 'Fosfato de %s',
            'Sulphate' => 'Sulfato de %s',
            'Citrate' => 'Citrato de %s',
            'Stearate' => 'Estearato de %s',
            'Potassium' => 'Potasio de %s',
            'Sodium' => '%s sódico',
            'Magnesium' => 'Magnesio %s',
        ];
    }

    private static function stems(string $en, string $locale): string
    {
        static $dicts = [];
        $dicts[$locale] ??= require database_path("seeders/i18n/stems.{$locale}.php");

        $out = ' '.$en.' ';
        foreach ($dicts[$locale] as $enStem => $local) {
            $out = preg_replace('/\b'.preg_quote($enStem, '/').'\b/u', $local, $out);
        }
        // Word joiners
        $out = str_ireplace(' and ', $locale === 'fr' ? ' et ' : ' y ', $out);

        return trim($out);
    }
}
