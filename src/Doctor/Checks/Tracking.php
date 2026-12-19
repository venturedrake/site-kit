<?php

namespace VentureDrake\SiteKit\Doctor\Checks;

use VentureDrake\SiteKit\Doctor\Check;
use VentureDrake\SiteKit\Doctor\Result;
use VentureDrake\SiteKit\Doctor\Site;

class Tracking implements Check
{
    public function name(): string
    {
        return 'Tracking';
    }

    public function run(Site $site): Result
    {
        $id = config('site-kit.tracking.ga4');

        if (! $id) {
            return Result::from($this->name(), [], ['No GA4 measurement ID is configured']);
        }

        $failures = [];

        foreach (array_keys($site->indexable()) as $path) {
            if (! str_contains($site->html($path), (string) $id)) {
                $failures[] = "{$path} does not carry the GA4 tag {$id}";
            }
        }

        return Result::from($this->name(), $failures);
    }
}
