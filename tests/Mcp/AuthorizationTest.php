<?php

use VentureDrake\SiteKit\Mcp\SiteServer;
use VentureDrake\SiteKit\Mcp\SiteTool;
use VentureDrake\SiteKit\Mcp\Tools\GetPageSeoTool;
use VentureDrake\SiteKit\Mcp\Tools\ListPagesTool;
use VentureDrake\SiteKit\Mcp\Tools\SiteAuditTool;

dataset('tools', [
    'site-audit' => [SiteAuditTool::class, []],
    'list-pages' => [ListPagesTool::class, []],
    'get-page-seo' => [GetPageSeoTool::class, ['path' => '/features']],
]);

test('every tool is read-only', function (string $tool) {
    expect(app($tool)->toArray()['annotations']['readOnlyHint'])->toBeTrue();
})->with('tools');

test('a token without the audit ability is refused', function (string $tool, array $arguments) {
    SiteServer::actingAs(tokenUser(['other:ability']))
        ->tool($tool, $arguments)
        ->assertHasErrors(['Token missing required ability: site-kit:audit']);
})->with('tools');

test('a call with no caller is refused', function (string $tool, array $arguments) {
    SiteServer::tool($tool, $arguments)
        ->assertHasErrors(['Unauthenticated.']);
})->with('tools');

test('a token with the audit ability is let through', function (string $tool, array $arguments) {
    SiteServer::actingAs(tokenUser([SiteTool::ABILITY]))
        ->tool($tool, $arguments)
        ->assertHasNoErrors();
})->with('tools');

test('the caller is resolved on the configured guard', function () {
    config(['auth.guards.agents' => ['driver' => 'session', 'provider' => 'users']]);
    config(['site-kit.mcp.guard' => 'agents']);

    SiteServer::actingAs(tokenUser([SiteTool::ABILITY]))
        ->tool(ListPagesTool::class)
        ->assertHasErrors(['Unauthenticated.']);

    SiteServer::actingAs(tokenUser([SiteTool::ABILITY]), 'agents')
        ->tool(ListPagesTool::class)
        ->assertHasNoErrors();
});
