<?php

namespace VentureDrake\SiteKit\Doctor;

use DOMDocument;
use DOMXPath;
use Illuminate\Auth\AuthManager;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Request;
use Illuminate\Session\SessionManager;
use Illuminate\Support\Facades\Facade;
use Illuminate\View\Factory as ViewFactory;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
use VentureDrake\SiteKit\Manifest;
use VentureDrake\SiteKit\SiteProfile;

/**
 * The site as the checks see it: the manifest, plus each page rendered
 * through the application's own HTTP kernel on the canonical host.
 *
 * Rendering in-process means the doctor needs no running web server, so the
 * same checks run from the command line, in CI and in a Pest test.
 */
class Site
{
    /** @var array<string, Response> */
    private array $responses = [];

    /** @var array<string, DOMXPath> */
    private array $documents = [];

    /**
     * @return array<string, array<string, mixed>>
     */
    public function pages(): array
    {
        return Manifest::pages();
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function indexable(): array
    {
        return Manifest::indexable();
    }

    /**
     * The origin pages are rendered on: the canonical one unless overridden.
     */
    public function renderUrl(): string
    {
        return rtrim((string) (config('site-kit.doctor.render_url') ?: SiteProfile::url()), '/');
    }

    /**
     * The response the application gives for a path on the render host.
     */
    public function response(string $path): Response
    {
        $path = Manifest::normalise($path);

        if (isset($this->responses[$path])) {
            return $this->responses[$path];
        }

        $previous = app()->bound('request') ? app('request') : null;

        try {
            $response = $this->asVisitor(fn (): Response => app(Kernel::class)->handle(Request::create($this->renderUrl().$path, 'GET')));
        } catch (Throwable $exception) {
            $response = new \Illuminate\Http\Response($exception->getMessage(), 500);
        } finally {
            if ($previous !== null) {
                app()->instance('request', $previous);
            }
        }

        return $this->responses[$path] = $response;
    }

    /**
     * Run the callback as a signed-out visitor with no session, then put the caller's auth and session back.
     *
     * Pages are rendered inside whatever request runs the doctor. Inside an MCP tool call that request is
     * authenticated, and Laravel caches the caller on its guards and session, so without this the page
     * would be rendered for the agent: `@auth` would show and `guest` middleware would redirect. In the
     * other direction, the view data the page's middleware shares for the visitor is not left behind.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    private function asVisitor(callable $callback): mixed
    {
        $auth = $this->resolvedInstance('auth', AuthManager::class);
        $session = $this->resolvedInstance('session', SessionManager::class);
        $view = $this->resolvedInstance('view', ViewFactory::class);

        $guards = $auth === null ? [] : (fn (): array => $this->guards)->call($auth);
        $defaultGuard = config('auth.defaults.guard');
        $userResolver = $auth?->userResolver();
        $drivers = $session === null ? [] : (fn (): array => $this->drivers)->call($session);
        $shared = $view?->getShared();

        // The singletons built around a guard or a session store (the redirector keeps the store it was
        // built with, and the response factory keeps the redirector), read without resolving them:
        // `resolved()` stays true after `forgetInstance()`.
        $singletons = ['auth.driver', 'session.store', 'redirect', ResponseFactory::class];
        $instances = (fn (): array => array_intersect_key($this->instances, array_flip($singletons)))->call(app());

        $auth?->forgetGuards();
        $session?->forgetDrivers();
        $this->forgetSingletons($singletons);

        try {
            return $callback();
        } finally {
            // Managers are looked up again: one first resolved during the render is reset to empty too,
            // so no guard or store built for the visitor outlives the render.
            $auth = $this->resolvedInstance('auth', AuthManager::class);

            if ($auth !== null) {
                (fn () => $this->guards = $guards)->call($auth);
                $auth->setDefaultDriver($defaultGuard);
                $auth->resolveUsersUsing($userResolver ?? fn ($guard = null) => $auth->guard($guard)->user());
            }

            $session = $this->resolvedInstance('session', SessionManager::class);

            if ($session !== null) {
                (fn () => $this->drivers = $drivers)->call($session);
            }

            // The page's middleware shares view data for the visitor (`ShareErrorsFromSession` shares its
            // empty error bag; apps share the signed-in user). Put back exactly what the caller had shared;
            // a factory first built during the render keeps only the `__env` it shares itself.
            $view = $this->resolvedInstance('view', ViewFactory::class);

            if ($view !== null) {
                $restored = $shared ?? array_intersect_key($view->getShared(), ['__env' => true]);
                (fn () => $this->shared = $restored)->call($view);
            }

            $this->forgetSingletons($singletons);

            foreach ($instances as $abstract => $instance) {
                app()->instance($abstract, $instance);
            }
        }
    }

    /**
     * The container's instance of a service already resolved, without building one that has not been.
     *
     * @template TInstance of object
     *
     * @param  class-string<TInstance>  $class
     * @return TInstance|null
     */
    private function resolvedInstance(string $abstract, string $class): ?object
    {
        $instance = app()->resolved($abstract) ? app($abstract) : null;

        return $instance instanceof $class ? $instance : null;
    }

    /**
     * Drop the container's and the facades' cached instances, so they are built again on next use.
     *
     * @param  list<string>  $abstracts
     */
    private function forgetSingletons(array $abstracts): void
    {
        foreach ($abstracts as $abstract) {
            app()->forgetInstance($abstract);
            Facade::clearResolvedInstance($abstract);
        }
    }

    public function html(string $path): string
    {
        return (string) $this->response($path)->getContent();
    }

    /**
     * The page's HTML, queryable.
     */
    public function dom(string $path): DOMXPath
    {
        $path = Manifest::normalise($path);

        if (isset($this->documents[$path])) {
            return $this->documents[$path];
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">'.$this->html($path));
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $this->documents[$path] = new DOMXPath($document);
    }

    /**
     * Attribute values (or text content when no attribute is given) of every node matching the XPath.
     *
     * @return list<string>
     */
    public function values(string $path, string $xpath, ?string $attribute = null): array
    {
        $values = [];

        foreach ($this->dom($path)->query($xpath) ?: [] as $node) {
            $values[] = trim($attribute === null ? $node->textContent : $node->getAttribute($attribute));
        }

        return $values;
    }

    /**
     * The public-directory file behind a URL on this site, or null for a URL elsewhere.
     */
    public function publicFile(string $url): ?string
    {
        $host = parse_url($url, PHP_URL_HOST);

        $ours = [SiteProfile::host(), parse_url($this->renderUrl(), PHP_URL_HOST)];

        if ($host !== null && ! in_array($host, $ours, true)) {
            return null;
        }

        return public_path(ltrim((string) parse_url($url, PHP_URL_PATH), '/'));
    }
}
