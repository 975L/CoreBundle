<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Command;

use c975L\ConfigBundle\Management\BackupPath;
use c975L\ConfigBundle\Management\BackupPathCollector;
use c975L\ConfigBundle\Management\ByteFormatter;
use c975L\ConfigBundle\Management\OffsiteState;
use c975L\ConfigBundle\Management\OffsiteSynchronizer;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

// Mirrors exactly the folders in "mirror" mode to the offsite copy, which must keep its own snapshots; --ack only records an outside pull
/**
 * @author Laurent Marquet <laurent.marquet@laposte.net>
 * @copyright 2026 975L <contact@975l.com>
 */
#[AsCommand(
    name: 'c975l:config:backup:offsite',
    description: 'Mirrors the declared folders to the offsite copy'
)]
class BackupOffsiteCommand extends Command
{
    public function __construct(
        private readonly ParameterBagInterface $parameterBag,
        private readonly BackupPathCollector $pathCollector,
        private readonly OffsiteSynchronizer $offsiteSynchronizer,
        private readonly OffsiteState $offsiteState,
        private readonly ?LoggerInterface $logger = null,
        private readonly ?Connection $connection = null,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('ack', null, InputOption::VALUE_NONE, 'Record that an outside machine has pulled the backups, transferring nothing');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $projectDir = $this->parameterBag->get('kernel.project_dir');

        if ($input->getOption('ack')) {
            $this->offsiteState->recordSuccess($projectDir, ['what' => 'pulled']);
            $io->success('Offsite copy acknowledged.');

            return Command::SUCCESS;
        }

        // Failure if offsite backup cannot run, sites pulled from outside dropping the task and recording with --ack
        $reason = $this->offsiteSynchronizer->getUnavailabilityReason();
        if (null !== $reason) {
            $io->error($reason);

            return Command::FAILURE;
        }

        $paths = $this->pathCollector->getPaths(BackupPath::MODE_MIRROR);
        if (empty($paths)) {
            $io->warning('No folder is declared for mirroring, nothing to send.');

            return Command::SUCCESS;
        }

        $failures = [];

        foreach ($paths as $path) {
            $io->text(sprintf('Mirroring %s', $path));

            $result = $this->offsiteSynchronizer->sync($projectDir . '/' . $path, 'files/' . $path);

            if (!$result['ok']) {
                $failures[] = sprintf('%s: %s', $path, $result['error']);
                $io->error(sprintf('Mirroring %s failed: %s', $path, $result['error']));
            }
        }

        // A mirror may outlast wait_timeout, and the error mail goes through the Doctrine transport: the connection is forced back up first
        $this->connection?->close();

        if (!empty($failures)) {
            $this->offsiteState->recordFailure($projectDir, implode(' | ', $failures), 'mirror');

            // The scheduler only logs the exit code, so the reason has to be logged here to reach the error mail
            $this->logger?->error('Offsite mirror failed: {failures}', ['failures' => implode(' | ', $failures)]);

            return Command::FAILURE;
        }

        $this->offsiteState->recordSuccess($projectDir, array_merge(
            ['what' => 'mirror', 'target' => $this->offsiteSynchronizer->getTarget(), 'paths' => $paths],
            $this->verify($io)
        ));

        $io->success('Offsite mirror completed.');

        return Command::SUCCESS;
    }

    // Reads back from the destination, since rclone exit 0 means accepted, not that files are there
    private function verify(SymfonyStyle $io): array
    {
        $size = $this->offsiteSynchronizer->size('files');
        if (null === $size) {
            return [];
        }

        $io->text(sprintf('Offsite now holds %d files (%s)', $size['count'], ByteFormatter::format($size['bytes'])));

        return ['files' => $size['count'], 'bytes' => $size['bytes']];
    }
}
