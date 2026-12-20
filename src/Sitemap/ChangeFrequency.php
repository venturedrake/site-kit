<?php

namespace VentureDrake\SiteKit\Sitemap;

/**
 * A sitemap <changefreq> value. The values are those of spatie's
 * `Url::CHANGE_FREQUENCY_*` constants.
 */
enum ChangeFrequency: string
{
    case Always = 'always';
    case Hourly = 'hourly';
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Monthly = 'monthly';
    case Yearly = 'yearly';
    case Never = 'never';
}
