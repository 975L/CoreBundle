<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Command;

use c975L\UiBundle\Registry\EmailTemplateProviderRegistry;
use c975L\UiBundle\Repository\EmailTemplateRepository;
use c975L\UiBundle\Service\FormSeeder;
use c975L\UiBundle\Service\ReportFormSeeder;
use c975L\UiBundle\Service\ReviewFormSeeder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

// Seeds the missing emails and the report and review forms on every deployment, never touching existing or admin-edited ones
#[AsCommand(
    name: 'c975l:ui:email-templates:ensure',
    description: 'Creates the email templates the installed bundles declare and the report and review forms, when the site does not have them yet',
)]
class EmailTemplateEnsureCommand extends Command
{
    public function __construct(
        private readonly EmailTemplateProviderRegistry $emailTemplateProviderRegistry,
        private readonly EmailTemplateRepository $emailTemplateRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly FormSeeder $formSeeder,
        private readonly ReportFormSeeder $reportFormSeeder,
        private readonly ReviewFormSeeder $reviewFormSeeder,
        #[Autowire(param: 'kernel.default_locale')]
        private readonly string $defaultLocale = 'en',
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $adopted = $this->adoptLocalelessRows($io);

        $before = $this->emailTemplateRepository->count([]);

        $backfilled = 0;
        foreach ($this->emailTemplateProviderRegistry->getDeclaredTemplates() as $name => $blocksByLocale) {
            $backfilled += $this->formSeeder->ensureEmailTemplate($name, $blocksByLocale);
        }

        $this->reportFormSeeder->ensure();
        $this->reviewFormSeeder->ensure();
        $this->entityManager->flush();
        // The labels in the site's other languages, once the form's fields have ids
        $this->formSeeder->writeQueuedTranslations();

        $created = $this->emailTemplateRepository->count([]) - $before;

        // Named rather than counted: a template appearing on a site is content its admin will find in the back-office without having asked for it
        if ($created > 0) {
            $io->listing(array_map(
                static fn (object $emailTemplate): string => (string) $emailTemplate,
                $this->emailTemplateRepository->findBy([], ['name' => 'ASC', 'locale' => 'ASC'])
            ));
        }

        // Said rather than left silent: a block appearing in an e-mail a site already sends is something its admin should read here first
        if ($backfilled > 0) {
            $io->text(sprintf('%d block(s) declared since those templates were seeded were added at their end.', $backfilled));
        }

        $io->success(sprintf('%d email template(s) created, %d adopted, %d block(s) backfilled.', $created, $adopted, $backfilled));

        return Command::SUCCESS;
    }

    // Gives language-less EmailTemplate rows the site's language after migration, else seeding would duplicate them; existing language rows are skipped
    private function adoptLocalelessRows(SymfonyStyle $io): int
    {
        $adopted = 0;
        foreach ($this->emailTemplateRepository->findBy(['locale' => '']) as $emailTemplate) {
            if (null !== $this->emailTemplateRepository->findOneBy(['name' => $emailTemplate->getName(), 'locale' => $this->defaultLocale])) {
                $io->warning(sprintf('"%s" has both a version with no language and one in %s: left as it is, since only one of the two can keep that name.', (string) $emailTemplate->getName(), $this->defaultLocale));

                continue;
            }

            $emailTemplate->setLocale($this->defaultLocale);
            ++$adopted;
        }

        if ($adopted > 0) {
            $this->entityManager->flush();
            $io->text(sprintf('%d template(s) written before e-mails had a language are now the %s ones.', $adopted, $this->defaultLocale));
        }

        return $adopted;
    }
}
