<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Verifies the SSR'd HTML carries the SEO essentials - the whole point of the
 * architecture is that crawlers see real content without executing JS.
 */
class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    #[Test]
    public function homepage_html_contains_meta_and_schema(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<title[^>]*>[^<]*Nymak Pharma[^<]*<\/title>/', $html);
        $this->assertStringContainsString('name="description"', $html);
        $this->assertStringContainsString('rel="canonical"', $html);
        $this->assertStringContainsString('property="og:title"', $html);
        $this->assertStringContainsString('property="og:image"', $html);
        $this->assertStringContainsString('name="twitter:card"', $html);
        $this->assertStringContainsString('application/ld+json', $html);
        $this->assertStringContainsString('Organization', $html);
        $this->assertStringContainsString('FAQPage', $html);
    }

    #[Test]
    public function content_is_present_in_initial_html(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        // The audit's core complaint: rendered content must be in HTML.
        $this->assertStringContainsString('Efficacy-Driven Lifecare', $html);
        $this->assertMatchesRegularExpression('/<h1[^>]*>.+<\/h1>/s', $html);
    }

    #[Test]
    public function homepage_html_has_mobile_and_touch_icon_essentials(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        // Mobile audit findings: viewport must paint edge-to-edge under the
        // notch, the browser chrome takes the header color, and iOS gets a
        // real home-screen icon instead of a page screenshot.
        $this->assertStringContainsString('viewport-fit=cover', $html);
        $this->assertStringContainsString('name="theme-color"', $html);
        $this->assertMatchesRegularExpression('/<link rel="apple-touch-icon" href="\/apple-touch-icon\.png"/', $html);

        // The shipped icon files must exist and be non-empty - favicon.ico
        // was a zero-byte placeholder, which browsers and audit tools request
        // directly regardless of the declared png icon.
        $this->assertGreaterThan(0, filesize(public_path('apple-touch-icon.png')));
        $this->assertGreaterThan(0, filesize(public_path('favicon.ico')));
    }

    #[Test]
    public function google_tag_manager_markup_is_emitted_only_when_configured(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('googletagmanager.com/gtm.js', $html);
        $this->assertStringNotContainsString('googletagmanager.com/ns.html', $html);

        config()->set('nymak.analytics.gtm_id', 'GTM-TZWHP685');
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('https://www.googletagmanager.com/gtm.js?id=', $html);
        $this->assertStringContainsString("'GTM-TZWHP685'", $html);
        $this->assertStringContainsString('https://www.googletagmanager.com/ns.html?id=GTM-TZWHP685', $html);
        $this->assertStringContainsString('window.dataLayer.push(Object.assign({ event: event }, eventParams));', $html);
    }

    #[Test]
    public function conversion_click_events_are_delegated_from_initial_html(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('window.nymakConversionListener = true;', $html);
        $this->assertStringContainsString('data-nymak-event="click_phone"', $html);
        $this->assertStringContainsString('data-nymak-event="click_email"', $html);
        $this->assertStringContainsString('data-nymak-event="click_whatsapp"', $html);
        $this->assertStringContainsString('data-nymak-event="download_brochure"', $html);
        $this->assertStringContainsString('&quot;location&quot;:&quot;header&quot;', $html);

        $quality = $this->get('/quality-certifications')->assertOk()->getContent();
        $this->assertStringContainsString('data-nymak-event="view_certification"', $quality);
        $this->assertStringContainsString('&quot;certification_name&quot;:&quot;WHO-GMP Certificate&quot;', $quality);
    }

    #[Test]
    public function category_pages_have_unique_titles_and_descriptions(): void
    {
        $titles = [];
        foreach (['iv-fluids', 'finished-formulations', 'rapid-diagnostic-kits'] as $slug) {
            $html = $this->get("/product/{$slug}")->assertOk()->getContent();
            preg_match('/<title[^>]*>([^<]+)<\/title>/', $html, $m);
            $titles[] = $m[1];
            $this->assertStringContainsString('name="description"', $html);
        }
        $this->assertSame($titles, array_unique($titles), 'Category titles must be unique (requirement #5).');
    }

    #[Test]
    public function sitemap_is_valid_xml_with_expected_urls(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk();
        $response->assertHeader('Content-Type', 'application/xml');

        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
        $xml->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $urls = array_map('strval', $xml->xpath('//s:loc'));
        $this->assertGreaterThan(50, count($urls));

        // Both levels of the catalogue hierarchy are indexed.
        $this->assertContains(url('/product/iv-fluids'), $urls);
        $this->assertContains(url('/product/iv-fluids/products'), $urls);
    }

    #[Test]
    public function robots_txt_and_llms_txt_exist_and_are_correct(): void
    {
        // Static files are served by the web server, not the app kernel -
        // so we assert on the shipped files directly.
        $robots = file_get_contents(public_path('robots.txt'));
        $this->assertStringContainsString('Sitemap:', $robots);
        $this->assertStringContainsString('Disallow: /admin', $robots);

        // AI crawlers are explicitly welcomed (GEO/AIO requirement) - and every
        // named group must keep /admin disallowed since it replaces the * group.
        foreach (['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'PerplexityBot', 'Google-Extended', 'Bingbot', 'Meta-ExternalAgent', 'Applebot-Extended', 'CCBot'] as $bot) {
            $this->assertMatchesRegularExpression('/User-agent: '.preg_quote($bot, '/').'\s+Disallow: \/admin/', $robots, "robots.txt must explicitly allow {$bot} while keeping /admin blocked");
        }

        // llms.txt is generated from site settings + catalogue (dynamic route)
        $llms = $this->get('/llms.txt')->assertOk()->getContent();
        $this->assertStringContainsString('Nymak Pharma', $llms);
        $this->assertStringContainsString('/products', $llms);
        $this->assertStringContainsString('llms-full.txt', $llms);
    }

    #[Test]
    public function crawler_endpoints_are_stateless_and_publicly_cacheable(): void
    {
        foreach (['/sitemap.xml', '/llms.txt', '/llms-full.txt'] as $url) {
            $response = $this->get($url)->assertOk();
            $cacheControl = $response->headers->get('Cache-Control') ?? '';
            $this->assertStringContainsString('public', $cacheControl, "{$url} should be publicly cacheable");
            $this->assertNull($response->headers->get('Set-Cookie'), "{$url} should not start a crawler session");
        }
    }

    #[Test]
    public function llms_full_txt_lists_every_indexable_url(): void
    {
        $llms = $this->get('/llms-full.txt')->assertOk()->getContent();

        $this->assertStringContainsString('/product/iv-fluids', $llms);
        $this->assertStringContainsString('/global-presence', $llms);
        $this->assertStringContainsString('/blog/', $llms);
        // Member pages are part of the deep index. The approved catalogue is
        // table-only until a detail-enabled product is deliberately created.
        $this->assertStringContainsString('/team/', $llms);
    }

    #[Test]
    public function per_page_json_ld_has_a_real_context_key(): void
    {
        // Blade must not turn the '@context' token into the @context() directive -
        // every emitted node needs the literal key or parsers ignore it.
        foreach (['/', '/faqs', '/about', '/global-presence'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            preg_match_all('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $html, $m);

            foreach ($m[1] as $json) {
                $this->assertStringNotContainsString('<?php', $json, "Raw PHP leaked into JSON-LD on {$url}");
                $node = json_decode($json, true);
                $this->assertSame('https://schema.org', $node['@context'] ?? null, "Missing @context in JSON-LD on {$url}");
            }
        }

        // A detail-enabled product page must emit a Product node with a real @context.
        $product = Product::create([
            'product_category_id' => ProductCategory::where('slug', 'finished-formulations')->firstOrFail()->id,
            'name' => 'SEO Detail Product',
            'slug' => 'seo-detail-product',
            'description' => 'Detail-enabled product used to exercise product schema.',
            'image' => 'images/products/seo-detail-product.webp',
            'has_detail_page' => true,
        ]);
        $html = $this->get("/product/finished-formulations/{$product->slug}")->assertOk()->getContent();
        preg_match_all('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $html, $m);
        $types = collect($m[1])->flatMap(fn ($j) => collect(data_get(json_decode($j, true), '@type', []))->flatten()->merge(data_get(json_decode($j, true), '@graph.*.@type', [])));
        $this->assertContains('Product', $types);
    }

    #[Test]
    public function schema_json_omits_null_optional_values(): void
    {
        $html = $this->get('/blog')->assertOk()->getContent();
        preg_match_all('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $html, $m);

        foreach ($m[1] as $json) {
            $this->assertStringNotContainsString(':null', $json, 'JSON-LD should omit null optional values');
        }
    }

    #[Test]
    public function robots_meta_allows_full_snippets_for_ai_overviews(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('max-snippet:-1', $html);
    }

    #[Test]
    public function every_rendered_image_carries_an_alt_attribute(): void
    {
        foreach (['/', '/about', '/manufacturing', '/quality-certifications', '/products',
            '/product/iv-fluids', '/global-presence', '/team', '/team/chintan-patel',
            '/blog', '/faqs', '/contact', '/inside-nymak', '/ahmedabad'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            preg_match_all('#<img\b[^>]*>#', $html, $m);
            foreach ($m[0] as $tag) {
                $this->assertMatchesRegularExpression('/\salt=["\']/', $tag, "Image without alt on {$url}: {$tag}");
            }
        }
    }

    #[Test]
    public function meta_descriptions_stay_within_limit(): void
    {
        foreach (['/', '/about', '/contact', '/product/iv-fluids'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            preg_match('/name="description" content="([^"]+)"/', $html, $m);
            $this->assertNotEmpty($m[1], "Missing meta description on {$url}");
            $this->assertLessThanOrEqual(170, strlen(html_entity_decode($m[1])), "Description too long on {$url}");
        }
    }
}
