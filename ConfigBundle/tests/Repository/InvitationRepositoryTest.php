<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Repository;

use c975L\ConfigBundle\Entity\Invitation;
use c975L\ConfigBundle\Repository\InvitationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
class InvitationRepositoryTest extends TestCase
{
    // The token a link carries is never stored: the invitation is found by its hash
    public function testFindByTokenLooksTheHashUp(): void
    {
        $invitation = new Invitation();
        $repository = $this->createPartialMock(InvitationRepository::class, ['findOneBy']);
        $repository->expects($this->once())->method('findOneBy')->with(['tokenHash' => hash('sha256', 'token-1')])->willReturn($invitation);

        $this->assertSame($invitation, $repository->findByToken('token-1'));
    }

    // Used up by one statement checking the link and its last moment, won by the request that deleted the row
    public function testClaimIsWonOnce(): void
    {
        $now = new \DateTimeImmutable();
        $invitation = new Invitation()->setTokenHash('hash-1');
        $query = $this->createStub(Query::class);
        foreach (['setParameters', 'setFirstResult', 'setMaxResults'] as $fluent) {
            $query->method($fluent)->willReturnSelf();
        }
        $query->method('execute')->willReturn(1, 0);
        $builders = [];
        $repository = $this->createPartialMock(InvitationRepository::class, ['createQueryBuilder']);
        $repository->method('createQueryBuilder')->willReturnCallback(function () use ($query, &$builders): QueryBuilder {
            $entityManager = $this->createStub(EntityManagerInterface::class);
            $entityManager->method('createQuery')->willReturn($query);

            return $builders[] = new QueryBuilder($entityManager)->from(Invitation::class, 'invitation');
        });

        $this->assertTrue($repository->claim($invitation, $now));
        $this->assertFalse($repository->claim($invitation, $now));
        $this->assertStringContainsString('DELETE', $builders[0]->getDQL());
        $this->assertStringContainsString('invitation.tokenHash = :hash AND invitation.expiresAt > :now', $builders[0]->getDQL());
        $this->assertSame('hash-1', $builders[0]->getParameter('hash')?->getValue());
        $this->assertSame($now, $builders[0]->getParameter('now')?->getValue());
    }
}
