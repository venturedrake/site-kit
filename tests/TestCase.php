<?php

namespace VentureDrake\SiteKit\Tests;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\TestCase as Orchestra;
use RalphJSmit\Laravel\SEO\LaravelSEOServiceProvider;
use Spatie\Sitemap\SitemapServiceProvider;
use VentureDrake\SiteKit\Images\Gd;
use VentureDrake\SiteKit\Images\IconSet;
use VentureDrake\SiteKit\Images\ShareImage;
use VentureDrake\SiteKit\Seo\InkSeo;
use VentureDrake\SiteKit\SiteKitServiceProvider;
use VentureDrake\SiteKit\Sitemap\SitemapBuilder;
use VentureDrake\SiteKit\Tests\Fixtures\Sources\BoardPages;
use VentureDrake\SiteKit\Tests\Fixtures\Sources\DocsPages;

abstract class TestCase extends Orchestra
{
    protected string $publicPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->publicPath = sys_get_temp_dir().'/site-kit-public-'.uniqid();
        File::ensureDirectoryExists($this->publicPath);
        $this->app->usePublicPath($this->publicPath);

        $source = $this->publicPath.'/brand-icon.png';
        Gd::write($source, Gd::png(Gd::canvas(512, 512, '#1668E3')));
        IconSet::generate($source, $this->publicPath);
        ShareImage::default($source, $this->publicPath);
    }

    protected function tearDown(): void
    {
        SitemapBuilder::addBlogUsing(null);
        InkSeo::findPostUsing(null);
        DocsPages::reset();
        BoardPages::reset();
        File::deleteDirectory($this->publicPath);

        parent::tearDown();
    }

    protected function getPackageProviders($app): array
    {
        return [
            LaravelSEOServiceProvider::class,
            SitemapServiceProvider::class,
            SiteKitServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('view.paths', [__DIR__.'/Fixtures/views']);

        $app['config']->set('site-kit.site', [
            'name' => 'Acme',
            'url' => 'https://acme.test',
            'email' => 'hello@acme.test',
            'address' => ['street' => '1 Main St', 'locality' => 'Manly', 'region' => 'NSW', 'postcode' => '2095', 'country' => 'AU'],
            'area_served' => 'Australia',
            'socials' => [],
        ]);

        $app['config']->set('site-kit.brand.theme_color', '#0A2540');
        $app['config']->set('site-kit.brand.share.background', '#0A2540');
        $app['config']->set('site-kit.tracking.ga4', 'G-TEST123');
        $app['config']->set('site-kit.robots.disallow', ['/login', '/dashboard']);
        $app['config']->set('site-kit.robots.hosts', ['app.acme.test' => ['disallow' => ['/']]]);
        $app['config']->set('site-kit.redirects', ['/pricing' => '/features']);

        $app['config']->set('site-kit.pages', [
            '/' => [
                'title' => 'Acme: invoicing for small business',
                'description' => 'Acme makes invoices and quotes for Australian small businesses, free, with no card required to start.',
                'crumbs' => [['/', 'Home']],
                'priority' => 1.0,
            ],
            '/features' => [
                'title' => 'Features | Acme',
                'description' => 'Everything Acme does: invoices, quotes, customer records and PDF export, explained feature by feature.',
                'crumbs' => [['/', 'Home'], ['/features', 'Features']],
                'faqs' => [
                    ['q' => 'Is it free?', 'a' => '<p>Yes, it is.</p>'],
                    ['q' => 'Does it export PDF?', 'a' => '<p>It does.</p>'],
                ],
                'priority' => 0.8,
            ],
            '/terms' => [
                'title' => 'Terms of service | Acme',
                'description' => 'The terms that apply when you use Acme. This page is a draft and is kept out of the search index.',
                'crumbs' => [['/', 'Home'], ['/terms', 'Terms']],
                'noindex' => true,
            ],
        ]);
    }

    protected function defineRoutes($router): void
    {
        foreach (['/', '/features', '/terms'] as $path) {
            Route::get($path, fn () => view('page', ['heading' => 'Page '.$path]));
        }

        Route::get('/pricing', fn () => redirect('/features', 301));
        Route::get('/untracked', fn () => view('page', ['heading' => 'Not in the manifest']));
    }

    /**
     * Serve this environment as production would be served.
     */
    protected function indexable(): void
    {
        config(['site-kit.indexable_environments' => ['testing']]);
    }
}
