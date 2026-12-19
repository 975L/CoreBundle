<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use c975L\ConfigBundle\Contract\InvitationTargetInterface;

// What the installed bundles offer to tie an invited account to
class InvitationTargetRegistry
{
    /** @param iterable<InvitationTargetInterface> $targets */
    public function __construct(
        private readonly iterable $targets,
    ) {
    }

    // The target of that key, null for none or for one whose bundle left the site
    public function get(?string $key): ?InvitationTargetInterface
    {
        foreach ($this->targets as $target) {
            if ($target->getInvitationTargetKey() === $key) {
                return $target;
            }
        }

        return null;
    }
}
