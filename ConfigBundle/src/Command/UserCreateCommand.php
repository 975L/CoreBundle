<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Command;

use c975L\ConfigBundle\Service\AdminUserCreator;
use c975L\ConfigBundle\Service\UserFormSeeder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

// Bootstraps the first account without a site foundation or adds an admin, seeding register and reset Forms
#[AsCommand(
    name: 'c975l:config:user-create',
    description: 'Creates an admin user and seeds the account forms it needs'
)]
class UserCreateCommand extends Command
{
    public function __construct(
        private readonly AdminUserCreator $adminUserCreator,
        private readonly UserFormSeeder $userFormSeeder,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('email', null, InputOption::VALUE_REQUIRED, 'Email of the account, asked interactively when omitted')
            ->addOption('password', null, InputOption::VALUE_REQUIRED, 'Password of the account (8 characters minimum), better omitted and typed hidden: an option stays in the shell history')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $email = $input->getOption('email') ?? $io->ask('Email of the administrator', null, static function (?string $answer): string {
            if (!$answer || !filter_var($answer, \FILTER_VALIDATE_EMAIL)) {
                throw new \RuntimeException('Invalid email address.');
            }

            return $answer;
        });

        if (!filter_var($email, \FILTER_VALIDATE_EMAIL)) {
            $io->error('Invalid email address.');

            return Command::FAILURE;
        }

        if ($this->adminUserCreator->exists($email)) {
            $io->warning(sprintf('A user with the email "%s" already exists, creation skipped.', $email));

            return Command::SUCCESS;
        }

        $password = $input->getOption('password') ?? $io->askHidden('Password (8 characters minimum, not shown)', static function (?string $answer): string {
            if (!$answer || \strlen($answer) < 8) {
                throw new \RuntimeException('The password must be at least 8 characters long.');
            }

            return $answer;
        });

        // Typed twice, a typo in a hidden password locking the first administrator out
        if (null === $input->getOption('password') && null !== $password && $password !== $io->askHidden('The same password again')) {
            $io->error('The two passwords differ.');

            return Command::FAILURE;
        }

        if (\strlen((string) $password) < 8) {
            $io->error('The password must be at least 8 characters long.');

            return Command::FAILURE;
        }

        $this->adminUserCreator->create($email, $password);
        $this->userFormSeeder->ensureAll();

        $io->success(sprintf('User "%s" created, account forms in place.', $email));

        return Command::SUCCESS;
    }
}
