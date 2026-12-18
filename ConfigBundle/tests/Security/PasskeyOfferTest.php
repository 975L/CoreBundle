<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Security;

use c975L\ConfigBundle\Repository\PasskeyRepository;
use c975L\ConfigBundle\Security\PasskeyOffer;
use c975L\ConfigBundle\Service\PasskeyManager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

class PasskeyOfferTest extends TestCase
{
    // The page the member was going to is handed back once, then forgotten
    public function testThePageWaitingIsTakenOnce(): void
    {
        $session = new Session(new MockArraySessionStorage());
        $offer = $this->offer();
        $offer->start($session, '/catalog');

        $this->assertSame('/catalog', $offer->finish($session));
        $this->assertNull($offer->finish($session));
    }

    // Nothing offered, nothing to go back to
    public function testNothingWaitingWithoutAnOffer(): void
    {
        $this->assertNull($this->offer()->finish(new Session(new MockArraySessionStorage())));
    }

    // Remembered a year, out of the page's scripts' reach, secure on a secure address only
    public function testTheCookieLastsAYear(): void
    {
        $cookie = $this->offer()->cookie(Request::create('https://example.test/passkey/offer'));

        $this->assertSame(PasskeyOffer::COOKIE, $cookie->getName());
        $this->assertEqualsWithDelta(time() + 365 * 86400, $cookie->getExpiresTime(), 5);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertTrue($cookie->isSecure());
        $this->assertSame(Cookie::SAMESITE_LAX, $cookie->getSameSite());
        $this->assertFalse($this->offer()->cookie(Request::create('http://example.test/passkey/offer'))->isSecure());
    }

    private function offer(): PasskeyOffer
    {
        return new PasskeyOffer($this->createStub(PasskeyManager::class), $this->createStub(PasskeyRepository::class));
    }
}
