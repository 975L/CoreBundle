<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Service;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\MobileApp;
use PHPUnit\Framework\TestCase;

// The app as the settings declare it, what is missing or badly written leaving it undeclared
class MobileAppTest extends TestCase
{
    /** @param array<string, string> $configs */
    private function app(array $configs): MobileApp
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnCallback(static fn (string $slug): ?string => $configs[$slug] ?? null);

        return new MobileApp($configService);
    }

    public function testAnUndeclaredAppHasNothing(): void
    {
        $app = $this->app(['app-ios-bundle-id' => ' ']);

        $this->assertNull($app->iosBundleId());
        $this->assertNull($app->iosAppId());
        $this->assertNull($app->androidPackage());
        $this->assertSame([], $app->androidFingerprints());
        $this->assertSame([], $app->androidOrigins());
        $this->assertSame([], $app->linkPaths());
    }

    // Apple names an app by its team and its identifier, both needed
    public function testTheIphoneAppNeedsItsTeam(): void
    {
        $this->assertNull($this->app(['app-ios-bundle-id' => 'com.example.app'])->iosAppId());
        $this->assertSame('TEAM123456.com.example.app', $this->app(['app-ios-bundle-id' => 'com.example.app ', 'login-apple-team-id' => 'TEAM123456'])->iosAppId());
    }

    // One per line or separated by commas, with or without colons, the same one once and a wrong one left out
    public function testTheFingerprintsAreReadHoweverTheyAreWritten(): void
    {
        $app = $this->app(['app-android-fingerprints' => rtrim(str_repeat('ab:', 32), ':') . "\n" . str_repeat('AB', 32) . ', ' . str_repeat('0', 64) . "\nAB:CD"]);

        $this->assertSame([str_repeat('AB', 32), str_repeat('0', 64)], $app->androidFingerprints());
        $this->assertSame('android:apk-key-hash:' . str_repeat('A', 43), $app->androidOrigins()[1]);
    }

    // One per line or separated by commas, the same one once and what is no path of the site left out
    public function testTheLinkPathsAreReadHoweverTheyAreWritten(): void
    {
        $this->assertSame(['/catalog/*', '/items/*'], $this->app(['app-link-paths' => "/catalog/*, /items/*\r\n/catalog/*\nhttps://example.com/other catalog"])->linkPaths());
    }
}
