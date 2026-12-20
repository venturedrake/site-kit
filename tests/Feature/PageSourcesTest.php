<?php

use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;
use VentureDrake\SiteKit\Contracts\PageSource;
use VentureDrake\SiteKit\Doctor\Doctor;
use VentureDrake\SiteKit\Doctor\Result;
use VentureDrake\SiteKit\Doctor\Status;
use VentureDrake\SiteKit\PageSources;
use VentureDrake\SiteKit\Sitemap\ChangeFrequency;
use VentureDrake\SiteKit\Sitemap\SitemapBuilder;
use VentureDrake\SiteKit\SourcePage;
use VentureDrake\SiteKit\Tests\Fixtures\Sources\BoardPages;
use VentureDrake\SiteKit\Tests\Fixtures\Sources\BrokenPages;
use VentureDrake\SiteKit\Tests\Fixtures\Sources\DocsPages;

/**
 * Serve every docs and board page with a healthy head and one <h1>, and count each render.
 *
 * An override replaces a page's view data; `false` leaves the page unrouted and `html` serves that HTML instead.
 *
 * @param  array<string, array<string, mixed>|false>  $overrides
 * @return ArrayObject<string, int>
 */
function serveSourcePages(array $overrides = []): ArrayObject
{
    $hits = new ArrayObject;

    foreach ([...DocsPages::paths(), ...BoardPages::paths()] as $path) {
        if (($overrides[$path] ?? []) === false) {
            continue;
        }

        $data = array_merge([
            'path' => $path,
            'title' => "Guide {$path} | Acme",
            'description' => "The Acme guide to {$path}, with every step explained for small business owners.",
        ], $overrides[$path] ?? []);

        Route::get($path, function () use ($path, $data, $hits) {
            $hits[$path] = ($hits[$path] ?? 0) + 1;

            return $data['html'] ?? view('source-page', $data);
        });
    }

    return $hits;
}

/**
 * @return array<string, Result>
 */
function sourceDoctor(?Doctor $doctor = null): array
{
    return collect(($doctor ?? app(Doctor::class))->run())->keyBy('check')->all();
}

/**
 * @return list<string>
 */
function sitemapUrls(): array
{
    return array_map(fn ($tag): string => $tag->url, SitemapBuilder::build()->getTags());
}

function useSources(string ...$classes): void
{
    config(['site-kit.sources' => $classes]);
}

// 1. SourcePage

test('a source page path is normalised like a manifest path', function () {
    expect((new SourcePage('docs/1.x/install/'))->path)->toBe('/docs/1.x/install')
        ->and((new SourcePage(''))->path)->toBe('/');
});

test('a source page rejects a priority outside 0 to 1', function (float $priority) {
    new SourcePage('/docs', $priority);
})->with([-0.1, 1.5])->throws(InvalidArgumentException::class, 'from 0 to 1');

test('a source page rejects a full url, a query or a fragment', function (string $path) {
    new SourcePage($path);
})->with(['https://acme.test/docs', '/docs?page=2', '/docs#install'])->throws(InvalidArgumentException::class, 'a path on the site');

test('change frequencies match spatie\'s values', function () {
    expect(array_map(fn (ChangeFrequency $frequency): string => $frequency->value, ChangeFrequency::cases()))->toBe([
        Url::CHANGE_FREQUENCY_ALWAYS,
        Url::CHANGE_FREQUENCY_HOURLY,
        Url::CHANGE_FREQUENCY_DAILY,
        Url::CHANGE_FREQUENCY_WEEKLY,
        Url::CHANGE_FREQUENCY_MONTHLY,
        Url::CHANGE_FREQUENCY_YEARLY,
        Url::CHANGE_FREQUENCY_NEVER,
    ]);
});

