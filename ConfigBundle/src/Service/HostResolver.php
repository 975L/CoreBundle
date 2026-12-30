<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

// Whether a hostname exists, apart for testing without dns, telling a failed http call's "nothing there" from "served badly"
class HostResolver
{
    // Asks both record types, since an IPv6-only host has no A record; errors silenced as an unresolvable name is the answer wanted
    public function resolves(string $host): bool
    {
        $records = @dns_get_record($host, \DNS_A | \DNS_AAAA);

        return \is_array($records) && [] !== $records;
    }
}
