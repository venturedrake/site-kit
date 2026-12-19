<?php

namespace VentureDrake\SiteKit\Images;

use RuntimeException;

class ShareImage
{
    public const WIDTH = 1200;

    public const HEIGHT = 630;

    /**
     * The site-wide sharing image: the logo centred on the brand background.
     *
     * @return string The file written, relative to the public directory
     */
    public static function default(string $logoFile, string $publicPath, ?string $relative = null): string
    {
        $relative ??= (string) config('site-kit.brand.share.default');
        $canvas = Gd::canvas(self::WIDTH, self::HEIGHT, (string) config('site-kit.brand.share.background'));

        Gd::place($canvas, Gd::load($logoFile), intdiv(self::WIDTH, 2), intdiv(self::HEIGHT, 2), 640, 300);
        Gd::write(rtrim($publicPath, '/').'/'.$relative, Gd::png($canvas));

        return $relative;
    }

    /**
     * A sharing image carrying a page or post title.
     *
     * Needs `brand.share.font` set to a TrueType file; GD has no usable
     * built-in font at this size.
     *
     * @return string The file written, relative to the public directory
     */
    public static function forTitle(string $title, string $publicPath, ?string $logoFile = null): string
    {
        Gd::ensureAvailable();

        $font = config('site-kit.brand.share.font');

        if (! $font || ! is_file($font)) {
            throw new RuntimeException('Set site-kit.brand.share.font to a TrueType font file to generate titled sharing images.');
        }

        $canvas = Gd::canvas(self::WIDTH, self::HEIGHT, (string) config('site-kit.brand.share.background'));
        $ink = imagecolorallocate($canvas, ...Gd::rgb((string) config('site-kit.brand.share.foreground')));

        if ($logoFile !== null) {
            Gd::place($canvas, Gd::load($logoFile), 80 + 130, 110, 260, 80);
        }

        $size = 56;
        $lines = array_slice(static::wrap($title, $font, $size, self::WIDTH - 160), 0, 4);
        $y = 300 - (count($lines) - 1) * 38 + ($logoFile === null ? 0 : 40);

        foreach ($lines as $line) {
            imagettftext($canvas, $size, 0, 80, $y, $ink, $font, $line);
            $y += 76;
        }

        $relative = 'site-kit/share/'.substr(sha1($title), 0, 16).'.png';
        Gd::write(rtrim($publicPath, '/').'/'.$relative, Gd::png($canvas));

        return $relative;
    }

    /**
     * Break the text into lines no wider than the limit.
     *
     * @return list<string>
     */
    private static function wrap(string $text, string $font, int $size, int $maxWidth): array
    {
        $lines = [];
        $line = '';

        foreach (preg_split('/\s+/', trim($text)) ?: [] as $word) {
            $candidate = $line === '' ? $word : $line.' '.$word;
            $box = imagettfbbox($size, 0, $font, $candidate);

            if ($line !== '' && $box !== false && ($box[2] - $box[0]) > $maxWidth) {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $candidate;
            }
        }

        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines;
    }
}
