<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Listener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;

// App API errors in JSON before ErrorListener (-128), as the html error page turned 403 or 404 into 500
#[AsEventListener(event: 'kernel.exception')]
class AppErrorFormatListener
{
    // Where the app's API lives, as the README has the application declare its firewall
    public const string PATH_PREFIX = '/app/api/';

    // Has the error rendered in JSON on the app's API
    public function __invoke(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        if (str_starts_with($request->getPathInfo(), self::PATH_PREFIX)) {
            $request->setRequestFormat('json');
        }
    }
}
