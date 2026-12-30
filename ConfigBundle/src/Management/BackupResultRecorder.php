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
use c975L\ConfigBundle\Repository\HealthCheckResultRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// Records each backup as a HealthCheckResult, not a provider since re-running a backup is no check
class BackupResultRecorder
{
    // Reported as its own kind rather than folded into an existing one, so it gets its own row in the Health check page's site-wide section (see HealthCheckController::SITE_WIDE_KINDS)
    public const KIND = 'backup';

    // Warns when the SQL archive shrinks below this share of the previous run, the sign of a truncated dump
    private const float SHRINK_RATIO = 0.5;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly HealthCheckResultRepository $healthCheckResultRepository,
        private readonly TranslatorInterface $translator,
    ) {
    }

    // @param array $outcome see BackupCommand::outcome() for its shape
    public function record(array $outcome): void
    {
        $warnings = array_merge($outcome['warnings'], $this->shrinkWarnings($outcome));

        $result = new HealthCheckResult()
            ->setKind(self::KIND)
            ->setUrl($outcome['url'])
            ->setLabel(null)
            ->setStatus($this->status($outcome['errors'], $warnings))
            ->setSummary($this->summary($outcome, $warnings))
            ->setDetails(array_merge($outcome, ['warnings' => $warnings]))
            ->setCheckedAt(new \DateTime());

        $this->entityManager->persist($result);
        $this->entityManager->flush();
    }

    private function status(array $errors, array $warnings): string
    {
        return match (true) {
            [] !== $errors => HealthCheckResult::STATUS_ERROR,
            [] !== $warnings => HealthCheckResult::STATUS_WARNING,
            default => HealthCheckResult::STATUS_OK,
        };
    }

    // Compared with the previous run, since healthy size is site-specific
    private function shrinkWarnings(array $outcome): array
    {
        $previous = $this->previousSqlBytes();
        if (null === $previous || $previous <= 0 || $outcome['sqlBytes'] <= 0) {
            return [];
        }

        $ratio = $outcome['sqlBytes'] / $previous;
        if ($ratio >= self::SHRINK_RATIO) {
            return [];
        }

        return [$this->translator->trans(
            'label.health_check_backup_sql_shrank',
            ['%percent%' => (int) round((1 - $ratio) * 100), '%previous%' => $this->formatBytes($previous)],
            'config',
        )];
    }

    // The run before this one - record() hasn't persisted the current row yet, so the newest row in database is still the previous run
    private function previousSqlBytes(): ?int
    {
        $rows = $this->healthCheckResultRepository->findLatestByKind(self::KIND, 1);

        return $rows ? ($rows[0]->getDetails()['sqlBytes'] ?? null) : null;
    }

    // The one line the dashboard table shows: what was dumped, what it weighs and how long it took - the numbers a "backup ok" message never gives, and the only ones that tell an empty dump from a real one
    private function summary(array $outcome, array $warnings): string
    {
        $summary = $this->translator->trans('label.health_check_summary_backup', [
            '%tables%' => $outcome['tables']['dumped'],
            '%sql%' => $this->formatBytes($outcome['sqlBytes']),
            '%files%' => $this->filesSummary($outcome),
            '%offsite%' => $this->offsiteSummary($outcome),
            '%duration%' => $this->formatDuration($outcome['durationSeconds']),
        ], 'config');

        $counts = [
            'label.health_check_backup_errors' => \count($outcome['errors']),
            'label.health_check_backup_warnings' => \count($warnings),
        ];
        foreach ($counts as $translationId => $count) {
            if ($count > 0) {
                $summary .= ' · ' . $this->translator->trans($translationId, ['%count%' => $count], 'config');
            }
        }

        return $summary;
    }

    private function filesSummary(array $outcome): string
    {
        return $outcome['filesCount'] > 0
            ? $this->translator->trans('label.health_check_backup_files', ['%count%' => $outcome['filesCount'], '%size%' => $this->formatBytes($outcome['filesBytes'])], 'config')
            : $this->translator->trans('label.health_check_backup_files_none', [], 'config');
    }

    // Records whether the backup left the server, since a fire takes a local-only dump with it
    private function offsiteSummary(array $outcome): string
    {
        $offsite = $outcome['offsite'];

        $summary = match ($offsite['status']) {
            'ok' => $this->translator->trans('label.health_check_backup_offsite_ok', ['%hours%' => (int) $offsite['hours']], 'config'),
            'stale' => $this->translator->trans('label.health_check_backup_offsite_stale', ['%hours%' => (int) $offsite['hours']], 'config'),
            default => $this->translator->trans('label.health_check_backup_offsite_never', [], 'config'),
        };

        // What the mirrored folders weigh at the destination, so the volume kept out of the archives is a number on the row rather than an omission nobody sees
        if (!empty($offsite['mirrorFiles'])) {
            $summary .= ', ' . $this->translator->trans('label.health_check_backup_offsite_mirror', [
                '%count%' => $offsite['mirrorFiles'],
                '%size%' => $this->formatBytes((int) $offsite['mirrorBytes']),
            ], 'config');
        }

        return $summary;
    }

    private function formatBytes(int $bytes): string
    {
        return ByteFormatter::format($bytes);
    }

    private function formatDuration(int $seconds): string
    {
        return $seconds < 60
            ? sprintf('%d s', $seconds)
            : sprintf('%d min %d s', intdiv($seconds, 60), $seconds % 60);
    }
}
