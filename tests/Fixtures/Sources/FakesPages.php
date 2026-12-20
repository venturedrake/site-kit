<?php

namespace VentureDrake\SiteKit\Tests\Fixtures\Sources;

use Closure;
use VentureDrake\SiteKit\SourcePage;

/**
 * A page source whose pages a test sets. The statics are per class (each
 * class using the trait gets its own) and are reset in TestCase::tearDown.
 */
trait FakesPages
{
    /** How many pages the source gives when no paths are set. */
    public static int $count = 2;

    /** @var list<string>|null The paths to give, in place of the generated ones */
    public static ?array $paths = null;

    /** @var (Closure(int): iterable<mixed>)|null Gives the pages for the nth call (from 1), in place of the paths */
    public static ?Closure $using = null;

    public static int $calls = 0;

    public static function reset(): void
    {
        static::$count = 2;
        static::$paths = null;
        static::$using = null;
        static::$calls = 0;
    }

    /**
     * @return list<string>
     */
    public static function paths(): array
    {
        return static::$paths ?? array_map(
            fn (int $i): string => static::PREFIX.$i,
            static::$count > 0 ? range(0, static::$count - 1) : [],
        );
    }

    public function pages(): iterable
    {
        static::$calls++;

        if (static::$using !== null) {
            return (static::$using)(static::$calls);
        }

        return array_map(fn (string $path): SourcePage => $this->page($path), static::paths());
    }

    protected function page(string $path): SourcePage
    {
        return new SourcePage($path);
    }
}
