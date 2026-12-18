<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Repository;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Entity\Passkey;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Passkey>
 */
class PasskeyRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Passkey::class);
    }

    // The device a key belongs to, null for a key the site never registered
    public function findOneByCredentialHash(string $credentialHash): ?Passkey
    {
        return $this->findOneBy(['credentialHash' => $credentialHash]);
    }

    // The devices of an account, the latest added first
    /** @return list<Passkey> */
    public function findByUser(UserInterface $user): array
    {
        return $this->findBy(['user' => $user], ['id' => 'DESC']);
    }

    // One device of an account, null for another account's
    public function findOneByUserAndId(UserInterface $user, int $id): ?Passkey
    {
        return $this->findOneBy(['user' => $user, 'id' => $id]);
    }

    // Every device of an account at once, for one that is anonymized rather than deleted or whose password changed
    public function deleteOfUser(UserInterface $user): void
    {
        $this->createQueryBuilder('p')
            ->delete()
            ->where('p.user = :user')
            ->setParameter('user', $user)
            ->getQuery()
            ->execute()
        ;
    }
}
