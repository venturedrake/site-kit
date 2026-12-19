<?php

namespace VentureDrake\SiteKit\Schema;

use VentureDrake\SiteKit\Manifest;
use VentureDrake\SiteKit\SiteProfile;

class SchemaGraph
{
    /**
     * The schema.org graph for a manifest page.
     *
     * Organization carries a stable @id so every page references the same
     * node. The breadcrumb and FAQ nodes are built from the same manifest
     * entry the page renders from, so the markup and the visible page agree.
     *
     * @param  array<string, mixed>|null  $page
     * @return array{'@context': string, '@graph': list<array<string, mixed>>}
     */
    public static function for(?array $page = null): array
    {
        $graph = [static::organization(), ...static::siteNodes()];

        if ($page !== null && count($page['crumbs'] ?? []) > 1) {
            $graph[] = static::breadcrumbs($page['crumbs']);
        }

        if ($page !== null && ($page['faqs'] ?? []) !== []) {
            $graph[] = static::faq($page['faqs']);
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    /**
     * @return array<string, mixed>
     */
    public static function organization(): array
    {
        $site = (array) config('site-kit.site');
        $base = SiteProfile::url();

        $address = array_filter([
            'streetAddress' => $site['address']['street'] ?? null,
            'addressLocality' => $site['address']['locality'] ?? null,
            'addressRegion' => $site['address']['region'] ?? null,
            'postalCode' => $site['address']['postcode'] ?? null,
            'addressCountry' => $site['address']['country'] ?? null,
        ]);

        $logo = config('site-kit.brand.logo');

        return array_filter([
            '@type' => 'Organization',
            '@id' => $base.'/#organization',
            'name' => SiteProfile::name(),
            'url' => $base.'/',
            'logo' => $logo ? ['@type' => 'ImageObject', 'url' => SiteProfile::assetUrl($logo)] : null,
            'email' => $site['email'] ?? null,
            'address' => $address === [] ? null : ['@type' => 'PostalAddress', ...$address],
            'areaServed' => empty($site['area_served']) ? null : ['@type' => 'Country', 'name' => $site['area_served']],
            'sameAs' => empty($site['socials']) ? null : array_values((array) $site['socials']),
        ]);
    }

    /**
     * The site's own extra nodes, with `{url}` resolved.
     *
     * @return list<array<string, mixed>>
     */
    public static function siteNodes(): array
    {
        $nodes = array_values((array) config('site-kit.schema.nodes', []));

        array_walk_recursive($nodes, function (mixed &$value): void {
            if (is_string($value)) {
                $value = str_replace('{url}', SiteProfile::url(), $value);
            }
        });

        return $nodes;
    }

    /**
     * @param  list<array{0: string, 1: string}>  $crumbs
     * @return array<string, mixed>
     */
    public static function breadcrumbs(array $crumbs): array
    {
        $items = [];

        foreach (array_values($crumbs) as $index => $crumb) {
            $path = Manifest::normalise($crumb[0]);

            $items[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $crumb[1],
                'item' => SiteProfile::url().($path === '/' ? '/' : $path),
            ];
        }

        return ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    /**
     * @param  list<array{q: string, a: string}>  $faqs
     * @return array<string, mixed>
     */
    public static function faq(array $faqs): array
    {
        return [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $faq): array => [
                '@type' => 'Question',
                'name' => $faq['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim(strip_tags($faq['a']))],
            ], array_values($faqs)),
        ];
    }
}
