@if ($explicitNoindex)
<meta name="robots" content="noindex, follow">
@endif
{!! seo($seoData) !!}
@if ($themeColor)
<meta name="theme-color" content="{{ $themeColor }}">
@endif
@foreach ($icons as $icon)
<link rel="{{ $icon['rel'] }}" href="{{ $icon['href'] }}"@isset($icon['type']) type="{{ $icon['type'] }}"@endisset @isset($icon['sizes']) sizes="{{ $icon['sizes'] }}"@endisset>
@endforeach
@if ($verification)
<meta name="google-site-verification" content="{{ $verification }}">
@endif
@if (! empty($graph))
<script type="application/ld+json">{!! json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endif
@if ($ga4)
<script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga4 }}"></script>
<script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', @json($ga4));
</script>
@endif
