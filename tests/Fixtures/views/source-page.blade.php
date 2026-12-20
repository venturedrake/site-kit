<!DOCTYPE html>
<html lang="en-AU">
<head>
    <meta charset="utf-8">
    <x-site-kit::head
        :seo="new \RalphJSmit\Laravel\SEO\Support\SEOData(title: $title, description: $description, canonical_url: $canonical ?? \VentureDrake\SiteKit\SiteProfile::urlFor($path))"
        :noindex="$noindex ?? false"
    />
</head>
<body>
@for ($i = 0; $i < ($headings ?? 1); $i++)
    <h1>{{ $title }}</h1>
@endfor
</body>
</html>
