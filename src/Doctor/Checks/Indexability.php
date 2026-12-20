<?php

namespace VentureDrake\SiteKit\Doctor\Checks;

use VentureDrake\SiteKit\Doctor\Check;
use VentureDrake\SiteKit\Doctor\Result;
use VentureDrake\SiteKit\Doctor\Site;

class Indexability implements Check
{
    public function name(): string
    {
        return 'Indexability';
    }

    public function run(Site $site): Result
    {
        $failures = [];
        $placeholders = (array) config('site-kit.doctor.placeholders', []);

        foreach ($site->pages() as $path => $page) {
            $robots = strtolower(implode(',', $site->values($path, '//meta[@name="robots"]', 'content')));
            $noindexed = str_contains($robots, 'noindex');

            if ($page['noindex'] && ! $noindexed) {
                $failures[] = "{$path} is marked noindex in the manifest but is served indexable";
            }

            if ($page['noindex']) {
                continue;
            }

            array_push($failures, ...$this->indexableFailures($site, $path, $noindexed, $placeholders));
        }

        foreach (array_keys($site->sourcePages()) as $path) {
            $noindexed = str_contains(strtolower(implode(',', $site->values($path, '//meta[@name="robots"]', 'content'))), 'noindex');

            array_push($failures, ...$this->indexableFailures($site, $path, $noindexed, $placeholders));
        }

        return Result::from($this->name(), $failures);
    }

    /**
     * What is wrong with a page that should be indexed.
     *
     * @param  array<array-key, string>  $placeholders
     * @return list<string>
     */
    private function indexableFailures(Site $site, string $path, bool $noindexed, array $placeholders): array
    {
        $failures = [];

        if ($noindexed) {
            $failures[] = "{$path} should be indexed but is served noindex";
        }

        foreach ($placeholders as $placeholder) {
            if (str_contains($site->html($path), $placeholder)) {
                $failures[] = "{$path} is indexable but contains placeholder text \"{$placeholder}\"";
            }
        }

        return $failures;
    }
}
