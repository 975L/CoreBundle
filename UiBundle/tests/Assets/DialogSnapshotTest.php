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

// A dialog left open by a link: Turbo would restore it open but no longer modal, and "show-modal" does nothing on an open dialog
class DialogSnapshotTest extends TestCase
{
    // Every open dialog is closed before the page enters the cache, by the module every page loads
    public function testTheOpenDialogsAreClosedBeforeTheCache(): void
    {
        $script = (string) file_get_contents(\dirname(__DIR__, 2) . '/assets/controllers.js');
        $listener = strstr($script, "document.addEventListener('turbo:before-cache'");

        $this->assertIsString($listener);
        $this->assertMatchesRegularExpression("/for \(const dialog of document\.querySelectorAll\('dialog\[open\]'\)\) \{\s*dialog\.close\(\);/", $listener);
    }
}
