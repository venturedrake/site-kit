# Changelog

All notable changes to `venturedrake/site-kit` are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).
While the version is 0.x, a breaking change bumps the minor version and anything else bumps the patch version.

## [Unreleased]

## [0.3.0] - 2026-12-21

### Added

- Page sources, for public pages that are neither manifest pages nor Ink posts, such as versioned docs. A site implements `VentureDrake\SiteKit\Contracts\PageSource`, returning `VentureDrake\SiteKit\SourcePage` objects, and lists the class in the new `sources` config key.
- `VentureDrake\SiteKit\PageSources`, which collects the configured sources' pages, and the `VentureDrake\SiteKit\Sitemap\ChangeFrequency` enum.
- `doctor.source_sample` config key (default `25`): how many pages of each source `site:doctor` renders. Null renders them all.
- `Site::allSourcePages()`, `sourcePages()`, `sourceErrors()` and `sourceCoverage()` for custom checks, and `Doctor::sources()`.
- A `sources` field in the `site:doctor --json` and `site-audit` report, and a `kind` field (`manifest` or `source`) in the `list-pages` and `get-page-seo` output.

### Changed

- The sitemap lists source pages after the manifest pages and before the blog. A source that throws is reported and its pages are left out; the sitemap is still served.
- `site:doctor` renders a sample of each source's pages for the Pages render, Titles, Descriptions, Canonicals, Indexability and Headings checks, and the Sitemap check needs every source page to be listed. Pages render fails when a source throws.
- `get-page-seo` accepts a path from a page source.
- The MCP server reports version 0.3.0.

## [0.2.1] - 2026-12-20

### Added

- `ink.use_seo_fields` (default `true`) and `ink.title_max` (default `60`) config keys.

### Fixed

- Ink posts use the SEO title and description saved on the post, in `<title>`, `og:title` and the meta description. Before, Ink's post title and excerpt were always used.
- The site name is no longer appended to a blog title when the result would be longer than 60 characters.

## [0.2.0] - 2026-12-20

### Added

- Optional read-only MCP server, `VentureDrake\SiteKit\Mcp\SiteServer`, with the `site-audit`, `list-pages` and `get-page-seo` tools. Callers need a token with the `site-kit:audit` ability and are resolved on the `mcp.guard` config key.
- `laravel/mcp` `^1.2.1` as an optional dependency (in `suggest` and `require-dev`). Nothing outside `src/Mcp` uses it.
- `site:doctor --json` and the `site-audit` tool share one report shape, built by `Doctor::report()`.

### Fixed

- `site:doctor` renders pages as a signed-out visitor, so authentication and session state from the calling request (such as an MCP call) no longer leak into the rendered pages.
- `get-page-seo` skips JSON-LD `@type` values that are not strings.

## [0.1.0] - 2026-12-19

### Added

- Site profile in `config/site-kit.php`: site name, canonical URL, brand assets, tracking IDs and robots rules.
- `<x-site-kit::head />` component: title, description, canonical, Open Graph and Twitter tags, robots, icons, structured data, Search Console verification and the GA4 tag.
- Page manifest that the head, the structured data, the sitemap and the checks all read.
- Schema graph with Organization, BreadcrumbList and FAQPage.
- `/sitemap.xml`, merging manifest pages with Ink blog posts.
- `/robots.txt` per host.
- `site-kit:assets` command to cut the icon set and default sharing image from one source PNG.
- `site:doctor` command with 13 checks and a `--json` option.
- Ink SEO transformer (`InkSeo`) that aligns blog `<head>` tags.
- `doctor.render_url` config key (`SITE_DOCTOR_URL`) to render pages on a host other than the canonical one.

[Unreleased]: https://github.com/venturedrake/site-kit/compare/v0.3.0...HEAD
[0.3.0]: https://github.com/venturedrake/site-kit/compare/v0.2.1...v0.3.0
[0.2.1]: https://github.com/venturedrake/site-kit/compare/v0.2.0...v0.2.1
[0.2.0]: https://github.com/venturedrake/site-kit/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/venturedrake/site-kit/releases/tag/v0.1.0
