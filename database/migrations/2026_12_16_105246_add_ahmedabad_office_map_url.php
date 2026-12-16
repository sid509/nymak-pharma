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
        $mapUrl = 'https://share.google/emY5dbTXBFce9oq2f';

        DB::table('site_settings')
            ->where('key', 'offices')
            ->get()
            ->each(function ($setting) use ($mapUrl) {
                $offices = json_decode((string) $setting->value, true);
                if (! is_array($offices)) {
                    return;
                }

                $changed = false;
                foreach ($offices as &$office) {
                    if (! is_array($office)) {
                        continue;
                    }

                    $name = strtolower((string) ($office['name'] ?? ''));
                    $city = strtolower((string) ($office['city'] ?? ''));
                    $address = strtolower((string) ($office['address'] ?? ''));
                    $isCorporateOffice = str_contains($name, 'corporate office')
                        || ($city === 'ahmedabad' && str_contains($address, 'the empire'));

                    if ($isCorporateOffice && ($office['map_url'] ?? null) !== $mapUrl) {
                        $office['map_url'] = $mapUrl;
                        $changed = true;
                    }
                }
                unset($office);

                if ($changed) {
                    DB::table('site_settings')->where('id', $setting->id)->update([
                        'value' => json_encode(array_values($offices), JSON_UNESCAPED_SLASHES),
                        'updated_at' => now(),
                    ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Location corrections are intentionally not reversed.
    }
};
