<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Assets;

use PHPUnit\Framework\TestCase;

// Static constraints no scenario covers: consent only via the adapter, player scheduled only where no poster; the rest is VideoIframeBehaviourTest's
class VideoIframeConsentSelectorTest extends TestCase
{
    private const string CONTROLLER_JS = 'assets/js/video-iframe.js';

    // The banner is asked through consent.js alone, the adapter a site running another banner registers its own with: a query of the document or a banner's global here puts the coupling straight back
    public function testTheBannerIsAskedThroughTheSharedAdapterOnly(): void
    {
        $script = $this->read(self::CONTROLLER_JS);

        $this->assertStringContainsString('import * as consent from "./consent.js";', $script);
        $this->assertStringContainsString('consent.isAccepted("content")', $script);
        $this->assertStringNotContainsString('consent.hasBanner()', $script, 'A page with no banner frames its player unasked, where consent.js asks in place.');
        $this->assertStringNotContainsString('document.querySelector(', $script, sprintf('"%s" queries the document itself, where the consent adapter is the only one to.', self::CONTROLLER_JS));
        $this->assertStringNotContainsString('CookieConsent', $script);
    }

    // A poster is the click-to-play gate, so scheduling stays in the no-poster branch; a second call would load six players on initial scroll
    public function testThePlayerIsScheduledFromTheOneBranchWithNothingToLookAt(): void
    {
        $script = $this->read(self::CONTROLLER_JS);

        $this->assertMatchesRegularExpression('/if \(!this\.hasPlayTarget\) \{\s*this\.scheduleIframe\(\);\s*return;/', $script);
        $this->assertSame(1, substr_count($script, 'this.scheduleIframe();'), sprintf('"%s" schedules its iframe outside the no-poster branch, which loads the player a poster is there to hold back.', self::CONTROLLER_JS));
    }

    private function read(string $relativePath): string
    {
        $path = \dirname(__DIR__, 2) . '/' . $relativePath;
        $this->assertFileExists($path);

        return (string) file_get_contents($path);
    }
}
