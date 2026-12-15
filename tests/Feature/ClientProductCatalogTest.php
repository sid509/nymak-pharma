<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Support\ClientProductCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ClientProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    #[Test]
    public function seeded_catalogue_matches_the_client_approved_list_exactly(): void
    {
        $rows = ClientProductCatalog::rows();

        $this->assertSame(345, count($rows));
        $this->assertSame(count($rows), Product::count());
        $this->assertSame(count($rows), Product::distinct()->count('slug'));
        $this->assertSame(0, Product::where('has_detail_page', true)->count());
        $this->assertSame(0, Product::whereNotNull('market_id')->count());
        $this->assertSame(0, Product::whereNotNull('image')->count());
        $this->assertSame(0, Product::where('therapeutic_group', 'Nymak Branded Range')->count());

        foreach (['iv-fluids', 'finished-formulations', 'medical-devices-and-disposables', 'rapid-diagnostic-kits'] as $slug) {
            $expected = collect($rows)->where('category', $slug)->values();
            $actual = Product::whereHas('category', fn ($query) => $query->where('slug', $slug))
                ->orderBy('sort_order')
                ->get(['name', 'therapeutic_group', 'strength', 'pack_size', 'specimen']);

            $this->assertSame($expected->count(), $actual->count(), "wrong row count for {$slug}");
            foreach ($expected as $i => $row) {
                $product = $actual[$i];
                $this->assertSame($row['name'], $product->name);
                $this->assertSame($row['group'], $product->therapeutic_group);
                $this->assertSame($row['strength'], $product->strength);
                $this->assertSame($row['pack_size'], $product->pack_size);
                $this->assertSame($row['specimen'], $product->specimen);
            }
        }
    }

    #[Test]
    public function sync_removes_products_absent_from_the_client_list(): void
    {
        $category = ProductCategory::where('slug', 'finished-formulations')->firstOrFail();
        $product = Product::create([
            'product_category_id' => $category->id,
            'name' => 'Unapproved Branded Product',
            'slug' => 'unapproved-branded-product',
            'has_detail_page' => true,
            'image' => 'images/products/example.webp',
        ]);

        $stats = ClientProductCatalog::sync();

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertSame(345, Product::count());
        $this->assertSame(1, $stats['deleted']);
    }

    #[Test]
    public function sync_is_idempotent_and_preserves_product_ids(): void
    {
        $before = Product::orderBy('id')->pluck('id', 'slug')->all();

        $stats = ClientProductCatalog::sync();

        $this->assertSame(0, $stats['inserted']);
        $this->assertSame(0, $stats['deleted']);
        $this->assertSame(345, Product::count());
        $this->assertSame($before, Product::orderBy('id')->pluck('id', 'slug')->all());
    }
}
