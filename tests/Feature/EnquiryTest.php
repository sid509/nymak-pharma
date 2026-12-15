<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use App\Models\Product;
use App\Notifications\EnquiryReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EnquiryTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Amina Sesay',
            'company' => 'Freetown Medical Supplies',
            'email' => 'amina@freetownmeds.example',
            'phone' => '+232 76 000 000',
            'country' => 'Sierra Leone',
            'subject' => 'Distribution enquiry',
            'message' => 'We would like to discuss distribution of your IV fluids range for Sierra Leone.',
            'privacy' => true,
            'form_started_at' => now()->subMinutes(2)->timestamp,
        ], $overrides);
    }

    #[Test]
    public function valid_enquiry_is_stored_and_notification_sent(): void
    {
        Notification::fake();

        $this->post('/contact', $this->payload())
            ->assertRedirect('/thank-you')
            ->assertSessionHas('enquiry_submitted');

        $this->assertDatabaseHas('enquiries', [
            'email' => 'amina@freetownmeds.example',
            'country' => 'Sierra Leone',
        ]);

        $enquiry = Enquiry::first();
        Notification::assertSentOnDemand(EnquiryReceived::class,
            fn ($n) => $n->enquiry->is($enquiry));
    }

    #[Test]
    public function required_fields_are_validated(): void
    {
        $this->post('/contact', [])
            ->assertSessionHasErrors(['name', 'email', 'message', 'privacy', 'form_started_at']);

        $this->assertDatabaseCount('enquiries', 0);
    }

    #[Test]
    public function honeypot_submissions_get_fake_success_without_storing(): void
    {
        Notification::fake();
        $honeypot = config('nymak.enquiry.honeypot');

        $this->post('/contact', $this->payload([$honeypot => 'http://spam.example']))
            ->assertRedirect('/contact')
            ->assertSessionHas('success');

        $this->assertDatabaseCount('enquiries', 0);
        Notification::assertNothingSent();
    }

    #[Test]
    public function submissions_too_fast_are_treated_as_bots(): void
    {
        Notification::fake();

        $this->post('/contact', $this->payload(['form_started_at' => now()->timestamp]))
            ->assertRedirect('/contact')
            ->assertSessionHas('success');

        $this->assertDatabaseCount('enquiries', 0);
    }

    #[Test]
    public function future_form_timestamp_is_not_treated_as_spam(): void
    {
        // A client clock running ahead of the server yields negative elapsed
        // time - clock skew is not a spam signal, the enquiry must store.
        Notification::fake();

        $this->post('/contact', $this->payload([
            'form_started_at' => now()->addMinutes(5)->timestamp,
        ]))->assertSessionHas('enquiry_submitted');

        $this->assertDatabaseCount('enquiries', 1);
    }

    #[Test]
    public function malformed_input_is_rejected(): void
    {
        $this->post('/contact', $this->payload([
            'email' => 'not-an-email',
            'message' => 'short',
        ]))->assertSessionHasErrors(['email', 'message']);

        $this->post('/contact', $this->payload(['product_id' => 999999]))
            ->assertSessionHasErrors(['product_id']);

        $this->assertDatabaseCount('enquiries', 0);
    }

    #[Test]
    public function enquiry_can_be_linked_to_a_product(): void
    {
        Notification::fake();
        $product = Product::firstOrFail();

        $this->post('/contact', $this->payload(['product_id' => $product->id]))
            ->assertSessionHas('enquiry_submitted');

        $this->assertEquals($product->id, Enquiry::first()->product_id);
    }

    #[Test]
    public function thank_you_page_renders_after_a_real_submission(): void
    {
        Notification::fake();

        $this->post('/contact', $this->payload(['name' => 'Amina Sesay']))
            ->assertRedirect('/thank-you');

        $this->get('/thank-you')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('ThankYou')
                ->where('name', 'Amina Sesay')
                ->where('seo.robots', 'noindex, nofollow'));
    }

    #[Test]
    public function thank_you_page_redirects_direct_visits_to_contact(): void
    {
        $this->get('/thank-you')->assertRedirect('/contact');
        $this->get('/fr/thank-you')->assertRedirect('/fr/contact');
    }

    #[Test]
    public function thank_you_page_is_not_reusable_after_first_visit(): void
    {
        Notification::fake();
        $this->post('/contact', $this->payload());
        $this->get('/thank-you')->assertOk();
        $this->get('/thank-you')->assertRedirect('/contact');
    }

    #[Test]
    public function french_submission_redirects_to_the_french_thank_you_page(): void
    {
        Notification::fake();

        $this->post('/fr/contact', $this->payload())
            ->assertRedirect('/fr/thank-you');
    }

    #[Test]
    public function product_query_param_preselects_the_product(): void
    {
        $product = Product::firstOrFail();
        $product->update(['has_detail_page' => true]);

        $this->get("/contact?product={$product->slug}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('selectedProduct', $product->id));

        $this->get('/contact?product=nonexistent-slug')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('selectedProduct', null));
    }
}
