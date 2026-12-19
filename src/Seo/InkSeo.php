<?php

namespace VentureDrake\SiteKit\Seo;

use RalphJSmit\Laravel\SEO\Support\SEOData;
use VentureDrake\SiteKit\SiteProfile;

class InkSeo
{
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
     * Append the site name, once.
     */
    protected static function brand(?string $title): ?string
    {
        $suffix = ' | '.SiteProfile::name();

        if (blank($title) || str_ends_with($title, $suffix)) {
            return $title;
        }

        return $title.$suffix;
    }
}
