<?php

use Illuminate\Support\Facades\File;
use VentureDrake\SiteKit\Doctor\Doctor;
use VentureDrake\SiteKit\Doctor\Result;
use VentureDrake\SiteKit\Doctor\Status;

/**
 * @return array<string, Result>
 */
function doctor(): array
{
    return collect(app(Doctor::class)->run())->keyBy('check')->all();
}

test('a healthy site passes every check, even from a non-indexable environment', function () {
    $results = doctor();

    foreach ($results as $result) {
        expect($result->status)->toBe(Status::Pass, $result->check.': '.implode('; ', $result->messages));
    }

    $this->artisan('site:doctor')->assertSuccessful();
});

test('pages can be rendered on another host while canonicals stay on the site url', function () {
    config(['site-kit.doctor.render_url' => 'http://acme.localdev']);

    foreach (doctor() as $result) {
        expect($result->status)->toBe(Status::Pass, $result->check.': '.implode('; ', $result->messages));
    }
});

test('duplicate titles fail', function () {
    config(['site-kit.pages./features.title' => config('site-kit.pages./.title')]);

    expect(doctor()['Titles']->status)->toBe(Status::Fail);

    $this->artisan('site:doctor')->assertFailed();
});

test('placeholder text on an indexable page fails', function () {
    config(['site-kit.pages./features.description' => 'Everything Acme does [TO BE COMPLETED] and more words to make this long enough to pass.']);

    expect(doctor()['Indexability']->messages[0])->toContain('placeholder text');
});

test('a static robots.txt that shadows the route fails', function () {
    File::put(public_path('robots.txt'), "User-agent: *\nDisallow:\n");

    expect(doctor()['robots.txt']->status)->toBe(Status::Fail);
});

test('an indexable page disallowed in robots.txt fails', function () {
    config(['site-kit.robots.disallow' => ['/features']]);

    expect(doctor()['robots.txt']->messages[0])->toContain('/features is indexable but disallowed');
});

test('a missing icon file fails', function () {
    File::delete(public_path('site-kit/apple-touch-icon.png'));

    expect(doctor()['Icons']->status)->toBe(Status::Fail);
});

test('a missing sharing image fails', function () {
    File::delete(public_path('site-kit/share-default.png'));

    expect(doctor()['Sharing images']->status)->toBe(Status::Fail);
});

test('a redirect that does not land on its target fails', function () {
    config(['site-kit.redirects' => ['/pricing' => '/']]);

    expect(doctor()['Redirects']->messages[0])->toContain('redirects to /features, expected /');
});

test('a missing GA4 id is a warning, not a failure', function () {
    config(['site-kit.tracking.ga4' => null]);

    expect(doctor()['Tracking']->status)->toBe(Status::Warn);
});

test('the json report names every check', function () {
    $this->artisan('site:doctor --json')
        ->expectsOutputToContain('"passed": true')
        ->assertSuccessful();
});
