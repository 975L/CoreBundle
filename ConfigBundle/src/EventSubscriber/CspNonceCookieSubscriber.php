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
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

// Sends the CookieNonceGenerator nonce, constants kept here since the generator needs optional NelmioSecurityBundle
class CspNonceCookieSubscriber
{
    public const string COOKIE_NAME = 'csp_nonce';

    // "__Host-" refuses a Domain, so a subdomain cannot plant a known nonce, and needs Secure, hence two names
    public const string COOKIE_NAME_SECURE = '__Host-csp_nonce';

    // Where the generator leaves a freshly generated nonce for this subscriber to find
    public const string REQUEST_ATTRIBUTE = '_csp_nonce_to_send';

    // The single place deciding which of the two names applies, read by CookieNonceGenerator too
    public static function cookieName(Request $request): string
    {
        return $request->isSecure() ? self::COOKIE_NAME_SECURE : self::COOKIE_NAME;
    }

    // Runs before Nelmio's SignedCookieListener, since a rewritable unsigned nonce could be carried by injected script
    #[AsEventListener(event: KernelEvents::RESPONSE, priority: 10)]
    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $nonce = $request->attributes->get(self::REQUEST_ATTRIBUTE);
        if (!\is_string($nonce)) {
            return;
        }

        // Session cookie with "/" path and no domain as "__Host-" demands, SameSite left at Lax
        $event->getResponse()->headers->setCookie(
            Cookie::create(self::cookieName($request), $nonce, 0, '/', null, $request->isSecure(), true, false)
        );

        // A shared cache storing this Set-Cookie would hand one visitor's nonce to everyone else - what the session listener used to mark for us
        $event->getResponse()->setPrivate();
    }
}
