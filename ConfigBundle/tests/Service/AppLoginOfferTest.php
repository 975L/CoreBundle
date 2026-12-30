<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Service;

use c975L\ConfigBundle\Security\ChildProfileLoader;
use c975L\ConfigBundle\Security\NativeLoginProviderInterface;
use c975L\ConfigBundle\Security\OAuthLoginProviderInterface;
use c975L\ConfigBundle\Security\OAuthLoginProviderRegistry;
use c975L\ConfigBundle\Service\AppLoginOffer;
use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\ConfigBundle\Service\PasskeyManager;
use c975L\UiBundle\Twig\FormUrlExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

// The app is told the ways this very site offers, with addresses it can open from outside
class AppLoginOfferTest extends TestCase
{
    private function offer(bool $children): AppLoginOffer
    {
        $native = $this->createStub(NativeLoginProviderInterface::class);
        $native->method('getKey')->willReturn('google');
        $native->method('getName')->willReturn('Google');
        $native->method('getClientId')->willReturn('web-id');
        $native->method('getIosClientId')->willReturn('ios-id');
        $native->method('isNativeOnAndroid')->willReturn(true);
        $web = $this->createStub(OAuthLoginProviderInterface::class);
        $web->method('getKey')->willReturn('item');
        $web->method('getName')->willReturn('Item');
        $web->method('getClientId')->willReturn('item-id');
        $registry = $this->createStub(OAuthLoginProviderRegistry::class);
        $registry->method('enabled')->willReturn([$native, $web]);
        $passkeys = $this->createStub(PasskeyManager::class);
        $passkeys->method('isEnabled')->willReturn(true);
        $loader = $this->createStub(ChildProfileLoader::class);
        $loader->method('isEnabled')->willReturn($children);
        $formUrl = $this->createStub(FormUrlExtension::class);
        $formUrl->method('getFormUrl')->willReturnCallback(static fn (string $name): string => '/form/' . $name);
        $localizedUrl = $this->createStub(LocalizedUrlGenerator::class);
        $localizedUrl->method('path')->willReturnCallback(static fn (string $route): string => '/' . $route);

        return new AppLoginOffer($registry, $passkeys, $loader, $formUrl, $localizedUrl);
    }

    public function testTheOfferNamesEveryWay(): void
    {
        $this->assertSame([
            'passkeys' => true,
            'providers' => [
                ['key' => 'google', 'name' => 'Google', 'clientId' => 'web-id', 'iosClientId' => 'ios-id', 'android' => true],
                ['key' => 'item', 'name' => 'Item', 'clientId' => 'item-id', 'iosClientId' => null, 'android' => false],
            ],
            'register' => 'https://example.test/form/register',
            'forgotten' => 'https://example.test/form/reset_password_request',
            'children' => ['forgotten' => 'https://example.test/config_child_recovery', 'register' => 'https://example.test/config_child_sign_up'],
        ], $this->offer(true)->describe(Request::create('https://example.test/app/api/login')));
    }

    // A site without children's profiles asks no age
    public function testASiteWithoutChildrenSaysSo(): void
    {
        $this->assertNull($this->offer(false)->describe(Request::create('https://example.test/app/api/login'))['children']);
    }
}
