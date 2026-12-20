<?php

namespace VentureDrake\SiteKit\Mcp\Tools;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use VentureDrake\SiteKit\Doctor\Doctor;
use VentureDrake\SiteKit\Mcp\SiteTool;

#[Name('site-audit')]
#[Description('Run every site:doctor check (titles, descriptions, canonicals, indexability, sitemap, robots.txt, icons, sharing images, structured data, redirects, tracking) and return the same report as `site:doctor --json`, including how many pages of each page source were checked.')]
#[IsReadOnly]
class SiteAuditTool extends SiteTool
{
    protected function run(Request $request): Response|ResponseFactory
    {
        $doctor = app(Doctor::class);
        $results = $doctor->run();

        return Response::structured(Doctor::report($results, $doctor->sources()));
    }
}
