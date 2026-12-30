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
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Contracts\Translation\TranslatorInterface;

// Advice for "backup" rows, what failed and how far back the server can restore
class BackupHealthCheckAdviceProvider implements HealthCheckAdviceProviderInterface
{
    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly Security $security,
    ) {
    }

    public function buildAdvice(array $results): array
    {
        $advice = [];

        foreach ($results as $result) {
            if (BackupResultRecorder::KIND !== $result->getKind()) {
                continue;
            }

            $lines = array_merge($this->problemLines($result), $this->retentionLines($result));
            if ($lines) {
                $advice[HealthCheckAdviceBuilder::key($result)] = $lines;
            }
        }

        return $advice;
    }

    // Errors and warnings collapsed under their own line so they do not push rows off screen
    private function problemLines(HealthCheckResult $result): array
    {
        $details = $result->getDetails() ?? [];

        $lines = [];
        foreach ([['errors', 'label.health_check_advice_backup_errors'], ['warnings', 'label.health_check_advice_backup_warnings']] as [$key, $translationId]) {
            $messages = $details[$key] ?? [];
            if ($messages) {
                // Count for all admins, details with backup user and host only for ROLE_SUPER_ADMIN
                $lines[] = $this->line(
                    $translationId,
                    ['%count%' => \count($messages)],
                    $this->security->isGranted('ROLE_SUPER_ADMIN') ? $messages : [],
                );
            }
        }

        return $lines;
    }

    // What is still on the server right now, so the offsite copy isn't the only answer to "how far back can I go?"
    private function retentionLines(HealthCheckResult $result): array
    {
        $retention = ($result->getDetails() ?? [])['retention'] ?? null;
        if (null === $retention || null === ($retention['oldest'] ?? null)) {
            return [];
        }

        return [$this->line('label.health_check_advice_backup_retention', [
            '%count%' => $retention['runs'],
            '%oldest%' => $retention['oldest'],
            '%days%' => $retention['days'],
        ])];
    }

    private function line(string $translationId, array $parameters, array $messages = []): array
    {
        return [
            'text' => $this->translator->trans($translationId, $parameters, 'config'),
            'url' => null,
            'items' => array_map(
                static fn (string $message): array => ['text' => $message, 'url' => null, 'label' => null],
                $messages,
            ),
        ];
    }
}
