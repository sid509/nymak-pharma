# {{ $c['name'] }} — full URL index

> {{ $c['description'] }}

Every indexable page on the site (English canonical; French and Spanish
versions exist at /fr and /es prefixes). See {{ url('/llms.txt') }} for the
summary version and {{ url('/sitemap.xml') }} for the XML sitemap.

## Company

- [Home]({{ url('/') }})
- [About Us]({{ url('/about') }})
- [Manufacturing]({{ url('/manufacturing') }})
- [Ahmedabad Office]({{ url('/ahmedabad') }})
- [Quality & Certifications]({{ url('/quality-certifications') }})
- [Global Presence]({{ url('/global-presence') }})
- [Team]({{ url('/team') }})
- [Inside Nymak]({{ url('/inside-nymak') }})
- [FAQs]({{ url('/faqs') }})
- [Contact]({{ url('/contact') }})
- [Privacy Policy]({{ url('/privacy-policy') }})
- [Terms of Use]({{ url('/terms') }})

## Products

- [Products overview]({{ url('/products') }})
@foreach($categories as $cat)
- [{!! $cat->name !!}]({{ url('/product/'.$cat->slug) }}) — [full product list]({{ url('/product/'.$cat->slug.'/products') }})
@endforeach

## Product detail pages

@foreach($products as $p)
- [{!! $p->name !!}]({{ url('/product/'.$p->category->slug.'/'.$p->slug) }})
@endforeach

## Team members

@foreach($members as $m)
- [{!! $m->name !!} — {!! $m->role !!}]({{ url('/team/'.$m->slug) }})
@endforeach

## Articles

- [Blog index]({{ url('/blog') }})
@foreach($posts as $post)
- [{!! $post->title !!}]({{ url('/blog/'.$post->slug) }})
@endforeach
