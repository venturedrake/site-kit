<?php

namespace VentureDrake\SiteKit\Mcp;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Authenticatable;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;

/**
 * A read-only site-kit tool. Every call is authenticated on the configured
 * guard and needs a token carrying the `site-kit:audit` ability, the same
 * way Ink's blog tools check their abilities.
 */
abstract class SiteTool extends Tool
{
    public const ABILITY = 'site-kit:audit';

    final public function handle(Request $request): Response|ResponseFactory
    {
        $this->authorizeAccess($request);

        return $this->run($request);
    }

    abstract protected function run(Request $request): Response|ResponseFactory;

    protected function tokenAbility(): string
    {
        return self::ABILITY;
    }

    /**
     * @throws AuthenticationException
     * @throws AuthorizationException
     */
    protected function authorizeAccess(Request $request): void
    {
        $caller = $this->caller($request) ?? throw new AuthenticationException;
        $ability = $this->tokenAbility();

        if (method_exists($caller, 'tokenCan') && ! $caller->tokenCan($ability)) {
            throw new AuthorizationException("Token missing required ability: {$ability}");
        }
    }

    protected function caller(Request $request): ?Authenticatable
    {
        $guard = config('site-kit.mcp.guard');

        return $request->user(is_string($guard) && $guard !== '' ? $guard : null);
    }
}
