<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

interface ProcedureProviderInterface
{
    // Documents an admin workflow for the dashboard AI assistant, 'slug' unique across bundles
    /** @return list<array{slug: string, title: string, body: string}> */
    public function getProcedures(): array;
}
