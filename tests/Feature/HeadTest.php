<?php

test('a manifest page gets its title, description and canonical from the manifest', function () {
    $this->indexable();

    $this->get('/features')
        ->assertOk()
        ->assertSee('<title>Features | Acme</title>', false)
        ->assertSee('<meta name="description" content="Everything Acme does', false)
        ->assertSee('<link rel="canonical" href="https://acme.test/features">', false)
        ->assertDontSee('noindex');
});

test('the homepage canonical is the bare origin', function () {
    $this->indexable();

    $this->get('/')->assertSee('<link rel="canonical" href="https://acme.test">', false);
});

test('every page is noindex outside the indexable environments, and carries no tracking tag', function () {
    $this->get('/features')
        ->assertSee('content="noindex, follow"', false)
        ->assertDontSee('G-TEST123');

    $this->get('/untracked')->assertSee('content="noindex, follow"', false);
});

test('a page marked noindex in the manifest stays noindex in production', function () {
    $this->indexable();

    $this->get('/terms')->assertSee('content="noindex, follow"', false);
});

test('the head carries icons, theme colour, the sharing image and the GA4 tag', function () {
    $this->indexable();

    $this->get('/')
        ->assertSee('rel="apple-touch-icon"', false)
        ->assertSee('<meta name="theme-color" content="#0A2540">', false)
        ->assertSee('site-kit/share-default.png', false)
        ->assertSee('googletagmanager.com/gtag/js?id=G-TEST123', false);
});

test('structured data is built from the same manifest entry as the page', function () {
    $this->indexable();

    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $this->get('/features')->getContent(), $match);
    $graph = collect(json_decode($match[1], true)['@graph'])->keyBy('@type');

    expect($graph['Organization']['@id'])->toBe('https://acme.test/#organization')
        ->and($graph['Organization']['address']['addressLocality'])->toBe('Manly')
        ->and($graph['BreadcrumbList']['itemListElement'])->toHaveCount(2)
        ->and($graph['BreadcrumbList']['itemListElement'][1]['item'])->toBe('https://acme.test/features')
        ->and($graph['FAQPage']['mainEntity'])->toHaveCount(2)
        ->and($graph['FAQPage']['mainEntity'][0]['acceptedAnswer']['text'])->toBe('Yes, it is.');
});

test('site-wide schema nodes resolve the site url placeholder', function () {
    $this->indexable();
    config(['site-kit.schema.nodes' => [['@type' => 'SoftwareApplication', '@id' => '{url}/#software', 'publisher' => ['@id' => '{url}/#organization']]]]);

    $this->get('/')->assertSee('"@id":"https://acme.test/#software"', false);
});
