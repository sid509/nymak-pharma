<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
        <meta name="theme-color" content="#ffffff">

        @php($seo = $page['props']['seo'] ?? [])
        @php($siteName = \App\Models\SiteSetting::get('short_name'))
        @php($pageTitle = empty($seo['title']) ? $siteName : $seo['title'] . ' | ' . $siteName)
        @php($locales = $page['props']['locales'] ?? [])
        @php($ogLocaleMap = ['en' => 'en_US', 'fr' => 'fr_FR', 'es' => 'es_ES'])
        @php($gtmId = config('nymak.analytics.gtm_id'))
        @php($gaId = config('nymak.analytics.ga4_id'))

        @if ($gtmId)
            <script>
                (function (w, d, s, l, i) {
                    w[l] = w[l] || [];
                    w[l].push({ 'gtm.start': new Date().getTime(), event: 'gtm.js' });
                    var f = d.getElementsByTagName(s)[0];
                    var j = d.createElement(s);
                    var dl = l !== 'dataLayer' ? '&l=' + l : '';
                    j.async = true;
                    j.src = 'https://www.googletagmanager.com/gtm.js?id=' + i + dl;
                    f.parentNode.insertBefore(j, f);
                })(window, document, 'script', 'dataLayer', @js($gtmId));
            </script>
        @endif

        <title>{{ $pageTitle }}</title>
        @if (!empty($seo['description']))
            <meta name="description" content="{{ $seo['description'] }}">
        @endif
        @if (!empty($seo['canonical']))
            <link rel="canonical" href="{{ $seo['canonical'] }}">
        @endif
        @foreach ($locales as $altLocale => $altUrl)
            <link rel="alternate" hreflang="{{ $altLocale }}" href="{{ $altUrl }}">
        @endforeach
        @if (!empty($locales['en']))
            <link rel="alternate" hreflang="x-default" href="{{ $locales['en'] }}">
        @endif
        <meta name="robots" content="{{ $seo['robots'] ?? 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1' }}">

        {{-- Open Graph --}}
        <meta property="og:type" content="{{ $seo['type'] ?? 'website' }}">
        <meta property="og:title" content="{{ $pageTitle }}">
        @if (!empty($seo['description']))
            <meta property="og:description" content="{{ $seo['description'] }}">
        @endif
        <meta property="og:url" content="{{ $seo['url'] ?? $seo['canonical'] ?? url()->current() }}">
        <meta property="og:site_name" content="{{ $seo['site_name'] ?? $siteName }}">
        <meta property="og:locale" content="{{ $ogLocaleMap[app()->getLocale()] ?? 'en_US' }}">
        @foreach ($ogLocaleMap as $code => $ogLoc)
            @if ($code !== app()->getLocale())
                <meta property="og:locale:alternate" content="{{ $ogLoc }}">
            @endif
        @endforeach
        @if (!empty($seo['image']))
            <meta property="og:image" content="{{ $seo['image'] }}">
        @endif

        {{-- X / Twitter card --}}
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $pageTitle }}">
        @if (!empty($seo['description']))
            <meta name="twitter:description" content="{{ $seo['description'] }}">
        @endif
        @if (!empty($seo['image']))
            <meta name="twitter:image" content="{{ $seo['image'] }}">
        @endif

        @if ($gscVerification = config('nymak.analytics.gsc_verification'))
            <meta name="google-site-verification" content="{{ $gscVerification }}">
        @endif

        <link rel="icon" type="image/png" href="/favicon.png">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        {{-- Site-wide schema.org: Organization + WebSite, always present in HTML --}}
        <script type="application/ld+json">{!! \App\Support\Seo::globalSchemaJson() !!}</script>

        {{-- Per-page schema nodes (Product, Article, FAQPage, BreadcrumbList...) --}}
        @foreach (($seo['schema'] ?? []) as $node)
            <script type="application/ld+json" data-page-schema>{!! \App\Support\Seo::schemaNodeJson($node) !!}</script>
        @endforeach

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.jsx'])
        @inertiaHead
    </head>
    <body class="font-sans text-slate-800 antialiased bg-white">
        @if ($gtmId)
            <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $gtmId }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
        @endif
        @if ($gaId)
            <script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaId }}"></script>
            <script>
                window.dataLayer = window.dataLayer || [];
                function gtag(){dataLayer.push(arguments);}
                gtag('js', new Date());
                gtag('config', '{{ $gaId }}');
            </script>
        @endif
        <script>
            window.nymakTrack = function (event, params) {
                var eventParams = params || {};
                @if ($gaId)
                    if (window.gtag) window.gtag('event', event, eventParams);
                @endif
                @if ($gtmId)
                    window.dataLayer = window.dataLayer || [];
                    window.dataLayer.push(Object.assign({ event: event }, eventParams));
                @endif
            };

            if (!window.nymakConversionListener) {
                window.nymakConversionListener = true;
                document.addEventListener('click', function (event) {
                    var target = event.target && event.target.closest ? event.target.closest('[data-nymak-event]') : null;
                    if (!target) return;

                    var params = {};
                    try {
                        params = JSON.parse(target.getAttribute('data-nymak-params') || '{}');
                    } catch (error) {
                        params = {};
                    }
                    window.nymakTrack(target.getAttribute('data-nymak-event'), params);
                }, true);
            }
        </script>
        @inertia
    </body>
</html>
