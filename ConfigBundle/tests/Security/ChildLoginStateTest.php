<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Security;

use c975L\ConfigBundle\Security\ChildLoginState;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;

class ChildLoginStateTest extends TestCase
{
    // The pseudo and the reason kept are read once by the next page
    public function testTheRefusalIsReadOnce(): void
    {
        $session = new Session(new MockArraySessionStorage());
        $error = new TooManyLoginAttemptsAuthenticationException(15);
        $state = new ChildLoginState($this->requestStack($session));
        $state->keep($session, 'item-1', $error);

        $this->assertSame(['pseudo' => 'item-1', 'message' => $error->getMessageKey(), 'data' => $error->getMessageData()], $state->take());
        $this->assertNull($state->take());
    }

    // A visitor without a session yet has nothing refused, and none is opened for them
    public function testNothingWithoutAPreviousSession(): void
    {
        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));

        $this->assertNull(new ChildLoginState(new RequestStack([$request]))->take());
        $this->assertNull(new ChildLoginState(new RequestStack())->take());
    }

    // A request carrying the session cookie, as the page a refusal is sent back to
    private function requestStack(Session $session): RequestStack
    {
        $request = new Request(cookies: [$session->getName() => 'id']);
        $request->setSession($session);

        return new RequestStack([$request]);
    }
}
