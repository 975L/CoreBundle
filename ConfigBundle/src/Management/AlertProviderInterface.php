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

interface AlertProviderInterface
{
    // Optional 'role' hides alerts from users below it, who could do nothing about restricted settings
    /** @return list<array{label: string, description: ?string, severity: Config::SEVERITY_*, url: string, role?: string}> */
    public function getAlerts(): array;
}
