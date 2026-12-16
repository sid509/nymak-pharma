<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PageContent;
use App\Support\Html;
use App\Support\ImageUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Editable content slots for public pages. Each page declares its slots in
 * PageContent::SCHEMA (text/textarea/richtext/image/json/toggle); stored rows override the
 * defaults. PageContent::for() is what public controllers consume.
 */
class PageContentController extends Controller
{
    public function index(): Response
    {
        $counts = PageContent::selectRaw('page, count(*) as n')->groupBy('page')->pluck('n', 'page');

        return Inertia::render('Admin/Pages/Index', [
            'pages' => collect(PageContent::PAGE_LABELS)->map(fn ($label, $key) => [
                'key' => $key,
                'label' => $label,
                'fields' => count(PageContent::SCHEMA[$key]),
                'customized' => $counts->get($key, 0),
            ])->values(),
        ]);
    }

    public function edit(string $page): Response
    {
        abort_unless(isset(PageContent::SCHEMA[$page]), 404);

        return Inertia::render('Admin/Pages/Form', [
            'page' => ['key' => $page, 'label' => PageContent::PAGE_LABELS[$page]],
            'fields' => PageContent::fieldsFor($page),
            'values' => PageContent::for($page), // resolved: overrides + defaults
            'stored' => PageContent::where('page', $page)->pluck('value', 'key'),
            // Translations per slot: {key: {fr: {value:…}, es: {value:…}}}
            'i18nValues' => PageContent::where('page', $page)->get()
                ->mapWithKeys(fn ($r) => [$r->key => $r->i18n ?? (object) []]),
        ]);
    }

    public function update(Request $request, string $page): RedirectResponse
    {
        abort_unless(isset(PageContent::SCHEMA[$page]), 404);

        $rules = [];
        foreach (PageContent::SCHEMA[$page] as [$key, , $type]) {
            $rules[$key] = match ($type) {
                'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.ImageUpload::MAX_UPLOAD_KB],
                'json' => ['nullable', 'json', 'max:20000'],
                'textarea' => ['nullable', 'string', 'max:5000'],
                'richtext' => ['nullable', 'string', 'max:100000'],
                'toggle' => ['nullable', 'in:0,1,true,false'],
                default => ['nullable', 'string', 'max:500'],
            };
        }
        $rules['i18n'] = ['sometimes', 'array'];
        $rules['i18n.*'] = ['array'];
        $rules['i18n.*.*'] = ['nullable', 'string', 'max:100000'];
        $rules['journey_partner_logos'] = ['nullable', 'array'];
        $rules['journey_partner_logos.*'] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.ImageUpload::MAX_UPLOAD_KB];
        $rules['remove_journey_partner_logos'] = ['nullable', 'array'];
        $rules['remove_journey_partner_logos.*'] = ['nullable', 'boolean'];
        $rules['journey_partner_logo_names'] = ['nullable', 'array'];
        $rules['journey_partner_logo_names.*'] = ['nullable', 'string', 'max:200'];
        $data = $request->validate($rules);

        if ($page === 'about') {
            $data['journey_partners'] = $this->applyJourneyPartnerLogoChanges($request, $data['journey_partners'] ?? null);
        }

        foreach (PageContent::SCHEMA[$page] as [$key, , $type]) {
            if ($type === 'image') {
                if ($file = $request->file($key)) {
                    $old = PageContent::where('page', $page)->where('key', $key)->value('value');
                    ImageUpload::delete($old);
                    PageContent::updateOrCreate(['page' => $page, 'key' => $key],
                        ['value' => ImageUpload::store($file, 'pages', "{$page}-{$key}")]);
                }

                continue; // no upload → existing image/default stays
            }

            $value = $data[$key] ?? null;
            if ($type === 'toggle') {
                // Always persisted - '0' is a real choice, not "use default".
                $value = in_array($value, ['1', 'true', true, 1], true) ? '1' : '0';
            } elseif ($type === 'richtext') {
                $value = Html::sanitize($value);
            }
            if ($value === null || $value === '') {
                PageContent::where('page', $page)->where('key', $key)->delete();
            } else {
                $row = PageContent::updateOrCreate(['page' => $page, 'key' => $key], ['value' => $value]);

                // Translated text slots - same fall-back rules as the base value.
                if (in_array($type, PageContent::TRANSLATABLE_TYPES, true)) {
                    foreach (['fr', 'es'] as $locale) {
                        $row->setTranslations($locale, ['value' => $request->input("i18n.{$key}.{$locale}")]);
                    }
                    $row->save();
                }
            }
        }

        return redirect()->route('admin.pages.edit', $page)->with('success', 'Page content saved.');
    }

    /** Apply per-partner logo uploads/removals to the submitted journey JSON. */
    private function applyJourneyPartnerLogoChanges(Request $request, ?string $partnersJson): ?string
    {
        $uploads = $request->file('journey_partner_logos', []) ?: [];
        $removals = $request->input('remove_journey_partner_logos', []) ?: [];
        $names = $request->input('journey_partner_logo_names', []) ?: [];
        $indexes = array_unique(array_merge(array_keys($uploads), array_keys($removals), array_keys($names)));
        $operations = [];

        foreach ($indexes as $index) {
            $file = $uploads[$index] ?? null;
            $remove = filter_var($removals[$index] ?? false, FILTER_VALIDATE_BOOLEAN);
            if ($file instanceof UploadedFile || $remove) {
                $operations[$index] = [$file instanceof UploadedFile ? $file : null, $remove];
            }
        }

        if ($operations === []) {
            return $partnersJson;
        }

        $source = $partnersJson ?: json_encode(PageContent::for('about')['journey_partners'] ?? [], JSON_UNESCAPED_SLASHES);
        $partners = json_decode((string) $source, true);
        if (! is_array($partners)) {
            return $partnersJson;
        }

        foreach ($operations as $index => [$file, $remove]) {
            $name = isset($names[$index]) && is_string($names[$index]) ? $names[$index] : null;
            $targetIndex = $this->journeyPartnerIndex($partners, $name, (int) $index);
            if ($targetIndex === null || ! is_array($partners[$targetIndex])) {
                continue;
            }

            $oldPath = $partners[$targetIndex]['image'] ?? null;
            if ($file) {
                $path = ImageUpload::store($file, 'partners', ($partners[$targetIndex]['name'] ?? 'partner').'-logo');
                $this->deleteJourneyPartnerLogo($oldPath);
                $partners[$targetIndex]['image'] = $path;
            } elseif ($remove) {
                unset($partners[$targetIndex]['image']);
                $this->deleteJourneyPartnerLogo($oldPath);
            }
        }

        return json_encode(array_values($partners), JSON_UNESCAPED_SLASHES) ?: $partnersJson;
    }

    private function deleteJourneyPartnerLogo(mixed $path): void
    {
        if (is_string($path) && str_starts_with($path, 'images/partners/')) {
            ImageUpload::delete($path);
        }
    }

    private function journeyPartnerIndex(array $partners, ?string $name, int $fallback): ?int
    {
        if ($name) {
            foreach ($partners as $index => $partner) {
                if (is_array($partner) && ($partner['name'] ?? null) === $name) {
                    return (int) $index;
                }
            }
        }

        return array_key_exists($fallback, $partners) ? $fallback : null;
    }
}
