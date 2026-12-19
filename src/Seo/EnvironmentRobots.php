<?php

namespace VentureDrake\SiteKit\Seo;

use RalphJSmit\Laravel\SEO\Support\SEOData;
use VentureDrake\SiteKit\SiteProfile;

class EnvironmentRobots
{
    /**
     * Serve every page `noindex` outside the indexable environments.
     *
     * Runs as a laravel-seo transformer so it reaches every page that prints
     * its head through `seo()`, package pages included.
     */
    public static function transform(SEOData $data): SEOData
    {
        if (! SiteProfile::indexable()) {
            $data->robots = 'noindex, follow';
        }

        return $data;
    }
}
