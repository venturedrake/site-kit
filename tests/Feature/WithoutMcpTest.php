<?php

use Illuminate\Support\Facades\File;

/*
 * laravel/mcp is only suggested. CI runs this suite with it uninstalled, so
 * nothing outside src/Mcp may depend on it.
 */

test('the package boots without the MCP service provider', function () {
    expect($this->app->providerIsLoaded('Laravel\Mcp\Server\McpServiceProvider'))->toBeFalse();

    $this->artisan('site:doctor --json')->assertSuccessful();
    $this->get('/robots.txt')->assertOk();
    $this->get('/sitemap.xml')->assertOk();
});

test('only src/Mcp refers to laravel/mcp', function () {
    $src = dirname(__DIR__, 2).'/src';

    $offenders = collect(File::allFiles($src))
        ->reject(fn (SplFileInfo $file): bool => str_starts_with($file->getPathname(), $src.'/Mcp/'))
        ->filter(fn (SplFileInfo $file): bool => str_contains($file->getContents(), 'Laravel\\Mcp'))
        ->map(fn (SplFileInfo $file): string => $file->getRelativePathname())
        ->values()
        ->all();

    expect($offenders)->toBe([]);
});
