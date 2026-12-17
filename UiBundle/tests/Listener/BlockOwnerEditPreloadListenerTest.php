<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Listener;

use c975L\UiBundle\Entity\SharedBlock;
use c975L\UiBundle\Listener\BlockOwnerEditPreloadListener;
use c975L\UiBundle\Repository\BlockRepository;
use Doctrine\ORM\Mapping\ClassMetadata;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Context\CrudContext;
use EasyCorp\Bundle\EasyAdminBundle\Dto\CrudDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Event\BeforeCrudActionEvent;
use PHPUnit\Framework\TestCase;

// A block owner's edit screen reads its tree up front, every other screen and entity left as they are
class BlockOwnerEditPreloadListenerTest extends TestCase
{
    public function testTheEditScreenOfABlockOwnerPreloadsItsTree(): void
    {
        $owner = new SharedBlock();
        $repository = $this->createMock(BlockRepository::class);
        $repository->expects($this->once())->method('preloadTree')->with($owner->getBlocks());

        new BlockOwnerEditPreloadListener($repository)(new BeforeCrudActionEvent($this->context(Action::EDIT, $owner)));
    }

    public function testAnotherScreenOrEntityIsLeftAlone(): void
    {
        $repository = $this->createMock(BlockRepository::class);
        $repository->expects($this->never())->method('preloadTree');
        $listener = new BlockOwnerEditPreloadListener($repository);

        $listener(new BeforeCrudActionEvent($this->context(Action::INDEX, new SharedBlock())));
        $listener(new BeforeCrudActionEvent($this->context(Action::EDIT, new \stdClass())));
        $listener(new BeforeCrudActionEvent(null));
    }

    // An admin context on the given action, holding the given entity
    private function context(string $action, object $instance): AdminContext
    {
        $crud = new CrudDto();
        $crud->setCurrentAction($action);

        return AdminContext::forTesting(crudContext: CrudContext::forTesting($crud, new EntityDto($instance::class, new ClassMetadata($instance::class), null, $instance)));
    }
}
