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
        $oldAddress = '507, The Empire, Sola, S G Highway';
        $newAddress = '507, The Empire, Sola, Ahmedabad, Gujarat, India';
        $replaceAddress = fn (string $value) => str_replace(
            ["{$oldAddress}, Ahmedabad, Gujarat, India", $oldAddress],
            [$newAddress, $newAddress],
            $value
        );
        $faqAnswer = 'The head office and manufacturing facility sit at Plot No. 22, Phase 3, Port Biz Industrial Park, Kandla-Mundra Highway, Mundra (Kutch), Gujarat. The corporate office is located at 507, The Empire, Sola, Ahmedabad, Gujarat, India, with international offices in the UK, Sierra Leone and Liberia.';
        $faqAnswerTranslations = [
            'fr' => 'Le siège et l’usine se trouvent au Plot No. 22, Phase 3, Port Biz Industrial Park, Kandla-Mundra Highway, Mundra (Kutch), Gujarat. Le bureau corporate est situé au 507, The Empire, Sola, Ahmedabad, Gujarat, India, avec des bureaux internationaux au Royaume-Uni, en Sierra Leone et au Liberia.',
            'es' => 'La sede y la planta de fabricación se encuentran en Plot No. 22, Phase 3, Port Biz Industrial Park, Kandla-Mundra Highway, Mundra (Kutch), Gujarat. La oficina corporativa está ubicada en 507, The Empire, Sola, Ahmedabad, Gujarat, India, con oficinas internacionales en el Reino Unido, Sierra Leona y Liberia.',
        ];

        $faqAttributes = [
            'category' => 'General',
            'answer' => $faqAnswer,
            'sort_order' => 2,
            'updated_at' => $now,
        ];

        DB::table('faqs')->where('question', 'Where is Nymak Pharma located?')
            ->get()
            ->each(function ($faq) use ($faqAttributes, $faqAnswerTranslations) {
                $i18n = $faq->i18n ? json_decode($faq->i18n, true) : [];
                $i18n = is_array($i18n) ? $i18n : [];

                foreach ($faqAnswerTranslations as $locale => $answer) {
                    if (! isset($i18n[$locale]) || ! is_array($i18n[$locale])) {
                        $i18n[$locale] = [];
                    }
                    $i18n[$locale]['answer'] = $answer;
                }

                DB::table('faqs')->where('id', $faq->id)->update([
                    ...$faqAttributes,
                    'i18n' => json_encode($i18n, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]);
            });

        DB::table('site_settings')
            ->where('key', 'offices')
            ->get()
            ->each(function ($setting) use ($now, $replaceAddress) {
                DB::table('site_settings')->where('id', $setting->id)->update([
                    'value' => $replaceAddress((string) $setting->value),
                    'updated_at' => $now,
                ]);
            });

        DB::table('page_contents')
            ->where('page', 'ahmedabad')
            ->where('key', 'overview_p1')
            ->orderBy('id')
            ->get()
            ->each(function ($row) use ($now, $replaceAddress) {
                $i18n = $row->i18n ? json_decode($row->i18n, true) : null;

                if (is_array($i18n)) {
                    array_walk_recursive($i18n, function (&$leaf) use ($replaceAddress) {
                        if (is_string($leaf)) {
                            $leaf = $replaceAddress($leaf);
                        }
                    });
                }

                DB::table('page_contents')->where('id', $row->id)->update([
                    'value' => $replaceAddress((string) $row->value),
                    'i18n' => is_array($i18n) ? json_encode($i18n) : $row->i18n,
                    'updated_at' => $now,
                ]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Factual address corrections are intentionally not reversed.
    }
};
