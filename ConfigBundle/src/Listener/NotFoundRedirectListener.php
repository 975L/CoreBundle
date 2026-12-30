<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Listener;

use c975L\ConfigBundle\Entity\Redirect;
use c975L\ConfigBundle\Repository\NotFoundRepository;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Events;

// Removes a broken link once a redirect answers it, hand-written or from a bundle marking it gone
#[AsDoctrineListener(event: Events::postPersist)]
class NotFoundRedirectListener
{
    public function __construct(private readonly NotFoundRepository $notFoundRepository)
    {
    }

    public function postPersist(PostPersistEventArgs $args): void
    {
        $entity = $args->getObject();
        if (!$entity instanceof Redirect || null === $entity->getFromPath()) {
            return;
        }

        $this->notFoundRepository->deleteByPath($entity->getFromPath());
    }
}
