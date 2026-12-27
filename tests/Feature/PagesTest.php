<?php

namespace Tests\Feature;

use App\Http\Middleware\NormalizeUrls;
use App\Models\PageContent;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\TeamMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function detailProduct(array $attributes = []): Product
    {
        return Product::create(array_merge([
            'product_category_id' => ProductCategory::where('slug', 'finished-formulations')->firstOrFail()->id,
            'name' => 'Test Detail Product',
            'slug' => 'test-detail-product',
            'description' => 'Detail-enabled product used to exercise the product page workflow.',
            'image' => 'images/products/test-detail-product.webp',
            'has_detail_page' => true,
        ], $attributes));
    }

    #[Test]
    public function all_public_pages_render(): void
    {
        $pages = [
            '/' => 'Home',
            '/about' => 'About',
            '/manufacturing' => 'Manufacturing',
            '/quality-certifications' => 'Quality',
            '/products' => 'Products/Index',
            '/global-presence' => 'Markets/Index',
            '/blog' => 'Blog/Index',
            '/faqs' => 'Faqs',
            '/contact' => 'Contact',
            '/privacy-policy' => 'Legal',
            '/terms' => 'Legal',
        ];

        foreach ($pages as $url => $component) {
            $this->get($url)
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page->component($component));
        }
    }

    #[Test]
    public function product_category_pages_render(): void
    {
        foreach (['iv-fluids', 'finished-formulations', 'medical-devices-and-disposables', 'rapid-diagnostic-kits'] as $slug) {
            // Landing page - content-led, links through to the full list.
            $this->get("/product/{$slug}")
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Products/Category')
                    ->has('groups')
                    ->where('category.slug', $slug)
                    ->where('category.catalogue_url', "/product/{$slug}/products")
                );

            // Full product list - the grouped tables live here now.
            $this->get("/product/{$slug}/products")
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Products/Catalogue')
                    ->has('groups')
                );
        }
    }

    #[Test]
    public function category_landing_page_exposes_editable_content(): void
    {
        $this->get('/product/iv-fluids')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Products/Category')
                ->has('category.content')   // rich body seeded for every category
                ->has('category.intro')
                ->has('siblings')
            );
    }

    #[Test]
    public function legacy_and_trailing_slash_urls_redirect_to_canonical_paths(): void
    {
        // Old /products/{category} interim structure → new hierarchy.
        $this->get('/products/iv-fluids')->assertRedirect('/product/iv-fluids');
        $this->get('/products/iv-fluids/some-product')->assertRedirect('/product/iv-fluids/some-product');

        // Same for the unslashed spellings.
        $this->get('/about-us')->assertRedirect('/about');
        $this->get('/contact-us')->assertRedirect('/contact');
        $this->get('/iv-fluid')->assertRedirect('/product/iv-fluids');
    }

    #[Test]
    public function trailing_slashes_normalize_to_canonical_urls(): void
    {
        // MakesHttpRequests trims trailing slashes off test URIs, so the
        // middleware is exercised directly with real trailing-slash requests.
        $middleware = new NormalizeUrls;
        $next = fn () => new Response('OK');

        foreach ([
            '/product/iv-fluids/' => '/product/iv-fluids',
            '/product/iv-fluids/products/' => '/product/iv-fluids/products',
            '/team/' => '/team',
        ] as $from => $to) {
            $res = $middleware->handle(Request::create($from, 'GET'), $next);
            $this->assertSame(301, $res->getStatusCode());
            $this->assertSame($to, parse_url($res->headers->get('Location'), PHP_URL_PATH));
        }

        // Indexed legacy URLs resolve to their final path in ONE hop.
        foreach ([
            '/about-us/' => '/about',
            '/contact-us/' => '/contact',
            '/iv-fluid/' => '/product/iv-fluids',
        ] as $from => $to) {
            $res = $middleware->handle(Request::create($from, 'GET'), $next);
            $this->assertSame(301, $res->getStatusCode());
            $this->assertSame($to, parse_url($res->headers->get('Location'), PHP_URL_PATH));
        }

        // Query string is preserved; root and non-GET are untouched.
        $res = $middleware->handle(Request::create('/team/?x=1', 'GET'), $next);
        $this->assertSame('x=1', parse_url($res->headers->get('Location'), PHP_URL_QUERY));
        $this->assertSame('OK', $middleware->handle(Request::create('/', 'GET'), $next)->getContent());
        $this->assertSame('OK', $middleware->handle(Request::create('/contact', 'POST'), $next)->getContent());
    }

    #[Test]
    public function homepage_branded_grid_follows_the_admin_toggle(): void
    {
        $this->detailProduct();

        // The toggle controls whether detail-enabled products are exposed.
        $this->get('/')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Home')
                ->where('content.show_brands', true)
                ->has('featuredProducts.0')
                ->has('categories', 4)
            );

        // Admin flips the toggle off - the grid's data disappears.
        PageContent::updateOrCreate(
            ['page' => 'home', 'key' => 'show_brands'], ['value' => '0']);

        $this->get('/')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('content.show_brands', false)
                ->where('featuredProducts', [])
            );
    }

    #[Test]
    public function corporate_office_directions_and_coral_logo_are_exposed(): void
    {
        $mapUrl = 'https://share.google/emY5dbTXBFce9oq2f';

        $this->get('/ahmedabad')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Ahmedabad')
                ->where('offices', fn ($offices) => collect($offices)->contains(fn ($office) => ($office['name'] ?? null) === 'Nymak Pharma - Corporate Office'
                    && ($office['map_url'] ?? null) === $mapUrl
                ))
            );

        $this->get('/about')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('About')
                ->where('content.journey_partners', fn ($partners) => collect($partners)->contains(fn ($partner) => ($partner['name'] ?? null) === 'Coral Marketing'
                    && ($partner['image'] ?? null) === 'images/clients/coral-marketing.webp'
                ))
            );
    }

    #[Test]
    public function global_presence_is_a_static_pinboard_not_per_country_pages(): void
    {
        // No thin/duplicate country pages - markets live as pins/list rows on one page.
        $this->get('/global-presence')->assertOk()
            ->assertInertia(fn ($p) => $p->component('Markets/Index')->has('markets')->missing('portfolio'));
        $this->get('/global-presence/sierra-leone')->assertNotFound();

        // Team index + bio-gated detail pages.
        $this->get('/team')->assertOk()
            ->assertInertia(fn ($p) => $p->component('Team/Index')->has('leadership'));
        $member = TeamMember::whereNotNull('bio')->firstOrFail();
        $this->get("/team/{$member->slug}")->assertOk()
            ->assertSee('"@type":"Person"', false);
        TeamMember::create(['name' => 'Mr. Test Person', 'slug' => 'test-person', 'role' => 'Analyst']);
        $this->get('/team/test-person')->assertNotFound();
    }

    #[Test]
    public function detail_enabled_product_pages_render(): void
    {
        $product = $this->detailProduct(['name' => 'Testmak 20/120 Tablets', 'slug' => 'testmak-20-120-tablets']);

        $this->get("/product/finished-formulations/{$product->slug}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Products/Show')
                ->has('seo.schema')
            );
    }

    #[Test]
    public function product_in_wrong_category_returns_404(): void
    {
        // Scoped bindings must prevent a branded FF product resolving under
        // the iv-fluids category URL.
        $product = $this->detailProduct();

        $this->get("/product/iv-fluids/{$product->slug}")->assertNotFound();
    }

    #[Test]
    public function generic_catalog_products_have_no_detail_page(): void
    {
        $product = Product::where('has_detail_page', false)->firstOrFail();
        $category = $product->category;

        $this->get("/product/{$category->slug}/{$product->slug}")->assertNotFound();
    }

    #[Test]
    public function product_detail_offers_contact_cta_not_quote(): void
    {
        $product = $this->detailProduct();

        $this->get("/product/finished-formulations/{$product->slug}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Products/Show')
                ->where('content.cta_button', 'Contact us about this product')
                // No quote/ecommerce affordance anywhere in the page schema.
                ->missing('quote')
            );

        // The whole products.show schema contains no "quote" copy.
        $this->assertStringNotContainsStringIgnoringCase('quote',
            json_encode(PageContent::for('products.show')));
    }

    #[Test]
    public function related_products_link_under_their_own_category(): void
    {
        $this->detailProduct(['slug' => 'detail-product-one']);
        $this->detailProduct([
            'product_category_id' => ProductCategory::where('slug', 'iv-fluids')->firstOrFail()->id,
            'name' => 'Detail Product Two',
            'slug' => 'detail-product-two',
        ]);

        // Browser UAT caught related links built with the *current* page's
        // category slug - a cross-category match 404'd under scoped bindings.
        // Every emitted related URL must resolve on its own.
        $products = Product::where('has_detail_page', true)
            ->with('category:id,slug')->get();

        $checked = 0;
        foreach ($products as $product) {
            $response = $this->get("/product/{$product->category->slug}/{$product->slug}")->assertOk();
            foreach ($response->viewData('page')['props']['related'] ?? [] as $r) {
                $this->assertMatchesRegularExpression('#^/product/[a-z0-9-]+/[a-z0-9-]+$#', $r['url']);
                $this->get($r['url'])->assertOk();
                $checked++;
            }
        }

        $this->assertGreaterThan(0, $checked, 'no related links were emitted to verify');
    }

    #[Test]
    public function published_blog_posts_render_and_drafts_do_not(): void
    {
        $post = Post::published()->firstOrFail();
        $this->get("/blog/{$post->slug}")->assertOk();

        $draft = Post::create([
            'title' => 'Draft', 'slug' => 'draft-post', 'published_at' => null,
        ]);
        $this->get("/blog/{$draft->slug}")->assertNotFound();
    }

    #[Test]
    public function unknown_urls_return_branded_404(): void
    {
        $response = $this->get('/no-such-page-here');
        $response->assertNotFound();
        $response->assertInertia(fn (Assert $page) => $page->component('Error'));
    }
}
