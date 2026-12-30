<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use c975L\ConfigBundle\Entity\HealthCheckResult;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\SeoFilesClient;
use c975L\ConfigBundle\Service\SiteUrlResolver;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Contracts\Translation\TranslatorInterface;

// Checks robots.txt blocking and sitemaps from sitemap-index.xml, dropping rows of files no longer read
class SeoFilesHealthCheckProvider implements HealthCheckExhaustiveInterface
{
    // Sitemap age called stale, longer than any documented schedule
    private const int STALE_AFTER_DAYS = 30;

    public function __construct(
        private readonly SiteUrlResolver $siteUrlResolver,
        private readonly SeoFilesClient $seoFilesClient,
        private readonly TranslatorInterface $translator,
        private readonly ConfigServiceInterface $configService,
        // Every SitemapProviderInterface, asked whether any url should have been written when the index is missing
        private readonly iterable $sitemapProviders,
    ) {
    }

    public function getKind(): string
    {
        return 'seo-files';
    }

    public function runChecks(): array
    {
        // Thrown rather than an empty run, which would have the runner clear every row this kind wrote: an unconfigured site url says nothing about the files already checked
        $siteUrl = $this->siteUrlResolver->siteUrl();
        if (null === $siteUrl) {
            throw new \RuntimeException('Site url is not configured: no seo file url can be resolved.');
        }

        $rows = [
            $this->checkRobots($siteUrl . '/robots.txt'),
            $this->checkHumans($siteUrl . '/humans.txt'),
        ];

        // A site out of search engines has no sitemap to serve (SitemapWriter writes none), so a missing one is the state it asked for, not an error
        if ((bool) $this->configService->get('seo-robots-private')) {
            return array_merge($rows, $this->checkLlms($siteUrl . '/llms.txt'));
        }

        return array_merge(
            $rows,
            $this->checkLlms($siteUrl . '/llms.txt'),
            $this->checkSitemapIndex($siteUrl . '/sitemap-index.xml')
        );
    }

    // humans.txt absence means c975l:seo:files:create never ran, only a warning, stale by its "Last update" date
    private function checkHumans(string $url): array
    {
        try {
            $file = $this->seoFilesClient->fetch($url);
        } catch (\Throwable $e) {
            return $this->errorRow($url, 'humans.txt', $e);
        }

        if ($file['statusCode'] >= 400 || '' === trim($file['content'])) {
            return $this->row($url, 'humans.txt', HealthCheckResult::STATUS_WARNING, 'label.health_check_humans_missing');
        }

        $lastModified = $file['lastModified'] ?? null;
        if (null !== $lastModified && $lastModified < new \DateTimeImmutable('-' . self::STALE_AFTER_DAYS . ' days')) {
            return $this->row($url, 'humans.txt', HealthCheckResult::STATUS_WARNING, 'label.health_check_humans_stale', ['%date%' => $lastModified->format('d/m/Y')]);
        }

        return $this->row($url, 'humans.txt', HealthCheckResult::STATUS_OK, 'label.health_check_humans_ok');
    }

    // llms.txt is optional, so only a deployed one is reported, by its entry count
    private function checkLlms(string $url): array
    {
        try {
            $file = $this->seoFilesClient->fetch($url);
        } catch (TooManyRequestsHttpException $e) {
            return [$this->errorRow($url, 'llms.txt', $e)];
        } catch (\Throwable) {
            return [];
        }

        if ($file['statusCode'] >= 400) {
            return [];
        }

        $count = preg_match_all('/^- \[/m', $file['content']);

        return [0 === $count
            ? $this->row($url, 'llms.txt', HealthCheckResult::STATUS_WARNING, 'label.health_check_llms_empty')
            : $this->row($url, 'llms.txt', HealthCheckResult::STATUS_OK, 'label.health_check_llms_ok', ['%count%' => $count]),
        ];
    }

    private function checkRobots(string $url): array
    {
        try {
            $file = $this->seoFilesClient->fetch($url);
        } catch (\Throwable $e) {
            return $this->errorRow($url, 'robots.txt', $e);
        }

        if ($file['statusCode'] >= 400 || '' === trim($file['content'])) {
            return $this->row($url, 'robots.txt', HealthCheckResult::STATUS_ERROR, 'label.health_check_robots_missing');
        }

        $blocksEverything = $this->blocksEverything($file['content']);

        // On a private site an open robots.txt is reported, since the setting only applies at next file creation
        if ((bool) $this->configService->get('seo-robots-private')) {
            return $blocksEverything
                ? $this->row($url, 'robots.txt', HealthCheckResult::STATUS_OK, 'label.health_check_robots_private')
                : $this->row($url, 'robots.txt', HealthCheckResult::STATUS_WARNING, 'label.health_check_robots_private_but_open');
        }

        if ($blocksEverything) {
            return $this->row($url, 'robots.txt', HealthCheckResult::STATUS_WARNING, 'label.health_check_robots_blocks_everything');
        }

        return $this->row($url, 'robots.txt', HealthCheckResult::STATUS_OK, 'label.health_check_robots_ok');
    }

    private function checkSitemap(string $url, string $label): array
    {
        try {
            $file = $this->seoFilesClient->fetch($url);
        } catch (\Throwable $e) {
            return $this->errorRow($url, $label, $e);
        }

        if ($file['statusCode'] >= 400) {
            return $this->row($url, $label, HealthCheckResult::STATUS_ERROR, 'label.health_check_sitemap_missing');
        }

        if (!str_contains($file['content'], '<urlset') && !str_contains($file['content'], '<sitemapindex')) {
            return $this->row($url, $label, HealthCheckResult::STATUS_ERROR, 'label.health_check_sitemap_invalid');
        }

        return str_contains($file['content'], '<urlset')
            ? $this->checkUrlset($url, $label, $file)
            : $this->row($url, $label, HealthCheckResult::STATUS_OK, 'label.health_check_sitemap_ok');
    }

