<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Command;

use c975L\UiBundle\Command\ReportPurgeCommand;
use c975L\UiBundle\Repository\ReportRepository;
use c975L\UiBundle\Service\ReportService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

class ReportPurgeCommandTest extends TestCase
{
    // The reports past their retention go, the count said
    public function testTheReportsPastTheirRetentionAreDeleted(): void
    {
        $repository = $this->createMock(ReportRepository::class);
        $repository->expects($this->once())->method('deleteOlderThan')->with($this->callback(static function (\DateTimeImmutable $before): bool {
            $expected = new \DateTimeImmutable(sprintf('-%d days', ReportService::RETENTION_DAYS));

            return abs($expected->getTimestamp() - $before->getTimestamp()) < 60;
        }))->willReturn(3);

        $tester = new CommandTester(new ReportPurgeCommand($repository));

        $this->assertSame(0, $tester->execute([]));
        $this->assertStringContainsString('3 report(s) deleted', $tester->getDisplay());
    }
}
