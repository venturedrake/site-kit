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
use VentureDrake\SiteKit\PageSources;

#[Name('list-pages')]
#[Description('List the marketing pages in the site manifest, then the pages from the site\'s page sources (such as docs), each with its kind ("manifest" or "source"), title, description, noindex flag and sitemap priority. A source page has no title or description here; get-page-seo renders it. Pass a path from here to get-page-seo.')]
#[IsReadOnly]
class ListPagesTool extends SiteTool
{
    protected function run(Request $request): Response|ResponseFactory
    {
        $pages = [];

        foreach (Manifest::pages() as $path => $page) {
            $pages[] = [
                'path' => $path,
                'kind' => 'manifest',
                'title' => $page['title'],
                'description' => $page['description'],
                'noindex' => (bool) $page['noindex'],
                'priority' => (float) $page['priority'],
            ];
        }

        foreach (PageSources::pages() as $path => $page) {
            $pages[] = [
                'path' => $path,
                'kind' => 'source',
                'title' => null,
                'description' => null,
                'noindex' => false,
                'priority' => $page->priority,
            ];
        }

        return Response::structured(['pages' => $pages]);
    }
}
