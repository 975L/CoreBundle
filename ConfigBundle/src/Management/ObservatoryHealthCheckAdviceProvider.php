<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use c975L\ConfigBundle\Service\ObservatoryClient;
use Symfony\Contracts\Translation\TranslatorInterface;

// Advice for the "observatory" rows: the public report, which names each failed test and how to pass it
class ObservatoryHealthCheckAdviceProvider implements HealthCheckAdviceProviderInterface
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function buildAdvice(array $results): array
    {
        $advice = [];
        foreach ($results as $result) {
            $failed = ($result->getDetails() ?? [])['testsFailed'] ?? 0;
            if (ObservatoryHealthCheckProvider::KIND !== $result->getKind() || 0 === $failed) {
                continue;
            }

            $advice[HealthCheckAdviceBuilder::key($result)] = [[
                'text' => $this->translator->trans('label.health_check_advice_observatory', ['%failed%' => $failed], 'config'),
                'url' => ObservatoryClient::reportUrl((string) parse_url($result->getUrl(), \PHP_URL_HOST)),
            ]];
        }

        return $advice;
    }
}
