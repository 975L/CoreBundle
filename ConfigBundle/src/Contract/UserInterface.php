<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Contract;

use Symfony\Component\Security\Core\User\UserInterface as SecurityUserInterface;

// App user entity as bundles see it, mapped by Doctrine's resolve_target_entities with nothing to declare
interface UserInterface extends SecurityUserInterface
{
    // Nullable since Doctrine assigns it by reflection, int or uuid string, needed by bundles relating to users
    public function getId(): int | string | null;
}
