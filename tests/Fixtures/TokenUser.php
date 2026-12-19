<?php

namespace VentureDrake\SiteKit\Tests\Fixtures;

use Illuminate\Foundation\Auth\User;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * A user calling through a Sanctum personal access token, without a database.
 */
class TokenUser extends User
{
    use HasApiTokens;

    protected $guarded = [];

    /**
     * @param  list<string>  $abilities
     */
    public static function withAbilities(array $abilities): self
    {
        $user = new self(['id' => 1, 'name' => 'Agent', 'email' => 'agent@acme.test']);

        return $user->withAccessToken(new PersonalAccessToken(['abilities' => $abilities]));
    }
}
