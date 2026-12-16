<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use App\Models\Faq;
use App\Models\JourneyItem;
use App\Models\Market;
use App\Models\PageContent;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminCrudTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
    }

    #[Test]
    public function guests_cannot_reach_any_admin_module(): void
    {
        foreach (['/admin/dashboard', '/admin/enquiries', '/admin/products', '/admin/categories',
            '/admin/markets', '/admin/posts', '/admin/faqs', '/admin/testimonials', '/admin/journey',
            '/admin/certifications', '/admin/team-members', '/admin/users', '/admin/profile'] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
    }

    #[Test]
    public function dashboard_renders_with_stats(): void
    {
        $this->actingAs($this->admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($p) => $p->component('Admin/Dashboard')->has('stats')->has('recentEnquiries'));
    }

    #[Test]
    public function products_index_lists_and_searches(): void
    {
        $this->actingAs($this->admin)->get('/admin/products')
            ->assertOk()->assertInertia(fn ($p) => $p->component('Admin/Products/Index')->has('products.data', 25));

        // Assert the search result equals the real DB count for the term.
        $expected = Product::where('name', 'like', '%Ciprofloxacin%')->count();
        $this->actingAs($this->admin)->get('/admin/products?q=Ciprofloxacin')
            ->assertInertia(fn ($p) => $p->where('filters.q', 'Ciprofloxacin')
                ->where('products.total', $expected));
    }

    #[Test]
    public function product_can_be_created_with_generated_slug(): void
    {
        $category = ProductCategory::firstOrFail();

        $this->actingAs($this->admin)->post('/admin/products', [
            'name' => 'Testmak 5/500 Tablets',
            'product_category_id' => $category->id,
            'strength' => '5mg/500mg',
            'has_detail_page' => true,
        ])->assertRedirect('/admin/products');

        $this->assertDatabaseHas('products', ['name' => 'Testmak 5/500 Tablets', 'slug' => 'testmak-5-500-tablets']);
    }

    #[Test]
    public function product_slug_must_be_unique(): void
    {
        $product = Product::firstOrFail();
        $category = ProductCategory::firstOrFail();

        $this->actingAs($this->admin)->post('/admin/products', [
            'name' => 'Duplicate',
            'slug' => $product->slug,
            'product_category_id' => $category->id,
        ])->assertSessionHasErrors('slug');
    }

    #[Test]
    public function product_image_upload_converts_high_quality_files_to_webp(): void
    {
        $product = Product::firstOrFail();
        $file = UploadedFile::fake()->image('shot.png', 1800, 1200)->size(3000);

        $this->actingAs($this->admin)->put("/admin/products/{$product->slug}", [
            'name' => $product->name,
            'slug' => $product->slug,
            'product_category_id' => $product->product_category_id,
            'image' => $file,
        ])->assertRedirect('/admin/products');

        $fresh = $product->fresh();
        $this->assertStringStartsWith('images/products/', $fresh->image);
        $this->assertStringEndsWith('.webp', $fresh->image);
        $this->assertFileExists(public_path($fresh->image));
        [$width, $height] = getimagesize(public_path($fresh->image));
        $this->assertSame(1600, $width);
        $this->assertSame(1067, $height);

        unlink(public_path($fresh->image)); // cleanup
    }

    #[Test]
    public function non_image_upload_is_rejected(): void
    {
        $product = Product::firstOrFail();

        $this->actingAs($this->admin)->put("/admin/products/{$product->slug}", [
            'name' => $product->name,
            'product_category_id' => $product->product_category_id,
            'image' => UploadedFile::fake()->create('evil.php', 10, 'application/x-php'),
        ])->assertSessionHasErrors('image');
    }

    #[Test]
    public function product_delete_blocked_when_enquiries_reference_it(): void
    {
        $product = Product::firstOrFail();
        Enquiry::create([
            'name' => 'X', 'email' => 'x@x.test', 'message' => 'msg', 'product_id' => $product->id,
        ]);

        $this->actingAs($this->admin)->delete("/admin/products/{$product->slug}")
            ->assertStatus(422);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    #[Test]
    public function market_crud_and_delete_guard(): void
    {
        $this->actingAs($this->admin)->post('/admin/markets', [
            'name' => 'Rwanda', 'iso_code' => 'RW', 'region' => 'East Africa', 'show_in_portfolio' => true,
        ])->assertRedirect('/admin/markets');
        $this->assertDatabaseHas('markets', ['slug' => 'rwanda', 'show_in_portfolio' => true]);

        $used = Market::where('slug', 'sierra-leone')->firstOrFail();
        Product::firstOrFail()->update(['market_id' => $used->id]);
        $this->actingAs($this->admin)->delete("/admin/markets/{$used->slug}")->assertStatus(422);

        $unused = Market::whereDoesntHave('products')->firstOrFail();
        $this->actingAs($this->admin)->delete("/admin/markets/{$unused->slug}")->assertRedirect();
    }

    #[Test]
    public function post_crud_and_publish_flow(): void
    {
        $this->actingAs($this->admin)->post('/admin/posts', [
            'title' => 'New export milestone',
            'body' => 'Some body text',
            'linkedin_url' => 'https://www.linkedin.com/pulse/new-export-milestone',
            'medium_url' => 'https://medium.com/@nymakpharma/new-export-milestone',
            'published_at' => now()->toDateTimeString(),
        ])->assertRedirect('/admin/posts');
        $post = Post::where('slug', 'new-export-milestone')->firstOrFail();
        $this->assertNotNull($post->published_at);
        $this->assertSame('https://www.linkedin.com/pulse/new-export-milestone', $post->linkedin_url);
        $this->assertSame('https://medium.com/@nymakpharma/new-export-milestone', $post->medium_url);

        // Published post is now publicly reachable with its syndicated versions linked.
        $this->get("/blog/{$post->slug}")->assertOk()
            ->assertSee('https://www.linkedin.com/pulse/new-export-milestone', false)
            ->assertSee('https://medium.com/@nymakpharma/new-export-milestone', false);
    }

    #[Test]
    public function faq_crud_via_shared_controller(): void
    {
        $this->actingAs($this->admin)->get('/admin/faqs')->assertOk()
            ->assertInertia(fn ($p) => $p->component('Admin/Crud/Index')->where('module.route', 'faqs'));

        $this->actingAs($this->admin)->post('/admin/faqs', [
            'question' => 'New question?', 'answer' => 'New answer.', 'sort_order' => 99,
        ])->assertRedirect('/admin/faqs');
        $faq = Faq::where('question', 'New question?')->firstOrFail();

        $this->actingAs($this->admin)->put("/admin/faqs/{$faq->id}", [
            'question' => 'Edited?', 'answer' => 'Edited answer.', 'sort_order' => 1,
        ]);
        $this->assertEquals('Edited?', $faq->fresh()->question);

        $this->actingAs($this->admin)->delete("/admin/faqs/{$faq->id}");
        $this->assertDatabaseMissing('faqs', ['id' => $faq->id]);
    }

    #[Test]
    public function faq_validation_rejects_empty(): void
    {
        $this->actingAs($this->admin)->post('/admin/faqs', ['question' => '', 'answer' => ''])
            ->assertSessionHasErrors(['question', 'answer']);
    }

    #[Test]
    public function journey_item_crud_via_shared_controller(): void
    {
        $this->actingAs($this->admin)->get('/admin/journey')->assertOk()
            ->assertInertia(fn ($p) => $p->component('Admin/Crud/Index')->where('module.route', 'journey'));

        $this->actingAs($this->admin)->post('/admin/journey', [
            'year' => '2026', 'title' => 'New warehouse opens', 'body' => 'A second dispatch facility.',
            'icon' => 'faBuilding', 'fit' => 'cover', 'sort_order' => 150,
            'i18n' => ['fr' => ['title' => 'Ouverture du nouvel entrepôt', 'body' => 'Une seconde plateforme logistique.']],
        ])->assertRedirect('/admin/journey');
        $item = JourneyItem::where('title', 'New warehouse opens')->firstOrFail();
        $this->assertEquals('Ouverture du nouvel entrepôt', $item->i18n['fr']['title']);

        // The new node reaches the public About page, sharing its year marker.
        $this->get('/about')->assertInertia(fn ($p) => $p->component('About')
            ->where('journey', fn ($j) => collect($j)->contains(
                fn ($i) => $i['year'] === '2026' && $i['title'] === 'New warehouse opens')));

        $this->actingAs($this->admin)->put("/admin/journey/{$item->id}", [
            'year' => '2026', 'title' => 'Warehouse expanded', 'body' => 'Doubled capacity.',
            'icon' => 'faBuilding', 'fit' => 'cover', 'sort_order' => 150,
        ]);
        $this->assertEquals('Warehouse expanded', $item->fresh()->title);

        $this->actingAs($this->admin)->delete("/admin/journey/{$item->id}");
        $this->assertDatabaseMissing('journey_items', ['id' => $item->id]);
    }

    #[Test]
    public function journey_search_matches_the_entered_term(): void
    {
        // Regression: the shared index used to build "LIKE %{$s}%" with the
        // boolean from `q && $searchable`, turning every search into "%1%".
        $this->actingAs($this->admin)->get('/admin/journey?q=Nigeria')
            ->assertInertia(fn ($p) => $p->where('rows.total', 1));
        $this->actingAs($this->admin)->get('/admin/journey?q=Zimbabwe')
            ->assertInertia(fn ($p) => $p->where('rows.total', 0));
    }

    #[Test]
    public function journey_item_requires_year_and_title(): void
    {
        $this->actingAs($this->admin)->post('/admin/journey', ['year' => '', 'title' => ''])
            ->assertSessionHasErrors(['year', 'title']);
    }

    #[Test]
    public function category_is_editable_but_not_slug(): void
    {
        $category = ProductCategory::firstOrFail();

        $this->actingAs($this->admin)->put("/admin/categories/{$category->slug}", [
            'name' => 'Renamed Category',
            'slug' => 'hacker-slug',
            'intro' => 'New intro',
        ]);

        $fresh = $category->fresh();
        $this->assertEquals('Renamed Category', $fresh->name);
        $this->assertEquals($category->slug, $fresh->slug); // slug immutable
    }

    #[Test]
    public function category_landing_content_is_editable_and_sanitised(): void
    {
        $category = ProductCategory::firstOrFail();

        $this->actingAs($this->admin)->put("/admin/categories/{$category->slug}", [
            'name' => $category->name,
            'content' => '<p>About this range.</p><script>alert(1)</script><p><a href="javascript:x()">bad</a></p>',
            'image' => UploadedFile::fake()->image('cat.png', 400, 300),
            'sort_order' => $category->sort_order,
        ])->assertRedirect('/admin/categories');

        $fresh = $category->fresh();
        $this->assertStringContainsString('About this range.', $fresh->content);
        $this->assertStringNotContainsString('<script', $fresh->content);
        $this->assertStringNotContainsString('javascript:', $fresh->content);
        $this->assertStringStartsWith('images/categories/', $fresh->image);
        $this->assertFileExists(public_path($fresh->image));

        unlink(public_path($fresh->image)); // cleanup
    }

    #[Test]
    public function page_content_toggles_and_text_are_editable(): void
    {
        // Toggle off the home product grid + rename a label.
        $this->actingAs($this->admin)->put('/admin/pages/home', [
            'show_brands' => '0',
            'portfolio_title' => 'Segments we manufacture',
        ])->assertRedirect('/admin/pages/home/edit');

        $this->assertFalse(PageContent::for('home')['show_brands']);
        $this->assertEquals('Segments we manufacture', PageContent::for('home')['portfolio_title']);
        $this->assertDatabaseHas('page_contents', ['page' => 'home', 'key' => 'show_brands', 'value' => '0']);

        // products.show copy - the detail-page CTA label.
        $this->actingAs($this->admin)->put('/admin/pages/products.show', [
            'cta_button' => 'Ask about this product',
        ]);
        $this->assertEquals('Ask about this product', PageContent::for('products.show')['cta_button']);
    }

    #[Test]
    public function team_member_crud(): void
    {
        $this->actingAs($this->admin)->post('/admin/team-members', [
            'name' => 'Test Person', 'role' => 'QA', 'is_leadership' => false,
            'social_linkedin' => 'https://www.linkedin.com/in/test-person',
        ])->assertRedirect('/admin/team-members');
        $this->assertDatabaseHas('team_members', [
            'name' => 'Test Person', 'is_leadership' => false,
            'social_linkedin' => null,
        ]);
    }

    #[Test]
    public function admin_user_management_and_self_delete_guard(): void
    {
        $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'Second Admin',
            'email' => 'second@example.test',
            'password' => 'long-enough-password',
            'password_confirmation' => 'long-enough-password',
        ])->assertRedirect('/admin/users');
        $this->assertDatabaseHas('users', ['email' => 'second@example.test']);

        // Cannot delete yourself.
        $this->actingAs($this->admin)->delete("/admin/users/{$this->admin->id}")->assertStatus(422);

        // Weak password rejected.
        $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'Weak', 'email' => 'weak@example.test', 'password' => '123', 'password_confirmation' => '123',
        ])->assertSessionHasErrors('password');
    }

    #[Test]
    public function password_change_requires_current_password(): void
    {
        $user = User::factory()->create(['password' => 'old-password-123']);

        $this->actingAs($user)->put('/admin/profile/password', [
            'current_password' => 'wrong',
            'password' => 'new-password-456',
            'password_confirmation' => 'new-password-456',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)->put('/admin/profile/password', [
            'current_password' => 'old-password-123',
            'password' => 'new-password-456',
            'password_confirmation' => 'new-password-456',
        ]);

        $this->assertTrue(Hash::check('new-password-456', $user->fresh()->password));
    }

    #[Test]
    public function enquiry_search_and_unread_filter(): void
    {
        Enquiry::create(['name' => 'Amina Sesay', 'email' => 'a@a.test', 'message' => 'x', 'country' => 'Sierra Leone']);
        Enquiry::create(['name' => 'Bob K', 'email' => 'b@b.test', 'message' => 'x', 'read_at' => now()]);

        $this->actingAs($this->admin)->get('/admin/enquiries?q=Amina')
            ->assertInertia(fn ($p) => $p->has('enquiries.data', 1));

        $this->actingAs($this->admin)->get('/admin/enquiries?status=unread')
            ->assertInertia(fn ($p) => $p->has('enquiries.data', 1));
    }
}
