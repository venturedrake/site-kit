<?php

namespace VentureDrake\SiteKit;

use DateTimeInterface;
use InvalidArgumentException;
use VentureDrake\SiteKit\Sitemap\ChangeFrequency;

/**
 * One page from a page source.
 *
 * Its sitemap tags are set only when given: a source that cannot tell when a
 * page last changed leaves `lastmod` out rather than guessing.
 */
final readonly class SourcePage
{
    /**
     * The path, with one leading slash and no trailing slash.
     */
    public string $path;

    /**
     * @param  string  $path  A path on the site, such as "/docs/1.x/install"; not a full URL, and without a query or fragment
     * @param  float|null  $priority  The sitemap priority, from 0 to 1
     */
    public function __construct(
        string $path,
        public ?float $priority = null,
        public ?DateTimeInterface $lastmod = null,
        public ?ChangeFrequency $changeFrequency = null,
    ) {
        if (str_contains($path, '://') || str_contains($path, '?') || str_contains($path, '#')) {
            throw new InvalidArgumentException("A page source page needs a path on the site, such as /docs/install, without a query or fragment. Got \"{$path}\".");
        }

        if ($priority !== null && ($priority < 0 || $priority > 1)) {
            throw new InvalidArgumentException("A page source page's priority must be from 0 to 1. Got {$priority} for {$path}.");
        }

        $this->path = Manifest::normalise($path);
    }
}
