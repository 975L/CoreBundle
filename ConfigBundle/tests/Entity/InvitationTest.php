<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Entity;

use c975L\ConfigBundle\Entity\Invitation;
use PHPUnit\Framework\TestCase;

class InvitationTest extends TestCase
{
    // A new invitation is valid 7 days, its last moment excluded
    public function testValidity(): void
    {
        $invitation = new Invitation();

        $this->assertTrue($invitation->isValid());
        $this->assertTrue($invitation->isValid(new \DateTimeImmutable('+6 days')));
        $this->assertFalse($invitation->isValid($invitation->getExpiresAt()));
        $this->assertFalse($invitation->isValid(new \DateTimeImmutable('+8 days')));
    }

    // The address is compared as it is kept, whatever the case and the spaces typed
    public function testTheEmailIsNormalized(): void
    {
        $invitation = new Invitation()->setEmail(' User@Example.COM ');

        $this->assertSame('user@example.com', $invitation->getEmail());
        $this->assertSame('user@example.com', (string) $invitation);
        $this->assertSame('', $invitation->setEmail(null)->getEmail());
    }

    // A subject longer than its column is cut, the bundle naming it having no length to mind
    public function testTieTo(): void
    {
        $invitation = new Invitation()->tieTo('catalog', 'item-1', str_repeat('é', 300));

        $this->assertSame('catalog', $invitation->getTarget());
        $this->assertSame('item-1', $invitation->getReference());
        $this->assertSame(255, mb_strlen((string) $invitation->getSubject()));
    }
}
