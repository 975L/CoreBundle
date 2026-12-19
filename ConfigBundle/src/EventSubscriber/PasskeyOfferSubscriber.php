<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\EventSubscriber;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Controller\InvitationController;
use c975L\ConfigBundle\Security\LoginCode;
use c975L\ConfigBundle\Security\PasskeyOffer;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

// Takes a member who just typed their password through the page offering their fingerprint or their face, on their way to where they were going
class PasskeyOfferSubscriber
{
    // The password form, the one sign-in it spares, and the invitation whose password was just chosen
    private const array LOGIN_ROUTES = ['app_login', InvitationController::ROUTE, InvitationController::ROUTE . '_localized'];

    // The page a mobile app waits behind, gone straight to: the browser it opened is not the one the member will come back with
    private const string APP_CONNECT_PATH = '/app/connect';

    public function __construct(
        private readonly PasskeyOffer $passkeyOffer,
        private readonly LoginCode $loginCode,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    // Priority -80 runs after LoginCodeSubscriber (-48), a login held for its emailed code being offered nothing, and after RememberMeListener (-64)
    #[AsEventListener(event: LoginSuccessEvent::class, priority: -80)]
    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $request = $event->getRequest();
        $user = $event->getUser();
        if (!\in_array($request->attributes->get('_route'), self::LOGIN_ROUTES, true) || !$request->hasSession() || !$user instanceof UserInterface) {
            return;
        }

        $target = $event->getResponse()?->headers->get('Location') ?? $request->getBasePath() . '/';
        if (str_contains($target, self::APP_CONNECT_PATH) || $this->loginCode->isPending($request->getSession()) || !$this->passkeyOffer->isDue($request, $user)) {
            return;
        }

        $this->passkeyOffer->start($request->getSession(), $target);
        $event->setResponse(new RedirectResponse($this->urlGenerator->generate(PasskeyOffer::ROUTE)));
    }
}
