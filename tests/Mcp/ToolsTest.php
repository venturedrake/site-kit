<?php

use Laravel\Mcp\Server\Testing\PendingTestResponse;
use VentureDrake\SiteKit\Doctor\Doctor;
use VentureDrake\SiteKit\Mcp\SiteServer;
use VentureDrake\SiteKit\Mcp\SiteTool;
use VentureDrake\SiteKit\Mcp\Tools\GetPageSeoTool;
use VentureDrake\SiteKit\Mcp\Tools\ListPagesTool;
use VentureDrake\SiteKit\Mcp\Tools\SiteAuditTool;

function auditor(): PendingTestResponse
{
    return SiteServer::actingAs(tokenUser([SiteTool::ABILITY]));
}

test('site-audit returns the same report as site:doctor --json', function () {
    $report = Doctor::report(app(Doctor::class)->run());

    expect($report['passed'])->toBeTrue()
        ->and($report['results'])->toHaveCount(count(config('site-kit.doctor.checks')));

    auditor()->tool(SiteAuditTool::class)
        ->assertHasNoErrors()
        ->assertStructuredContent($report)
        ->assertStructuredContentPath('passed', true)
        ->assertStructuredContentCount(count(config('site-kit.doctor.checks')), 'results');
});

test('list-pages returns every manifest page', function () {
    auditor()->tool(ListPagesTool::class)
        ->assertHasNoErrors()
        ->assertStructuredContent(['pages' => [
            [
                'path' => '/',
                'title' => 'Acme: invoicing for small business',
                'description' => 'Acme makes invoices and quotes for Australian small businesses, free, with no card required to start.',
                'noindex' => false,
                'priority' => 1.0,
            ],
            [
                'path' => '/features',
                'title' => 'Features | Acme',
                'description' => 'Everything Acme does: invoices, quotes, customer records and PDF export, explained feature by feature.',
                'noindex' => false,
                'priority' => 0.8,
            ],
            [
                'path' => '/terms',
                'title' => 'Terms of service | Acme',
                'description' => 'The terms that apply when you use Acme. This page is a draft and is kept out of the search index.',
                'noindex' => true,
                'priority' => 0.5,
            ],
        ]]);
});

test('get-page-seo returns a page\'s head tags and JSON-LD types as production serves them', function () {
    auditor()->tool(GetPageSeoTool::class, ['path' => 'features/'])
        ->assertHasNoErrors()
        ->assertStructuredContentPaths([
            'path' => '/features',
            'status' => 200,
            'title' => 'Features | Acme',
            'description' => 'Everything Acme does: invoices, quotes, customer records and PDF export, explained feature by feature.',
            'canonical' => 'https://acme.test/features',
            'og_image' => 'https://acme.test/site-kit/share-default.png',
        ])
        ->assertStructuredContent(function ($json) {
            $json->where('robots', fn ($robots) => ! str_contains((string) $robots, 'noindex'))
                ->where('json_ld_types', fn ($types) => collect(['Organization', 'BreadcrumbList', 'FAQPage'])->diff($types)->isEmpty()
                    && collect($types)->duplicates()->isEmpty())
                ->etc();
        });
});

test('get-page-seo reports a noindex page as noindex, as site-audit would', function () {
    auditor()->tool(GetPageSeoTool::class, ['path' => '/terms'])
        ->assertHasNoErrors()
        ->assertStructuredContentPaths([
            'status' => 200,
            'robots' => 'noindex, follow',
            'json_ld_types' => ['Organization', 'BreadcrumbList'],
        ]);
});

test('get-page-seo refuses a path that is not in the manifest', function () {
    auditor()->tool(GetPageSeoTool::class, ['path' => '/untracked'])
        ->assertHasErrors(['/untracked is not in the site manifest', 'list-pages']);
});

test('get-page-seo needs a path', function () {
    auditor()->tool(GetPageSeoTool::class)
        ->assertHasErrors(['path']);
});
