<?php

namespace VentureDrake\SiteKit\Mcp\Tools;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use VentureDrake\SiteKit\Manifest;
use VentureDrake\SiteKit\Mcp\SiteTool;

#[Name('list-pages')]
#[Description('List the marketing pages in the site manifest with their title, description, noindex flag and sitemap priority. Pass a path from here to get-page-seo.')]
#[IsReadOnly]
class ListPagesTool extends SiteTool
{
    protected function run(Request $request): Response|ResponseFactory
    {
        $pages = [];

        foreach (Manifest::pages() as $path => $page) {
            $pages[] = [
                'path' => $path,
                'title' => $page['title'],
                'description' => $page['description'],
                'noindex' => (bool) $page['noindex'],
                'priority' => (float) $page['priority'],
            ];
        }

        return Response::structured(['pages' => $pages]);
    }
}
