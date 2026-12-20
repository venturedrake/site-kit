<?php

namespace VentureDrake\SiteKit\Mcp;

use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;
use VentureDrake\SiteKit\Mcp\Tools\GetPageSeoTool;
use VentureDrake\SiteKit\Mcp\Tools\ListPagesTool;
use VentureDrake\SiteKit\Mcp\Tools\SiteAuditTool;

#[Name('Site Kit')]
#[Version('0.3.0')]
#[Instructions(<<<'MARKDOWN'
    Audits this site's technical SEO. Every tool is read-only and needs a token with the `site-kit:audit` ability.

    - `site-audit` runs every site:doctor check and reports pass, warn, skip or fail for each.
    - `list-pages` lists the marketing pages in the site manifest, then the pages from the site's page sources (such as docs), each marked with its `kind`.
    - `get-page-seo` renders one manifest or source page and returns its head tags and JSON-LD types.

    `site-audit` renders a sample of each page source's pages; its `sources` field says how many were checked of how many.

    Nothing here changes the site. Marketing pages (the manifest, titles, descriptions and templates) and page sources are changed in the application's code and deployed, not through MCP. Report what needs changing and where.
    MARKDOWN)]
class SiteServer extends Server
{
    protected array $tools = [
        SiteAuditTool::class,
        ListPagesTool::class,
        GetPageSeoTool::class,
    ];
}
