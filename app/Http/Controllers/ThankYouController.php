<?php

namespace App\Http\Controllers;

use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ThankYouController extends Controller
{
    public function __invoke(): Response|RedirectResponse
    {
        // Reachable only in the request right after a real enquiry submit -
        // direct visits and crawlers bounce to /contact so analytics conversion
        // counts aren't inflated.
        if (! session()->pull('enquiry_submitted')) {
            return redirect()->route('contact');
        }

        return Inertia::render('ThankYou', [
            'seo' => [
                ...Seo::make('Thank You', 'Your enquiry has been received. Our exports team will get back to you shortly.')->toArray(),
                'robots' => 'noindex, nofollow',
            ],
            'name' => session()->pull('enquiry_name'),
        ]);
    }
}
