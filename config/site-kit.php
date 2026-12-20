<?php

use VentureDrake\SiteKit\Doctor\Checks\Canonicals;
use VentureDrake\SiteKit\Doctor\Checks\Descriptions;
use VentureDrake\SiteKit\Doctor\Checks\Headings;
use VentureDrake\SiteKit\Doctor\Checks\Icons;
use VentureDrake\SiteKit\Doctor\Checks\Indexability;
use VentureDrake\SiteKit\Doctor\Checks\PagesRender;
use VentureDrake\SiteKit\Doctor\Checks\Redirects;
use VentureDrake\SiteKit\Doctor\Checks\RobotsRules;
use VentureDrake\SiteKit\Doctor\Checks\ShareImages;
use VentureDrake\SiteKit\Doctor\Checks\SitemapCoverage;
use VentureDrake\SiteKit\Doctor\Checks\StructuredData;
use VentureDrake\SiteKit\Doctor\Checks\Titles;
use VentureDrake\SiteKit\Doctor\Checks\Tracking;

return [

    /*
    |--------------------------------------------------------------------------
    | Site profile
    |--------------------------------------------------------------------------
    |
    | Who the site is. The canonical URL is the origin every canonical link,
    | sitemap entry and structured-data @id is built on, so it is set here
    | once rather than read from the request host or APP_URL.
    |
    */

    'site' => [
        'name' => env('APP_NAME', 'Laravel'),
        'url' => env('SITE_URL', env('APP_URL', 'http://localhost')),
        'email' => null,
        'address' => [
            'street' => null,
            'locality' => null,
            'region' => null,
            'postcode' => null,
            'country' => null,
        ],
        'area_served' => null,
        'socials' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Brand assets
    |--------------------------------------------------------------------------
    |
    | Paths are relative to the public directory. `icon` is the square PNG
    | (512px or larger) that `site-kit:assets` cuts the icon set from, and
    | `icons` is the list of <link> tags the head component prints.
    |
    */

    'brand' => [
        'logo' => null,
        'icon' => null,
        'theme_color' => null,
        'icons' => [
            ['rel' => 'icon', 'href' => 'favicon.ico', 'sizes' => '48x48'],
            ['rel' => 'icon', 'href' => 'site-kit/icon-192.png', 'type' => 'image/png', 'sizes' => '192x192'],
            ['rel' => 'apple-touch-icon', 'href' => 'site-kit/apple-touch-icon.png'],
        ],
        'share' => [
            'logo' => null,
            'background' => '#FFFFFF',
            'foreground' => '#111111',
            'font' => null,
            'default' => 'site-kit/share-default.png',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Indexing and tracking
    |--------------------------------------------------------------------------
    |
    | Outside the environments listed here every page is served `noindex`,
    | robots.txt disallows everything and no tracking tag is printed, so a
    | staging copy can never be indexed or pollute analytics.
    |
    */

    'indexable_environments' => ['production'],

    'tracking' => [
        'ga4' => env('SITE_GA4_ID'),
        'search_console' => env('SITE_SEARCH_CONSOLE_VERIFICATION'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Page manifest
    |--------------------------------------------------------------------------
    |
    | Config keys holding the page manifest and the legacy redirect map. A
    | site that already keeps its manifest elsewhere points these at it.
    |
    | Each page is keyed by its path:
    |
    |   '/features' => [
    |       'title' => '…', 'description' => '…',
    |       'crumbs' => [['/', 'Home'], ['/features', 'Features']],
    |       'faqs' => [['q' => '…', 'a' => '<p>…</p>']],
    |       'noindex' => false, 'priority' => 0.8,
    |   ],
    |
    */

    'manifest' => [
        'pages' => 'site-kit.pages',
        'redirects' => 'site-kit.redirects',
    ],

    'pages' => [],

    'redirects' => [],

    /*
    |--------------------------------------------------------------------------
    | Page sources
    |--------------------------------------------------------------------------
    |
    | Classes implementing VentureDrake\SiteKit\Contracts\PageSource, for
    | public pages that are neither in the manifest nor Ink posts, such as
    | versioned docs. Each is resolved from the container. Its pages are
    | added to the sitemap, checked by site:doctor and listed by the MCP
    | tools. A path the manifest lists is left to the manifest, and between
    | sources the first to give a path wins.
    |
    | A source that throws is reported and left out of the sitemap, which is
    | still served; site:doctor fails until it is fixed.
    |
    */

    'sources' => [],

    /*
    |--------------------------------------------------------------------------
    | Structured data
    |--------------------------------------------------------------------------
    |
    | Extra nodes added to every page's schema.org graph beside Organization.
    | `{url}` in any string is replaced with the canonical site URL.
    |
    */

    'schema' => [
        'nodes' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Sitemap
    |--------------------------------------------------------------------------
    */

    'sitemap' => [
        'route' => true,
        'blog' => true,
        'index_archives' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | robots.txt
    |--------------------------------------------------------------------------
    |
    | `disallow` applies on every host. `hosts` overrides it for a named host,
    | for example an app subdomain with nothing to index. A static
    | public/robots.txt shadows the route and must be deleted.
    |
    */

    'robots' => [
        'route' => true,
        'disallow' => [],
        'hosts' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Ink blog
    |--------------------------------------------------------------------------
    |
    | When the Ink blog package is installed, its <head> is brought into line
    | with the manifest pages: the site name is appended to titles and the tag
    | and category archives are kept out of the index.
    |
    | `use_seo_fields` puts the SEO title and description saved on a post (in
    | Ink's form or through its MCP tools) in the post's <head>, in place of
    | the post title and excerpt. `title_max` is the longest a title may be
    | with the site name appended; a title that would run past it is printed
    | without the name. Set it to null to always append the name.
    |
    */

    'ink' => [
        'seo' => true,
        'route_prefix' => 'blog.',
        'title_suffix' => true,
        'title_max' => 60,
        'use_seo_fields' => true,
        'listing_description' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | MCP server
    |--------------------------------------------------------------------------
    |
    | Used only when laravel/mcp is installed and the site registers
    | SiteServer. Callers are resolved on this guard (null is the default
    | guard) and need a token with the `site-kit:audit` ability.
    |
    */

    'mcp' => [
        'guard' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | site:doctor
    |--------------------------------------------------------------------------
    */

    'doctor' => [
        /*
         * The origin pages are rendered on while checking. Leave null to use
         * the canonical site URL. Set it where the application only routes
         * its pages on another host, such as a local or CI domain; canonical
         * and sitemap URLs are still expected on the canonical site URL.
         */
        'render_url' => env('SITE_DOCTOR_URL'),

        'title' => ['min' => 15, 'max' => 70],
        'description' => ['min' => 50, 'max' => 170],
        'placeholders' => ['[TO BE COMPLETED]', 'Lorem ipsum'],

        /*
         * How many pages from each page source are rendered and checked,
         * spread evenly through the source. Null checks every page. Every
         * page is still checked for a sitemap entry.
         */
        'source_sample' => 25,

        'checks' => [
            PagesRender::class,
            Titles::class,
            Descriptions::class,
            Canonicals::class,
            Indexability::class,
            Headings::class,
            SitemapCoverage::class,
            RobotsRules::class,
            ShareImages::class,
            Icons::class,
            StructuredData::class,
            Redirects::class,
            Tracking::class,
        ],
    ],

];
