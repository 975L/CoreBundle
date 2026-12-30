<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Listener;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Twig\Environment;
use Twig\Extension\CoreExtension;

// Shows hours in "site-timezone", storage keeping PHP's own timezone, console included
#[AsEventListener(event: 'kernel.request', method: 'apply', priority: 7)]
#[AsEventListener(event: 'console.command', method: 'applyOnConsole')]
class TimezoneListener
{
    // The commands running the cache warmers
    private const array WARMING_COMMANDS = ['cache:clear', 'cache:warmup'];

    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly Environment $twig,
    ) {
    }

    // Leaves the commands warming the cache alone: on an empty cache the read below goes through Doctrine, whose metadata warmer refuses to run once any metadata is loaded
    public function applyOnConsole(ConsoleCommandEvent $event): void
    {
        if (\in_array($event->getCommand()?->getName(), self::WARMING_COMMANDS, true)) {
            return;
        }

        $this->apply();
    }

    // Hands the configured timezone over to Twig
    public function apply(): void
    {
        $timezone = $this->configService->get('site-timezone');

        // Ignores unknown timezones from restored bases rather than throwing
        if (!\is_string($timezone) || !\in_array($timezone, \DateTimeZone::listIdentifiers(), true)) {
            return;
        }

        $this->twig->getExtension(CoreExtension::class)->setTimezone($timezone);
    }
}
