<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use c975L\ConfigBundle\Attribute\AsHealthCheck;

// Content-quality checks over bundle sitemap urls, one per SitemapProviderInterface, dropping undeclared urls' rows
class DeclaredUrlsHealthCheckProvider implements HealthCheckExhaustiveInterface, HealthCheckFrequencyAwareInterface
{
    public function __construct(
        private readonly SitemapProviderInterface $sitemapProvider,
        private readonly ContentQualityAnalyzer $contentQualityAnalyzer,
        // Cadence read from each bundle's sitemap provider, weekly by default, as a dead product page costs a sale
        private readonly string $frequency = AsHealthCheck::FREQUENCY_WEEKLY,
    ) {
    }

    // Cadence set per instance, so a large gallery goes monthly while books and products stay weekly
    public function getFrequency(): string
    {
        return $this->frequency;
    }

    // One "urls-*" kind per bundle from its sitemap name, so --kind=urls-gallery runs that bundle alone
    public function getKind(): string
    {
        return 'urls-' . $this->sitemapProvider->getSitemapName();
    }

    public function runChecks(): array
    {
        $entries = [];
        foreach ($this->sitemapProvider->getUrls() as $url) {
            $location = $this->locationOf($url);
            if (null === $location) {
                continue;
            }

            // Url path as label with no edit link, indexable by construction so a "noindex" is a contradiction
            $entries[] = ['url' => $location, 'label' => $this->labelFromUrl($location), 'editUrl' => null, 'source' => null, 'indexable' => true];
        }

        return $this->contentQualityAnalyzer->analyze($entries);
    }

    // 'loc' taken as mixed since other bundles implement it, an incomplete row being skipped rather than failing
    private function locationOf(mixed $url): ?string
    {
        $location = \is_array($url) ? ($url['loc'] ?? null) : null;

        return \is_string($location) && '' !== $location ? $location : null;
    }

    private function labelFromUrl(string $url): string
    {
        $path = trim((string) parse_url($url, \PHP_URL_PATH), '/');

        return '' === $path ? $url : $path;
    }
}
