<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\EventSubscriber;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

// Redirects login posts without username, avoiding the BadRequestHttpException that bots would log as ERROR
class LoginRequestSubscriber
{
    // Name of the login route, as scaffolded by this bundle and used across the c975L apps
    private const string LOGIN_ROUTE = 'app_login';

    // Default username_parameter of Symfony's form_login
    private const string USERNAME_PARAMETER = '_username';

    // Priority 9 runs after RouterListener (32), so the route is known, and before the firewall (8), so the authenticator never sees the request
    #[AsEventListener(event: KernelEvents::REQUEST, priority: 9)]
    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if (!$request->isMethod('POST') || self::LOGIN_ROUTE !== $request->attributes->get('_route')) {
            return;
        }

        // Read through all() rather than get(): an InputBag throws on a non-scalar value, which is one of the very shapes to catch here
        $username = $request->request->all()[self::USERNAME_PARAMETER] ?? null;

        // An empty string is left alone: the authenticator turns that one into a BadCredentialsException, which is the ordinary failed-login path and is not logged as an error
        if (\is_string($username) || $username instanceof \Stringable) {
            return;
        }

        $event->setResponse(new RedirectResponse($request->getUri()));
    }
}
