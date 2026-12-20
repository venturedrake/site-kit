<?php

namespace VentureDrake\SiteKit\Contracts;

use VentureDrake\SiteKit\SourcePage;

/**
 * Public pages that are neither in the page manifest nor Ink posts, such as
 * versioned docs read from markdown or a feature-request board.
 *
 * List the class in `site-kit.sources`. It is resolved from the container, so
 * it may take constructor dependencies. The sitemap, site:doctor and the MCP
 * tools read its pages.
 */
interface PageSource
{
    /**
     * Every public page this source serves.
     *
     * @return iterable<SourcePage>
     */
    public function pages(): iterable;
}
