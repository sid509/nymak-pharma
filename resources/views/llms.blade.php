# {{ $c['name'] }}

> {{ $c['description'] }}

## Company facts

- Legal name: {{ $c['legal_name'] }}
- Founded: {{ $c['founded'] }} by {{ $c['founder'] }}
- HQ & works: {{ $c['address']['street'] }}, {{ $c['address']['city'] }}, {{ $c['address']['region'] }}, {{ $c['address']['country'] }}
- Branch office: {{ $c['branch_address'] }}
@if(!empty($c['offices']))
- International offices: {!! collect($c['offices'])->map(fn ($o) => $o['name'])->implode(' · ') !!}
@endif
- Certifications: WHO-GMP, ISO 13485:2016, Star Export House, Pharmexcil RCMC, IEC, GST
- Contact: {{ $c['phone'] }} · {{ $c['email'] }}
@if(collect($c['socials'] ?? [])->filter()->isNotEmpty())
- Social: {{ collect($c['socials'])->filter()->implode(' · ') }}
@endif

## Product segments

@foreach($categories as $cat)
- {!! $cat->name !!}@if($cat->intro): {!! $cat->intro !!}@endif{!! "\n" !!}@endforeach

## Export markets

{{ $c['stats']['countries'] }} country markets. Named markets include {{ $markets->implode(', ') }}.

## Important pages

- [About Us]({{ url('/about') }}): company history, leadership and credentials
- [Manufacturing]({{ url('/manufacturing') }}): WHO-GMP facility, QC/QA and regulatory capability
- [Quality & Certifications]({{ url('/quality-certifications') }}): WHO-GMP, ISO 13485, Star Export House
- [Products]({{ url('/products') }}): full product portfolio by segment
@foreach($categories as $cat)
- [{!! $cat->name !!}]({{ url('/product/'.$cat->slug) }}): category overview: [full product list]({{ url('/product/'.$cat->slug.'/products') }})
@endforeach
- [Global Presence]({{ url('/global-presence') }}): export markets and international offices
- [Ahmedabad Office]({{ url('/ahmedabad') }}): corporate office — regulatory, design and export operations
- [Team]({{ url('/team') }}): leadership and specialist team
- [Inside Nymak]({{ url('/inside-nymak') }}): interactive company story
- [Blog]({{ url('/blog') }}): company and product insights
- [FAQs]({{ url('/faqs') }}): common questions about products, quality and exports
- [Contact]({{ url('/contact') }}): enquiry form, offices and contact details
- [Privacy Policy]({{ url('/privacy-policy') }}) · [Terms of Use]({{ url('/terms') }})

## Full URL index

- [llms-full.txt]({{ url('/llms-full.txt') }}): every indexable page — product details, team members and articles
- [Sitemap]({{ url('/sitemap.xml') }}): XML sitemap with hreflang alternates (English, French, Spanish)
