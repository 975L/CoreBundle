<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Command;

use c975L\ConfigBundle\Service\ScaffoldInstaller;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

// Re-runnable scaffold install for bundles added to an existing site, idempotent on an unmodified project
#[AsCommand(
    name: 'c975l:scaffold:install',
    description: 'Installs (or refreshes) every installed c975L bundle\'s scaffold files into the project'
)]
class ScaffoldInstallCommand extends Command
{
    public function __construct(
        private readonly ScaffoldInstaller $scaffoldInstaller,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('path', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Restrict the run to these relative paths (--path=src/Scheduler, repeatable), instead of the whole scaffold of every installed bundle')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'List what would be copied and backed up, write nothing')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Overwrite (or delete, for a withdrawn file) the ones this site customized too, backing each one up into existingFiles/ first - narrow it with --path rather than adopting a whole scaffold blind')
        ;
    }

    // Lists customized files with their sources outside the warning block, whose padding would wrap vendor/ paths
    private function reportDiverged(SymfonyStyle $io, array $diverged): void
    {
        if (!$diverged) {
            return;
        }

        $io->warning(sprintf('%d file(s) left untouched: this site customized them, and their scaffold has changed since.', count($diverged)));
        $io->listing(array_map(
            static fn (string $file, string $source): string => $file . "\n  ← " . $source,
            array_keys($diverged),
            $diverged
        ));
        $io->text('Run "c975l:scaffold:diff" to see what each one still lacks, then carry it over or turn it down with --acknowledge (they are not reported again until the scaffold changes anew), or re-run this with --force (narrowed by --path=…) to take the new version and find yours back in existingFiles/.');
        $io->newLine();
    }

    // Names each deleted file, even outside dry run, saying where backups of customized ones under --force are
    private function reportDeleted(SymfonyStyle $io, array $deleted, bool $dryRun, bool $force): void
    {
        if (!$deleted) {
            return;
        }

        $io->text(match (true) {
            $dryRun && $force => 'The scaffold no longer ships these - they would be deleted, any this site customized being backed up into existingFiles/ first:',
            $force => 'The scaffold no longer ships these - deleted, any this site customized having been backed up into existingFiles/:',
            $dryRun => 'The scaffold no longer ships these, and this site never touched them - they would be deleted:',
            default => 'The scaffold no longer ships these, and this site never touched them - deleted:',
        });
        $io->listing($deleted);
    }

    // Names the catalogues taken back, the scaffold still shipping them to the sites offering their language
    private function reportUnoffered(SymfonyStyle $io, array $unoffered, bool $dryRun): void
    {
        if (!$unoffered) {
            return;
        }

        $io->text(sprintf(
            'This site does not offer the language of these ("framework.enabled_locales"), and never touched them - %s:',
            $dryRun ? 'they would be deleted' : 'deleted'
        ));
        $io->listing($unoffered);
    }

    // Same stance as 'diverged' for a file that merely changed: what the site wrote is left in place, the bundle that withdrew it being named so its UPGRADE.md says what replaced it
    private function reportObsolete(SymfonyStyle $io, array $obsolete): void
    {
        if (!$obsolete) {
            return;
        }

        $io->warning(sprintf('%d file(s) the scaffold no longer ships, left in place: this site customized them.', count($obsolete)));
        $io->listing(array_map(
            static fn (string $file, string $bundle): string => $file . "\n  ← withdrawn by " . $bundle,
            array_keys($obsolete),
            $obsolete
        ));
        $io->text('See that bundle\'s UPGRADE.md for what replaces them, then delete them yourself, keep them with "c975l:scaffold:diff --acknowledge" (they are not reported again), or re-run with --force (narrowed by --path=…) to have them deleted and find yours back in existingFiles/.');
        $io->newLine();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool) $input->getOption('dry-run');
        $force = (bool) $input->getOption('force');

        $result = $this->scaffoldInstaller->install($input->getOption('path'), $dryRun, $force);

        // What would be overwritten is the whole point of the dry run, a count alone saying nothing about which files diverged
        if ($dryRun && $result['files']) {
            $io->listing($result['files']);
        }

        $this->reportDiverged($io, $result['diverged']);
        $this->reportDeleted($io, $result['deleted'], $dryRun, $force);
        $this->reportUnoffered($io, $result['unoffered'], $dryRun);
        $this->reportObsolete($io, $result['obsolete']);

        // Backups only happen with --force or deletions, so they are mentioned only when there are some
        $backedUp = $result['backedUp'] > 0
            ? sprintf(
                $dryRun ? ', %d to back up into existingFiles/' : ', %d backed up into existingFiles/',
                $result['backedUp']
            )
            : '';

        // Withdrawn files are the exception rather than the rule too, and a site that has none must not read "0 deleted" for good
        $deletedCount = count($result['deleted']) + count($result['unoffered']);
        $deleted = $deletedCount
            ? sprintf($dryRun ? ', %d to delete' : ', %d deleted', $deletedCount)
            : '';

        $message = sprintf(
            $dryRun
                ? '%d file(s) to copy%s%s, %d already up to date. Nothing was written.'
                : '%d file(s) copied%s%s, %d already up to date.',
            $result['copied'],
            $backedUp,
            $deleted,
            $result['skipped']
        );

        // Non-zero exit for a --path matching nothing, so a typo does not look up to date across a loop of sites
        if ($result['unmatched']) {
            $io->warning($message);
            $io->error(sprintf('No scaffold file matches: %s', implode(', ', $result['unmatched'])));

            return Command::FAILURE;
        }

        $io->success($message);

        $reminder = $this->scaffoldInstaller->themeImportReminder();
        if (null !== $reminder) {
            $io->note($reminder);
        }

        return Command::SUCCESS;
    }
}
