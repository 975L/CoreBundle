<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Command;

use c975L\UiBundle\Repository\ReportRepository;
use c975L\UiBundle\Service\ReportService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

// Deletes the visitors' reports older than ReportService::RETENTION_DAYS, an address typed in one never kept longer than its treatment needs. Run again it finds nothing to do
#[AsCommand(name: 'c975l:ui:report:purge', description: 'Deletes the visitors\' reports older than a year')]
class ReportPurgeCommand extends Command
{
    public function __construct(
        private readonly ReportRepository $reportRepository,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $deleted = $this->reportRepository->deleteOlderThan(new \DateTimeImmutable(sprintf('-%d days', ReportService::RETENTION_DAYS)));
        new SymfonyStyle($input, $output)->success(sprintf('%d report(s) deleted.', $deleted));

        return Command::SUCCESS;
    }
}
