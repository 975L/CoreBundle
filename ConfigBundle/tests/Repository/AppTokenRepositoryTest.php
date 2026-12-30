<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Repository;

use c975L\ConfigBundle\Entity\AppToken;
use c975L\ConfigBundle\Repository\AppTokenRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\TestCase;

class AppTokenRepositoryTest extends TestCase
{
    // A token never used counts from its creation, and a code still waiting is left to deleteExpiredCodes()
    public function testDeleteIdleTakesTheTokensAloneCountedFromTheirLastUse(): void
    {
        $before = new \DateTimeImmutable('-1 year');
        $query = $this->createStub(Query::class);
        foreach (['setParameters', 'setFirstResult', 'setMaxResults'] as $fluent) {
            $query->method($fluent)->willReturnSelf();
        }
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('createQuery')->willReturn($query);
        $builder = new QueryBuilder($entityManager)->from(AppToken::class, 't');
        $repository = $this->createPartialMock(AppTokenRepository::class, ['createQueryBuilder']);
        $repository->expects($this->once())->method('createQueryBuilder')->willReturn($builder);

        $repository->deleteIdle($before);

        $this->assertStringStartsWith('DELETE', $builder->getDQL());
        $this->assertStringContainsString('t.tokenHash IS NOT NULL AND COALESCE(t.lastUse, t.creation) < :before', $builder->getDQL());
        $this->assertSame($before, $builder->getParameter('before')?->getValue());
    }
}
