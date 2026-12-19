<?php

use Illuminate\Support\Facades\Route;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;
use VentureDrake\SiteKit\Sitemap\SitemapBuilder;

test('robots.txt disallows everything outside the indexable environments', function () {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSeeText('Disallow: /')
        ->assertDontSeeText('Sitemap:');
});

test('robots.txt on the canonical host lists the shared rules and the sitemap', function () {
    $this->indexable();

    $body = $this->get('https://acme.test/robots.txt')->getContent();

    expect($body)->toBe("User-agent: *\nDisallow: /login\nDisallow: /dashboard\n\nSitemap: https://acme.test/sitemap.xml\n");
});

test('a host with its own rules gets them, without the sitemap line', function () {
    $this->indexable();

    $body = $this->get('https://app.acme.test/robots.txt')->getContent();

    expect($body)->toBe("User-agent: *\nDisallow: /\n");
});

test('the sitemap lists indexable manifest pages on the canonical origin only', function () {
    $content = $this->get('/sitemap.xml')->assertOk()->getContent();

    expect($content)
        ->toContain('<loc>https://acme.test/</loc>')
        ->toContain('<loc>https://acme.test/features</loc>')
        ->not->toContain('/terms');
});

test('the blog contributor adds its urls, minus archives', function () {
    Route::get('/blog/tag/{slug}', fn () => '')->name('blog.tag');
    Route::getRoutes()->refreshNameLookups();

    SitemapBuilder::addBlogUsing(fn (Sitemap $sitemap): Sitemap => $sitemap
        ->add(Url::create(url('/blog/first-post')))
        ->add(Url::create(url('/blog/tag/news'))));

    $urls = array_map(fn ($tag) => $tag->url, SitemapBuilder::build()->getTags());

    expect($urls)->toContain('https://acme.test/blog/first-post')
        ->not->toContain('https://acme.test/blog/tag/news');
});
