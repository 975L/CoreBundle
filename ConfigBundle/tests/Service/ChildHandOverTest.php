<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Service;

use c975L\ConfigBundle\Event\ChildHandedOverEvent;
use c975L\ConfigBundle\Repository\ChildRepository;
use c975L\ConfigBundle\Service\ChildHandOver;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

class ChildHandOverTest extends TestCase
{
    // The site told of each profile handed over, with its heir
    public function testEachProfileHandedOverIsDispatched(): void
    {
        $repository = $this->createStub(ChildRepository::class);
        $repository->method('handOver')->willReturn([3 => 7, 4 => 8]);
        $events = [];
        $dispatcher = $this->createStub(EventDispatcherInterface::class);
        $dispatcher->method('dispatch')->willReturnCallback(static function (object $event) use (&$events): object {
            $events[] = $event;

            return $event;
        });

        new ChildHandOver($repository, $dispatcher)->handOver(new UserStub());

        $this->assertSame([[3, 7], [4, 8]], array_map(static fn (ChildHandedOverEvent $event): array => [$event->childId, $event->heirUserId], $events));
    }

    // An account anonymized hands its profiles over before the others are deleted
    public function testRemoveForParentHandsOverFirst(): void
    {
        $calls = [];
        $repository = $this->createMock(ChildRepository::class);
        $repository->expects($this->once())->method('handOver')->willReturnCallback(static function () use (&$calls): array {
            $calls[] = 'handOver';

            return [];
        });
        $repository->expects($this->once())->method('removeForParent')->willReturnCallback(static function () use (&$calls): void {
            $calls[] = 'remove';
        });

        new ChildHandOver($repository, $this->createStub(EventDispatcherInterface::class))->removeForParent(new UserStub());

        $this->assertSame(['handOver', 'remove'], $calls);
    }
}
