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

// When a row was last changed, mapping included since it is the same at every use - null on an object not saved yet alone, the column refusing it
trait ModificationTrait
{
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $modification = null;

    // Gets the modification date
    public function getModification(): ?\DateTimeImmutable
    {
        return $this->modification;
    }

    // Sets the modification date
    public function setModification(\DateTimeInterface $modification): static
    {
        $this->modification = \DateTimeImmutable::createFromInterface($modification);

        return $this;
    }
}
