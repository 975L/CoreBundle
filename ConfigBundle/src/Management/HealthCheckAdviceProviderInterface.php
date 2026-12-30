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

// Implement to add advice for check kinds, merged by HealthCheckAdviceBuilder into the shared table
interface HealthCheckAdviceProviderInterface
{
    // Keyed by key(), "items" listing offenders, absolute urls opening external reports and relative ones the back office
    /**
     * @param HealthCheckResult[] $results
     *
     * @return array<string, list<array{text: string, url: ?string, items?: list<array{text: string, url: ?string, label: ?string}>}>>
     */
    public function buildAdvice(array $results): array;
}
