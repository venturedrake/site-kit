<?php

namespace VentureDrake\SiteKit\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use VentureDrake\SiteKit\Doctor\Site;
use VentureDrake\SiteKit\Manifest;
use VentureDrake\SiteKit\Mcp\SiteTool;
use VentureDrake\SiteKit\PageSources;
use VentureDrake\SiteKit\SiteProfile;

#[Name('get-page-seo')]
#[Description('Render one page from the site manifest or a page source as production would serve it and return its kind, status, title, description, canonical, robots, og:image and JSON-LD types.')]
#[IsReadOnly]
class GetPageSeoTool extends SiteTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'path' => $schema->string()
                ->description('A path from the site manifest or a page source, such as "/features". Use list-pages to see them.')
                ->required(),
        ];
    }

    protected function run(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate(['path' => ['required', 'string']]);
        $path = Manifest::normalise($validated['path']);

        $kind = match (true) {
            Manifest::page($path) !== null => 'manifest',
            PageSources::page($path) !== null => 'source',
            default => null,
        };

        if ($kind === null) {
            return Response::error("{$path} is not in the site manifest or a page source. Call list-pages for the paths that are.");
        }

        $site = new Site;

        return Response::structured(SiteProfile::asIndexable(fn (): array => [
            'path' => $path,
            'kind' => $kind,
            'status' => $site->response($path)->getStatusCode(),
            'title' => $site->values($path, '//head/title')[0] ?? null,
            'description' => $site->values($path, '//meta[@name="description"]', 'content')[0] ?? null,
            'canonical' => $site->values($path, '//link[@rel="canonical"]', 'href')[0] ?? null,
            'robots' => $site->values($path, '//meta[@name="robots"]', 'content')[0] ?? null,
            'og_image' => $site->values($path, '//meta[@property="og:image"]', 'content')[0] ?? null,
            'json_ld_types' => $this->jsonLdTypes($site, $path),
        ]));
    }

    /**
     * Every schema.org @type in the page's JSON-LD, read the way the structured data check reads it.
     *
     * @return list<string>
     */
    private function jsonLdTypes(Site $site, string $path): array
    {
        $types = [];

        foreach ($site->values($path, '//script[@type="application/ld+json"]') as $json) {
            $decoded = json_decode($json, true);

            if (! is_array($decoded)) {
                continue;
            }

            foreach ($decoded['@graph'] ?? [$decoded] as $node) {
                if (is_array($node)) {
                    array_push($types, ...array_values(array_filter((array) ($node['@type'] ?? []), 'is_string')));
                }
            }
        }

        return array_values(array_unique($types));
    }
}
