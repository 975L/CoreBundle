<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\EventSubscriber;

use c975L\ConfigBundle\Event\UserAnonymizedEvent;
use c975L\ConfigBundle\Repository\AgentTokenRepository;
use c975L\ConfigBundle\Repository\AppTokenRepository;
use c975L\ConfigBundle\Repository\PasskeyRepository;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

// Anonymized accounts keep their row so no "CASCADE" fires, app and agent tokens and passkeys removed here
class AppTokenSubscriber
{
    public function __construct(
        private readonly AppTokenRepository $appTokenRepository,
        private readonly AgentTokenRepository $agentTokenRepository,
        private readonly PasskeyRepository $passkeyRepository,
    ) {
    }

    #[AsEventListener(event: UserAnonymizedEvent::class)]
    public function onUserAnonymized(UserAnonymizedEvent $event): void
    {
        $this->appTokenRepository->deleteOfUser($event->user);
        $this->agentTokenRepository->deleteOfUser($event->user);
        $this->passkeyRepository->deleteOfUser($event->user);
    }
}
