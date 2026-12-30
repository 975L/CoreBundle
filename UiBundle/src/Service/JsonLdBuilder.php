<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

// Shared structured data helpers (script encoding, breadcrumb, listing, plain text), entity graphs staying in bundles
class JsonLdBuilder
{
    // JSON_HEX_TAG stops "</script>" closing the tag, JSON_INVALID_UTF8_SUBSTITUTE avoids an empty graph
    private const int FLAGS = \JSON_HEX_TAG | \JSON_HEX_AMP | \JSON_HEX_APOS | \JSON_HEX_QUOT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_INVALID_UTF8_SUBSTITUTE;

    // The "@id" of whoever publishes the site, built in one place so SiteBundle's publisher node and a contact block describing the same business name one entity rather than two
    public static function publisherId(string $siteUrl, bool $isPerson = false): string
    {
        return rtrim(trim($siteUrl), '/') . '/#' . ($isPerson ? 'person' : 'organization');
    }

    // A graph encoded for a <script type="application/ld+json">; empty string when there is nothing to publish
    public function encode(array $snippet): string
    {
        return [] === $snippet ? '' : (string) json_encode($snippet, self::FLAGS);
    }

    // BreadcrumbList of resolved levels in order, since only the caller can translate names and urls
    /** @param list<array{name: string, url: string}> $trail */
    public function breadcrumb(array $trail): array
    {
        $elements = $this->elements($trail, 0, 'item');

        // A single level is the page itself: a trail leading nowhere says nothing a url does not already say
        if (\count($elements) < 2) {
            return [];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $elements,
        ];
    }

    // ItemList of a listing's entity pages, $offset continuing numbering across pages
    /** @param list<array{name: string, url: string}> $items */
    public function itemList(array $items, int $offset = 0): array
    {
        $elements = $this->elements($items, max(0, $offset), 'url');

        if ([] === $elements) {
            return [];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            // What this page holds and not what the whole catalog does: a count claiming more than the elements below it is what a validator refuses
            'numberOfItems' => \count($elements),
            'itemListElement' => $elements,
        ];
    }

    // Plain one-line text from rich HTML: breaks become spaces, entities decoded, non-breaking spaces collapsed
    public function plainText(mixed $html): string
    {
        $spaced = preg_replace('/<\/?(?:br|div|p|li|ul|ol|h[1-6]|blockquote|pre|tr|td|th|figure|figcaption)\b[^>]*>/i', ' $0', (string) $html);
        $text = html_entity_decode(strip_tags((string) $spaced), \ENT_QUOTES | \ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $text));
    }

    // Numbered ListItems, a level with no name or no url dropped rather than numbered: a list whose positions skip one is malformed
    private function elements(array $levels, int $position, string $urlKey): array
    {
        $elements = [];

        foreach ($levels as $level) {
            $name = trim((string) ($level['name'] ?? ''));
            $url = trim((string) ($level['url'] ?? ''));

            if ('' === $name || '' === $url) {
                continue;
            }

            $elements[] = [
                '@type' => 'ListItem',
                'position' => ++$position,
                'name' => $name,
                $urlKey => $url,
            ];
        }

        return $elements;
    }
}
