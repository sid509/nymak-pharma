<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Models\JourneyItem;
use App\Models\Market;
use App\Models\PageContent;
use App\Models\ProductCategory;
use App\Models\SiteSetting;
use App\Models\TeamMember;
use App\Support\Seo;
use Inertia\Inertia;
use Inertia\Response;

class InsideController extends Controller
{
    public function __invoke(): Response
    {
        // Portfolio markets with the products supplied in each - the market
        // explorer's data source.
        $portfolio = Market::where('show_in_portfolio', true)
            ->orderBy('sort_order')
            ->with(['products' => fn ($q) => $q->where('has_detail_page', true)
                ->with('category:id,name,slug,i18n')
                ->select('id', 'market_id', 'product_category_id', 'name', 'slug', 'image', 'i18n')])
            ->get()
            ->map(fn ($m) => [
                'name' => $m->name,
                'region' => $m->region,
                'description' => $m->description,
                'products' => $m->products->map(fn ($p) => [
                    'name' => $p->name,
                    'image' => $p->image,
                    'category' => $p->category->name,
                    'url' => "/product/{$p->category->slug}/{$p->slug}",
                ])->values(),
            ]);

        return Inertia::render('Inside', [
            'seo' => Seo::make(
                'Inside Nymak Pharma: Our Interactive Story',
                'An interactive walk through Nymak Pharma: from a 1998 startup in Mundra to a pharmaceutical export company trusted across 24+ export countries worldwide.'
            )->override('inside')->breadcrumbs([
                ['Home', SetLocale::absolute('/')],
                ['Inside Nymak', SetLocale::absolute('/inside-nymak')],
            ])->toArray(),
            'content' => PageContent::for('inside'),
            'stats' => SiteSetting::get('stats', []),
            'timeline' => JourneyItem::orderBy('sort_order')->orderBy('id')
                ->get(['year', 'title', 'body', 'icon', 'image', 'image_2', 'fit', 'i18n'])
                ->map(fn ($j) => [
                    'year' => $j->year, 'title' => $j->title, 'body' => $j->body,
                    'icon' => $j->icon, 'image' => $j->image, 'image_2' => $j->image_2,
                    'fit' => $j->fit,
                ]),
            'portfolio' => $portfolio,
            'categories' => ProductCategory::select(['name', 'slug', 'intro', 'i18n'])
                ->withCount('products')
                ->orderBy('sort_order')
                ->get(),
            'leadership' => TeamMember::where('is_leadership', true)->orderBy('sort_order')
                ->get(['name', 'slug', 'role', 'photo', 'bio', 'i18n'])
                ->map(fn ($m) => [
                    'name' => $m->name, 'slug' => $m->slug, 'role' => $m->role,
                    'photo' => $m->photo, 'initials' => $m->initials(),
                    'has_page' => filled($m->bio),
                ]),
        ]);
    }
}
