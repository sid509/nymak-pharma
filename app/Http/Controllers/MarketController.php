<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Models\Market;
use App\Models\PageContent;
use App\Models\SiteSetting;
use App\Support\Seo;
use Inertia\Inertia;
use Inertia\Response;

class MarketController extends Controller
{
    public function index(): Response
    {
        // The approved pinboard is intentionally static: pins and the
        // region list need placement/category data only. Rich market content
        // remains editable for a future detail experience but is not serialized
        // into every public visit while no public UI consumes it.
        $offices = collect(SiteSetting::get('offices', []));

        $markets = Market::orderBy('sort_order')
            ->get(['name', 'slug', 'iso_code', 'region', 'pin_type', 'latitude', 'longitude', 'show_in_portfolio', 'i18n'])
            ->map(fn ($m) => [
                'name' => $m->name,
                'slug' => $m->slug,
                'iso_code' => $m->iso_code,
                'region' => $m->region,
                'pin_type' => $m->pin_type,
                'latitude' => $m->latitude,
                'longitude' => $m->longitude,
                'featured' => $m->show_in_portfolio,
            ])->values();

        return Inertia::render('Markets/Index', [
            'seo' => Seo::make(
                'Pharmaceutical Exporter India: 24+ Markets',
                'A pharmaceutical exporter India relies on across 24+ countries in Africa, the Middle East, Asia & the South Pacific. Explore our global market map today.'
            )->override('markets.index')->breadcrumbs([
                ['Home', SetLocale::absolute('/')],
                ['Global Presence', SetLocale::absolute('/global-presence')],
            ])->toArray(),
            'markets' => $markets,
            'offices' => $offices->values(),
            'content' => PageContent::for('markets.index'),
        ]);
    }
}
