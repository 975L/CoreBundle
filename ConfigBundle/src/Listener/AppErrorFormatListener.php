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

// The mobile app's API tells its errors in JSON whatever the "Accept" header: the site's html error page asks for a session and a logout its stateless firewall does not have, and turned a 403 or a 404 into a 500. On the error alone, a normal answer keeping its own type, and before Symfony's ErrorListener (-128) renders it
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
