<?php

namespace VentureDrake\SiteKit\Doctor\Checks;

use VentureDrake\SiteKit\Doctor\Check;
use VentureDrake\SiteKit\Doctor\Result;
use VentureDrake\SiteKit\Doctor\Site;

class StructuredData implements Check
{
    public function name(): string
    {
        return 'Structured data';
    }

    public function run(Site $site): Result
    {
        $failures = [];

        foreach ($site->indexable() as $path => $page) {
            $nodes = [];

            foreach ($site->values($path, '//script[@type="application/ld+json"]') as $json) {
                $decoded = json_decode($json, true);

                if (! is_array($decoded)) {
                    $failures[] = "{$path} has a JSON-LD block that does not parse";

                    continue;
                }

                array_push($nodes, ...($decoded['@graph'] ?? [$decoded]));
            }

            $byType = [];

            foreach ($nodes as $node) {
                foreach ((array) ($node['@type'] ?? []) as $type) {
                    $byType[$type] = $node;
                }
            }

            if (! isset($byType['Organization'])) {
                $failures[] = "{$path} has no Organization node";
            }

            if (count($page['crumbs']) > 1 && count($byType['BreadcrumbList']['itemListElement'] ?? []) !== count($page['crumbs'])) {
                $failures[] = "{$path} BreadcrumbList does not match its ".count($page['crumbs']).' breadcrumbs';
            }

            if ($page['faqs'] !== [] && count($byType['FAQPage']['mainEntity'] ?? []) !== count($page['faqs'])) {
                $failures[] = "{$path} FAQPage does not match its ".count($page['faqs']).' FAQs';
            }
        }

        return Result::from($this->name(), $failures);
    }
}
