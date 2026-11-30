<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Test;

use c975L\ConfigBundle\Test\SessionStartRecorder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

class SessionStartRecorderTest extends TestCase
{
    // A session the request started is recorded as such, one it only carries is not
    public function testRecordsWhetherTheMainRequestStartedItsSession(): void
    {
        $recorder = new SessionStartRecorder();
        $session = new Session(new MockArraySessionStorage());

        $recorder->onKernelResponse($this->event($session, HttpKernelInterface::MAIN_REQUEST));
        $this->assertFalse($recorder->started);

        $session->start();
        $recorder->onKernelResponse($this->event($session, HttpKernelInterface::MAIN_REQUEST));
        $this->assertTrue($recorder->started);
    }

    // A sub-request, a fragment for instance, leaves what the main request recorded alone
    public function testIgnoresASubRequest(): void
    {
        $recorder = new SessionStartRecorder();
        $session = new Session(new MockArraySessionStorage());
        $session->start();

        $recorder->onKernelResponse($this->event($session, HttpKernelInterface::SUB_REQUEST));

        $this->assertNull($recorder->started);
    }

    // A response event carrying the given session, of the given request type
    private function event(Session $session, int $requestType): ResponseEvent
    {
        $request = new Request();
        $request->setSession($session);

        return new ResponseEvent($this->createStub(HttpKernelInterface::class), $request, $requestType, new Response());
    }
}
