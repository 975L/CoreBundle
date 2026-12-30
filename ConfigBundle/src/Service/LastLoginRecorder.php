<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use c975L\ConfigBundle\Contract\InactivityAwareInterface;
use c975L\ConfigBundle\Entity\Child;
use Doctrine\ORM\EntityManagerInterface;

// Records a successful login, on the site or from its app, which restarts the inactivity clock of c975l:config:users-cleanup and withdraws a notice already sent
class LastLoginRecorder
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    // A child's login counts for the account holding the profile, nothing for a site whose User doesn't track its inactivity yet, or a user coming from another provider (in-memory admin...)
    public function record(object $user): void
    {
        if ($user instanceof Child) {
            $user = $user->getParent();
        }

        if (!$user instanceof InactivityAwareInterface) {
            return;
        }

        $user
            ->setLastLogin(new \DateTime())
            ->setInactivityNoticeSentAt(null);
        $this->entityManager->flush();
    }
}
