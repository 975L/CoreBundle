<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Controller;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Security\ChildProfileLoader;

// What the children's screens share: a 404 while "child-profiles" is off, and the member signed in as the parent of the profiles
trait ChildProfilesTrait
{
    // Every screen answers 404 while the site does not offer children's profiles, as if it did not exist
    private function ensureChildProfiles(ChildProfileLoader $childProfileLoader): void
    {
        if (!$childProfileLoader->isEnabled()) {
            throw $this->createNotFoundException();
        }
    }

    // The member signed in, the parent of the profiles, a child holding no such right
    private function parentAccount(): UserInterface
    {
        $user = $this->getUser();

        return $user instanceof UserInterface ? $user : throw $this->createAccessDeniedException();
    }
}
