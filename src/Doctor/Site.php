<?php

namespace VentureDrake\SiteKit\Doctor;

use DOMDocument;
use DOMXPath;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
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
            $response = app(Kernel::class)->handle(Request::create($this->renderUrl().$path, 'GET'));
        } catch (Throwable $exception) {
            $response = new \Illuminate\Http\Response($exception->getMessage(), 500);
        } finally {
            if ($previous !== null) {
                app()->instance('request', $previous);
            }
        }

        return $this->responses[$path] = $response;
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
