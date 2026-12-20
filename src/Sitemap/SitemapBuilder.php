<?php

namespace VentureDrake\SiteKit\Sitemap;

use Closure;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;
use VentureDrake\SiteKit\Manifest;
use VentureDrake\SiteKit\PageSources;
use VentureDrake\SiteKit\SiteProfile;

class SitemapBuilder
{
    private const INK_GENERATOR = 'Relaticle\\Ink\\BlogSitemapGenerator';

    /**
     * Overrides how the blog contributes its URLs.
     *
     * The blog half belongs to the Ink package, which reads it out of its own
     * tables. Swapping the contributor lets a site test that half without
     * seeding them.
     *
     * @var (Closure(Sitemap): Sitemap)|null
     */
    private static ?Closure $blogContributor = null;

    /**
     * Contribute the blog's URLs with the given callback instead of Ink's.
     *
     * Pass null to restore the real generator.
     *
     * @param  (Closure(Sitemap): Sitemap)|null  $callback
     */
    public static function addBlogUsing(?Closure $callback): void
    {
        static::$blogContributor = $callback;
    }

    /**
     * Build the sitemap from the page manifest, the page sources and the blog, in that order.
     *
     * No lastmod is set on manifest pages: a date that cannot be derived
     * honestly is worse than none. A source page gets only the priority,
     * lastmod and changefreq its source gives. Ink sets its own on posts.
     *
     * A page source that throws is reported and its pages are left out;
     * the rest of the sitemap is still served.
     */
    public static function build(): Sitemap
    {
        $sitemap = Sitemap::create();
        $base = SiteProfile::url();

        foreach (Manifest::indexable() as $path => $page) {
            $priority = (float) $page['priority'];

            $sitemap->add(
                Url::create($base.$path)
                    ->setPriority($priority)
                    ->setChangeFrequency($priority >= 0.8
                        ? Url::CHANGE_FREQUENCY_WEEKLY
                        : Url::CHANGE_FREQUENCY_MONTHLY)
            );
        }

        foreach (PageSources::pages() as $path => $page) {
            $url = Url::create($base.$path);

            if ($page->priority !== null) {
                $url->setPriority($page->priority);
            }

            if ($page->lastmod !== null) {
                $url->setLastModificationDate($page->lastmod);
            }

            if ($page->changeFrequency !== null) {
                $url->setChangeFrequency($page->changeFrequency->value);
            }

            $sitemap->add($url);
        }

        $blog = static::$blogContributor ?? static::inkContributor();

        if ($blog === null) {
            return $sitemap;
        }

        return static::rootedOn($base, fn (): Sitemap => static::withoutArchives($blog)($sitemap));
    }

    /**
     * Ink's contributor, or null when the blog is absent or cannot be read.
     *
     * The generator queries its tables unguarded, so where the blog
     * migrations have not run, asking it for URLs would turn /sitemap.xml
     * into a 500. The manifest pages go out either way.
     *
     * @return (Closure(Sitemap): Sitemap)|null
     */
    private static function inkContributor(): ?Closure
    {
        if (! config('site-kit.sitemap.blog') || ! class_exists(self::INK_GENERATOR)) {
            return null;
        }

        $tables = [
            config('ink.tables.posts', 'blog_posts'),
            config('ink.tables.categories', 'blog_categories'),
        ];

        if (config('ink.features.tags', false)) {
            $tables[] = 'blog_tags';
        }

        foreach ($tables as $table) {
            if (! Schema::hasTable($table)) {
                return null;
            }
        }

        return fn (Sitemap $sitemap): Sitemap => (self::INK_GENERATOR)::addToSitemap($sitemap);
    }

    /**
     * The blog contributor, minus tag and category archives unless indexed.
     *
     * Those archives are served `noindex, follow` (see InkSeo), and a sitemap
     * listing pages that ask not to be indexed sends mixed signals. The
     * contributor's URLs go onto a scratch sitemap first and only the rest
     * are copied across.
     *
     * @param  Closure(Sitemap): Sitemap  $contributor
     * @return Closure(Sitemap): Sitemap
     */
    private static function withoutArchives(Closure $contributor): Closure
    {
        if (config('site-kit.sitemap.index_archives')) {
            return $contributor;
        }

        return function (Sitemap $sitemap) use ($contributor): Sitemap {
            $archivePrefixes = static::archivePrefixes();

            foreach ($contributor(Sitemap::create())->getTags() as $tag) {
                if ($archivePrefixes === [] || ! Str::startsWith($tag->url, $archivePrefixes)) {
                    $sitemap->add($tag);
                }
            }

            return $sitemap;
        };
    }

    /**
     * The URL every tag and category archive starts with, on the current root.
     *
     * Read off the routes so a changed blog prefix moves the filter with it.
     * The trailing slash keeps a post whose slug merely begins with "tag" or
     * "category" out of the match.
     *
     * @return list<string>
     */
    private static function archivePrefixes(): array
    {
        $prefix = (string) config('site-kit.ink.route_prefix', 'blog.');
        $prefixes = [];

        foreach ([$prefix.'tag', $prefix.'category'] as $name) {
            $route = Route::getRoutes()->getByName($name);

            if ($route !== null) {
                $prefixes[] = url(Str::before($route->uri(), '{')).'/';
            }
        }

        return $prefixes;
    }

    /**
     * Run the callback with generated URLs rooted on the canonical site URL.
     *
     * The blog builds its URLs with route(), which resolves against the
     * incoming request, while manifest entries are built from the site URL.
     * On any host but the canonical one the two halves would disagree, and
     * search engines discard sitemap entries on a host other than the
     * sitemap's own.
     *
     * @param  Closure(): Sitemap  $callback
     */
    private static function rootedOn(string $base, Closure $callback): Sitemap
    {
        $urls = app(UrlGenerator::class);

        $urls->forceRootUrl($base);
        $urls->forceScheme(parse_url($base, PHP_URL_SCHEME));

        try {
            return $callback();
        } finally {
            $urls->forceRootUrl(null);
            $urls->forceScheme(null);
        }
    }
}
