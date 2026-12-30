<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Controller;

use c975L\ConfigBundle\Controller\AppAssociationController;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\MobileApp;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

// The two systems read which app is the site's, and nothing while none is declared
class AppAssociationControllerTest extends TestCase
{
    /** @param array<string, string> $configs */
    private function controller(array $configs): AppAssociationController
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnCallback(static fn (string $slug): ?string => $configs[$slug] ?? null);

        return new AppAssociationController(new MobileApp($configService));
    }

    public function testAppleReadsTheAppAndItsTeam(): void
    {
        $response = $this->controller(['app-ios-bundle-id' => 'com.example.app', 'login-apple-team-id' => 'TEAM123456'])->apple();

        $this->assertSame('{"webcredentials":{"apps":["TEAM123456.com.example.app"]}}', $response->getContent());
        $this->assertSame('application/json', $response->headers->get('Content-Type'));
        $this->assertSame('max-age=3600, public', $response->headers->get('Cache-Control'));
    }

    // The addresses named in the settings open in the iPhone app
    public function testAppleReadsTheAddressesTheAppOpens(): void
    {
        $response = $this->controller(['app-ios-bundle-id' => 'com.example.app', 'login-apple-team-id' => 'TEAM123456', 'app-link-paths' => "/catalog/*\n/items/*/sheet"])->apple();

        $this->assertSame(
            '{"webcredentials":{"apps":["TEAM123456.com.example.app"]},"applinks":{"details":[{"appIDs":["TEAM123456.com.example.app"],"components":[{"/":"/catalog/*"},{"/":"/items/*/sheet"}]}]}}',
            $response->getContent()
        );
    }

    public function testAndroidReadsThePackageAndItsCertificates(): void
    {
        $response = $this->controller(['app-android-package' => 'com.example.app', 'app-android-fingerprints' => str_repeat('ab', 32)])->android();
        $statement = json_decode((string) $response->getContent(), true)[0];

        $this->assertContains('delegate_permission/common.get_login_creds', $statement['relation']);
        $this->assertSame('com.example.app', $statement['target']['package_name']);
        $this->assertSame([rtrim(str_repeat('AB:', 32), ':')], $statement['target']['sha256_cert_fingerprints']);
    }

    public function testAnUndeclaredIphoneAppIsNotFound(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->controller(['app-ios-bundle-id' => 'com.example.app'])->apple();
    }

    public function testAnAndroidAppWithoutCertificateIsNotFound(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->controller(['app-android-package' => 'com.example.app'])->android();
    }

    // A second controller on the same address answers in its place, a 404 as soon as its own settings are empty
    public function testEachWellKnownAddressIsServedByASingleRoute(): void
    {
        $paths = [];
        foreach (glob(\dirname(__DIR__, 3) . '/{ConfigBundle,UiBundle}/src/Controller/{,*/}*.php', \GLOB_BRACE) ?: [] as $file) {
            preg_match_all("~#\[Route\('(/\.well-known/[^']+)'~", (string) file_get_contents($file), $matches);
            $paths = [...$paths, ...$matches[1]];
        }

        $this->assertContains('/.well-known/assetlinks.json', $paths);
        $this->assertSame(array_unique($paths), $paths);
    }
}
