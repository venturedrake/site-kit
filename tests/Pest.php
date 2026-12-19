<?php

use VentureDrake\SiteKit\Tests\Fixtures\TokenUser;
use VentureDrake\SiteKit\Tests\McpTestCase;
use VentureDrake\SiteKit\Tests\TestCase;

uses(TestCase::class)->in('Feature');
uses(McpTestCase::class)->in('Mcp');

/**
 * A caller whose personal access token carries these abilities.
 *
 * @param  list<string>  $abilities
 */
function tokenUser(array $abilities): TokenUser
{
    return TokenUser::withAbilities($abilities);
}
