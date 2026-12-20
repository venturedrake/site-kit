<?php

namespace VentureDrake\SiteKit\Seo;

use Closure;
use Illuminate\Database\Eloquent\Model;
use RalphJSmit\Laravel\SEO\Support\SEOData;
use VentureDrake\SiteKit\SiteProfile;

class InkSeo
{
    private const INK = 'Relaticle\\Ink\\Ink';

    private const INK_POST = 'Relaticle\\Ink\\Models\\Post';

    /**
     * Request attribute the post looked up for this request is kept under.
     */
    private const MEMO = 'site-kit.ink.post';

    /**
     * Overrides how the post on a blog post page is found.
     *
     * The post belongs to the Ink package, which reads it out of its own
     * tables. Swapping the lookup lets a site test this without Ink.
     *
     * @var (Closure(string): ?Model)|null
     */
    private static ?Closure $postFinder = null;

    /**
     * Find the post with the given callback instead of Ink's model.
     *
     * Pass null to restore the real lookup.
     *
     * @param  (Closure(string): ?Model)|null  $callback
     */
    public static function findPostUsing(?Closure $callback): void
    {
        static::$postFinder = $callback;
    }

    /**
     * Bring the Ink blog's <head> into line with the manifest pages.
     *
     * Ink builds its own SEOData inside its controllers, so this runs as a
     * laravel-seo transformer: the one hook that sees every blog page (post,
     * index, category and tag) without forking the package's views or routes.
     */
    public static function transform(SEOData $data): SEOData
    {
        $prefix = (string) config('site-kit.ink.route_prefix', 'blog.');

        if (! config('site-kit.ink.seo') || ! request()->routeIs($prefix.'*')) {
            return $data;
        }

        if (config('site-kit.ink.use_seo_fields', true) && request()->routeIs($prefix.'show', $prefix.'*.show')) {
            static::applySeoFields($data);
        }

        if (config('site-kit.ink.title_suffix')) {
            $data->title = static::brand($data->title);
            $data->openGraphTitle = static::brand($data->openGraphTitle);
        }

        $listing = config('site-kit.ink.listing_description') ?? config('ink.feed.description');

        if ($listing && (request()->routeIs($prefix.'index') || blank($data->description))) {
            $data->description = $listing;
        }

        /**
         * Tag and category archives are thin lists of posts already indexed on
         * their own. `follow` still lets a crawler reach the posts.
         */
        if (request()->routeIs($prefix.'tag', $prefix.'category') && ! config('site-kit.sitemap.index_archives')) {
            $data->robots = 'noindex, follow';
        }

        return $data;
    }

    /**
     * Use the title and description saved on the post's SEO record.
     *
     * Ink's Post::getDynamicSEOData() returns the post title and excerpt, and
     * laravel-seo lets those win over the SEO record, so the values written by
     * Ink's form and MCP tools would otherwise never reach the page.
     */
    protected static function applySeoFields(SEOData $data): void
    {
        $seo = static::post()?->seo;

        if (filled($title = $seo?->title)) {
            $data->title = $title;
            $data->openGraphTitle = $title;
        }

        if (filled($description = $seo?->description)) {
            $data->description = $description;
        }
    }

    /**
     * The post the current request shows, looked up once per request.
     *
     * The transformer runs twice on a post page: when the TagManager singleton
     * is built and again when Ink calls seo()->for($post).
     */
    protected static function post(): ?Model
    {
        $attributes = request()->attributes;

        if (! $attributes->has(self::MEMO)) {
            $slug = request()->route('slug');

            $attributes->set(self::MEMO, is_string($slug) && $slug !== '' ? static::findPost($slug) : null);
        }

        return $attributes->get(self::MEMO);
    }

    protected static function findPost(string $slug): ?Model
    {
        if (static::$postFinder !== null) {
            return (static::$postFinder)($slug);
        }

        $post = self::INK_POST;
        $ink = self::INK;

        if (! class_exists($post)) {
            return null;
        }

        $query = $post::query()->with('seo')->where('slug', $slug)->published();

        // Ink 2.7 keeps a post per locale under the same slug.
        if (method_exists($ink, 'requestLocale') && method_exists($post, 'inLocale')) {
            $query->inLocale($ink::requestLocale());
        }

        return $query->first();
    }

    /**
     * Append the site name, once, unless that would push the title past
     * `ink.title_max` characters; a long title is better left whole.
     */
    protected static function brand(?string $title): ?string
    {
        $suffix = ' | '.SiteProfile::name();

        if (blank($title) || str_ends_with($title, $suffix)) {
            return $title;
        }

        $max = config('site-kit.ink.title_max', 60);
        $branded = $title.$suffix;

        if ($max !== null && mb_strlen($branded) > (int) $max) {
            return $title;
        }

        return $branded;
    }
}
