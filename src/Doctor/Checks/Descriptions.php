<?php

namespace VentureDrake\SiteKit\Doctor\Checks;

use VentureDrake\SiteKit\Doctor\Check;
use VentureDrake\SiteKit\Doctor\Result;
use VentureDrake\SiteKit\Doctor\Site;

class Descriptions implements Check
{
    public function name(): string
    {
        return 'Descriptions';
    }

    public function run(Site $site): Result
    {
        $failures = $warnings = $seen = [];
        $min = (int) config('site-kit.doctor.description.min');
        $max = (int) config('site-kit.doctor.description.max');

        foreach (array_keys($site->indexable()) as $path) {
            $descriptions = $site->values($path, '//meta[@name="description"]', 'content');

            if (count($descriptions) !== 1 || $descriptions[0] === '') {
                $failures[] = "{$path} has ".count($descriptions).' meta descriptions, expected one with text';

                continue;
            }

            $description = $descriptions[0];

            if (isset($seen[$description])) {
                $failures[] = "{$path} shares its description with {$seen[$description]}";
            }

            $seen[$description] ??= $path;
            $length = mb_strlen($description);

            if ($length < $min || $length > $max) {
                $warnings[] = "{$path} description is {$length} characters (aim for {$min} to {$max})";
            }
        }

        return Result::from($this->name(), $failures, $warnings);
    }
}
