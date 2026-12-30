<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use c975L\ConfigBundle\Service\EnvironmentProbe;

// Reports process "capabilities", not the host, so silently withdrawn functions show across sites
class CapabilitiesStatusProvider implements StatusProviderInterface
{
    public function __construct(
        private readonly EnvironmentProbe $environmentProbe,
    ) {
    }

    public function getStatusKey(): string
    {
        return 'capabilities';
    }

    // Generic limits only, bundles reporting their own needs, with "sapi" since web and cli settings differ
    /** @return array<string, mixed> */
    public function getStatusData(): array
    {
        return $this->environmentProbe->describe();
    }
}
