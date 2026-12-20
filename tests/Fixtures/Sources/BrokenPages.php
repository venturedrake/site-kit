<?php

namespace VentureDrake\SiteKit\Tests\Fixtures\Sources;

use RuntimeException;
use VentureDrake\SiteKit\Contracts\PageSource;
use VentureDrake\SiteKit\SourcePage;

/**
 * A source that fails partway through, after giving a page.
 */
class BrokenPages implements PageSource
{
    public function pages(): iterable
    {
        yield new SourcePage('/broken/first');

        throw new RuntimeException('The docs index could not be read.');
    }
}
