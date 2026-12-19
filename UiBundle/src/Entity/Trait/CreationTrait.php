<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Entity\Trait;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

// When a row was created, mapping included since it is the same at every use - null on an object not saved yet alone, the column refusing it
trait CreationTrait
{
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $creation = null;

    // Gets the creation date
    public function getCreation(): ?\DateTimeImmutable
    {
        return $this->creation;
    }

    // Sets the creation date
    public function setCreation(\DateTimeInterface $creation): static
    {
        $this->creation = \DateTimeImmutable::createFromInterface($creation);

        return $this;
    }
}