test('a source page\'s typed fields become its sitemap tags', function () {
    useSources(DocsPages::class);

    $tag = collect(SitemapBuilder::build()->getTags())->firstWhere('url', 'https://acme.test/docs/1.x/page-0');

    expect($tag->priority)->toBe(0.6)
        ->and($tag->lastModificationDate->toAtomString())->toBe('2026-12-01T09:30:00+00:00')
        ->and($tag->changeFrequency)->toBe('monthly');
});

// 2. Config

test('no sources are configured by default and the sitemap is unchanged', function () {
    expect(config('site-kit.sources'))->toBe([])
        ->and(PageSources::bySource())->toBe([])
        ->and(sitemapUrls())->toBe(['https://acme.test/', 'https://acme.test/features']);
});

test('sources are resolved from the container', function () {
    app()->instance(DocsPages::class, new class implements PageSource
    {
        public function pages(): iterable
        {
            return [new SourcePage('/bound')];
        }
    });
    useSources(DocsPages::class);

    expect(array_keys(PageSources::pages()))->toBe(['/bound']);
});

test('a class that is not a page source is reported and skipped', function () {
    Exceptions::fake();
    useSources(stdClass::class, DocsPages::class);

    $sources = PageSources::bySource();

    expect($sources[stdClass::class])->toBeInstanceOf(UnexpectedValueException::class)
        ->and($sources[DocsPages::class])->toHaveCount(2);

    Exceptions::assertReported(fn (UnexpectedValueException $e): bool => str_contains($e->getMessage(), 'stdClass does not implement'));
});

test('a source that gives something other than a SourcePage contributes none of its pages', function () {
    Exceptions::fake();
    DocsPages::$using = fn (): array => [new SourcePage('/docs/fine'), '/docs/not-a-page'];
    useSources(DocsPages::class, BoardPages::class);

    expect(PageSources::bySource()[DocsPages::class])->toBeInstanceOf(UnexpectedValueException::class)
        ->and(array_keys(PageSources::pages()))->toBe(BoardPages::paths());

    Exceptions::assertReported(fn (UnexpectedValueException $e): bool => str_contains($e->getMessage(), 'gave string'));
});

// 3. Sitemap

test('the sitemap lists manifest pages, then source pages, then the blog', function () {
    useSources(DocsPages::class, BoardPages::class);
    SitemapBuilder::addBlogUsing(fn (Sitemap $sitemap): Sitemap => $sitemap->add(Url::create(url('/blog/first-post'))));

    expect(sitemapUrls())->toBe([
        'https://acme.test/',
        'https://acme.test/features',
        'https://acme.test/docs/1.x/page-0',
        'https://acme.test/docs/1.x/page-1',
        'https://acme.test/board/request-0',
        'https://acme.test/board/request-1',
        'https://acme.test/blog/first-post',
    ]);
});

test('source urls are on the canonical origin whatever host the sitemap is requested on', function () {
    useSources(DocsPages::class);

    $this->get('http://acme.localdev/sitemap.xml')
        ->assertOk()
        ->assertSee('<loc>https://acme.test/docs/1.x/page-0</loc>', false)
        ->assertDontSee('acme.localdev');
});

test('a source path the manifest or an earlier source lists is left out', function () {
    DocsPages::$paths = ['/features', '/terms', '/docs/shared', 'docs/shared/'];
    BoardPages::$paths = ['/docs/shared', '/board/own'];
    useSources(DocsPages::class, BoardPages::class);

    $sources = PageSources::bySource();
    $urls = sitemapUrls();

    expect(array_map(fn (SourcePage $page): string => $page->path, $sources[DocsPages::class]))->toBe(['/docs/shared'])
        ->and(array_map(fn (SourcePage $page): string => $page->path, $sources[BoardPages::class]))->toBe(['/board/own'])
        ->and($urls)->not->toContain('https://acme.test/terms')
        ->and(array_count_values($urls)['https://acme.test/features'])->toBe(1)
        ->and(array_count_values($urls)['https://acme.test/docs/shared'])->toBe(1);
});

