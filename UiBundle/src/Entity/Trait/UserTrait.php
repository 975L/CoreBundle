<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Entity\Trait;

use c975L\ConfigBundle\Contract\UserInterface;
use Doctrine\ORM\Mapping as ORM;

// The account a row was created or last changed by, mapping included since it is the same at every use
trait UserTrait
{
    // "SET NULL" and not the default: this records no author, and a row outlives whoever edited it - left restricting, an account that ever touched one could never be deleted
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?UserInterface $user = null;

    // Gets the user
    public function getUser(): ?UserInterface
    {
        return $this->user;
    }

    // Sets the user
    public function setUser(?UserInterface $user): static
    {
        $this->user = $user;

        return $this;
    }
}
