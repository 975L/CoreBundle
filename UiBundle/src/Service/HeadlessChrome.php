<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use HeadlessChromium\Browser;
use HeadlessChromium\Browser\BrowserProcess;

// Registers the Chrome kill at shutdown only after a successful launch, else a timed-out one exits 255; dev only
/**
 * @author Laurent Marquet <laurent.marquet@laposte.net>
 * @copyright 2026 975L <contact@975l.com>
 */
final class HeadlessChrome
{
    // A browser on the given binary, killed with the PHP process unless closed before
    /** @param array<string, mixed> $options */
    public static function launch(string $binary, array $options): Browser
    {
        $process = new BrowserProcess();
        $process->start($binary, $options);
        register_shutdown_function($process->kill(...));

        return $process->getBrowser();
    }
}
