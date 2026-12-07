<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Listener;

use c975L\UiBundle\CacheWarmer\StylesheetCacheWarmer;
use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\Console\Event\ConsoleTerminateEvent;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

// Writes the build directory again once assets:install is over: it removes every folder of public/bundles that is not a bundle's, so the one the cache:clear of a composer update had just filled (site theme, uploaded fonts, site.css) was gone, the site losing its colours
#[AsEventListener(event: ConsoleEvents::TERMINATE)]
class BuildDirRestoreListener
{
    public const string COMMAND = 'assets:install';

    public function __construct(
        private readonly FontCssListener $fontCssListener,
        private readonly ThemeVariablesCssListener $themeVariablesCssListener,
        private readonly StylesheetCacheWarmer $stylesheetCacheWarmer,
        #[Autowire(param: 'kernel.cache_dir')]
        private readonly string $cacheDir,
    ) {
    }

    // The two generated sheets first, then site.css and admin.css concatenating them
    public function __invoke(ConsoleTerminateEvent $event): void
    {
        if (self::COMMAND !== $event->getCommand()?->getName() || 0 !== $event->getExitCode()) {
            return;
        }

        $this->fontCssListener->warmUp($this->cacheDir);
        $this->themeVariablesCssListener->warmUp($this->cacheDir);
        $this->stylesheetCacheWarmer->warmUp($this->cacheDir);
    }
}
