<?php

namespace VentureDrake\SiteKit;

use Throwable;
use UnexpectedValueException;
use VentureDrake\SiteKit\Contracts\PageSource;

class PageSources
{
    /**
     * Each configured source's pages, or the exception that stopped it.
     *
     * A source gives all its pages or none: one that throws, gives something
     * other than a SourcePage, or does not implement PageSource is reported
     * and mapped to its exception, and the other sources still run. A path
     * the manifest lists (noindex pages too) is dropped, and so is a path an
     * earlier source or entry already gave.
     *
     * @return array<class-string, list<SourcePage>|Throwable>
     */
    public static function bySource(): array
    {
        $taken = array_fill_keys(array_keys(Manifest::pages()), true);
        $sources = [];

        foreach (array_unique(array_map('strval', (array) config('site-kit.sources', []))) as $class) {
            try {
                $pages = static::collect($class);
            } catch (Throwable $exception) {
                report($exception);
                $sources[$class] = $exception;

                continue;
            }

            $kept = [];

            foreach ($pages as $page) {
                if (! isset($taken[$page->path])) {
                    $taken[$page->path] = true;
                    $kept[] = $page;
                }
            }

            $sources[$class] = $kept;
        }

        return $sources;
    }

    /**
     * Every page from the sources that succeeded, keyed by path.
     *
     * @return array<string, SourcePage>
     */
    public static function pages(): array
    {
        $pages = [];

        foreach (static::bySource() as $result) {
            if (is_array($result)) {
                foreach ($result as $page) {
                    $pages[$page->path] = $page;
                }
            }
        }

        return $pages;
    }

    public static function page(string $path): ?SourcePage
    {
        return static::pages()[Manifest::normalise($path)] ?? null;
    }

    /**
     * @return list<SourcePage>
     */
    private static function collect(string $class): array
    {
        $source = app($class);

        if (! $source instanceof PageSource) {
            throw new UnexpectedValueException(sprintf('%s does not implement %s.', $class, PageSource::class));
        }

        $pages = [];

        foreach ($source->pages() as $page) {
            if (! $page instanceof SourcePage) {
                throw new UnexpectedValueException(sprintf('%s::pages() gave %s, expected %s.', $class, get_debug_type($page), SourcePage::class));
            }

            $pages[] = $page;
        }

        return $pages;
    }
}
