<?php

namespace VentureDrake\SiteKit\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use RalphJSmit\Laravel\SEO\Support\HasSEO;
use RalphJSmit\Laravel\SEO\Support\SEOData;

/**
 * Stands in for Ink's Post: a model with an SEO record whose dynamic SEO data
 * returns the post title and excerpt, as Ink's does.
 */
class BlogPost extends Model
{
    use HasSEO;

    protected $table = 'blog_posts';

    protected $guarded = [];

    public function getDynamicSEOData(): SEOData
    {
        return new SEOData(
            title: $this->title,
            description: $this->excerpt,
        );
    }
}
