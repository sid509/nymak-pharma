<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Http\Requests\EnquiryRequest;
use App\Models\Enquiry;
use App\Models\PageContent;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Notifications\EnquiryReceived;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    public function create(): Response
    {
        // ?product={slug-or-id} pre-selects a product in the enquiry form -
        // product detail CTAs deep-link here.
        $selected = request('product')
            ? Product::where('has_detail_page', true)
                ->where(fn ($q) => $q->where('slug', request('product'))
                    ->orWhere('id', request('product')))
                ->value('id')
            : null;

        return Inertia::render('Contact', [
            'seo' => Seo::make(
                'Pharmaceutical Company in India: Contact',
                'Contact a pharmaceutical company in India for export enquiries, distribution & tenders: offices in Gujarat, the UK, Sierra Leone & Liberia, West Africa.'
            )->override('contact')->breadcrumbs([
                ['Home', SetLocale::absolute('/')],
                ['Contact Us', SetLocale::absolute('/contact')],
            ])->toArray(),
            'offices' => SiteSetting::get('offices', []),
            'content' => PageContent::for('contact'),
            'products' => Product::where('has_detail_page', true)
                ->orderBy('name')
                ->get(['id', 'name', 'i18n'])
                ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name]),
            'selectedProduct' => $selected,
            'formStartedAt' => now()->timestamp,
            'honeypot' => config('nymak.enquiry.honeypot'),
        ]);
    }

    public function store(EnquiryRequest $request): RedirectResponse
    {
        // Honeypot/min-time gate: fake success, store nothing - but log why
        // so real submissions caught by the gate stay diagnosable.
        if ($request->looksLikeSpam()) {
            \Log::warning('Enquiry discarded by spam gate', [
                'reason' => $request->filled(config('nymak.enquiry.honeypot')) ? 'honeypot' : 'min_time',
                'email' => $request->input('email'),
                'ip' => $request->ip(),
            ]);

            return redirect()->route('contact')->with('success',
                __('Thank you. Your enquiry has been received. Our team will respond shortly.'));
        }

        $enquiry = Enquiry::create([
            ...$request->safe()->except([config('nymak.enquiry.honeypot'), 'form_started_at', 'privacy']),
            'ip_address' => $request->ip(),
        ]);

        Notification::route('mail', config('nymak.enquiry.notify_to'))
            ->notify(new EnquiryReceived($enquiry));

        // Real submissions land on the dedicated /thank-you page - its
        // page_view and generate_lead events are the conversion signals.
        return redirect()->route('contact.thanks')
            ->with('enquiry_submitted', true)
            ->with('enquiry_name', $enquiry->name);
    }
}
