<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\Market;
use App\Models\PageContent;
use App\Models\Post;
use App\Models\ProductCategory;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Support\ProductCatalogTranslations;
use Illuminate\Database\Seeder;

/**
 * Seeds baseline FR/ES translations for all public content:
 *
 *   - PageContent slots (materialises schema-default rows where absent)
 *   - Categories, markets, posts, FAQs, team members, testimonials
 *   - Products: authored descriptions + therapeutic-group dictionary +
 *     a rule translator for "<Molecule> <Form>" pharma names
 *
 * Authored translations live in database/seeders/i18n/*.php so they can be
 * reviewed/edited like content, and admins can refine any value from the
 * panel afterwards. Re-running is idempotent: values are overwritten, not
 * duplicated. English fallbacks always apply for anything left blank.
 */
class ContentTranslationsSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedPages();
        $this->seedModels();
        $this->seedProducts();
    }

    // ── Page content ────────────────────────────────────────────────

    private function seedPages(): void
    {
        $translations = require database_path('seeders/i18n/pages.php');
        $schema = collect((new \ReflectionClassConstant(PageContent::class, 'SCHEMA'))->getValue())
            ->mapWithKeys(fn ($fields, $page) => [$page => collect($fields)->keyBy(0)]);

        foreach ($translations as $slot => $locales) {
            // Page keys can contain dots (products.index, team.index); find
            // the schema page that prefixes this slot.
            $page = $schema->keys()->first(fn ($p) => str_starts_with($slot, $p.'.'));
            $key = $page ? substr($slot, strlen($page) + 1) : null;
            $field = $key ? $schema->get($page)?->get($key) : null;
            if (! $field) {
                $this->command?->warn("Unknown page slot skipped: {$slot}");

                continue;
            }

            // Materialise the row with its English default if it isn't in the
            // DB yet, so translations have somewhere to live.
            $row = PageContent::firstOrCreate(
                ['page' => $page, 'key' => $key],
                ['value' => is_string($field[3]) ? $field[3] : json_encode($field[3])]
            );

            foreach (['fr', 'es'] as $locale) {
                if (! isset($locales[$locale])) {
                    continue;
                }
                $v = $locales[$locale];
                // JSON slots: write the encoded array straight into i18n;
                // Html::sanitize inside setTranslations would entity-encode
                // the quotes and break json_decode in PageContent::for().
                if ($field[2] === 'json') {
                    $i18n = $row->i18n ?? [];
                    $i18n[$locale] = array_merge($i18n[$locale] ?? [], [
                        'value' => json_encode($v, JSON_UNESCAPED_UNICODE),
                    ]);
                    $row->i18n = $i18n;
                } else {
                    $row->setTranslations($locale, ['value' => is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : $v]);
                }
            }
            $row->save();
        }
    }

    // ── Model records ───────────────────────────────────────────────

    private function seedModels(): void
    {
        $map = require database_path('seeders/i18n/models.php');
        $classes = [
            'ProductCategory' => [ProductCategory::class, 'slug'],
            'Market' => [Market::class, 'slug'],
            'Post' => [Post::class, 'slug'],
            'Faq' => [Faq::class, 'id'],
            'TeamMember' => [TeamMember::class, 'slug'],
            'Testimonial' => [Testimonial::class, 'id'],
        ];

        foreach ($map as $model => $records) {
            [$class, $idField] = $classes[$model];
            foreach ($records as $id => $fields) {
                $row = $class::where($idField, $id)->first();
                if (! $row) {
                    $this->command?->warn("{$model} not found: {$id}");

                    continue;
                }
                foreach (['fr', 'es'] as $locale) {
                    $row->setTranslations($locale, collect($fields)
                        ->mapWithKeys(fn ($v, $f) => [$f => $v[$locale] ?? null])
                        ->filter()->all());
                }
                $row->save();
            }
        }
    }

    // ── Products ────────────────────────────────────────────────────

    private function seedProducts(): void
    {
        ProductCatalogTranslations::apply();
    }
}
