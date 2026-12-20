# site-kit

Technical SEO basics for Venture Drake's Laravel sites, installed once and checked on every deploy.

- **Site profile**: one config file for the site's name, canonical URL, brand assets and tracking IDs.
- **Head component**: title, description, canonical, Open Graph and Twitter tags, robots, icons, structured data, Search Console verification and the GA4 tag.
- **Page manifest**: one array describes every marketing page; the head, the structured data, the sitemap and the checks all read it.
- **robots.txt per host** and a **sitemap** that merges manifest pages with Ink blog posts.
- **`site-kit:assets`**: cuts the icon set and default sharing image from one source PNG.
- **`site:doctor`**: a pass or fail check of all of the above, for CI.
- **MCP server (optional)**: read-only audit tools an AI agent can call, served next to Ink's `BlogServer`.

Requires PHP 8.3+, Laravel 12 or 13. Built on `ralphjsmit/laravel-seo` and `spatie/laravel-sitemap`.

## Install

```bash
composer require venturedrake/site-kit:^0.2
php artisan vendor:publish --tag=site-kit-config
```

Versions follow [Semantic Versioning](https://semver.org). While the version is 0.x, a minor release (0.2 to 0.3) may break things, so the constraint above only takes patch releases. See [CHANGELOG.md](CHANGELOG.md) for what changed in each release.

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

## MCP server (optional)

With `laravel/mcp` installed, `VentureDrake\SiteKit\Mcp\SiteServer` lets an AI agent audit the site. Every tool is read-only. Marketing pages (the manifest, titles, descriptions and templates) are still changed in code and deployed; the agent reports what to change.

```bash
composer require laravel/mcp:^1.2.1 laravel/sanctum
```

Use 1.2.1 or later. Composer refuses every 0.9.x release because of security advisories (GHSA-xm6v-m5jf-fqcc and others), even though Ink suggests `^0.9`.

Register the server in `routes/ai.php`, beside Ink's blog server:

```php
use Laravel\Mcp\Facades\Mcp;
use Relaticle\Ink\Mcp\BlogServer;
use VentureDrake\SiteKit\Mcp\SiteServer;

Mcp::web('/mcp/blog', BlogServer::class)->middleware('auth:sanctum');
Mcp::web('/mcp/site', SiteServer::class)->middleware('auth:sanctum');
```

Give the agent a Sanctum token with the `site-kit:audit` ability:

```php
$token = $user->createToken('agent', ['site-kit:audit'])->plainTextToken;
```

| Tool | Returns |
| --- | --- |
| `site-audit` | The `site:doctor --json` report: `passed`, and each check's status and messages |
| `list-pages` | Every manifest page's path, title, description, `noindex` and priority |
| `get-page-seo` | For one manifest path, rendered as production serves it: status, title, description, canonical, robots, `og:image` and JSON-LD types |

The caller is resolved on `mcp.guard` in `config/site-kit.php` (null is the default guard). A missing caller gets `Unauthenticated.`; a token without the ability gets `Token missing required ability: site-kit:audit`.

The ability is checked only when the caller has `tokenCan()`, the same way Ink's tools check theirs. A user signed in through a session (Sanctum's `TransientToken`, whose `tokenCan()` allows everything) and a user model without `HasApiTokens` are let through. Keep the route behind `auth:sanctum` and issue scoped tokens to agents.

Nothing outside `src/Mcp` uses `laravel/mcp`, so the package works without it. CI runs the suite with it removed.

## Ink blog

When `relaticle/ink` is installed, published posts are added to the sitemap, the site name is appended to blog titles, and tag and category archives are served `noindex, follow` and left out of the sitemap. Set `sitemap.index_archives` to `true` to index them.

A post's head uses the SEO title and description saved on it in Ink's form or through Ink's MCP tools. When a post has none, the post title and excerpt are used. Ink on its own always prints the post title and excerpt; site-kit corrects this.

The site name (` | Name`) is appended to a blog title only if the result is at most 60 characters. A longer title is printed without it.

| Key | Default | |
|---|---|---|
| `ink.use_seo_fields` | `true` | Use the post's SEO title and description. Set to `false` to keep Ink's values. |
| `ink.title_max` | `60` | The longest a title may be with the site name appended. `null` always appends it. |

A site that published `config/site-kit.php` before these keys existed gets the defaults above.

## Releasing

Work lands on `develop`. Every merge into `main` is a release, tagged `vX.Y.Z`.

1. On `develop`, move the `## [Unreleased]` entries in `CHANGELOG.md` under a new `## [X.Y.Z] - YYYY-MM-DD` heading (today's date), leave `## [Unreleased]` empty, and update the compare links at the bottom. While the version is 0.x, bump the minor version for a breaking change and the patch version for anything else. When a release starts a new minor version, also bump `extra.branch-alias.dev-main` in `composer.json` (for example to `0.4.x-dev` after releasing 0.3.0).
2. Open a pull request from `develop` into `main` and merge it. The changelog check fails if `CHANGELOG.md` is not changed.
3. Tag the merge on `main`:

   ```bash
   git checkout main && git pull
   git tag -a vX.Y.Z -m "vX.Y.Z"
   ```

4. Push the tag:

   ```bash
   git push origin vX.Y.Z
   ```

   The release workflow checks the tag is on `main`, runs the tests, and publishes the GitHub Release with the notes from the changelog section.

## Not in this release

- Per-post sharing images: `ShareImage::forTitle()` generates one given a TrueType font in `brand.share.font`, but nothing calls it for Ink posts yet.
- HTTP to HTTPS and trailing-slash redirects are web-server behaviour and are not checked, because the doctor does not make network requests.
