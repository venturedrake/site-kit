<?php

namespace VentureDrake\SiteKit\Doctor\Checks;

use VentureDrake\SiteKit\Doctor\Check;
use VentureDrake\SiteKit\Doctor\Result;
use VentureDrake\SiteKit\Doctor\Site;
use VentureDrake\SiteKit\Manifest;

class Redirects implements Check
{
    public function name(): string
    {
        return 'Redirects';
    }

    public function run(Site $site): Result
    {
        $failures = [];

        foreach (Manifest::redirects() as $from => $to) {
            $response = $site->response($from);
            $target = Manifest::normalise((string) parse_url((string) $response->headers->get('Location'), PHP_URL_PATH));

            if ($response->getStatusCode() !== 301) {
                $failures[] = "{$from} returned {$response->getStatusCode()}, expected a 301 to {$to}";
            } elseif ($target !== $to) {
                $failures[] = "{$from} redirects to {$target}, expected {$to}";
            }

            if (! isset($site->pages()[$to])) {
                $failures[] = "{$from} redirects to {$to}, which is not a page in the manifest";
            }
        }

        return Result::from($this->name(), $failures);
    }
}
