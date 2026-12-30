<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

// Counts accounts holding a role, in its own data class so the answer can be stubbed (see IntrusionHealthCheckProvider)
class PrivilegedAccountCounter
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    // Matches roles in PHP as json LIKE differs per engine; hierarchy roles are ignored, so the check compares the count to its previous run
    public function countHolding(string $role): int
    {
        $rows = $this->entityManager->createQueryBuilder()
            ->select('u.roles')
            ->from(User::class, 'u')
            ->getQuery()
            ->getArrayResult();

        $count = 0;
        foreach ($rows as $row) {
            if (\in_array($role, (array) ($row['roles'] ?? []), true)) {
                ++$count;
            }
        }

        return $count;
    }
}
