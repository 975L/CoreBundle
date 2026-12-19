<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Repository;

use c975L\ConfigBundle\Entity\Invitation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Invitation>
 */
class InvitationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Invitation::class);
    }

    // The invitation a link carries, by the hash of its token
    public function findByToken(string $token): ?Invitation
    {
        return $this->findOneBy(['tokenHash' => hash('sha256', $token)]);
    }

    // Uses the invitation up in one statement, true for the one request that got it: a link opened twice at once, sent again or out of date meanwhile lets nobody in
    public function claim(Invitation $invitation, \DateTimeImmutable $now = new \DateTimeImmutable()): bool
    {
        return 1 === (int) $this->createQueryBuilder('invitation')
            ->delete()
            ->where('invitation.tokenHash = :hash')
            ->andWhere('invitation.expiresAt > :now')
            ->setParameter('hash', $invitation->getTokenHash())
            ->setParameter('now', $now)
            ->getQuery()
            ->execute();
    }
}
