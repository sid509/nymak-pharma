<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Support\ImageUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Company facts (identity, NAP, socials, stats, offices) - stored overrides
 * merged over config/nymak.php defaults via SiteSetting::merged().
 */
class SiteSettingsController extends Controller
{
    public function edit(): Response
    {
        $merged = SiteSetting::merged();

        return Inertia::render('Admin/Settings/Form', [
            // input names are underscored (address_street) - JSON posts don't
            // parse bracket syntax; mapped back to dotted keys on save.
            'fields' => collect(SiteSetting::FIELDS)->map(fn ($f, $key) => [
                'name' => str_replace('.', '_', $key),
                'label' => $f[0], 'type' => $f[1] === 'json' ? 'textarea' : $f[1],
                'help' => $f[2] ?? null, 'rows' => $f[1] === 'json' ? 10 : null,
                'value' => $f[1] === 'json'
                    ? json_encode(Arr::get($merged, $key), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
                    : Arr::get($merged, $key),
            ])->values(),
            'offices' => Arr::get($merged, 'offices', []),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [];
        foreach (SiteSetting::FIELDS as $key => [$label, $type]) {
            $rules[str_replace('.', '_', $key)] = match ($type) {
                'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.ImageUpload::MAX_UPLOAD_KB],
                'file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
                'email' => ['nullable', 'email', 'max:200'],
                'json' => ['nullable', 'json', 'max:20000'],
                'textarea' => ['nullable', 'string', 'max:2000'],
                default => ['nullable', 'string', 'max:300'],
            };
        }
        $data = $request->validate([
            ...$rules,
            'office_logos' => ['nullable', 'array'],
            'office_logos.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.ImageUpload::MAX_UPLOAD_KB],
            'remove_office_logos' => ['nullable', 'array'],
            'remove_office_logos.*' => ['nullable', 'boolean'],
            'office_logo_names' => ['nullable', 'array'],
            'office_logo_names.*' => ['nullable', 'string', 'max:200'],
        ]);

        $data['offices'] = $this->applyOfficeLogoChanges($request, $data['offices'] ?? null);

        // File-type settings (logo image, brochure PDF) upload and store a path.
        foreach (SiteSetting::FIELDS as $key => [$label, $type]) {
            $input = str_replace('.', '_', $key);
            if (! in_array($type, ['image', 'file'])) {
                continue;
            }
            if ($file = $request->file($input)) {
                ImageUpload::delete(SiteSetting::where('key', $key)->value('value'));
                $path = $type === 'image'
                    ? ImageUpload::store($file, 'brand', $key)
                    : ImageUpload::storeFile($file);
                SiteSetting::updateOrCreate(['key' => $key], ['value' => $path]);
            }
        }

        foreach (SiteSetting::FIELDS as $key => [$label, $type]) {
            if (in_array($type, ['image', 'file'])) {
                continue;
            }
            $input = str_replace('.', '_', $key);
            $value = $data[$input] ?? null;
            if ($value === null || $value === '') {
                if (str_starts_with($key, 'socials.')) {
                    if (array_key_exists($input, $data)) {
                        SiteSetting::updateOrCreate(['key' => $key], ['value' => '']);
                    }
                } else {
                    SiteSetting::where('key', $key)->delete();
                }
            } else {
                SiteSetting::updateOrCreate(['key' => $key], ['value' => $value]);
            }
        }

        return back()->with('success', 'Site settings saved.');
    }

    /** Apply per-office logo uploads/removals to the submitted offices JSON. */
    private function applyOfficeLogoChanges(Request $request, ?string $officesJson): ?string
    {
        $uploads = $request->file('office_logos', []) ?: [];
        $removals = $request->input('remove_office_logos', []) ?: [];
        $names = $request->input('office_logo_names', []) ?: [];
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
            return $officesJson;
        }

        $source = $officesJson ?: json_encode(config('nymak.offices', []), JSON_UNESCAPED_SLASHES);
        $offices = json_decode((string) $source, true);
        if (! is_array($offices)) {
            return $officesJson;
        }

        foreach ($operations as $index => [$file, $remove]) {
            $name = isset($names[$index]) && is_string($names[$index]) ? $names[$index] : null;
            $targetIndex = $this->officeIndex($offices, $name, (int) $index);
            if ($targetIndex === null || ! is_array($offices[$targetIndex])) {
                continue;
            }

            $oldPath = $offices[$targetIndex]['image'] ?? null;
            if ($file) {
                $path = ImageUpload::store($file, 'offices', ($offices[$targetIndex]['name'] ?? 'office').'-logo');
                $this->deleteOfficeLogo($oldPath);
                $offices[$targetIndex]['image'] = $path;
            } elseif ($remove) {
                unset($offices[$targetIndex]['image']);
                $this->deleteOfficeLogo($oldPath);
            }
        }

        return json_encode(array_values($offices), JSON_UNESCAPED_SLASHES) ?: $officesJson;
    }

    private function deleteOfficeLogo(mixed $path): void
    {
        if (is_string($path) && str_starts_with($path, 'images/offices/')) {
            ImageUpload::delete($path);
        }
    }

    private function officeIndex(array $offices, ?string $name, int $fallback): ?int
    {
        if ($name) {
            foreach ($offices as $index => $office) {
                if (is_array($office) && ($office['name'] ?? null) === $name) {
                    return (int) $index;
                }
            }
        }

        return array_key_exists($fallback, $offices) ? $fallback : null;
    }
}
