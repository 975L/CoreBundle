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
use c975L\ConfigBundle\Service\RobotsTxtMatcher;
use c975L\ConfigBundle\Service\SeoFilesClient;
use c975L\ConfigBundle\Service\SiteUrlResolver;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Contracts\Translation\TranslatorInterface;

// Tests declared urls against the deployed robots.txt, catching path rules Search Console reports as blocked
class SitemapRobotsHealthCheckProvider implements HealthCheckExhaustiveInterface
{
    // Checked once for the whole site, not once per page: HealthCheckController lists this kind in SITE_WIDE_KINDS
    public const KIND = 'sitemap-robots';

    public function __construct(
        private readonly SiteUrlResolver $siteUrlResolver,
        private readonly SeoFilesClient $seoFilesClient,
        private readonly TranslatorInterface $translator,
        private readonly ConfigServiceInterface $configService,
        // Same providers as SitemapWriter, so tested urls are exactly those written
        private readonly iterable $sitemapProviders,
    ) {
    }

    public function getKind(): string
    {
        return self::KIND;
    }

    public function runChecks(): array
    {
        $siteUrl = $this->siteUrlResolver->siteUrl();
        if (null === $siteUrl) {
            return [];
        }

        // A private site declares no urls, the empty run clearing old rows
        if ((bool) $this->configService->get('seo-robots-private')) {
            return [];
        }

        $robotsUrl = $siteUrl . '/robots.txt';

        try {
            $file = $this->seoFilesClient->fetch($robotsUrl);
        } catch (TooManyRequestsHttpException $e) {
            // Left to HealthCheckRunner, which keeps the rows of a run that threw: an answer without the blocked urls would drop them all
            throw $e;
        } catch (\Throwable $e) {
            return [$this->errorRow($robotsUrl, 'label.health_check_sitemap_robots_call_failed', ['%message%' => $e->getMessage()])];
        }

        // Nothing to cross-check against, and nothing to report either: a missing robots.txt is already the error SeoFilesHealthCheckProvider raises, and repeating it here would leave two rows for one defect
        if ($file['statusCode'] >= 400 || '' === trim($file['content'])) {
            return [];
        }

        return $this->crossCheck($robotsUrl, $file['content'], (string) parse_url($siteUrl, \PHP_URL_HOST));
    }

    // One row per refused url plus a summary row, so passing is distinct from not running
    private function crossCheck(string $robotsUrl, string $content, string $siteHost): array
    {
        // Reads robots.txt as Googlebot, falling back to the wildcard group, the crawler whose message this reproduces
        $matcher = RobotsTxtMatcher::for($content, 'Googlebot');
        $rows = [];
        $checked = 0;

        foreach ($this->collectUrls($siteHost) as $url) {
            ++$checked;
            if ($matcher->allows($this->pathOf($url))) {
                continue;
            }

            $rows[] = [
                'url' => $url,
                'label' => $this->labelFromUrl($url),
                'status' => HealthCheckResult::STATUS_ERROR,
                'summary' => $this->translator->trans('label.health_check_sitemap_robots_blocked', [], 'config'),
                'details' => ['path' => $this->pathOf($url)],
                'editUrl' => null,
            ];
        }

        array_unshift($rows, $this->summaryRow($robotsUrl, $checked, count($rows)));

        return $rows;
    }

    // Declared urls of the robots.txt host only, others not being governed by it
    private function collectUrls(string $siteHost): array
    {
        $urls = [];
        /** @var SitemapProviderInterface $provider */
        foreach ($this->sitemapProviders as $provider) {
            foreach ($provider->getUrls() as $url) {
                $location = $this->location($url);
                if (null === $location) {
                    continue;
                }

                if (strtolower((string) parse_url($location, \PHP_URL_HOST)) === strtolower($siteHost)) {
                    $urls[] = $location;
                }
            }
        }

        return $urls;
    }

    // Taken as mixed since other bundles implement the provider, incomplete rows skipped
    private function location(mixed $url): ?string
    {
        $location = \is_array($url) ? ($url['loc'] ?? null) : null;

        return \is_string($location) && '' !== $location ? $location : null;
    }

    private function summaryRow(string $robotsUrl, int $checked, int $blocked): array
    {
        return [
            'url' => $robotsUrl,
            'label' => 'robots.txt',
            'status' => $blocked > 0 ? HealthCheckResult::STATUS_ERROR : HealthCheckResult::STATUS_OK,
            'summary' => $blocked > 0
                ? $this->translator->trans('label.health_check_sitemap_robots_summary_blocked', ['%blocked%' => $blocked, '%count%' => $checked], 'config')
                : $this->translator->trans('label.health_check_sitemap_robots_summary_ok', ['%count%' => $checked], 'config'),
            'details' => ['checked' => $checked, 'blocked' => $blocked],
            'editUrl' => null,
        ];
    }

    // What robots.txt matches its rules against: the path and, when there is one, the query string - not the host, which the file never names
    private function pathOf(string $url): string
    {
        $path = (string) parse_url($url, \PHP_URL_PATH);
        $query = parse_url($url, \PHP_URL_QUERY);

        return ('' === $path ? '/' : $path) . (\is_string($query) && '' !== $query ? '?' . $query : '');
    }

    private function labelFromUrl(string $url): string
    {
        $path = trim((string) parse_url($url, \PHP_URL_PATH), '/');

        return '' === $path ? $url : $path;
    }

    private function errorRow(string $url, string $translationId, array $parameters): array
    {
        return [
            'url' => $url,
            'label' => 'robots.txt',
            'status' => HealthCheckResult::STATUS_ERROR,
            'summary' => $this->translator->trans($translationId, $parameters, 'config'),
            'details' => ['error' => $parameters['%message%'] ?? null],
            'editUrl' => null,
        ];
    }
}
