<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Contract;

use c975L\ConfigBundle\Entity\Invitation;
use c975L\ConfigBundle\Model\InvitationEmail;

// Implement in place of InvitationTargetInterface for a target whose invitations say in their own words who invites and into what
interface InvitationEmailTargetInterface extends InvitationTargetInterface
{
    // The email of this invitation in that language, null for the site's own
    public function getInvitationEmail(Invitation $invitation, string $locale): ?InvitationEmail;
}
