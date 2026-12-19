<?php

namespace VentureDrake\SiteKit\Doctor\Checks;

use VentureDrake\SiteKit\Doctor\Check;
use VentureDrake\SiteKit\Doctor\Result;
use VentureDrake\SiteKit\Doctor\Site;

class ShareImages implements Check
{
    public function name(): string
    {
        return 'Sharing images';
    }

    public function run(Site $site): Result
    {
        $failures = [];

        foreach (array_keys($site->indexable()) as $path) {
            $images = $site->values($path, '//meta[@property="og:image"]', 'content');

            if ($images === [] || $images[0] === '') {
                $failures[] = "{$path} has no og:image";

                continue;
            }

            $file = $site->publicFile($images[0]);

            if ($file !== null && ! is_file($file)) {
                $failures[] = "{$path} og:image {$images[0]} does not exist in the public directory";
            }
        }

        return Result::from($this->name(), $failures);
    }
}
