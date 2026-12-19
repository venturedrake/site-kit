<?php

namespace VentureDrake\SiteKit\Tests;

use Laravel\Mcp\Server\McpServiceProvider;
use Laravel\Sanctum\SanctumServiceProvider;

/**
 * The base test case plus laravel/mcp and Sanctum, which site-kit only suggests.
 */
abstract class McpTestCase extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            ...parent::getPackageProviders($app),
            McpServiceProvider::class,
            SanctumServiceProvider::class,
        ];
    }
}
