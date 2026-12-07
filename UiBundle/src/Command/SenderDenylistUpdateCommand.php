<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Command;

use c975L\UiBundle\Service\SenderDenylist;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

// Downloads the community list of throwaway e-mail domains the public forms refuse (see SenderDenylist), scheduled nightly. Run again it only replaces the file with the same list
#[AsCommand(name: 'c975l:ui:sender-denylist:update', description: 'Downloads the community list of throwaway e-mail domains the public forms refuse')]
class SenderDenylistUpdateCommand extends Command
{
    public function __construct(
        private readonly SenderDenylist $senderDenylist,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        // The source down leaves yesterday's list in place, a warning rather than a failed run: a third party's outage is nothing the site can fix, and the next night tries again
        try {
            $count = $this->senderDenylist->download();
        } catch (\Throwable $e) {
            $io->warning($e->getMessage());

            return Command::SUCCESS;
        }

        if (null === $count) {
            $io->note('The "form-sender-denylist-source" config names no source, so this site keeps its list by hand - nothing to do.');

            return Command::SUCCESS;
        }

        $io->success(sprintf('%d domain(s) refused by the public forms.', $count));

        return Command::SUCCESS;
    }
}
