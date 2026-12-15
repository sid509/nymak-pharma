<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ClientProductCatalog
{
    /**
     * Canonical rows extracted from the client-approved Product List_Draft.docx.
     *
     * @return array<int, array{category: string, group: string, name: string, strength: ?string, pack_size: ?string, specimen: ?string}>
     */
    public static function rows(): array
    {
        return json_decode(
            file_get_contents(database_path('seeders/client-product-catalog.json')),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }

    /**
     * Replace the product catalogue with the client-approved rows.
     *
     * Existing rows are reused where they clearly represent the same product so
     * product ids remain as stable as possible. Anything absent from the client
     * list is removed, including former branded/detail-page products.
     *
     * @return array{products: int, inserted: int, updated: int, deleted: int}
     */
    public static function sync(): array
    {
        $rows = self::rows();

        return DB::transaction(function () use ($rows) {
            $categoryIds = DB::table('product_categories')->pluck('id', 'slug');
            foreach ($rows as $row) {
                if (! isset($categoryIds[$row['category']])) {
                    throw new RuntimeException("Missing product category: {$row['category']}");
                }
            }

            $existing = DB::table('products')->get([
                'id', 'product_category_id', 'name', 'slug', 'strength', 'pack_size', 'specimen',
            ]);

            $bySlug = [];
            $byIdentity = [];
            $byName = [];
            foreach ($existing as $product) {
                $bySlug[$product->slug][] = $product;
                $byIdentity[self::identityKey(
                    $product->product_category_id,
                    $product->name,
                    $product->strength,
                    $product->pack_size,
                    $product->specimen
                )][] = $product;
                $byName[$product->product_category_id.'|'.self::normalize($product->name)][] = $product;
            }

            $now = now();
            $used = [];
            $keep = [];
            $sorts = [];
            $inserted = 0;
            $updated = 0;

            foreach ($rows as $row) {
                $categoryId = $categoryIds[$row['category']];
                $sorts[$row['category']] = ($sorts[$row['category']] ?? 0) + 1;
                $slug = self::slugFor($row);
                $attributes = [
                    'product_category_id' => $categoryId,
                    'market_id' => null,
                    'name' => $row['name'],
                    'slug' => $slug,
                    'therapeutic_group' => $row['group'],
                    'strength' => $row['strength'],
                    'pack_size' => $row['pack_size'],
                    'specimen' => $row['specimen'],
                    'description' => null,
                    'image' => null,
                    'meta_title' => null,
                    'meta_description' => null,
                    'has_detail_page' => false,
                    'sort_order' => $sorts[$row['category']],
                    'updated_at' => $now,
                ];

                $match = self::firstUnused($bySlug[$slug] ?? [], $used)
                    ?? self::firstUnused($byIdentity[self::identityKey(
                        $categoryId,
                        $row['name'],
                        $row['strength'],
                        $row['pack_size'],
                        $row['specimen']
                    )] ?? [], $used);

                if (! $match) {
                    $nameKey = $categoryId.'|'.self::normalize($row['name']);
                    $candidates = array_values(array_filter(
                        $byName[$nameKey] ?? [],
                        fn ($candidate) => ! isset($used[$candidate->id])
                    ));
                    if (count($candidates) === 1) {
                        $match = $candidates[0];
                    }
                }

                if ($match) {
                    DB::table('products')->where('id', $match->id)->update($attributes);
                    $id = $match->id;
                    $used[$id] = true;
                    $updated++;
                } else {
                    $id = DB::table('products')->insertGetId(array_merge($attributes, [
                        'created_at' => $now,
                    ]));
                    $inserted++;
                }

                $keep[] = $id;
            }

            $deleted = DB::table('products')->whereNotIn('id', $keep)->delete();

            return [
                'products' => count($rows),
                'inserted' => $inserted,
                'updated' => $updated,
                'deleted' => $deleted,
            ];
        });
    }

    /** Stable, readable slug independent of the row's position in the document. */
    public static function slugFor(array $row): string
    {
        $base = Str::slug(str_replace('/', '-', $row['name'])) ?: 'product';
        $fingerprint = md5(implode('|', [
            $row['category'],
            $row['group'],
            $row['name'],
            $row['strength'] ?? '',
            $row['pack_size'] ?? '',
            $row['specimen'] ?? '',
        ]));

        return substr($base, 0, 180).'-'.substr($fingerprint, 0, 10);
    }

    private static function firstUnused(array $candidates, array $used): ?object
    {
        foreach ($candidates as $candidate) {
            if (! isset($used[$candidate->id])) {
                return $candidate;
            }
        }

        return null;
    }

    private static function identityKey(int|string $categoryId, ?string $name, ?string $strength, ?string $packSize, ?string $specimen): string
    {
        return implode('|', [
            $categoryId,
            self::normalize($name),
            self::normalize($strength),
            self::normalize($packSize),
            self::normalize($specimen),
        ]);
    }

    private static function normalize(?string $value): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', (string) $value)));
    }
}
