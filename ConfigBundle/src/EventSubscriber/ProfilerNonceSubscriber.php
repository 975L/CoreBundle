<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\EventSubscriber;

use Symfony\Component\DependencyInjection\Attribute\When;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

// Gives the debug toolbar the visit's nonce via these headers, so CSP does not block it after Turbo navigations
#[When('dev')]
class ProfilerNonceSubscriber
{
    // The two names WebProfilerBundle reads a ready-made nonce off, one for the toolbar's scripts and one for its stylesheet
    private const string SCRIPT_HEADER = 'X-SymfonyProfiler-Script-Nonce';

    private const string STYLE_HEADER = 'X-SymfonyProfiler-Style-Nonce';

    // Between ProfilerListener (-1024), whose X-Debug-Token says the profiler is on this response, and WebDebugToolbarListener (-2048), which reads these headers back off it
    #[AsEventListener(event: KernelEvents::RESPONSE, priority: -1500)]
    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $response = $event->getResponse();

        // No profiler on this response, so nothing would read these two headers back off it - and they would be served to the browser rather than removed
        if (!$response->headers->has('X-Debug-Token') || $response->headers->has(self::SCRIPT_HEADER)) {
            return;
        }

        $request = $event->getRequest();

        $nonce = $request->attributes->get(CspNonceCookieSubscriber::REQUEST_ATTRIBUTE);
        if (!\is_string($nonce)) {
            // SignedCookieListener has already replaced this with the verified raw value, exactly as CookieNonceGenerator reads it
            $nonce = $request->cookies->get(CspNonceCookieSubscriber::cookieName($request));
        }

        // Only reuses an existing nonce, a new one coming too late for CspNonceCookieSubscriber to set its cookie
        if (!\is_string($nonce) || 1 !== preg_match('/^[0-9a-f]{32}$/', $nonce)) {
            return;
        }

        $response->headers->set(self::SCRIPT_HEADER, $nonce);
        $response->headers->set(self::STYLE_HEADER, $nonce);
    }
}
