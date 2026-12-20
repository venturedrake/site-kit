<?php

use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Support\Facades\Exceptions;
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
use VentureDrake\SiteKit\Tests\Fixtures\Sources\BoardPages;
use VentureDrake\SiteKit\Tests\Fixtures\Sources\BrokenPages;
use VentureDrake\SiteKit\Tests\Fixtures\Sources\DocsPages;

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
                'kind' => 'manifest',
                'title' => 'Acme: invoicing for small business',
                'description' => 'Acme makes invoices and quotes for Australian small businesses, free, with no card required to start.',
                'noindex' => false,
                'priority' => 1.0,
            ],
            [
                'path' => '/features',
                'kind' => 'manifest',
                'title' => 'Features | Acme',
                'description' => 'Everything Acme does: invoices, quotes, customer records and PDF export, explained feature by feature.',
                'noindex' => false,
                'priority' => 0.8,
            ],
            [
                'path' => '/terms',
                'kind' => 'manifest',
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
            'kind' => 'manifest',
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

test('get-page-seo refuses a path that is not in the manifest or a page source', function () {
    auditor()->tool(GetPageSeoTool::class, ['path' => '/untracked'])
        ->assertHasErrors(['/untracked is not in the site manifest or a page source', 'list-pages']);
});

test('list-pages lists source pages after the manifest pages, each with its kind', function () {
    config(['site-kit.sources' => [DocsPages::class, BoardPages::class]]);

    auditor()->tool(ListPagesTool::class)
        ->assertHasNoErrors()
        ->assertStructuredContent(function ($json) {
            $json->has('pages', 7)
                ->where('pages', fn ($pages) => collect($pages)->pluck('kind')->all() === ['manifest', 'manifest', 'manifest', 'source', 'source', 'source', 'source'])
                ->where('pages.3', [
                    'path' => '/docs/1.x/page-0',
                    'kind' => 'source',
                    'title' => null,
                    'description' => null,
                    'noindex' => false,
                    'priority' => 0.6,
                ])
                ->where('pages.6.path', '/board/request-1')
                ->where('pages.6.priority', null);
        });
});

test('list-pages still lists the other pages when a source throws', function () {
    Exceptions::fake();
    config(['site-kit.sources' => [BrokenPages::class, BoardPages::class]]);

    auditor()->tool(ListPagesTool::class)
        ->assertHasNoErrors()
        ->assertStructuredContent(function ($json) {
            $json->where('pages', fn ($pages) => collect($pages)->pluck('path')->all() === ['/', '/features', '/terms', '/board/request-0', '/board/request-1']);
        });

    Exceptions::assertReported(RuntimeException::class);
});

test('get-page-seo renders a source page', function () {
    config(['site-kit.sources' => [DocsPages::class]]);
    Route::get('/docs/1.x/page-1', fn () => view('source-page', [
        'path' => '/docs/1.x/page-1',
        'title' => 'Installing Acme | Acme docs',
        'description' => 'How to install Acme on a new server, step by step, for version 1.x of the docs.',
    ]));

    auditor()->tool(GetPageSeoTool::class, ['path' => 'docs/1.x/page-1'])
        ->assertHasNoErrors()
        ->assertStructuredContentPaths([
            'path' => '/docs/1.x/page-1',
            'kind' => 'source',
            'status' => 200,
            'title' => 'Installing Acme | Acme docs',
            'canonical' => 'https://acme.test/docs/1.x/page-1',
        ]);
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
