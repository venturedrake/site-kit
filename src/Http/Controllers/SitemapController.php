<?php

namespace VentureDrake\SiteKit\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use VentureDrake\SiteKit\Sitemap\SitemapBuilder;

class SitemapController
{
    /**
     * Served rather than written to disk, so new posts appear without a deploy.
     */
    public function __invoke(Request $request): Response
    {
        return SitemapBuilder::build()->toResponse($request);
    }
}
