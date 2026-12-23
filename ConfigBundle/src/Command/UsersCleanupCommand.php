<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Command;

use c975L\ConfigBundle\Contract\InactivityAwareInterface;
use c975L\ConfigBundle\Event\UserAnonymizedEvent;
use c975L\ConfigBundle\Event\UserInactivityEvent;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\InactiveUserFinder;
use c975L\ConfigBundle\Service\LastLoginRecorder;
use c975L\UiBundle\Model\EmailSendRequest;
use c975L\UiBundle\Service\EmailService;
use c975L\UiBundle\Service\EmailTemplateRenderer;
use Doctrine\ORM\EntityManagerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// Warns twice then anonymizes the accounts left unused (GDPR storage limitation), anonymized rather than deleted so the payments, invoices and credits referring to them stay for the accounting retention; "user-inactivity-days" at 0 disables it. Usage: php bin/console c975l:config:users-cleanup
/**
 * @author Laurent Marquet <laurent.marquet@laposte.net>
 * @copyright 2026 975L <contact@975l.com>
 */
#[AsCommand(
    name: 'c975l:config:users-cleanup',
    description: 'Warns twice then anonymizes the accounts left unused'
)]
class UsersCleanupCommand extends Command
{
    // What an unused account gets on a run
    private const string FIRST_NOTICE = 'first_notice';
    private const string FINAL_NOTICE = 'final_notice';
    private const string ANONYMIZE = 'anonymize';

    // The admin-editable EmailTemplate of the notice, declared by UserFormSeeder
    public const string EMAIL_TEMPLATE = 'account_inactivity_notice';

    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly EmailService $emailService,
        private readonly EmailTemplateRenderer $emailTemplateRenderer,
        private readonly EntityManagerInterface $entityManager,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly InactiveUserFinder $inactiveUserFinder,
        private readonly LastLoginRecorder $lastLoginRecorder,
        private readonly TranslatorInterface $translator,
        private readonly UrlGeneratorInterface $urlGenerator,
        #[Autowire(param: 'kernel.default_locale')]
        private readonly string $locale,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $days = (int) $this->configService->get('user-inactivity-days');
        if ($days <= 0) {
            $io->note('"user-inactivity-days" is 0, inactive accounts are kept.');

            return Command::SUCCESS;
        }

        // Shipped to every site, including those whose User doesn't track its inactivity yet
        if (!$this->inactiveUserFinder->isSupported()) {
            $io->note('The User entity does not implement InactivityAwareInterface, nothing to clean.');

            return Command::SUCCESS;
        }

        // A notice as long as the inactivity itself would warn every account, including those just created
        $noticeDays = max(0, (int) $this->configService->get('user-inactivity-notice-days'));
        if ($noticeDays >= $days) {
            $io->error('"user-inactivity-notice-days" must be lower than "user-inactivity-days".');

            return Command::FAILURE;
        }

        $this->inactiveUserFinder->startMissingClocks();

        // An earlier notice at 0, or not between the final one and the inactivity itself, leaves the final notice alone
        $firstNoticeDays = (int) $this->configService->get('user-inactivity-first-notice-days');
        if ($firstNoticeDays <= $noticeDays || $firstNoticeDays >= $days) {
            $firstNoticeDays = $noticeDays;
        }

        // Each account written down before the next one, an email already sent not being sent again should the run stop
        $now = new \DateTimeImmutable();
        $counts = [self::FIRST_NOTICE => 0, self::FINAL_NOTICE => 0, self::ANONYMIZE => 0];
        foreach ($this->inactiveUserFinder->findUnusedSince($now->modify('-' . ($days - $firstNoticeDays) . ' days')) as $user) {
            $step = $this->stepOf($user, $days, $noticeDays, $now);
            if (null !== $step && $this->process($user, $step, $days, $noticeDays, $now)) {
                ++$counts[$step];
            }
        }

        $io->success(sprintf('%d account(s) warned, %d anonymized.', $counts[self::FIRST_NOTICE] + $counts[self::FINAL_NOTICE], $counts[self::ANONYMIZE]));

        return Command::SUCCESS;
    }

    // What an account already past its first notice's date gets now: never anonymized before the final notice has run its whole length, a disabled one being unable to log in and so never warned
    private function stepOf(InactivityAwareInterface $user, int $days, int $noticeDays, \DateTimeImmutable $now): ?string
    {
        $lastLogin = \DateTimeImmutable::createFromInterface($user->getLastLogin() ?? $now);
        $isOver = $lastLogin->modify('+' . $days . ' days') < $now;
        if (!$user->isEnabled()) {
            return $isOver ? self::ANONYMIZE : null;
        }

        // A notice sent from that date on is the final one, an earlier one the first
        $finalNoticeDate = $lastLogin->modify('+' . ($days - $noticeDays) . ' days');
        $noticeSentAt = $user->getInactivityNoticeSentAt();
        if (null !== $noticeSentAt && $noticeSentAt >= $finalNoticeDate) {
            return $isOver && $noticeSentAt < $now->modify('-' . $noticeDays . ' days') ? self::ANONYMIZE : null;
        }

        if ($finalNoticeDate < $now) {
            return self::FINAL_NOTICE;
        }

        return null === $noticeSentAt ? self::FIRST_NOTICE : null;
    }

    // Gives an account what its step says, unless a listener keeps it, false when nothing was done
    private function process(InactivityAwareInterface $user, string $step, int $days, int $noticeDays, \DateTimeImmutable $now): bool
    {
        $event = new UserInactivityEvent($user);
        $this->eventDispatcher->dispatch($event);
        if ($event->isKept()) {
            $this->lastLoginRecorder->record($user);

            return false;
        }

        if (self::ANONYMIZE === $step) {
            $email = $user->getEmail();
            $user->anonymize();
            $this->eventDispatcher->dispatch(new UserAnonymizedEvent($user, $email));
            $this->entityManager->flush();

            return true;
        }

        // The date the account is really anonymized at the earliest, later than the limit when the final notice is late
        $deadline = max(
            \DateTimeImmutable::createFromInterface($user->getLastLogin() ?? $now)->modify('+' . $days . ' days'),
            $now->modify('+' . $noticeDays . ' days'),
        );
        if (!$this->notify($user, $step, $deadline, $event->getConsequences())) {
            return false;
        }

        // Written down only once the email has left
        $user->setInactivityNoticeSentAt($now);
        $this->entityManager->flush();

        return true;
    }

    // Sends a notice, false when the template was deleted from the back-office or the email could not leave. The consequences go with the deadline, a variable the template already stored on every site holds
    /** @param list<string> $consequences */
    private function notify(InactivityAwareInterface $user, string $step, \DateTimeImmutable $deadline, array $consequences): bool
    {
        $html = $this->emailTemplateRenderer->renderNamed(self::EMAIL_TEMPLATE, [
            'login_url' => rtrim((string) $this->configService->get('site-url'), '/') . $this->urlGenerator->generate('app_login'),
            'deadline' => implode(' ', [$this->translator->trans('text.account_inactivity_deadline', ['%date%' => $deadline->format('d/m/Y')], 'config', $this->locale), ...$consequences]),
        ], $this->locale);

        if (null === $html || null === $user->getEmail()) {
            return false;
        }

        return $this->emailService->send(new EmailSendRequest(
            subject: $this->translator->trans(self::FINAL_NOTICE === $step ? 'label.account_inactivity_final_subject' : 'label.account_inactivity_subject', [], 'config', $this->locale),
            context: [],
            html: $html,
            to: $user->getEmail(),
        ));
    }
}
