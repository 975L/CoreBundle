<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Command;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\MessengerFailedMessageService;
use c975L\UiBundle\Model\EmailSendRequest;
use c975L\UiBundle\Service\EmailService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

// Purges old failed Messenger messages and e-mails one digest per new batch of important failures
/**
 * @author Laurent Marquet <laurent.marquet@laposte.net>
 * @copyright 2026 975L <contact@975l.com>
 */
#[AsCommand(
    name: 'c975l:config:messenger-cleanup',
    description: 'Purges old failed Messenger messages and alerts on new important ones'
)]
class MessengerCleanupCommand extends Command
{
    private const int DEFAULT_RETENTION_DAYS = 30;

    public function __construct(
        private readonly MessengerFailedMessageService $messengerFailedMessageService,
        private readonly ConfigServiceInterface $configService,
        private readonly EmailService $emailService,
        private readonly ParameterBagInterface $parameterBag,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $stats = $this->cleanup();

        // Fails when an owed digest is not sent, so the scheduler notices, an unset mailto being no failure
        $failed = $stats['newImportant'] > 0 && $stats['mailto'] && !$stats['alerted'];

        if ($failed) {
            $io->warning(sprintf('The digest could not be sent: %s', $this->emailService->getLastError() ?? 'unknown error'));
        } elseif ($stats['alerted']) {
            $io->note(sprintf('Digest email sent for %d new important failure(s).', $stats['newImportant']));
        }
        $io->success(sprintf('Purged %d message(s) older than the retention period.', $stats['purged']));

        return $failed ? Command::FAILURE : Command::SUCCESS;
    }

    // Purges old failed messages and sends a digest email if new important failures appeared since the last alert; called both by execute() and MessengerFailedController's "purge now" action
    public function cleanup(): array
    {
        $markerFile = $this->parameterBag->get('kernel.project_dir') . '/var/MessengerAlertDateTimeFile';
        $lastAlertTime = file_exists($markerFile) ? filemtime($markerFile) : 0;

        $messages = $this->messengerFailedMessageService->findAll();
        $important = array_filter($messages, fn (array $message) => $message['important']);
        $newImportant = array_filter(
            $important,
            fn (array $message) => $message['createdAt']->getTimestamp() > $lastAlertTime
        );

        $mailto = (string) $this->configService->get('site-messenger-cleanup-mailto');
        $alerted = false;
        if ([] !== $newImportant && '' !== $mailto) {
            // The marker only moves on a digest that actually left: EmailService swallows a transport failure, and touching it anyway would bury the alert for good, the next run finding nothing "new" since it
            $alerted = $this->sendDigest($mailto, $newImportant);
            if ($alerted) {
                touch($markerFile);
            }
        }

        // Only a missing row uses the default, "0" keeping everything, since purgeOlderThan(0) deletes all messages
        $configured = $this->configService->get('site-messenger-cleanup-retention-days');
        $retentionDays = null === $configured ? self::DEFAULT_RETENTION_DAYS : (int) $configured;
        $purged = $retentionDays > 0 ? $this->messengerFailedMessageService->purgeOlderThan($retentionDays) : 0;

        return [
            'purged' => $purged,
            'important' => count($important),
            'newImportant' => count($newImportant),
            'alerted' => $alerted,
            'mailto' => '' !== $mailto,
        ];
    }

    private function sendDigest(string $mailto, array $newImportant): bool
    {
        // Dates come back as UTC from the transport, the digest reads better in the site's own timezone (the back-office listing gets that conversion from Twig)
        $report = '';
        foreach ($newImportant as $message) {
            $report .= sprintf(
                "\n- %s\n  To: %s\n  Subject: %s\n  Error: %s\n",
                $message['createdAt']->setTimezone(new \DateTimeZone(date_default_timezone_get()))->format('Y-m-d H:i:s'),
                $message['to'] ?? '(unknown)',
                $message['subject'] ?? '(unknown)',
                $message['exceptionMessage'] ?? '(unknown)',
            );
        }

        // An alert is replied to its own sender, not to the site's contact form: left null, replyTo would fall back to the public "email-reply-to" config key
        return $this->emailService->send(new EmailSendRequest(
            subject: sprintf('[Messenger] %d new important failure(s)', count($newImportant)),
            context: [],
            from: $this->emailFrom($mailto),
            to: $mailto,
            replyTo: $this->emailFrom($mailto),
            text: "The following messages failed to send and need attention:\n" . $report,
        ));
    }

    // Falls back to the recipient as sender, since an empty one would make EmailService throw and abort the purge
    private function emailFrom(string $mailto): string
    {
        $from = (string) $this->configService->get('email-from');

        return '' !== $from ? $from : $mailto;
    }
}
