<?php

use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Foundation\Auth\User;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use VentureDrake\SiteKit\Doctor\Doctor;
use VentureDrake\SiteKit\Doctor\Result;
use VentureDrake\SiteKit\Doctor\Site;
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

test('pages are rendered for a signed-out visitor, whoever runs the doctor', function () {
    Route::get('/account', fn () => '<title>'.(auth()->check() ? 'Signed in' : 'Visitor').'</title>')
        ->middleware(RedirectIfAuthenticated::class);

    $caller = (new User)->forceFill(['id' => 7]);
    $this->actingAs($caller);

    $site = new Site;

    expect($site->response('/account')->getStatusCode())->toBe(200)
        ->and($site->values('/account', '//title'))->toBe(['Visitor'])
        ->and(auth()->user())->toBe($caller);
});

test('pages are rendered without the caller\'s session, which is left as it was', function () {
    Route::get('/basket', fn () => '<title>'.session('basket', 'empty').'</title>')
        ->middleware(StartSession::class);

    session(['basket' => 'caller items']);
    $id = session()->getId();

    expect((new Site)->values('/basket', '//title'))->toBe(['empty'])
        ->and(session('basket'))->toBe('caller items')
        ->and(session()->getId())->toBe($id);
});

test('the cached default guard is a visitor\'s while a page renders, and the caller\'s after', function () {
    Route::get('/account', fn () => '<title>'.(app(Guard::class)->check() ? 'Signed in' : 'Visitor').'</title>');

    $this->actingAs((new User)->forceFill(['id' => 7]));
    $guard = app(Guard::class);

    expect((new Site)->values('/account', '//title'))->toBe(['Visitor'])
        ->and(app(Guard::class))->toBe($guard)
        ->and($guard->check())->toBeTrue();
});

test('rendering for a caller with no session leaves the session store and manager in step', function () {
    Route::get('/a', fn () => auth()->check() ? 'Signed in' : 'Visitor');
    Route::get('/b', fn () => auth()->check() ? 'Signed in' : 'Visitor');

    app('session')->forgetDrivers();
    app()->forgetInstance('session.store');

    $site = new Site;
    $site->response('/a');
    $site->response('/b');

    expect(app('session.store'))->toBe(app('session')->driver());
});

test('a redirector first built during a render flashes to the caller\'s session afterwards', function () {
    app()->forgetInstance('redirect');
    session(['basket' => 'caller items']);

    (new Site)->response('/pricing');
    redirect('/back')->with('status', 'Audit passed');

    expect(session('status'))->toBe('Audit passed');
});

test('a page that redirects a visitor to log in does not set the caller\'s intended url', function () {
    Route::get('/members', fn () => redirect()->guest('/login'));

    app('redirect');
    session(['basket' => 'caller items']);

    expect((new Site)->response('/members')->getStatusCode())->toBe(302)
        ->and(session()->has('url.intended'))->toBeFalse();
});

test('a caller that had not used auth before a render can still log in after it', function () {
    Route::get('/account', fn () => auth()->check() ? 'Signed in' : 'Visitor');

    session(['basket' => 'caller items']);
    expect(app()->resolved('auth'))->toBeFalse();

    (new Site)->response('/account');
    auth()->login((new User)->forceFill(['id' => 7]));

    expect(session()->has(auth()->guard()->getName()))->toBeTrue();
});

test('a response factory first built during a render flashes to the caller\'s session afterwards', function () {
    Route::get('/plain', fn () => response('<title>Plain</title>'));

    app()->forgetInstance(ResponseFactory::class);
    session(['basket' => 'caller items']);

    (new Site)->response('/plain');
    response()->redirectTo('/back')->with('status', 'Audit passed');

    expect(session('status'))->toBe('Audit passed');
});

test('view data shared while a page renders is not left behind for the caller', function () {
    Route::get('/form', function () {
        view()->share('page_only', true);

        return '<title>Form</title>';
    })->middleware([StartSession::class, ShareErrorsFromSession::class]);

    $errors = (new ViewErrorBag)->put('default', new MessageBag(['email' => 'Enter a valid email.']));
    session()->put('errors', $errors);
    view()->share('errors', $errors);

    (new Site)->response('/form');

    expect(view()->shared('errors'))->toBe($errors)
        ->and(view()->getShared())->not->toHaveKey('page_only');
});
