<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\EventSubscriber;

use c975L\ConfigBundle\Service\AppTokenManager;
use c975L\ConfigBundle\Service\CspFormAction;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

// Adds app url schemes to "form-action" on the app connect page only, else the redirect to the app is silently blocked
class AppConnectCspSubscriber
{
    private const string ROUTE = 'config_app_connect';

    public function __construct(
        private readonly AppTokenManager $appTokenManager,
    ) {
    }

    // Behind everything that writes a policy: NelmioSecurityBundle's own listener sits at 0, and the WebProfiler rebuilds the header from its directives at -128
    #[AsEventListener(event: KernelEvents::RESPONSE, priority: -1000)]
    public function onKernelResponse(ResponseEvent $event): void
    {
        $response = $event->getResponse();
        if (!$event->isMainRequest() || self::ROUTE !== $event->getRequest()->attributes->get('_route')) {
            return;
        }

        if (CspFormAction::hasPolicy($response)) {
            CspFormAction::widen($response, array_map(static fn (string $scheme): string => $scheme . ':', $this->appTokenManager->schemes()));
        }

        self::denyFraming($response);
    }

    // Forbids framing the connect page against clickjacking, with an extra enforced policy plus the older header
    private static function denyFraming(Response $response): void
    {
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Content-Security-Policy', "frame-ancestors 'none'", false);
    }
}
