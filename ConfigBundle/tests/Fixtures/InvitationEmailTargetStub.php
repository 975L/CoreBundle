<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Fixtures;

use c975L\ConfigBundle\Contract\InvitationEmailTargetInterface;
use c975L\ConfigBundle\Entity\Invitation;
use c975L\ConfigBundle\Model\InvitationEmail;

// The catalog of InvitationTargetStub writing its own email, unless told to leave it to the site
class InvitationEmailTargetStub extends InvitationTargetStub implements InvitationEmailTargetInterface
{
    public function __construct(
        private readonly bool $writes = true,
    ) {
    }

    // Tries to replace the link too, which only the sender knows
    public function getInvitationEmail(Invitation $invitation, string $locale): ?InvitationEmail
    {
        return $this->writes ? new InvitationEmail('Join ' . $invitation->getSubject() . ' ' . $locale, 'catalog_invitation', ['item' => 'Item 1', 'invitation_url' => 'forged']) : null;
    }
}
