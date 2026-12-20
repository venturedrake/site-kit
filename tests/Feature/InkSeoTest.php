<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use RalphJSmit\Laravel\SEO\Support\SEOData;
use RalphJSmit\Laravel\SEO\TagManager;
use VentureDrake\SiteKit\Seo\InkSeo;
use VentureDrake\SiteKit\Tests\Fixtures\BlogPost;

beforeEach(function () {
    $this->indexable();

    // Ink binds the TagManager as a singleton, so that seo()->for() in its
    // controller reaches the seo() call in the head.
    $this->app->singleton(TagManager::class);

    Schema::create('blog_posts', function (Blueprint $table) {
        $table->id();
        $table->string('slug');
        $table->string('title');
        $table->text('excerpt')->nullable();
        $table->timestamps();
    });

    (require __DIR__.'/../../vendor/ralphjsmit/laravel-seo/database/migrations/create_seo_table.php.stub')->up();

    $this->lookups = [];

    InkSeo::findPostUsing(function (string $slug) {
        $this->lookups[] = $slug;

        return BlogPost::with('seo')->where('slug', $slug)->first();
    });

    // The routes and calls Ink's BlogController makes, trimmed to the head.
    $show = function (string $slug) {
        seo()->for(BlogPost::with('seo')->where('slug', $slug)->firstOrFail());

        return view('page', ['heading' => $slug]);
    };

    Route::get('blog', function () {
        seo()->for(new SEOData(title: 'The Acme blog'));

        return view('page', ['heading' => 'Blog']);
    })->name('blog.index');

    Route::get('blog/category/{slug}', function (string $slug) {
        seo()->for(new SEOData(title: request('title', 'Category: Guides')));

        return view('page', ['heading' => $slug]);
    })->name('blog.category');

    Route::get('blog/tag/{slug}', function (string $slug) {
        seo()->for(new SEOData(title: 'Tag: '.$slug));

        return view('page', ['heading' => $slug]);
    })->name('blog.tag');

    Route::get('fr/blog/{slug}', $show)->name('blog.fr.show');
    Route::get('blog/{slug}', $show)->name('blog.show');

    config(['site-kit.ink.listing_description' => 'Guides on invoicing, quoting and getting paid, written for Australian small businesses.']);
});

function blogPost(array $seo = [], string $title = 'How to write an invoice'): BlogPost
{
    $post = BlogPost::create([
        'slug' => 'how-to-write-an-invoice',
        'title' => $title,
        'excerpt' => 'The excerpt Ink shows on the listing page.',
    ]);

    $post->seo->update($seo);

    return $post;
}

test('a post uses the SEO title and description saved on it, with the site name', function () {
    blogPost(['title' => 'Invoice template guide', 'description' => 'A custom description written for search.']);

    $this->get('/blog/how-to-write-an-invoice')
        ->assertOk()
        ->assertSee('<title>Invoice template guide | Acme</title>', false)
        ->assertSee('<meta property="og:title" content="Invoice template guide | Acme">', false)
        ->assertSee('<meta name="description" content="A custom description written for search.">', false)
        ->assertDontSee('How to write an invoice |', false)
        ->assertDontSee('The excerpt Ink shows', false);

    expect($this->lookups)->toBe(['how-to-write-an-invoice']);
});

test('a post without SEO fields keeps its title and excerpt', function () {
    blogPost(['title' => '', 'description' => null]);

    $this->get('/blog/how-to-write-an-invoice')
        ->assertOk()
        ->assertSee('<title>How to write an invoice | Acme</title>', false)
        ->assertSee('<meta name="description" content="The excerpt Ink shows on the listing page.">', false);
});

test('a post in another locale uses its SEO fields too', function () {
    blogPost(['title' => 'Invoice template guide']);

    $this->get('/fr/blog/how-to-write-an-invoice')
        ->assertOk()
        ->assertSee('<title>Invoice template guide | Acme</title>', false);
});

test('a title that would pass the maximum with the site name is printed without it', function () {
    $title = 'The complete guide to invoicing as a sole trader in 2027';
    expect(mb_strlen($title.' | Acme'))->toBeGreaterThan(60);

    blogPost(['title' => $title]);

    $this->get('/blog/how-to-write-an-invoice')
        ->assertSee("<title>{$title}</title>", false)
        ->assertSee("<meta property=\"og:title\" content=\"{$title}\">", false);
});

test('a null title maximum always appends the site name', function () {
    config(['site-kit.ink.title_max' => null]);
    $title = 'The complete guide to invoicing as a sole trader in 2027';

    blogPost(['title' => $title]);

    $this->get('/blog/how-to-write-an-invoice')->assertSee("<title>{$title} | Acme</title>", false);
});

test('with use_seo_fields off the post keeps Ink\'s title and excerpt', function () {
    config(['site-kit.ink.use_seo_fields' => false]);
    blogPost(['title' => 'Invoice template guide', 'description' => 'A custom description written for search.']);

    $this->get('/blog/how-to-write-an-invoice')
        ->assertSee('<title>How to write an invoice | Acme</title>', false)
        ->assertSee('<meta name="description" content="The excerpt Ink shows on the listing page.">', false);

    expect($this->lookups)->toBe([]);
});

test('the blog index is branded, uses the listing description and never looks up a post', function () {
    $this->get('/blog')
        ->assertOk()
        ->assertSee('<title>The Acme blog | Acme</title>', false)
        ->assertSee('<meta name="description" content="Guides on invoicing, quoting', false)
        ->assertDontSee('noindex');

    expect($this->lookups)->toBe([]);
});

test('category and tag archives are branded and kept out of the index', function () {
    $this->get('/blog/category/guides')
        ->assertSee('<title>Category: Guides | Acme</title>', false)
        ->assertSee('<meta name="description" content="Guides on invoicing, quoting', false)
        ->assertSee('content="noindex, follow"', false);

    $this->get('/blog/tag/gst')
        ->assertSee('<title>Tag: gst | Acme</title>', false)
        ->assertSee('content="noindex, follow"', false);

    expect($this->lookups)->toBe([]);
});

test('a long archive title is printed without the site name', function () {
    $title = 'Invoicing, quoting and cash flow guides for sole traders';

    $this->get('/blog/category/guides?title='.urlencode($title))
        ->assertSee("<title>{$title}</title>", false);
});
