<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Registry\SameAsRegistry;

// Builds the contact block's JSON-LD apart from display, so empty fields are dropped rather than left as empty microdata
class ContactSnippetBuilder
{
    // Offered by ContactDetailsType; all of them are LocalBusiness/Organization subtypes accepting the properties below
    public const TYPES = [
        'LocalBusiness',
        'AutoRepair',
        'Organization',
        'ProfessionalService',
        'Store',
        'Restaurant',
    ];

    // schema.org's own day names, stored as-is so no mapping is needed here; the display side translates them
    public const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    public function __construct(
        private readonly SameAsRegistry $sameAsRegistry,
        private readonly JsonLdBuilder $jsonLdBuilder,
        private readonly ?ConfigServiceInterface $configService = null,
    ) {
    }

    // $imageUrl is resolved by the caller rather than read from the data: only a template can turn an attached Media into an absolute URL
    public function build(array $data, ?string $imageUrl = null): array
    {
        $name = trim((string) ($data['name'] ?? ''));

        // No name, no graph: a business node without one indexes nothing, and the block stays a plain display block
        if ('' === $name) {
            return [];
        }

        $type = (string) ($data['schemaType'] ?? '');

        return $this->clean([
            '@context' => 'https://schema.org',
            '@type' => \in_array($type, self::TYPES, true) ? $type : self::TYPES[0],
            '@id' => $this->publisherId($name),
            'name' => $name,
            'description' => $this->jsonLdBuilder->plainText($data['description'] ?? ''),
            'image' => trim((string) $imageUrl),
            'telephone' => $this->telephones($data),
            'email' => $this->value($data, 'email'),
            'url' => $this->value($data, 'url'),
            'priceRange' => $this->value($data, 'priceRange'),
            'hasMap' => $this->value($data, 'mapUrl'),
            'address' => $this->address($data),
            'geo' => $this->geo($data),
            // Profiles naming the same business elsewhere, from SameAsProviderInterface, tying site and profiles into one entity
            'sameAs' => $this->sameAsRegistry->all(),
            'openingHoursSpecification' => $this->openingHours($data),
        ]);
    }

    // The same graph, encoded for a <script type="application/ld+json">; empty string when there is nothing to publish
    public function buildJson(array $data, ?string $imageUrl = null): string
    {
        return $this->jsonLdBuilder->encode($this->build($data, $imageUrl));
    }

    // Both numbers when both are filled in: schema.org reads a "telephone" array as several numbers for the same node
    private function telephones(array $data): array | string
    {
        $numbers = array_values(array_filter([$this->value($data, 'telephone'), $this->value($data, 'mobile')]));

        return 1 === \count($numbers) ? $numbers[0] : $numbers;
    }

    private function address(array $data): array
    {
        // The complement (building, floor...) has no property of its own, schema.org expecting the whole street line in "streetAddress"
        $street = array_filter([$this->value($data, 'addressStreetAddress'), $this->value($data, 'addressComplement')]);

        $address = $this->clean([
            'streetAddress' => implode(', ', $street),
            'postalCode' => $this->value($data, 'addressPostalCode'),
            'addressLocality' => $this->value($data, 'addressLocality'),
            'addressRegion' => $this->value($data, 'addressRegion'),
            // The code, not the name: schema.org asks for the ISO 3166-1 alpha-2 one
            'addressCountry' => strtoupper($this->value($data, 'addressCountryCode')),
        ]);

        // Prepended last, so an address left entirely empty stays an empty array the caller drops rather than a bare "@type"
        return [] === $address ? [] : ['@type' => 'PostalAddress'] + $address;
    }

    private function geo(array $data): array
    {
        $latitude = $this->value($data, 'latitude');
        $longitude = $this->value($data, 'longitude');

        // One coordinate alone locates nothing
        if (!is_numeric($latitude) || !is_numeric($longitude)) {
            return [];
        }

        return [
            '@type' => 'GeoCoordinates',
            'latitude' => (float) $latitude,
            'longitude' => (float) $longitude,
        ];
    }

    // One OpeningHoursSpecification per filled-in row; a day the business is closed is simply a day no row names
    private function openingHours(array $data): array
    {
        $specifications = [];

        foreach ($data['hours'] ?? [] as $row) {
            $days = array_values(array_intersect(self::DAYS, (array) ($row['days'] ?? [])));
            $opens = $this->time($row['opens'] ?? null);
            $closes = $this->time($row['closes'] ?? null);

            if ([] === $days || '' === $opens || '' === $closes) {
                continue;
            }

            $specifications[] = [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => $days,
                'opens' => $opens,
                'closes' => $closes,
            ];
        }

        return $specifications;
    }

    // Keeps only "HH:MM" values, dropping others rather than guessing a time such as "6pm"
    private function time(mixed $value): string
    {
        if (!preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', trim((string) $value), $matches)) {
            return '';
        }

        $hours = (int) $matches[1];
        $minutes = (int) $matches[2];

        return $hours > 23 || $minutes > 59 ? '' : sprintf('%02d:%02d', $hours, $minutes);
    }

    // Same "@id" as SiteBundle's publisher so search engines merge them; none on a personal site
    private function publisherId(string $name): string
    {
        $siteUrl = trim((string) $this->configService?->get('site-url'));

        // Only the site's own business shares its publisher's node: a partner or a second agency would otherwise be merged into it
        if ('' === $siteUrl || 'Person' === $this->configService?->get('site-schema-type') || $name !== trim((string) $this->configService?->get('site-name'))) {
            return '';
        }

        return JsonLdBuilder::publisherId($siteUrl);
    }

    private function value(array $data, string $key): string
    {
        return trim((string) ($data[$key] ?? ''));
    }

    // Drops everything left empty, so an unfilled field never reaches the graph as a blank property
    private function clean(array $snippet): array
    {
        return array_filter($snippet, static fn ($value) => !\in_array($value, ['', [], null], true));
    }
}
