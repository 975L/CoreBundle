<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Contract;

// Implement to give an invitation something of the bundle's own to tie the invited account to (a sheet of the tree, an event...): collected by InvitationTargetRegistry with nothing to declare. Its screen links to InvitationCrudController's "new" with "target" and "reference" in the query string, and the account is handed to acceptInvitation() once its holder entered
interface InvitationTargetInterface
{
    // The key an invitation names this target by, 50 characters at most
    public function getInvitationTargetKey(): string;

    // What the reference is, in the words the administrator reads in the list, null when it leads to nothing: no invitation is made for it then
    public function getInvitationSubject(string $reference): ?string;

    // Ties the account, which has its id, to the reference and answers where its holder arrives, null for the home page. Runs within the transaction that opens the account, whose end flushes: a reference gone since is ignored, never an exception, which would keep the holder out
    public function acceptInvitation(string $reference, UserInterface $user): ?string;
}
