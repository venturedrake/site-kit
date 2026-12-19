<?php

namespace VentureDrake\SiteKit;

class Manifest
{
    /**
     * Every page in the manifest, keyed by path, with defaults filled in.
     *
     * @return array<string, array{title: ?string, description: ?string, crumbs: list<array{0: string, 1: string}>, faqs: list<array{q: string, a: string}>, related: array<array-key, mixed>, noindex: bool, priority: float}>
     */
    public static function pages(): array
    {
        $pages = [];

        foreach ((array) config((string) config('site-kit.manifest.pages'), []) as $path => $page) {
            $pages[static::normalise((string) $path)] = array_merge([
                'title' => null,
                'description' => null,
                'crumbs' => [],
                'faqs' => [],
                'related' => [],
                'noindex' => false,
                'priority' => 0.5,
            ], (array) $page);
        }

        return $pages;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function page(string $path): ?array
    {
        return static::pages()[static::normalise($path)] ?? null;
    }

    /**
     * The pages search engines are meant to index.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function indexable(): array
    {
        return array_filter(static::pages(), fn (array $page): bool => ! $page['noindex']);
    }

    /**
     * Legacy path => current path.
     *
     * @return array<string, string>
     */
    public static function redirects(): array
    {
        $redirects = [];

        foreach ((array) config((string) config('site-kit.manifest.redirects'), []) as $from => $to) {
            $redirects[static::normalise((string) $from)] = static::normalise((string) $to);
        }

        return $redirects;
    }

    /**
     * A path with one leading slash and no trailing slash.
     */
    public static function normalise(string $path): string
    {
        return '/'.trim($path, '/');
    }
}
