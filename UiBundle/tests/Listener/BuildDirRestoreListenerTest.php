<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Listener;

use c975L\UiBundle\CacheWarmer\StylesheetCacheWarmer;
use c975L\UiBundle\Listener\BuildDirRestoreListener;
use c975L\UiBundle\Listener\FontCssListener;
use c975L\UiBundle\Listener\ThemeVariablesCssListener;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Event\ConsoleTerminateEvent;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

class BuildDirRestoreListenerTest extends TestCase
{
    // A successful assets:install writes the theme, the fonts and site.css again
    public function testAssetsInstallRestoresTheBuildDirectory(): void
    {
        $this->listener(1)(self::event(BuildDirRestoreListener::COMMAND, Command::SUCCESS));
    }

    // Any other command, or an assets:install that failed, writes nothing
    public function testOtherCommandsLeaveItAlone(): void
    {
        $listener = $this->listener(0);
        $listener(self::event('cache:clear', Command::SUCCESS));
        $listener(self::event(BuildDirRestoreListener::COMMAND, Command::FAILURE));
    }

    // The listener over warmers expected to run the given number of times
    private function listener(int $times): BuildDirRestoreListener
    {
        $font = $this->createMock(FontCssListener::class);
        $font->expects($this->exactly($times))->method('warmUp')->with('/cache');
        $theme = $this->createMock(ThemeVariablesCssListener::class);
        $theme->expects($this->exactly($times))->method('warmUp')->with('/cache');
        $stylesheet = $this->createMock(StylesheetCacheWarmer::class);
        $stylesheet->expects($this->exactly($times))->method('warmUp')->with('/cache');

        return new BuildDirRestoreListener($font, $theme, $stylesheet, '/cache');
    }

    // The end of a command by its name and exit code
    private static function event(string $name, int $exitCode): ConsoleTerminateEvent
    {
        return new ConsoleTerminateEvent(new Command($name), new ArrayInput([]), new NullOutput(), $exitCode);
    }
}
