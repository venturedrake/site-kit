<?php

namespace VentureDrake\SiteKit\Tests\Fixtures\Sources;

use DateTimeImmutable;
use VentureDrake\SiteKit\Contracts\PageSource;
use VentureDrake\SiteKit\Sitemap\ChangeFrequency;
use VentureDrake\SiteKit\SourcePage;

/**
 * Stands in for versioned docs: pages with a priority, lastmod and changefreq.
 */
class DocsPages implements PageSource
{
    use FakesPages;

    public const PREFIX = '/docs/1.x/page-';

    protected function page(string $path): SourcePage
    {
        return new SourcePage($path, 0.6, new DateTimeImmutable('2026-12-01T09:30:00+00:00'), ChangeFrequency::Monthly);
    }
}
