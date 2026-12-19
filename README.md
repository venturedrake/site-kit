# site-kit

Technical SEO basics for Venture Drake's Laravel sites, installed once and checked on every deploy.

- **Site profile**: one config file for the site's name, canonical URL, brand assets and tracking IDs.
- **Head component**: title, description, canonical, Open Graph and Twitter tags, robots, icons, structured data, Search Console verification and the GA4 tag.
- **Page manifest**: one array describes every marketing page; the head, the structured data, the sitemap and the checks all read it.
- **robots.txt per host** and a **sitemap** that merges manifest pages with Ink blog posts.
- **`site-kit:assets`**: cuts the icon set and default sharing image from one source PNG.
- **`site:doctor`**: a pass or fail check of all of the above, for CI.

Requires PHP 8.3+, Laravel 12 or 13. Built on `ralphjsmit/laravel-seo` and `spatie/laravel-sitemap`.

## Install

While the package is private, add the repository to the site's `composer.json`:

```json
"repositories": [
    { "type": "vcs", "url": "https://github.com/venturedrake/site-kit" }
]
```

```bash
composer require venturedrake/site-kit
php artisan vendor:publish --tag=site-kit-config
```

## Set up a site

1. Fill in `config/site-kit.php`: `site`, `brand`, `tracking`, `robots`.
2. List the pages under `pages`, keyed by path. A site that already keeps a manifest elsewhere points `manifest.pages` and `manifest.redirects` at those config keys instead.
3. Replace the layout's own title, description, canonical, robots, icon, JSON-LD and GA tags with:

   ```blade
   <x-site-kit::head />
   ```

4. Delete `public/robots.txt` and any sitemap route of the site's own. The package serves `/robots.txt` and `/sitemap.xml`.
5. Set `brand.icon` to a square PNG (512px or larger) and run `php artisan site-kit:assets`.
6. Run `php artisan site:doctor` and fix what it reports.

## The head component

On a manifest page it needs no arguments. Elsewhere:

```blade
{{-- A page whose controller already called seo()->for($model), such as an Ink post --}}
<x-site-kit::head />

{{-- A one-off page --}}
<x-site-kit::head :seo="new SEOData(title: 'Thanks', description: '…')" :noindex="true" />
```

Outside the environments listed in `indexable_environments` (production by default), every page is served `noindex`, robots.txt disallows everything and the GA4 tag is left out.

## site:doctor

```bash
php artisan site:doctor          # human-readable
php artisan site:doctor --json   # for tooling
```

It renders every manifest page through the application's own HTTP kernel on the canonical host, as production would serve it, so it needs no running web server. It exits non-zero when any check fails.

Where the application only routes its pages on a host other than the canonical one (a local or CI domain), set `SITE_DOCTOR_URL` to that origin. Pages are rendered there; canonical and sitemap URLs are still expected on the site URL.

| Check | Fails when |
| --- | --- |
| Pages render | A manifest page does not return 200 |
| Titles | An indexable page has no title, or shares one (length outside 15 to 70 is a warning) |
| Descriptions | An indexable page has no description, or shares one (length outside 50 to 170 is a warning) |
| Canonicals | A page is not self-canonical on the site URL |
| Indexability | An indexable page is served `noindex`, a `noindex` page is not, or placeholder text is on an indexable page |
| Headings | A page does not have exactly one `<h1>` |
| Sitemap | An indexable page is missing, a `noindex` page is listed, or a URL is off the canonical origin |
| robots.txt | A static `public/robots.txt` shadows the route, an indexable page is disallowed, or the sitemap is not named |
| Sharing images | A page has no `og:image`, or the file does not exist |
| Icons | The icon or Apple touch icon link is missing, or its file does not exist |
| Structured data | JSON-LD does not parse, Organization is missing, or breadcrumb or FAQ counts differ from the manifest |
| Redirects | A legacy URL in the redirect map does not 301 to its target |
| Tracking | A page lacks the GA4 tag (no ID configured is a warning) |

As a Pest test:

```php
test('the site passes its technical SEO check', function () {
    $this->artisan('site:doctor')->assertSuccessful();
});
```

Checks are listed in `doctor.checks`; add a class implementing `VentureDrake\SiteKit\Doctor\Check` to extend them.

## Ink blog

When `relaticle/ink` is installed, published posts are added to the sitemap, the site name is appended to blog titles, and tag and category archives are served `noindex, follow` and left out of the sitemap. Set `sitemap.index_archives` to `true` to index them.

## Not in this release

- The MCP server (Ink's `BlogServer` plus a `site_audit` tool) is planned for v0.2.
- Per-post sharing images: `ShareImage::forTitle()` generates one given a TrueType font in `brand.share.font`, but nothing calls it for Ink posts yet.
- HTTP to HTTPS and trailing-slash redirects are web-server behaviour and are not checked, because the doctor does not make network requests.
