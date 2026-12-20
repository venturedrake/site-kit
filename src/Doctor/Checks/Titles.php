<?php

namespace VentureDrake\SiteKit\Doctor\Checks;

use VentureDrake\SiteKit\Doctor\Check;
use VentureDrake\SiteKit\Doctor\Result;
use VentureDrake\SiteKit\Doctor\Site;

class Titles implements Check
{
    public function name(): string
    {
        return 'Titles';
    }

    public function run(Site $site): Result
    {
        $failures = $warnings = $seen = [];
        $min = (int) config('site-kit.doctor.title.min');
        $max = (int) config('site-kit.doctor.title.max');

        // Source pages are not compared for duplicates: versioned docs may
        // repeat a title across versions, and a source page is not held to
        // the manifest's titles.
        $compared = array_fill_keys(array_keys($site->indexable()), true)
            + array_fill_keys(array_keys($site->sourcePages()), false);

        foreach ($compared as $path => $compare) {
            $titles = $site->values($path, '//head/title');

            if (count($titles) !== 1 || $titles[0] === '') {
                $failures[] = "{$path} has ".count($titles).' <title> tags, expected one with text';

                continue;
            }

            $title = $titles[0];

            if ($compare) {
                if (isset($seen[$title])) {
                    $failures[] = "{$path} shares its title with {$seen[$title]}";
                }

                $seen[$title] ??= $path;
            }

            $length = mb_strlen($title);

            if ($length < $min || $length > $max) {
                $warnings[] = "{$path} title is {$length} characters (aim for {$min} to {$max})";
            }
        }

        return Result::from($this->name(), $failures, $warnings);
    }
}
