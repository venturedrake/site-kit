<?php

namespace VentureDrake\SiteKit\Doctor\Checks;

use VentureDrake\SiteKit\Doctor\Check;
use VentureDrake\SiteKit\Doctor\Result;
use VentureDrake\SiteKit\Doctor\Site;
use VentureDrake\SiteKit\Sitemap\SitemapBuilder;
use VentureDrake\SiteKit\SiteProfile;

class SitemapCoverage implements Check
{
    public function name(): string
    {
        return 'Sitemap';
    }

    public function run(Site $site): Result
    {
        $failures = [];
        $base = SiteProfile::url();
        $urls = array_map(fn ($tag): string => $tag->url, SitemapBuilder::build()->getTags());

        foreach ($site->pages() as $path => $page) {
            $listed = in_array($base.$path, $urls, true);

            if (! $page['noindex'] && ! $listed) {
                $failures[] = "{$path} is indexable but missing from the sitemap";
            }

            if ($page['noindex'] && $listed) {
                $failures[] = "{$path} is noindex but listed in the sitemap";
            }
        }

        // Every source page, not only the sample: this costs no rendering.
        $listed = array_flip($urls);

        foreach (array_keys($site->allSourcePages()) as $path) {
            if (! isset($listed[$base.$path])) {
                $failures[] = "{$path} is in a page source but missing from the sitemap";
            }
        }

        foreach ($urls as $url) {
            if (! str_starts_with($url, $base.'/')) {
                $failures[] = "{$url} is not on the canonical origin {$base}";
            }
        }

        if (config('site-kit.sitemap.route') && $site->response('/sitemap.xml')->getStatusCode() !== 200) {
            $failures[] = '/sitemap.xml did not return 200';
        }

        return Result::from($this->name(), $failures);
    }
}
