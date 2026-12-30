<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Contract;

// Implement to tie an invited account to a bundle's own record, linking with "target" and "reference" in the query
interface InvitationTargetInterface
{
    // The key an invitation names this target by, 50 characters at most
    public function getInvitationTargetKey(): string;

    // What the reference is, in the words the administrator reads in the list, null when it leads to nothing: no invitation is made for it then
    public function getInvitationSubject(string $reference): ?string;

    // Ties the account to the reference and returns the landing page, ignoring a gone reference rather than throwing
    public function acceptInvitation(string $reference, UserInterface $user): ?string;
}
