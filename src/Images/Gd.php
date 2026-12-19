<?php

namespace VentureDrake\SiteKit\Images;

use GdImage;
use RuntimeException;

/**
 * The few GD operations the icon set and sharing images share.
 */
class Gd
{
    public static function ensureAvailable(): void
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('The gd extension is required to generate images.');
        }
    }

    public static function load(string $file): GdImage
    {
        static::ensureAvailable();

        $image = is_file($file) ? @imagecreatefromstring((string) file_get_contents($file)) : false;

        if ($image === false) {
            throw new RuntimeException("Cannot read an image from {$file}. Use a PNG, JPEG, GIF or WebP file.");
        }

        imagepalettetotruecolor($image);

        return $image;
    }

    /**
     * A canvas filled with a hex colour, or fully transparent when none is given.
     */
    public static function canvas(int $width, int $height, ?string $hex = null): GdImage
    {
        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);

        $fill = $hex === null
            ? imagecolorallocatealpha($canvas, 0, 0, 0, 127)
            : imagecolorallocate($canvas, ...static::rgb($hex));

        imagefilledrectangle($canvas, 0, 0, $width, $height, $fill);
        imagealphablending($canvas, true);

        return $canvas;
    }

    /**
     * Draw the source, scaled to fit inside the box, centred on the point.
     */
    public static function place(GdImage $canvas, GdImage $source, int $centreX, int $centreY, int $maxWidth, int $maxHeight): void
    {
        $scale = min($maxWidth / imagesx($source), $maxHeight / imagesy($source));
        $width = max(1, (int) round(imagesx($source) * $scale));
        $height = max(1, (int) round(imagesy($source) * $scale));

        imagecopyresampled(
            $canvas, $source,
            (int) round($centreX - $width / 2), (int) round($centreY - $height / 2), 0, 0,
            $width, $height, imagesx($source), imagesy($source)
        );
    }

    public static function png(GdImage $image): string
    {
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    public static function write(string $file, string $bytes): void
    {
        if (! is_dir(dirname($file))) {
            mkdir(dirname($file), 0755, true);
        }

        file_put_contents($file, $bytes);
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    public static function rgb(string $hex): array
    {
        $digits = ltrim($hex, '#');

        if (preg_match('/^[0-9A-Fa-f]{6}$/', $digits) !== 1) {
            throw new RuntimeException("Not a six-digit hex colour: {$hex}");
        }

        return [hexdec(substr($digits, 0, 2)), hexdec(substr($digits, 2, 2)), hexdec(substr($digits, 4, 2))];
    }
}
