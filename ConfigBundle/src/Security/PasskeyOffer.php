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

// The fingerprint or the face offered right after a password, once per device, the page the member was going to waiting in the session meanwhile (see PasskeyOfferSubscriber and PasskeyController::offer())
class PasskeyOffer
{
    public const string ROUTE = 'config_passkey_offer';

    // Filled by the login form's script on a device able to do it: nothing is offered to the others
    public const string FIELD = '_passkey_capable';

    public const string COOKIE = 'c975l_passkey_offered';

    private const string SESSION = 'config_passkey_target';

    private const int DAYS = 365;

    public function __construct(
        private readonly PasskeyManager $passkeyManager,
        private readonly PasskeyRepository $passkeyRepository,
    ) {
    }

    // Whether it is worth asking: the device can, was not asked yet, and the account has no device at all
    public function isDue(Request $request, UserInterface $user): bool
    {
        return '1' === $request->request->get(self::FIELD)
            && !$request->cookies->has(self::COOKIE)
            && $this->passkeyManager->isEnabled()
            && [] === $this->passkeyRepository->findByUser($user);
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