    // Catches empty or no longer regenerated sitemaps, both silent in Search Console
    private function checkUrlset(string $url, string $label, array $file): array
    {
        $count = $this->countUrls($file['content']);

        if (0 === $count) {
            return $this->row($url, $label, HealthCheckResult::STATUS_WARNING, 'label.health_check_sitemap_empty');
        }

        // Uses file write date, not <lastmod>, so stable content is not called stale
        $lastModified = $file['lastModified'] ?? null;
        if (null !== $lastModified && $lastModified < new \DateTimeImmutable('-' . self::STALE_AFTER_DAYS . ' days')) {
            return $this->row($url, $label, HealthCheckResult::STATUS_WARNING, 'label.health_check_sitemap_stale', ['%date%' => $lastModified->format('d/m/Y')]);
        }

        return $this->row($url, $label, HealthCheckResult::STATUS_OK, 'label.health_check_sitemap_ok_urls', ['%count%' => $count]);
    }

    // How many urls the sitemap declares - malformed XML yields none at all, already reported by the "<urlset" check above
    private function countUrls(string $content): int
    {
        $previousSetting = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($content);
        libxml_use_internal_errors($previousSetting);

        return false === $xml ? 0 : $xml->url->count();
    }

    // Missing index is an error only if urls are declared, each child sitemap getting its own row
    private function checkSitemapIndex(string $url): array
    {
        try {
            $file = $this->seoFilesClient->fetch($url);
        } catch (\Throwable $e) {
            return $this->declaresUrls() ? [$this->errorRow($url, 'sitemap-index.xml', $e)] : [];
        }

        if ($file['statusCode'] >= 400) {
            return $this->declaresUrls() ? [$this->row($url, 'sitemap-index.xml', HealthCheckResult::STATUS_ERROR, 'label.health_check_sitemap_missing')] : [];
        }

        if (!str_contains($file['content'], '<sitemapindex')) {
            return [$this->row($url, 'sitemap-index.xml', HealthCheckResult::STATUS_ERROR, 'label.health_check_sitemap_index_invalid')];
        }

        $locations = $this->extractSitemapLocations($file['content']);
        if ([] === $locations) {
            return [$this->row($url, 'sitemap-index.xml', HealthCheckResult::STATUS_WARNING, 'label.health_check_sitemap_index_empty')];
        }

        $rows = [$this->row($url, 'sitemap-index.xml', HealthCheckResult::STATUS_OK, 'label.health_check_sitemap_index_ok', ['%count%' => count($locations)])];
        foreach ($locations as $location) {
            $rows[] = $this->checkSitemap($location, $this->labelFromUrl($location));
        }

        return $rows;
    }

    // Whether any provider declares a url, which is what SitemapWriter needs to write the index at all
    private function declaresUrls(): bool
    {
        foreach ($this->sitemapProviders as $provider) {
            if ([] !== $provider->getUrls()) {
                return true;
            }
        }

        return false;
    }

    private function labelFromUrl(string $url): string
    {
        return basename(parse_url($url, PHP_URL_PATH) ?? $url);
    }

    // @return list<string> sitemap <loc>s, libxml errors swallowed since the substring check reports malformed XML
    private function extractSitemapLocations(string $content): array
    {
        $previousSetting = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($content);
        libxml_use_internal_errors($previousSetting);

        if (false === $xml) {
            return [];
        }

        $locations = [];
        foreach ($xml->sitemap as $sitemap) {
            $location = trim((string) $sitemap->loc);
            if ('' !== $location) {
                $locations[] = $location;
            }
        }

        return $locations;
    }

    // True only if a "Disallow: /" line sits within a "User-agent: *" group - a plain substring search would false-positive on eg. "Disallow: /admin/" or a Disallow scoped to a specific, non-wildcard bot
    private function blocksEverything(string $content): bool
    {
        $appliesToAll = false;
        foreach (preg_split('/\r\n|\r|\n/', $content) as $line) {
            $line = trim(preg_replace('/#.*/', '', $line));
            if ('' === $line) {
                continue;
            }
            if (preg_match('/^User-agent:\s*(.+)$/i', $line, $matches)) {
                $appliesToAll = '*' === trim($matches[1]);
                continue;
            }
            if ($appliesToAll && preg_match('/^Disallow:\s*\/\s*$/i', $line)) {
                return true;
            }
        }

        return false;
    }

    private function row(string $url, string $label, string $status, string $translationId, array $params = []): array
    {
        return [
            'url' => $url,
            'label' => $label,
            'status' => $status,
            'summary' => $this->translator->trans($translationId, $params + ['%file%' => $label], 'config'),
            'details' => [],
        ];
    }

    // A throttled call is a warning: nothing was read of the file, where any other failure is one a crawler meets too
    private function errorRow(string $url, string $label, \Throwable $exception): array
    {
        $message = $exception->getMessage();

        return [
            'url' => $url,
            'label' => $label,
            'status' => $exception instanceof TooManyRequestsHttpException ? HealthCheckResult::STATUS_WARNING : HealthCheckResult::STATUS_ERROR,
            'summary' => $this->translator->trans('label.health_check_seo_files_call_failed', ['%message%' => $message], 'config'),
            'details' => ['error' => $message],
        ];
    }
}
