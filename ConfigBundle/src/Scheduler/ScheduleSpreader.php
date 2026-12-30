<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Scheduler;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Trigger\CronExpressionTrigger;

// Resolves "hashed" cron expressions against this install, so two installs never run the same command at the same minute on a shared server
class ScheduleSpreader
{
    public function __construct(
        private readonly ConfigServiceInterface $configService,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
    }

    // Builds the recurring message for an expression with "#" placeholders to spread, one without being used as is
    public function spread(string $expression, object $message, \DateTimeZone | string | null $timezone = null): RecurringMessage
    {
        return RecurringMessage::trigger(
            CronExpressionTrigger::fromSpec($expression, $this->getContext($message), $timezone),
            $message,
        );
    }

    // Placeholders are drawn from install and message, spreading a site's own commands too; a non-Stringable message falls back on its class
    private function getContext(object $message): string
    {
        return $this->getKey() . '|' . ($message instanceof \Stringable ? $message : $message::class);
    }

    // The salt the placeholders are drawn from: its value is never read back, only its being different from one install to the next matters, hence the fallback for a site whose url isn't configured yet
    private function getKey(): string
    {
        return ((string) $this->configService->get('site-url')) ?: $this->projectDir;
    }
}
