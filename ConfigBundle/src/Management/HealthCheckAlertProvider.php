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

// Alerts on the last health check, also the lasting "done" signal for queued dashboard runs
class HealthCheckAlertProvider implements AlertProviderInterface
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
        // Counts unacknowledged rows in SQL, since the next run re-records unfixed problems
        $counts = $this->healthCheckResultRepository->countLatestUnacknowledgedPerStatus();

        $errors = $counts[HealthCheckResult::STATUS_ERROR]['count'] ?? 0;
        $warnings = $counts[HealthCheckResult::STATUS_WARNING]['count'] ?? 0;

        // Nothing checked yet, or nothing left to fix: an alert saying "all good" would be permanent noise on a dashboard whose alerts are meant to be acted upon
        if (0 === $errors && 0 === $warnings) {
            return [];
        }

        // The latest run among the rows counted, which is what makes the alert double as the "your queued run is done" signal
        $lastCheckedAt = max(array_column($counts, 'lastCheckedAt'));

        // A single alert rather than one per severity: they lead to the same page, where the table already tells the rows apart. Errors decide the severity when there are any, warnings only being worth a look
        return [[
            'label' => $errors > 0
                ? $this->translator->trans('label.health_check_alert_errors', ['%count%' => $errors], 'config')
                : $this->translator->trans('label.health_check_alert_warnings', ['%count%' => $warnings], 'config'),
            'description' => $this->translator->trans(
                'description.health_check_alert',
                ['%date%' => $lastCheckedAt->format('d/m/Y H:i')],
                'config',
            ),
            'severity' => $errors > 0 ? Config::SEVERITY_DANGER : Config::SEVERITY_WARNING,
            // Its screen is the admin's own (see HealthCheckController) - the dashboard now renders for an editor, who would read an alert about something they cannot open
            'role' => $this->configService->get('site-role-admin'),
            'url' => $this->urlGenerator->generate('management_health_check_index'),
        ]];
    }
}
