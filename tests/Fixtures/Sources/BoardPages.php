<?php

namespace VentureDrake\SiteKit\Tests\Fixtures\Sources;

use VentureDrake\SiteKit\Contracts\PageSource;

/**
 * Stands in for a feature-request board: pages with no sitemap tags.
 */
class BoardPages implements PageSource
{
    use FakesPages;

    public const PREFIX = '/board/request-';
}
