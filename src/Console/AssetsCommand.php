<?php

namespace VentureDrake\SiteKit\Console;

use Illuminate\Console\Command;
use Throwable;
use VentureDrake\SiteKit\Images\IconSet;
use VentureDrake\SiteKit\Images\ShareImage;

class AssetsCommand extends Command
{
    protected $signature = 'site-kit:assets';

    protected $description = 'Generate the icon set and the default sharing image from the brand assets in the site profile';

    public function handle(): int
    {
        $icon = config('site-kit.brand.icon');

        if (! $icon) {
            $this->error('Set site-kit.brand.icon to a square PNG (512px or larger) in the public directory.');

            return self::FAILURE;
        }

        try {
            $written = IconSet::generate(
                public_path($icon),
                public_path(),
                (string) (config('site-kit.brand.theme_color') ?: '#FFFFFF'),
            );

            $written[] = ShareImage::default(
                public_path((string) (config('site-kit.brand.share.logo') ?: $icon)),
                public_path(),
            );
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        foreach ($written as $file) {
            $this->line("Wrote public/{$file}");
        }

        return self::SUCCESS;
    }
}
