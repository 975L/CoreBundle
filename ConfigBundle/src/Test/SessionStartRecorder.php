<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Test;

use Symfony\Component\HttpKernel\Event\ResponseEvent;

// Whether the last main request started its session, for functional tests; a test-env container listener as Symfony 8.2 requires
final class SessionStartRecorder
{
    public ?bool $started = null;

    // Read on kernel.response, just before the session listener saves and closes the session at -1000: a closed session reports itself as not started whatever happened during the request
    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $this->started = $request->hasSession() && $request->getSession()->isStarted();
    }
}
