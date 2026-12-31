<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Security;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Repository\PasskeyRepository;
use c975L\ConfigBundle\Service\PasskeyManager;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

// Offers a passkey right after a password login, once per device unless a try just failed, the target page waiting in the session
class PasskeyOffer
{
    public const string ROUTE = 'config_passkey_offer';

    // Filled by the login form's script on a device able to do it: nothing is offered to the others
    public const string FIELD = '_passkey_capable';

    // The field's value once a passkey sign-in failed on the page
    public const string MISSED = 'missed';

    public const string COOKIE = 'c975l_passkey_offered';

    private const string SESSION = 'config_passkey_target';

    private const int DAYS = 365;

    public function __construct(
        private readonly PasskeyManager $passkeyManager,
        private readonly PasskeyRepository $passkeyRepository,
    ) {
    }

    // Worth asking when a passkey sign-in just failed here, or on a device never asked for an account without any
    public function isDue(Request $request, UserInterface $user): bool
    {
        $answer = $request->request->get(self::FIELD);
        if (!\in_array($answer, ['1', self::MISSED], true) || !$this->passkeyManager->isEnabled()) {
            return false;
        }

        return self::MISSED === $answer
            || (!$request->cookies->has(self::COOKIE) && [] === $this->passkeyRepository->findByUser($user));
    }

    // The page to go to once answered
    public function start(SessionInterface $session, string $target): void
    {
        $session->set(self::SESSION, $target);
    }

    // That page, taken out of the session, null when nothing was offered
    public function finish(SessionInterface $session): ?string
    {
        $target = $session->remove(self::SESSION);

        return \is_string($target) ? $target : null;
    }

    // Remembers that this device was asked
    public function cookie(Request $request): Cookie
    {
        return Cookie::create(self::COOKIE, '1', time() + self::DAYS * 86400, '/', null, $request->isSecure(), true, false, Cookie::SAMESITE_LAX);
    }
}
