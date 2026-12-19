<?php

namespace VentureDrake\SiteKit\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use RalphJSmit\Laravel\SEO\Support\SEOData;
use VentureDrake\SiteKit\Manifest;
use VentureDrake\SiteKit\Schema\SchemaGraph;
use VentureDrake\SiteKit\SiteProfile;

class Head extends Component
{
    /**
     * @param  SEOData|null  $seo  Overrides the manifest entry; omit on pages whose controller already called seo()->for()
     * @param  string|null  $path  Defaults to the current request path
     * @param  bool|null  $noindex  Defaults to the manifest entry's flag
     * @param  array<string, mixed>|null  $schema  Overrides the generated schema.org graph
     */
    public function __construct(
        public ?SEOData $seo = null,
        public ?string $path = null,
        public ?bool $noindex = null,
        public ?array $schema = null,
    ) {}

    /**
     * Everything the <head> needs for search and sharing, from one place:
     * title, description, canonical, Open Graph and Twitter tags, robots,
     * icons, structured data, Search Console verification and the GA4 tag.
     */
    public function render(): View
    {
        // The view variables are named apart from the constructor properties:
        // a component's public properties are merged over the view's own data.
        $path = Manifest::normalise($this->path ?? request()->path());
        $page = Manifest::page($path);

        $seo = $this->seo;

        if ($seo === null && $page !== null) {
            $seo = new SEOData(
                title: $page['title'],
                description: $page['description'],
                canonical_url: SiteProfile::urlFor($path),
            );
        }

        $noindex = $this->noindex ?? (bool) ($page['noindex'] ?? false);

        if ($noindex && $seo !== null) {
            $seo->robots = 'noindex, follow';
        }

        $share = config('site-kit.brand.share.default');

        if ($seo !== null && $seo->image === null && $share && is_file(public_path($share))) {
            $seo->image = $share;
        }

        return view('site-kit::components.head', [
            'seoData' => $seo,
            'explicitNoindex' => $noindex && $seo === null,
            'graph' => $this->schema ?? ($page !== null ? SchemaGraph::for($page) : null),
            'themeColor' => config('site-kit.brand.theme_color'),
            'icons' => array_map(
                fn (array $icon): array => [...$icon, 'href' => asset($icon['href'])],
                (array) config('site-kit.brand.icons', [])
            ),
            'verification' => config('site-kit.tracking.search_console'),
            'ga4' => SiteProfile::indexable() ? config('site-kit.tracking.ga4') : null,
        ]);
    }
}
