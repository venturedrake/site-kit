<?php

namespace VentureDrake\SiteKit;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use RalphJSmit\Laravel\SEO\Facades\SEOManager;
use VentureDrake\SiteKit\Console\AssetsCommand;
use VentureDrake\SiteKit\Console\DoctorCommand;
use VentureDrake\SiteKit\Http\Controllers\RobotsController;
use VentureDrake\SiteKit\Http\Controllers\SitemapController;
use VentureDrake\SiteKit\Seo\EnvironmentRobots;
use VentureDrake\SiteKit\Seo\InkSeo;

class SiteKitServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/site-kit.php', 'site-kit');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'site-kit');

        Blade::componentNamespace('VentureDrake\\SiteKit\\View\\Components', 'site-kit');

        $this->publishes([
            __DIR__.'/../config/site-kit.php' => config_path('site-kit.php'),
        ], 'site-kit-config');

        $this->commands([DoctorCommand::class, AssetsCommand::class]);

        SEOManager::SEODataTransformer(InkSeo::transform(...));
        SEOManager::SEODataTransformer(EnvironmentRobots::transform(...));

        $this->registerRoutes();
    }

    /**
     * Both routes answer on every host: robots.txt has to, and a sitemap
     * requested on a secondary host still lists canonical URLs.
     */
    private function registerRoutes(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        if (config('site-kit.sitemap.route')) {
            Route::get('sitemap.xml', SitemapController::class)->name('site-kit.sitemap');
        }

        if (config('site-kit.robots.route')) {
            Route::get('robots.txt', RobotsController::class)->name('site-kit.robots');
        }
    }
}
