<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Event\ChildHandedOverEvent;
use c975L\ConfigBundle\Repository\ChildRepository;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

// The children's profiles of an account leaving the site: those another parent follows handed over to that parent, the site told of each (ChildHandedOverEvent), the others deleted with the account
class ChildHandOver
{
    public function __construct(
        private readonly ChildRepository $childRepository,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {
    }

    // The profiles another parent follows handed over, before the account's row goes and its "CASCADE" takes the others
    public function handOver(UserInterface $leaving): void
    {
        foreach ($this->childRepository->handOver($leaving) as $childId => $heirId) {
            $this->eventDispatcher->dispatch(new ChildHandedOverEvent($childId, $heirId));
        }
    }

    // An account anonymized keeps its row, so its profiles are handed over then deleted here rather than by the "CASCADE"
    public function removeForParent(UserInterface $parent): void
    {
        $this->handOver($parent);
        $this->childRepository->removeForParent($parent);
    }
}
