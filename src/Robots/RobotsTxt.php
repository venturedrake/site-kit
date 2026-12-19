<?php

namespace VentureDrake\SiteKit\Robots;

use VentureDrake\SiteKit\SiteProfile;

class RobotsTxt
{
    /**
     * The robots.txt body for a host.
     *
     * A host listed under `robots.hosts` gets its own rules and no Sitemap
     * line; every other host gets the shared rules and the canonical sitemap.
     * Outside the indexable environments everything is disallowed.
     */
    public static function for(string $host): string
    {
        $lines = ['User-agent: *'];

        if (! SiteProfile::indexable()) {
            return implode("\n", [...$lines, 'Disallow: /'])."\n";
        }

        $override = ((array) config('site-kit.robots.hosts'))[$host] ?? null;

        foreach (static::rules($host) as $path) {
            $lines[] = 'Disallow: '.$path;
        }

        if (count($lines) === 1) {
            $lines[] = 'Disallow:';
        }

        if ($override === null) {
            $lines[] = '';
            $lines[] = 'Sitemap: '.SiteProfile::url().'/sitemap.xml';
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * The disallowed path prefixes for a host.
     *
     * @return list<string>
     */
    public static function rules(string $host): array
    {
        $hosts = (array) config('site-kit.robots.hosts');

        return array_values((array) ($hosts[$host]['disallow'] ?? config('site-kit.robots.disallow', [])));
    }

    /**
     * Whether the rules for a host stop a crawler fetching the path.
     */
    public static function blocks(string $host, string $path): bool
    {
        foreach (static::rules($host) as $rule) {
            if ($rule !== '' && str_starts_with($path, $rule)) {
                return true;
            }
        }

        return false;
    }
}