test('the sitemap xml has a source page\'s priority, lastmod and changefreq, and no tags it was not given', function () {
    useSources(DocsPages::class, BoardPages::class);

    $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

    expect($xml)
        ->toMatch('#<url>\s*<loc>https://acme.test/docs/1.x/page-0</loc>\s*<lastmod>2026-12-01T09:30:00\+00:00</lastmod>\s*<changefreq>monthly</changefreq>\s*<priority>0.6</priority>\s*</url>#')
        ->toMatch('#<url>\s*<loc>https://acme.test/board/request-0</loc>\s*</url>#');
});

test('a source that throws is reported and the rest of the sitemap is still served', function () {
    Exceptions::fake();
    useSources(BrokenPages::class, DocsPages::class);

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee('<loc>https://acme.test/features</loc>', false)
        ->assertSee('<loc>https://acme.test/docs/1.x/page-1</loc>', false)
        ->assertDontSee('/broken/first');

    Exceptions::assertReported(fn (RuntimeException $e): bool => $e->getMessage() === 'The docs index could not be read.');
});

// 4. Doctor

test('a healthy site with page sources passes every check', function () {
    useSources(DocsPages::class, BoardPages::class);
    $hits = serveSourcePages();

    foreach (sourceDoctor() as $result) {
        expect($result->status)->toBe(Status::Pass, $result->check.': '.implode('; ', $result->messages));
    }

    expect(array_keys($hits->getArrayCopy()))->toEqualCanonicalizing([...DocsPages::paths(), ...BoardPages::paths()]);

    $this->artisan('site:doctor')->assertSuccessful();
});

test('a broken source page fails the doctor', function (array|false $override, string $check, string $message) {
    useSources(DocsPages::class, BoardPages::class);
    serveSourcePages(['/docs/1.x/page-1' => $override]);

    $result = sourceDoctor()[$check];

    expect($result->status)->toBe(Status::Fail)
        ->and(implode("\n", $result->messages))->toContain($message);
})->with([
    'not found' => [false, 'Pages render', '/docs/1.x/page-1 returned 404'],
    'no title' => [['html' => '<html><head><meta name="description" content="x"></head><body><h1>Untitled</h1></body></html>'], 'Titles', '/docs/1.x/page-1 has 0 <title> tags'],
    'no description' => [['description' => ''], 'Descriptions', '/docs/1.x/page-1 has'],
    'served noindex' => [['noindex' => true], 'Indexability', '/docs/1.x/page-1 should be indexed but is served noindex'],
    'placeholder text' => [['description' => 'Lorem ipsum guide to installing Acme, with every step explained for owners.'], 'Indexability', 'placeholder text "Lorem ipsum"'],
    'wrong canonical' => [['canonical' => 'https://acme.test/docs/latest'], 'Canonicals', '/docs/1.x/page-1 canonical is https://acme.test/docs/latest'],
    'two h1s' => [['headings' => 2], 'Headings', '/docs/1.x/page-1 has 2 <h1> headings'],
]);

test('a source page may share its title and description with a manifest page or another source page', function () {
    useSources(DocsPages::class, BoardPages::class);
    $shared = ['title' => 'Features | Acme', 'description' => config('site-kit.pages./features.description')];
    serveSourcePages(['/docs/1.x/page-0' => $shared, '/board/request-0' => $shared]);

    $results = sourceDoctor();

    expect($results['Titles']->status)->toBe(Status::Pass, implode('; ', $results['Titles']->messages))
        ->and($results['Descriptions']->status)->toBe(Status::Pass, implode('; ', $results['Descriptions']->messages));
});

test('a source page title outside the length range is a warning', function () {
    useSources(DocsPages::class);
    serveSourcePages(['/docs/1.x/page-0' => ['title' => 'Docs']]);

    expect(sourceDoctor()['Titles']->status)->toBe(Status::Warn);
});

