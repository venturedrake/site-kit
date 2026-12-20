<?php

namespace VentureDrake\SiteKit\Doctor\Checks;

use VentureDrake\SiteKit\Doctor\Check;
use VentureDrake\SiteKit\Doctor\Result;
use VentureDrake\SiteKit\Doctor\Site;

class Headings implements Check
{
    public function name(): string
    {
        return 'Headings';
    }

    public function run(Site $site): Result
    {
        $failures = [];

        foreach ([...array_keys($site->indexable()), ...array_keys($site->sourcePages())] as $path) {
            $count = count($site->values($path, '//h1'));

            if ($count !== 1) {
                $failures[] = "{$path} has {$count} <h1> headings, expected one";
            }
        }

        return Result::from($this->name(), $failures);
    }
}
