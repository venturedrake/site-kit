<?php

use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Mcp\Server\Testing\PendingTestResponse;
use Laravel\Sanctum\Sanctum;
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

test('get-page-seo over HTTP renders the page for a signed-out visitor, not the agent', function () {
    config(['site-kit.pages./account' => ['title' => 'Account | Acme']]);
    Route::get('/account', fn () => '<title>'.(auth()->check() ? 'Signed in' : 'Visitor').'</title>')
        ->middleware(RedirectIfAuthenticated::class);
    Mcp::web('/mcp/site', SiteServer::class)->middleware('auth:sanctum');

    $agent = tokenUser([SiteTool::ABILITY]);
    Sanctum::actingAs($agent, [SiteTool::ABILITY]);

    $this->withHeaders(['Accept' => 'application/json, text/event-stream'])
        ->postJson('/mcp/site', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => ['name' => 'get-page-seo', 'arguments' => ['path' => '/account']],
        ])
        ->assertOk()
        ->assertJsonPath('result.isError', false)
        ->assertJsonPath('result.structuredContent.status', 200)
        ->assertJsonPath('result.structuredContent.title', 'Visitor');

    expect(auth()->user())->toBe($agent);
});

test('get-page-seo skips JSON-LD @type values that are not strings', function () {
    config(['site-kit.pages./odd' => ['title' => 'Odd | Acme']]);
    Route::get('/odd', fn () => '<script type="application/ld+json">'
        .json_encode(['@graph' => [['@type' => ['Organization', ['nested']]], ['@type' => ['kind' => 'Thing']]]])
        .'</script>');

    auditor()->tool(GetPageSeoTool::class, ['path' => '/odd'])
        ->assertHasNoErrors()
        ->assertStructuredContentPaths(['json_ld_types' => ['Organization', 'Thing']]);
});
