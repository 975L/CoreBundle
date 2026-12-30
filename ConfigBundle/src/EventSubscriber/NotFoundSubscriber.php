<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\EventSubscriber;

use c975L\ConfigBundle\Repository\NotFoundRepository;
use c975L\ConfigBundle\Service\NotFoundFilter;
use Psr\Clock\ClockInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

// Records only 404s with a Referer, since Monolog excludes 404 and scanners send none, NotFoundFilter catching forgeries
class NotFoundSubscriber
{
    public function __construct(
        private readonly NotFoundRepository $notFoundRepository,
        private readonly ClockInterface $clock,
        private readonly NotFoundFilter $notFoundFilter,
    ) {
    }

    // Well before Symfony's own ErrorListener (priority -128), which turns the exception into the response - the row is written while the request is still the request that failed
    #[AsEventListener(event: KernelEvents::EXCEPTION, priority: 0)]
    public function onKernelException(ExceptionEvent $event): void
    {
        if (!$event->isMainRequest() || !$event->getThrowable() instanceof NotFoundHttpException) {
            return;
        }

        $request = $event->getRequest();
        if (Request::METHOD_GET !== $request->getMethod()) {
            return;
        }

        $referer = (string) $request->headers->get('referer', '');
        $path = $request->getPathInfo();
        if (!$this->notFoundFilter->isWorthRecording($path, $referer)) {
            return;
        }

        // Failing to record a 404 must not turn it into a 500, e.g. when the table is not yet migrated
        try {
            $this->notFoundRepository->record($path, $referer, $this->notFoundFilter->isInternal($referer, $request->getHost()), $this->clock->now());
        } catch (\Throwable) {
            return;
        }
    }
}
