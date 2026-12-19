<?php

namespace VentureDrake\SiteKit\Doctor\Checks;

use VentureDrake\SiteKit\Doctor\Check;
use VentureDrake\SiteKit\Doctor\Result;
use VentureDrake\SiteKit\Doctor\Site;
use VentureDrake\SiteKit\Robots\RobotsTxt;
use VentureDrake\SiteKit\SiteProfile;

class RobotsRules implements Check
{
    public function name(): string
    {
        return 'robots.txt';
    }

    public function run(Site $site): Result
    {
        $failures = [];
        $host = SiteProfile::host();

        if (config('site-kit.robots.route') && is_file(public_path('robots.txt'))) {
            $failures[] = 'public/robots.txt exists and shadows the robots.txt route; delete the static file';
        }

        foreach (array_keys($site->indexable()) as $path) {
            if (RobotsTxt::blocks($host, $path)) {
                $failures[] = "{$path} is indexable but disallowed in robots.txt";
            }
        }

        if (! str_contains(RobotsTxt::for($host), 'Sitemap: ')) {
            $failures[] = 'robots.txt on the canonical host does not name the sitemap';
        }

        return Result::from($this->name(), $failures);
    }
}
