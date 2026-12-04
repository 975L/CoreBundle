<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\EventSubscriber;

use c975L\ConfigBundle\Contract\InactivityAwareInterface;
use c975L\ConfigBundle\Event\UserAnonymizedEvent;
use c975L\ConfigBundle\EventSubscriber\ChildProfilesListener;
use c975L\ConfigBundle\Service\ChildHandOver;
use PHPUnit\Framework\TestCase;

class ChildProfilesListenerTest extends TestCase
{
    // An account anonymized has its profiles handed over or deleted
    public function testAnonymizedAccountRemovesItsProfiles(): void
    {
        $user = $this->createStub(InactivityAwareInterface::class);
        $handOver = $this->createMock(ChildHandOver::class);
        $handOver->expects($this->once())->method('removeForParent')->with($user);

        new ChildProfilesListener($handOver)->onUserAnonymized(new UserAnonymizedEvent($user));
    }
}
