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
use c975L\ConfigBundle\Entity\HealthCheckResult;
use c975L\ConfigBundle\Service\AccessibilityClient;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// Checks eight RGAA 4.1 criteria per sitemap url from markup, dropping rows of urls no longer checked
#[AsHealthCheck(AsHealthCheck::FREQUENCY_MONTHLY)]
class AccessibilityHealthCheckProvider implements HealthCheckExhaustiveInterface
{
    // The version of the reference these criterion numbers belong to - carried in every row's details, since a report read a year later has to say which edition it was judged against
    public const string RGAA_VERSION = '4.1';

    // Caps urls per sitemap, as pages from one template fail alike
    public const int MAX_URLS_PER_SOURCE = 50;

    public function __construct(
        private readonly iterable $sitemapProviders,
        private readonly AccessibilityClient $accessibilityClient,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function getKind(): string
    {
        return 'accessibility';
    }

    public function runChecks(): array
    {
        // Fires one batch at a time, since flooding our own php-fpm pool would cause 503, unlike the w3c validator
        $results = [];
        foreach (array_chunk($this->collectUrls(), ContentQualityAnalyzer::BATCH_SIZE) as $batch) {
            $pending = [];
            foreach ($batch as $url) {
                $pending[$url] = $this->accessibilityClient->request($url);
            }

            foreach ($pending as $url => $response) {
                $results[] = $this->checkUrl($url, $response);
            }
        }

        return $results;
    }

    // Every url the site declares, deduped: two bundles can legitimately declare the same url, and checking it twice would put two rows carrying the same verdict on the dashboard
    private function collectUrls(): array
    {
        $urls = [];

        foreach ($this->sitemapProviders as $sitemapProvider) {
            $collected = 0;

            foreach ($sitemapProvider->getUrls() as $url) {
                $location = \is_array($url) ? ($url['loc'] ?? null) : null;
                // Taken as mixed on purpose: the implementations are other bundles' code, and one incomplete row has to be skipped rather than take the whole check down
                if (!\is_string($location) || '' === $location) {
                    continue;
                }

                $urls[$location] = true;

                if (++$collected >= self::MAX_URLS_PER_SOURCE) {
                    break;
                }
            }
        }

        return array_keys($urls);
    }

    private function checkUrl(string $url, ResponseInterface $response): array
    {
        try {
            $analysis = $this->accessibilityClient->read($response);
        } catch (\Throwable $e) {
            return HealthCheckErrorRow::build($this->translator, 'config', $url, $this->labelFromUrl($url), 'label.health_check_accessibility_call_failed', $e->getMessage());
        }

        $criteria = $this->evaluate($analysis);
        $failed = array_keys(array_filter($criteria, static fn (array $verdict): bool => HealthCheckResult::STATUS_OK !== $verdict['status']));

        return [
            'url' => $url,
            'label' => $this->labelFromUrl($url),
            'status' => $this->resolveStatus($criteria),
            'summary' => $this->summary($criteria, $failed),
            // The whole verdict table, conforming criteria included: this is what a conformity statement is written from, and "checked and found conforming" is exactly the half a list of offences cannot prove
            'details' => ['rgaa' => self::RGAA_VERSION, 'criteria' => $criteria],
            'editUrl' => null,
        ];
    }

    // Findings per criterion, nothing to report counting as conforming since only a human can tell not applicable
    private function evaluate(array $analysis): array
    {
        return [
            '2.1' => $this->verdict(HealthCheckResult::STATUS_ERROR, $analysis['framesWithoutTitle']),
            '5.6' => $this->verdict(HealthCheckResult::STATUS_WARNING, [], $analysis['tablesWithoutHeaders']),
            '6.2' => $this->verdict(HealthCheckResult::STATUS_ERROR, $analysis['linksWithoutName']),
            '8.3' => $this->verdict(HealthCheckResult::STATUS_ERROR, [], '' === $analysis['language'] ? 1 : 0),
            // Only asked of a page that declares a language at all - one that declares none already fails 8.3, and reporting both would state one fix twice
            '8.4' => $this->verdict(HealthCheckResult::STATUS_ERROR, '' === $analysis['language'] || $analysis['languageIsWellFormed'] ? [] : [$analysis['language']]),
            '9.1' => $this->verdict(HealthCheckResult::STATUS_ERROR, $analysis['headingJumps']),
            '11.1' => $this->verdict(HealthCheckResult::STATUS_ERROR, $analysis['fieldsWithoutLabel']),
            // A doubt rather than a failure: a landmark is one of the five ways criterion 12.6 accepts, and a page reaching its zones by a skip link instead is just as conforming - which no parser can confirm
            '12.6' => $this->verdict(HealthCheckResult::STATUS_WARNING, [], $analysis['hasMainLandmark'] ? 0 : 1),
        ];
    }

    // One criterion's verdict. $count is passed on its own where there is nothing to name - a missing language attribute, an absent landmark - and derived from the offences otherwise
    private function verdict(string $failedStatus, array $offences, ?int $count = null): array
    {
        $count ??= \count($offences);

        return [
            'status' => 0 === $count ? HealthCheckResult::STATUS_OK : $failedStatus,
            'count' => $count,
            'offences' => $offences,
        ];
    }

    // The row's own status is its worst criterion's: one non-conformity makes the page non-conforming, which is what a conformity rate is counted from
    private function resolveStatus(array $criteria): string
    {
        foreach ([HealthCheckResult::STATUS_ERROR, HealthCheckResult::STATUS_WARNING] as $status) {
            foreach ($criteria as $verdict) {
                if ($status === $verdict['status']) {
                    return $status;
                }
            }
        }

        return HealthCheckResult::STATUS_OK;
    }

    // Criteria named by number, as auditors and accessibility statements do
    private function summary(array $criteria, array $failed): string
    {
        if ([] === $failed) {
            return $this->translator->trans('label.health_check_accessibility_conform', ['%count%' => \count($criteria), '%version%' => self::RGAA_VERSION], 'config');
        }

        return $this->translator->trans('label.health_check_accessibility_offences', [
            '%count%' => \count($failed),
            '%criteria%' => implode(', ', $failed),
            '%version%' => self::RGAA_VERSION,
        ], 'config');
    }

    // The url's own path, which is what tells two rows apart on the dashboard - the host is the same for all of them
    private function labelFromUrl(string $url): string
    {
        $path = parse_url($url, \PHP_URL_PATH);

        return \is_string($path) && '' !== $path ? $path : $url;
    }
}
