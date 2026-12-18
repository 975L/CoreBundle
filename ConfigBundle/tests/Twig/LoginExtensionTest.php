<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Twig;

use c975L\ConfigBundle\Security\ChildLoginState;
use c975L\ConfigBundle\Security\ChildProfileLoader;
use c975L\ConfigBundle\Service\PasskeyManager;
use c975L\ConfigBundle\Twig\LoginExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;

class LoginExtensionTest extends TestCase
{
    // The refusal is said once, by the next page
    public function testTheChildsRefusalIsSaidOnce(): void
    {
        $session = new Session(new MockArraySessionStorage());
        $request = new Request(cookies: [$session->getName() => 'id']);
        $request->setSession($session);
        $requestStack = new RequestStack([$request]);
        $state = new ChildLoginState($requestStack);
        $extension = new LoginExtension($this->createStub(ChildProfileLoader::class), $state, $this->createStub(PasskeyManager::class));

        $this->assertNull($extension->getChildLoginState());
        $state->keep($session, 'item-1', new BadCredentialsException());
        $this->assertSame(['pseudo' => 'item-1', 'message' => 'Invalid credentials.', 'data' => []], $extension->getChildLoginState());
        $this->assertNull($extension->getChildLoginState());
    }

    // Both switches read the settings' own readers
    public function testTheSwitchesFollowTheSettings(): void
    {
        $children = $this->createStub(ChildProfileLoader::class);
        $children->method('isEnabled')->willReturn(true);
        $extension = new LoginExtension($children, new ChildLoginState(new RequestStack()), $this->createStub(PasskeyManager::class));

        $this->assertTrue($extension->areChildProfilesEnabled());
        $this->assertFalse($extension->arePasskeysEnabled());
    }
}
