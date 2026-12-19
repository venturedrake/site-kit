<?php

namespace VentureDrake\SiteKit\Doctor\Checks;

use VentureDrake\SiteKit\Doctor\Check;
use VentureDrake\SiteKit\Doctor\Result;
use VentureDrake\SiteKit\Doctor\Site;

class Icons implements Check
{
    public function name(): string
    {
        return 'Icons';
    }

    public function run(Site $site): Result
    {
        $path = array_key_first($site->indexable());

        if ($path === null) {
            return Result::skip($this->name(), 'No indexable page to read the icon links from');
        }

        $failures = [];
        $icons = $site->values($path, '//link[@rel="icon" or @rel="shortcut icon"]', 'href');
        $touch = $site->values($path, '//link[@rel="apple-touch-icon"]', 'href');

        if ($icons === []) {
            $failures[] = 'No <link rel="icon"> in the head';
        }

        if ($touch === []) {
            $failures[] = 'No <link rel="apple-touch-icon"> in the head';
        }

        foreach ([...$icons, ...$touch] as $href) {
            $file = $site->publicFile($href);

            if ($file !== null && ! is_file($file)) {
                $failures[] = "Icon {$href} does not exist in the public directory";
            }
        }

        return Result::from($this->name(), $failures);
    }
}
