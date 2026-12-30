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

// Merges health check advice of every provider, shared by the dashboard page and CRUD tabs
class HealthCheckAdviceBuilder
{
    public function __construct(
        private readonly iterable $healthCheckAdviceProviders,
    ) {
    }

    // Groups advice by url and kind, not id since unsaved results have none, format repeated in _table.html.twig
    public static function key(HealthCheckResult $result): string
    {
        return $result->getKind() . '|' . $result->getUrl();
    }

    // Lines from two providers are appended, not overwritten as ProviderMerger::merge() would
    public function build(array $results): array
    {
        $advice = [];
        foreach ($this->healthCheckAdviceProviders as $provider) {
            foreach ($provider->buildAdvice($results) as $key => $lines) {
                $advice[$key] = array_merge($advice[$key] ?? [], $lines);
            }
        }

        return $advice;
    }
}
