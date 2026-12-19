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
#[Version('0.2.0')]
#[Instructions(<<<'MARKDOWN'
    Audits this site's technical SEO. Every tool is read-only and needs a token with the `site-kit:audit` ability.

    - `site-audit` runs every site:doctor check and reports pass, warn, skip or fail for each.
    - `list-pages` lists the marketing pages in the site manifest.
    - `get-page-seo` renders one manifest page and returns its head tags and JSON-LD types.

    Nothing here changes the site. Marketing pages (the manifest, titles, descriptions and templates) are changed in the application's code and deployed, not through MCP. Report what needs changing and where.
    MARKDOWN)]
class SiteServer extends Server
{
    protected array $tools = [
        SiteAuditTool::class,
        ListPagesTool::class,
        GetPageSeoTool::class,
    ];
}
