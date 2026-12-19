<?php

namespace VentureDrake\SiteKit;

class SiteProfile
{
    /**
     * Set while site:doctor runs, so it checks what production would serve.
     */
    private static ?bool $indexableOverride = null;

    /**
     * The canonical origin, without a trailing slash.
     */
    public static function url(): string
    {
        return rtrim((string) config('site-kit.site.url'), '/');
    }

    public static function name(): string
    {
        return (string) config('site-kit.site.name');
    }

    public static function host(): string
    {
        return (string) parse_url(static::url(), PHP_URL_HOST);
    }

    /**
     * The canonical URL of a path. The homepage is the bare origin.
     */
    public static function urlFor(string $path): string
    {
        $path = Manifest::normalise($path);

        return $path === '/' ? static::url() : static::url().$path;
    }

    /**
     * The canonical URL of a file in the public directory.
     */
    public static function assetUrl(string $publicPath): string
    {
        if (preg_match('#^https?://#i', $publicPath) === 1) {
            return $publicPath;
        }

        return static::url().'/'.ltrim($publicPath, '/');
    }

    /**
     * Whether this environment may be indexed and tracked.
     */
    public static function indexable(): bool
    {
        return static::$indexableOverride
            ?? in_array(app()->environment(), (array) config('site-kit.indexable_environments'), true);
    }

    /**
     * Run the callback as an indexable environment would be served.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public static function asIndexable(callable $callback): mixed
    {
        $previous = static::$indexableOverride;
        static::$indexableOverride = true;

        try {
            return $callback();
        } finally {
            static::$indexableOverride = $previous;
        }
    }
}
