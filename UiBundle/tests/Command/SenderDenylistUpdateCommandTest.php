<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Command;

use c975L\UiBundle\Command\SenderDenylistUpdateCommand;
use c975L\UiBundle\Service\SenderDenylist;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class SenderDenylistUpdateCommandTest extends TestCase
{
    private function execute(\Closure $update): CommandTester
    {
        $senderDenylist = $this->createStub(SenderDenylist::class);
        $senderDenylist->method('download')->willReturnCallback($update);

        $tester = new CommandTester(new SenderDenylistUpdateCommand($senderDenylist));
        $tester->execute([]);

        return $tester;
    }

    public function testItReportsHowManyDomainsAreRefused(): void
    {
        $tester = $this->execute(static fn (): int => 12);

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertStringContainsString('12 domain(s)', $tester->getDisplay());
    }

    public function testASiteWithoutSourceHasNothingToDo(): void
    {
        $tester = $this->execute(static fn (): ?int => null);

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertStringContainsString('keeps its list by hand', $tester->getDisplay());
    }

    // A source down is a warning, the scheduled run never failing on a third party's outage
    public function testAFailedDownloadOnlyWarns(): void
    {
        $tester = $this->execute(static fn (): int => throw new \RuntimeException('Source down.'));

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertStringContainsString('Source down.', $tester->getDisplay());
    }
}
