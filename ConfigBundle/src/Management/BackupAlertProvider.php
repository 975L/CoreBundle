<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use c975L\ConfigBundle\Entity\Config;
use c975L\ConfigBundle\Entity\HealthCheckResult;
use c975L\ConfigBundle\Repository\HealthCheckResultRepository;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// Live backup alert, since a run that never happened sends no email and must raise the loudest alert
class BackupAlertProvider implements AlertProviderInterface
{
    public function __construct(
        private readonly HealthCheckResultRepository $healthCheckResultRepository,
        private readonly ConfigServiceInterface $configService,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function getAlerts(): array
    {
        // No alert while unconfigured, ConfigAlertProvider already flagging the empty entry
        if ('' === (string) $this->configService->get('site-backup-database')) {
            return [];
        }

        $latest = $this->healthCheckResultRepository->findLatestByKind(BackupResultRecorder::KIND, 1)[0] ?? null;

        $alert = null === $latest ? $this->neverRanAlert() : $this->latestRunAlert($latest);

        return null === $alert ? [] : [$alert];
    }

    // A configured backup that has never recorded a run: either it has genuinely never run, or every run so far predates this bundle version - both are worth one look, neither is worth a danger
    private function neverRanAlert(): array
    {
        return $this->alert('label.backup_alert_never_ran', [], Config::SEVERITY_WARNING);
    }

    private function latestRunAlert(HealthCheckResult $latest): ?array
    {
        $hours = $this->hoursSince($latest->getCheckedAt());

        $maxAgeHours = $this->maxAgeHours();

        // Staleness checked first, so an old success does not keep the dashboard quiet
        if (null !== $maxAgeHours && $hours > $maxAgeHours) {
            return $this->alert('label.backup_alert_stale', ['%hours%' => $hours], Config::SEVERITY_DANGER, $latest);
        }

        return match ($latest->getStatus()) {
            HealthCheckResult::STATUS_ERROR => $this->alert('label.backup_alert_error', [], Config::SEVERITY_DANGER, $latest),
            HealthCheckResult::STATUS_WARNING => $this->alert('label.backup_alert_warning', [], Config::SEVERITY_WARNING, $latest),
            default => null,
        };
    }

    private function alert(string $labelId, array $parameters, string $severity, ?HealthCheckResult $latest = null): array
    {
        return [
            'label' => $this->translator->trans($labelId, $parameters, 'config'),
            'description' => null === $latest
                ? $this->translator->trans('description.backup_alert_never_ran', [], 'config')
                : $this->translator->trans('description.backup_alert', ['%date%' => $latest->getCheckedAt()->format('d/m/Y H:i'), '%summary%' => $latest->getSummary()], 'config'),
            'severity' => $severity,
            'url' => $this->urlGenerator->generate('management_health_check_index'),
            // Hidden below ROLE_SUPER_ADMIN since all its configs are restricted
            'role' => 'ROLE_SUPER_ADMIN',
        ];
    }

    // What "late" means is the entry's to say - null when it holds nothing, which drops the staleness check rather than turning a threshold of zero into a danger alert
    private function maxAgeHours(): ?int
    {
        $configured = (int) $this->configService->get('site-backup-max-age-hours');

        return $configured > 0 ? $configured : null;
    }

    private function hoursSince(\DateTimeInterface $checkedAt): int
    {
        return intdiv(max(0, time() - $checkedAt->getTimestamp()), 3600);
    }
}
