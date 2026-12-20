<?php

namespace VentureDrake\SiteKit\Doctor\Checks;

use VentureDrake\SiteKit\Doctor\Check;
use VentureDrake\SiteKit\Doctor\Result;
use VentureDrake\SiteKit\Doctor\Site;
use VentureDrake\SiteKit\SiteProfile;

class Canonicals implements Check
{
    public function name(): string
    {
        return 'Canonicals';
    }

    public function run(Site $site): Result
    {
        $failures = [];

        foreach ([...array_keys($site->indexable()), ...array_keys($site->sourcePages())] as $path) {
            $canonicals = $site->values($path, '//link[@rel="canonical"]', 'href');
            $expected = SiteProfile::urlFor($path);

            if (count($canonicals) !== 1) {
                $failures[] = "{$path} has ".count($canonicals).' canonical links, expected one';
            } elseif (rtrim($canonicals[0], '/') !== rtrim($expected, '/') || ($path !== '/' && $canonicals[0] !== $expected)) {
                $failures[] = "{$path} canonical is {$canonicals[0]}, expected {$expected}";
            }
        }

        return Result::from($this->name(), $failures);
    }
}
