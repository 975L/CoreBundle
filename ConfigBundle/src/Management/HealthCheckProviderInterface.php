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

// Implement in Management/ to run from the command, never call remote APIs from a controller
interface HealthCheckProviderInterface
{
    // Stable identifier for this provider's rows (eg. "pagespeed", "security-headers", "w3c-html"), stored as HealthCheckResult::kind.
    public function getKind(): string;

    // One entry per url, optional "editUrl", "details" stored as an array in a json column
    /** @return list<array{url: string, label?: ?string, status: HealthCheckResult::STATUS_*, summary: string, details?: ?array<string, mixed>, editUrl?: ?string}> */
    public function runChecks(): array;
}