test('a source that throws fails Pages render', function () {
    Exceptions::fake();
    useSources(BrokenPages::class, DocsPages::class);
    serveSourcePages();

    $results = sourceDoctor();

    expect($results['Pages render']->status)->toBe(Status::Fail)
        ->and($results['Pages render']->messages)->toBe(['Page source '.BrokenPages::class.' failed: The docs index could not be read.'])
        ->and($results['Sitemap']->status)->toBe(Status::Pass);
});

test('a sample of each source is rendered, spread evenly', function () {
    DocsPages::$count = 100;
    useSources(DocsPages::class);
    $hits = serveSourcePages();

    $doctor = app(Doctor::class);
    sourceDoctor($doctor);

    $expected = array_map(fn (int $i): string => '/docs/1.x/page-'.($i * 4), range(0, 24));

    expect(array_keys($hits->getArrayCopy()))->toEqualCanonicalizing($expected)
        ->and(array_unique($hits->getArrayCopy()))->toBe([$expected[0] => 1])
        ->and($doctor->sources())->toBe([['source' => DocsPages::class, 'pages' => 100, 'checked' => 25, 'error' => null]]);
});

test('a null sample renders every source page', function () {
    DocsPages::$count = 100;
    config(['site-kit.doctor.source_sample' => null]);
    useSources(DocsPages::class);
    $hits = serveSourcePages();

    sourceDoctor();

    expect($hits)->toHaveCount(100);
});

test('a sample of zero renders no source page', function () {
    config(['site-kit.doctor.source_sample' => 0]);
    useSources(DocsPages::class);
    $hits = serveSourcePages();

    $doctor = app(Doctor::class);
    sourceDoctor($doctor);

    expect($hits)->toHaveCount(0)
        ->and($doctor->sources()[0]['checked'])->toBe(0);
});

test('the reports say how many source pages were checked', function () {
    DocsPages::$count = 100;
    useSources(DocsPages::class);
    serveSourcePages();

    $this->artisan('site:doctor --json')
        ->expectsOutputToContain('"pages": 100')
        ->expectsOutputToContain('"checked": 25')
        ->assertSuccessful();

    $this->artisan('site:doctor')
        ->expectsOutputToContain('Source pages: checked 25 of 100 ('.DocsPages::class.')')
        ->assertSuccessful();
});

test('the json report names a failed source', function () {
    Exceptions::fake();
    useSources(BrokenPages::class);

    $doctor = app(Doctor::class);
    $report = Doctor::report($doctor->run(), $doctor->sources());

    expect($report['passed'])->toBeFalse()
        ->and($report['sources'])->toBe([['source' => BrokenPages::class, 'pages' => 0, 'checked' => 0, 'error' => 'The docs index could not be read.']]);
});

test('the report has an empty sources list when none are configured', function () {
    $doctor = app(Doctor::class);

    expect(Doctor::report($doctor->run(), $doctor->sources())['sources'])->toBe([]);
});

test('every source page, not only the sample, must be in the sitemap', function () {
    DocsPages::$paths = ['/docs/kept', '/docs/dropped'];
    DocsPages::$using = fn (int $call): array => array_map(
        fn (string $path): SourcePage => new SourcePage($path),
        $call === 1 ? DocsPages::$paths : ['/docs/kept'],
    );
    useSources(DocsPages::class);
    serveSourcePages();

    $result = sourceDoctor()['Sitemap'];

    expect($result->status)->toBe(Status::Fail)
        ->and($result->messages)->toBe(['/docs/dropped is in a page source but missing from the sitemap']);
});

test('a published config without source_sample checks 25 pages per source', function () {
    DocsPages::$count = 100;
    config(['site-kit.doctor' => array_diff_key(config('site-kit.doctor'), ['source_sample' => true])]);
    useSources(DocsPages::class);
    serveSourcePages();

    $doctor = app(Doctor::class);
    sourceDoctor($doctor);

    expect(config()->has('site-kit.doctor.source_sample'))->toBeFalse()
        ->and($doctor->sources()[0]['checked'])->toBe(25);
});
