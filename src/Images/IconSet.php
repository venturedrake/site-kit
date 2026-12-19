<?php

namespace VentureDrake\SiteKit\Images;

use GdImage;

class IconSet
{
    /**
     * Cut the icon set from one square source image.
     *
     * Writes favicon.ico (16, 32 and 48px) to the public root, where browsers
     * look for it unprompted, and the larger icons under site-kit/. The Apple
     * icon is flattened onto a solid background because iOS paints
     * transparency black.
     *
     * @return list<string> The files written, relative to the public directory
     */
    public static function generate(string $sourceFile, string $publicPath, string $appleBackground = '#FFFFFF'): array
    {
        $source = Gd::load($sourceFile);

        $files = [
            'favicon.ico' => static::ico($source, [16, 32, 48]),
            'site-kit/icon-192.png' => Gd::png(static::square($source, 192)),
            'site-kit/icon-512.png' => Gd::png(static::square($source, 512)),
            'site-kit/apple-touch-icon.png' => Gd::png(static::square($source, 180, $appleBackground)),
        ];

        foreach ($files as $relative => $bytes) {
            Gd::write(rtrim($publicPath, '/').'/'.$relative, $bytes);
        }

        return array_keys($files);
    }

    private static function square(GdImage $source, int $size, ?string $background = null): GdImage
    {
        $canvas = Gd::canvas($size, $size, $background);
        Gd::place($canvas, $source, intdiv($size, 2), intdiv($size, 2), $size, $size);

        return $canvas;
    }

    /**
     * An .ico container holding one PNG per size.
     *
     * @param  list<int>  $sizes
     */
    private static function ico(GdImage $source, array $sizes): string
    {
        $images = array_map(fn (int $size): string => Gd::png(static::square($source, $size)), $sizes);

        $header = pack('vvv', 0, 1, count($sizes));
        $offset = 6 + 16 * count($sizes);
        $directory = '';

        foreach ($sizes as $index => $size) {
            $length = strlen($images[$index]);
            $directory .= pack('CCCCvvVV', $size, $size, 0, 0, 1, 32, $length, $offset);
            $offset += $length;
        }

        return $header.$directory.implode('', $images);
    }
}
