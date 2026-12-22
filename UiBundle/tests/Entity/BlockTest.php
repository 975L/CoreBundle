<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Entity;

use c975L\UiBundle\Entity\Block;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

class BlockTest extends TestCase
{
    public function testAddSlotSetsReciprocalParentBlock(): void
    {
        $container = new Block();
        $slot = new Block();

        $container->addSlot($slot);

        $this->assertTrue($container->getSlots()->contains($slot));
        $this->assertSame($container, $slot->getParentBlock());
    }

    public function testRemoveSlotClearsReciprocalParentBlock(): void
    {
        $container = new Block();
        $slot = new Block();
        $container->addSlot($slot);

        $container->removeSlot($slot);

        $this->assertFalse($container->getSlots()->contains($slot));
        $this->assertNull($slot->getParentBlock());
    }

    public function testReorderSlotsAssignsSequentialZeroBasedPositions(): void
    {
        $container = new Block();
        $first = new Block();
        $second = new Block();
        $container->addSlot($first);
        $container->addSlot($second);

        $container->reorderSlots();

        $this->assertSame(0, $first->getPosition());
        $this->assertSame(1, $second->getPosition());
    }

    // Both dates are optional: the window opens at showFrom and closes at showUntil, excluded, and a hidden block stays hidden whatever its dates
    public function testIsShownAtFollowsTheDatesAndTheHiddenFlag(): void
    {
        $block = new Block()->setShowFrom(new \DateTimeImmutable('2026-12-25 08:00'))->setShowUntil(new \DateTimeImmutable('2027-01-06 00:00'));

        $this->assertTrue(new Block()->isShownAt(new \DateTimeImmutable('2026-12-24 23:59')));
        $this->assertFalse($block->isShownAt(new \DateTimeImmutable('2026-12-25 07:59')));
        $this->assertTrue($block->isShownAt(new \DateTimeImmutable('2026-12-25 08:00')));
        $this->assertFalse($block->isShownAt(new \DateTimeImmutable('2027-01-06 00:00')));
        $this->assertFalse($block->setHidden(true)->isShownAt(new \DateTimeImmutable('2026-12-30 12:00')));
    }

    // The next switch is the closest date still to come, the one a cache entry holding the block has to expire at
    public function testNextSwitchAfterGivesTheClosestDateToCome(): void
    {
        $from = new \DateTimeImmutable('2026-12-25 08:00');
        $until = new \DateTimeImmutable('2027-01-06 00:00');
        $block = new Block()->setShowFrom($from)->setShowUntil($until);

        $this->assertSame($from, $block->nextSwitchAfter(new \DateTimeImmutable('2026-12-22 10:00')));
        $this->assertSame($until, $block->nextSwitchAfter($from));
        $this->assertNull($block->nextSwitchAfter($until));
        $this->assertNull(new Block()->nextSwitchAfter($from));
    }

    // An end alone is fine, an end not after the start is refused, the back office submitting without the browser's own check
    public function testShowUntilHasToFollowShowFrom(): void
    {
        $validator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
        $block = new Block()->setShowUntil(new \DateTimeImmutable('2026-12-25 08:00'));

        $this->assertCount(0, $validator->validateProperty($block, 'showUntil'));
        $this->assertCount(0, $validator->validateProperty($block->setShowFrom(new \DateTimeImmutable('2026-12-24 08:00')), 'showUntil'));
        $this->assertCount(1, $validator->validateProperty($block->setShowFrom(new \DateTimeImmutable('2026-12-25 08:00')), 'showUntil'));
    }
}
