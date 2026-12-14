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

// Checks robots.txt and the sitemaps are actually reachable and sane - both are silent, easy-to-forget deployment steps (eg. a fresh environment never running c975l:sitemaps:create, or an app-level robots.txt left blocking everything from a staging config). The robots.txt "blocks everything" check is a heuristic, not a full parser - it only catches the single most damaging misconfiguration (a global "Disallow: /" under "User-agent: *"), not every possible robots.txt edge case. The sitemaps are read off sitemap-index.xml (written by ConfigBundle's SitemapWriter, declaring every bundle's own sub-sitemap), each child it references getting its own row: SitemapWriter writes no file for a provider declaring nothing, so a sitemap-site.xml the index does not declare is not missing, and a missing index is an error only when a provider declares urls. Exhaustive, the files it reads depending on the site - no sitemap once it is private, no llms.txt while none is deployed - so a file it no longer reads has its last row dropped
class SeoFilesHealthCheckProvider implements HealthCheckExhaustiveInterface
{
    // How long the sitemap file may go without being rewritten before it is called stale. Not a rule Google publishes: it's simply longer than any of the schedules this bundle documents (the weekly c975l:sitemaps:create entry), so only a sitemap that genuinely stopped being regenerated trips it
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

    // humans.txt carries no SEO weight at all, and is checked for what its absence says rather than for itself: SeoFilesWriter writes it for any site, so a missing one means c975l:seo:files:create never ran on this environment - a warning rather than the error robots.txt gets, nothing being lost to a crawler meanwhile. Its "Last update" line is the date the file was written, so a stale file is one whose own date has quietly started lying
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

    // Optional like sitemap-index.xml, and for a reason of its own: SeoFilesWriter writes no llms.txt as long as no url declares a title and "seo-llms-summary" is empty, which is a normal state for a site with nothing to index. So an absent file yields no row at all rather than a warning nobody can act on - only a deployed one is reported, on the count of entries it lists, which is what tells a real index from the title alone a misconfigured template would leave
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

        // On a site that declared itself out of search engines, closed is the state it asked for, and open is the one worth a row: a "seo-robots-private" set from the back-office only reaches the deployed file on the next c975l:seo:files:create, and until then the site is still being crawled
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

    // What a well-formed sitemap still fails to say: a urlset declaring nothing has Search Console report "0 page discovered" without a single error, and one the command stopped regenerating months ago has it stop coming back for it - both silent, and both what the c975l:sitemaps:create command not running on a deployment leaves behind
    private function checkUrlset(string $url, string $label, array $file): array
    {
        $count = $this->countUrls($file['content']);

        if (0 === $count) {
            return $this->row($url, $label, HealthCheckResult::STATUS_WARNING, 'label.health_check_sitemap_empty');
        }

        // The date the *file* was last written, not the freshest <lastmod> it declares: those carry each Page's own modification date, so a site whose content is simply stable would be called stale for as long as nobody edited it, however faithfully the command keeps running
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

    // A missing or unreachable index is an error only when a provider declares urls, SitemapWriter removing it otherwise. When present, each referenced sitemap gets its own row (via checkSitemap()) alongside the index's own row, so a broken child is pinpointed instead of buried in a single aggregate result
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

    // @return list<string> the <loc> of every <sitemap> entry - libxml errors are swallowed since malformed XML here just yields no locations, already reported separately by the "<sitemapindex" substring check above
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
