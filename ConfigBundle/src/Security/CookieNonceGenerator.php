<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Security;

use c975L\ConfigBundle\EventSubscriber\CspNonceCookieSubscriber;
use Nelmio\SecurityBundle\ContentSecurityPolicy\NonceGeneratorInterface;
use Symfony\Component\HttpFoundation\RequestStack;

// Keeps the CSP nonce stable per visit since Turbo re-executes scripts without navigation; held in a signed cookie, as sessions cost too many rows
class CookieNonceGenerator implements NonceGeneratorInterface
{
    public function __construct(
        private readonly RequestStack $requestStack,
    ) {
    }

    public function generate(): string
    {
        $request = $this->requestStack->getCurrentRequest();

        // No nonce in console or worker contexts, and an error page needs no stable one and must set no cookie, as crawlers on dead urls should leave nothing
        if (null === $request || $request->attributes->has('exception')) {
            return bin2hex(random_bytes(16));
        }

        // Generated earlier in this same request: the CSP header and the markup have to carry the very same value
        $pending = $request->attributes->get(CspNonceCookieSubscriber::REQUEST_ATTRIBUTE);
        if (\is_string($pending)) {
            return $pending;
        }

        // SignedCookieListener has already replaced this with the verified raw value, or removed the cookie outright when the signature did not match, so what is read here is what this server wrote
        $nonce = $request->cookies->get(CspNonceCookieSubscriber::cookieName($request));
        if (\is_string($nonce) && 1 === preg_match('/^[0-9a-f]{32}$/', $nonce)) {
            return $nonce;
        }

        $nonce = bin2hex(random_bytes(16));
        $request->attributes->set(CspNonceCookieSubscriber::REQUEST_ATTRIBUTE, $nonce);

        return $nonce;
    }
}
