<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Assets;

use c975L\UiBundle\Testing\JsCase;
use PHPUnit\Framework\Attributes\Group;

// Runs the vendored canvas-confetti through the controller's one call to catch a version bump renaming options; reduced motion is ConfettiBehaviourTest's
#[Group('browser')]
class ConfettiContractTest extends JsCase
{
    private const string LIBRARY = 'public/js/confetti.browser.min.js';

    // The library is loaded as a classic script by confetti.js, so the global is the whole interface: no global, no confetti, and nothing at all in the console to say why
    public function testTheVendoredLibraryStillDefinesTheGlobalAClassicScriptIsLoadedFor(): void
    {
        $this->assertSame('function', $this->observe('<div></div>', [], 'return typeof window.confetti;', ['scripts' => [self::LIBRARY]]));
    }

    // The exact call confetti.js makes. It answers a promise resolving when the animation is over, which is what says the options were understood rather than quietly ignored
    public function testTheCallThisBundleMakesDrawsOnACanvasAndSettles(): void
    {
        $drawn = $this->fire(
            'const done = window.confetti({ particleCount: 500, disableForReducedMotion: true });
             const promised = done instanceof Promise;
             const drawing = document.querySelectorAll("canvas").length;
             await done;

             return { promised, drawing };',
            // The animation runs about 200 frames, which a machine busy with the rest of the push gate stretches past the default
            ['timeout' => 15000]
        );

        $this->assertTrue($drawn['promised'], 'canvas-confetti no longer answers a promise, so nothing can tell when the animation is over.');
        $this->assertGreaterThan(0, $drawn['drawing'], 'The call put no canvas in the page at all: the options this bundle passes are no longer ones the library acts on.');
    }

    // The library keeps the canvas it made for as long as the page lives, so taking it away leaves it drawing on something detached (see JsCase, and the dialog block-picker owns the same way)
    private function fire(string $probe, array $options = []): mixed
    {
        return $this->observe('<div></div>', [], $probe, ['scripts' => [self::LIBRARY], 'keepBody' => true, ...$options]);
    }
}
