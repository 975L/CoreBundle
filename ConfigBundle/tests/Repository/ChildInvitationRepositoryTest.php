<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Repository;

use c975L\ConfigBundle\Entity\ChildInvitation;
use c975L\ConfigBundle\Repository\ChildInvitationRepository;
use PHPUnit\Framework\TestCase;

class ChildInvitationRepositoryTest extends TestCase
{
    // The token a link carries is never stored: the invitation is found by its hash
    public function testFindByTokenLooksTheHashUp(): void
    {
        $invitation = new ChildInvitation();

        $repository = $this->createPartialMock(ChildInvitationRepository::class, ['findOneBy']);
        $repository->expects($this->once())->method('findOneBy')->with(['tokenHash' => hash('sha256', 'token-1')])->willReturn($invitation);

        $this->assertSame($invitation, $repository->findByToken('token-1'));
    }
}
