<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

// To add a StatusProvider, implement StatusProviderInterface in your bundle's Management folder; its few non-sensitive numbers leave the site via /status/report
interface StatusProviderInterface
{
    // Stable identifier for this provider's data (eg. "shop", "book"), used as the key it occupies in the report's "extra" section.
    public function getStatusKey(): string;

    // Whatever the provider wants to report, as a json-serializable array. Keep it to counts and dates: it travels over the network, and a receiver has no way to know a key is confidential.
    /** @return array<string, mixed> */
    public function getStatusData(): array;
}
