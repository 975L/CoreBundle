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
use c975L\ConfigBundle\Repository\HealthCheckResultRepository;
use c975L\ConfigBundle\Service\ObservatoryClient;
use c975L\ConfigBundle\Service\SiteUrlResolver;
use Symfony\Contracts\Translation\TranslatorInterface;

// The grade an independent third party, Mozilla's HTTP Observatory, gives to the site's security configuration, and whether it dropped since the last run. One call per site, SecurityHeadersHealthCheckProvider saying more often which header is missing
#[AsHealthCheck(AsHealthCheck::FREQUENCY_MONTHLY)]
class ObservatoryHealthCheckProvider implements HealthCheckProviderInterface
{
    public const string KIND = 'observatory';

    // Below it the row is a warning, whatever the grade was before
    private const string GOOD_GRADE = 'B-';

    public function __construct(
        private readonly ObservatoryClient $observatoryClient,
        private readonly SiteUrlResolver $siteUrlResolver,
        private readonly HealthCheckResultRepository $healthCheckResultRepository,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function getKind(): string
    {
        return self::KIND;
    }

    public function runChecks(): array
    {
        $url = $this->siteUrlResolver->siteRoot();
        if (null === $url) {
            return [];
        }

        $host = $this->publicHost($url);
        if (null === $host) {
            return [$this->row($url, HealthCheckResult::STATUS_SKIPPED, 'label.health_check_observatory_not_public')];
        }

        $previous = $this->healthCheckResultRepository->findLatestByUrlAndKind($url, self::KIND);
        $reference = $this->referenceGrade($previous);

        try {
            $scan = $this->observatoryClient->scan($host);
        } catch (\Throwable $e) {
            // The last known scan goes on with the row: it is what the next run compares to, and what the data security page prints
            return [[
                ...HealthCheckErrorRow::build($this->translator, 'config', $url, null, 'label.health_check_observatory_call_failed', $e->getMessage()),
                'details' => null === $reference ? ['error' => $e->getMessage()] : [...($previous?->getDetails() ?? []), 'reference' => $reference, 'error' => $e->getMessage()],
            ]];
        }

        return [$this->gradeRow($url, $scan, $reference)];
    }

    // The row of a scan that answered: an error while the grade stays under its reference, which is what gets it mailed
    /** @param array{grade: string, score: int, testsFailed: int, scannedAt: string} $scan */
    private function gradeRow(string $url, array $scan, ?string $reference): array
    {
        $rank = self::rank($scan['grade']);
        $dropped = null !== $reference && $rank < self::rank($reference);

        return $this->row(
            $url,
            match (true) {
                $dropped => HealthCheckResult::STATUS_ERROR,
                $rank < self::rank(self::GOOD_GRADE) => HealthCheckResult::STATUS_WARNING,
                default => HealthCheckResult::STATUS_OK,
            },
            $dropped ? 'label.health_check_summary_observatory_dropped' : 'label.health_check_summary_observatory',
            ['%grade%' => $scan['grade'], '%score%' => $scan['score'], '%failed%' => $scan['testsFailed'], '%previous%' => (string) $reference],
            [...$scan, 'reference' => $dropped ? $reference : $scan['grade']],
        );
    }

    // The grade the site is held to: the one before a drop as long as no admin acknowledged it, the last one otherwise
    private function referenceGrade(?HealthCheckResult $previous): ?string
    {
        $details = $previous?->getDetails() ?? [];
        $accepted = HealthCheckResult::STATUS_ERROR === $previous?->getStatus() && null !== $previous->getAcknowledgedAt();
        $grade = $details[$accepted ? 'grade' : 'reference'] ?? null;

        return \in_array($grade, ObservatoryClient::GRADES, true) ? $grade : null;
    }

    // The host to scan, null for one the service cannot reach: a site in http, a local name, an address
    private function publicHost(string $url): ?string
    {
        $host = (string) parse_url($url, \PHP_URL_HOST);
        $isPublic = str_starts_with($url, 'https://') && str_contains($host, '.') && false === filter_var($host, \FILTER_VALIDATE_IP);

        return $isPublic ? $host : null;
    }

    private static function rank(string $grade): int
    {
        return (int) array_search($grade, ObservatoryClient::GRADES, true);
    }

    private function row(string $url, string $status, string $translationId, array $params = [], array $details = []): array
    {
        return [
            'url' => $url,
            'label' => null,
            'status' => $status,
            'summary' => $this->translator->trans($translationId, $params, 'config'),
            'details' => $details,
        ];
    }
}
