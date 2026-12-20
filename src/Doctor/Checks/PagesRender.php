<?php

namespace VentureDrake\SiteKit\Doctor\Checks;

use VentureDrake\SiteKit\Doctor\Check;
use VentureDrake\SiteKit\Doctor\Result;
use VentureDrake\SiteKit\Doctor\Site;

class PagesRender implements Check
{
    public function name(): string
    {
        return 'Pages render';
    }

    public function run(Site $site): Result
    {
        $failures = [];

        foreach ([...array_keys($site->pages()), ...array_keys($site->sourcePages())] as $path) {
            $status = $site->response($path)->getStatusCode();

            if ($status !== 200) {
                $failures[] = "{$path} returned {$status}";
            }
        }

        foreach ($site->sourceErrors() as $source => $message) {
            $failures[] = "Page source {$source} failed: {$message}";
        }

        return Result::from($this->name(), $failures, $site->pages() === [] ? ['The page manifest is empty'] : []);
    }
}
