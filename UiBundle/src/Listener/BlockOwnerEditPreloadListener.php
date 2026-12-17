<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Listener;

use c975L\UiBundle\Contract\HasBlocksInterface;
use c975L\UiBundle\Repository\BlockRepository;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Event\BeforeCrudActionEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

// The edit screen of a block owner (a page, a menu, a book...) reads its whole tree of blocks, slots and medias up front, in one query per level, rather than one per container and per slot as BlockType walks it
#[AsEventListener(event: BeforeCrudActionEvent::class)]
class BlockOwnerEditPreloadListener
{
    public function __construct(private readonly BlockRepository $blockRepository)
    {
    }

    public function __invoke(BeforeCrudActionEvent $event): void
    {
        $context = $event->getAdminContext();
        if (Action::EDIT !== $context?->getCrud()?->getCurrentAction()) {
            return;
        }

        $owner = $context->getEntity()->getInstance();
        if ($owner instanceof HasBlocksInterface) {
            $this->blockRepository->preloadTree($owner->getBlocks());
        }
    }
}
