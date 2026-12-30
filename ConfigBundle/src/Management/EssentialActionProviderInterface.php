<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

interface EssentialActionProviderInterface
{
    // Permanent quick access to essential settings, "isDone" driving only the icon, "order" the sequence, optional "role"
    /** @return list<array{slug: string, label: string, description: ?string, translation_domain: string, url: string, isDone: bool, order: int, role?: string}> */
    public function getEssentialActions(): array;
}
