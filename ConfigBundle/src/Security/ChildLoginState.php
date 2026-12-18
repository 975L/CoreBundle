<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Security;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

// Why a child's sign-in was refused and the pseudo typed, kept for the page they are sent back to: apart from the members' own, both forms standing on the same page and neither showing the other's error
class ChildLoginState
{
    private const string SESSION = 'config_child_login';

    public function __construct(
        private readonly RequestStack $requestStack,
    ) {
    }

    // Kept for the next page showing the form
    public function keep(SessionInterface $session, string $pseudo, AuthenticationException $error): void
    {
        $session->set(self::SESSION, ['pseudo' => $pseudo, 'message' => $error->getMessageKey(), 'data' => $error->getMessageData()]);
    }

    // Read once, null when no sign-in was refused
    /** @return array{pseudo: string, message: string, data: array<string, mixed>}|null */
    public function take(): ?array
    {
        $request = $this->requestStack->getCurrentRequest();
        $state = null !== $request && $request->hasPreviousSession() ? $request->getSession()->remove(self::SESSION) : null;

        return \is_array($state) ? $state : null;
    }
}
