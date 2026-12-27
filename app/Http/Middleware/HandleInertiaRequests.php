<?php

namespace App\Http\Middleware;

use App\Models\Enquiry;
use App\Models\ProductCategory;
use App\Models\SiteSetting;
use App\Support\I18n;
use App\Support\ResponsiveImages;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * Admin screens are authenticated tooling, not crawlable content. Their
     * lazily-loaded rich-text editor intentionally hydrates on the client.
     *
     * @var array<int, string>
     */
    protected $withoutSsr = ['admin*'];

    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'site' => fn () => collect(SiteSetting::merged())->only(
                'short_name', 'legal_name', 'tagline', 'phone', 'phone_href',
                'whatsapp', 'tawk_property', 'email', 'address', 'branch_address', 'offices', 'socials',
                'founded', 'founder', 'logo', 'brochure'
            )->put('name', SiteSetting::get('short_name'))
                ->put('socials', array_filter(SiteSetting::get('socials', [])))
                ->put('logo_uploaded', SiteSetting::where('key', 'logo')->exists())
                ->all(),
            'nav' => fn () => [
                'categories' => ProductCategory::select(['id', 'name', 'slug', 'icon', 'i18n'])
                    ->withCount('products')
                    ->orderBy('sort_order')
                    ->get()
                    ->map(fn ($c) => [
                        'name' => $c->trans('name'),
                        'href' => SetLocale::url("product/{$c->slug}", app()->getLocale()),
                        'icon' => $c->icon,
                        'count' => $c->products_count,
                    ]),
            ],
            // Public-site locale (en/fr/es) - URL prefix via SetLocale.
            'locale' => fn () => app()->getLocale(),
            'i18n' => fn () => I18n::dict(app()->getLocale()),
            // Metadata for admin images uploaded after this frontend build.
            'responsiveImages' => fn () => ResponsiveImages::uploadedManifest(),
            // Alternate URLs of this page in every locale (switcher + hreflang).
            'locales' => function () use ($request) {
                $path = preg_replace('#^(fr|es)(?=/|$)#', '', trim($request->path(), '/')) ?? '';
                $qs = $request->getQueryString();

                return collect(SetLocale::LOCALES)
                    ->mapWithKeys(fn ($l) => [$l => SetLocale::absolute($path, $l).($qs ? "?{$qs}" : '')])
                    ->all();
            },
            'flash' => fn () => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            'auth' => fn () => [
                'user' => $request->user()?->only('name', 'email'),
            ],
            // Admin chrome data - guest requests short-circuit before the query.
            'admin' => fn () => [
                'unreadEnquiries' => $request->user() ? Enquiry::unread()->count() : 0,
            ],
        ];
    }
}
