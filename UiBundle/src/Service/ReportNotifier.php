<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Entity\Report;
use c975L\UiBundle\Model\EmailSendRequest;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Translation\TranslatorInterface;

// Tells the site that a visitor reported a problem, at its own "email-to" address, the visitor's address as the reply-to so answering is one click - nothing is ever sent to that address by the site itself
class ReportNotifier
{
    public function __construct(
        private readonly EmailService $emailService,
        private readonly ConfigServiceInterface $configService,
        private readonly TranslatorInterface $translator,
        // The site's own language, not the visitor's: this goes to the owner
        #[Autowire(param: 'kernel.default_locale')]
        private readonly string $defaultLocale,
    ) {
    }

    // Returns false when EmailService could not send it - the report is stored either way, so the caller is free to ignore the result
    public function notify(Report $report): bool
    {
        return $this->emailService->send(new EmailSendRequest(
            subject: $this->subject(),
            context: [],
            replyTo: $report->getEmail(),
            // Plain text, as every operational email these bundles send: what the visitor typed is never rendered as markup
            text: $this->translator->trans(
                'text.report_submitted_notification',
                [
                    '%label%' => $report->getLabel(),
                    '%where%' => $report->getWhere() ?? '-',
                    '%url%' => $report->getUrl(),
                    '%email%' => $report->getEmail() ?? '-',
                    '%message%' => (string) $report->getMessage(),
                ],
                'ui',
                $this->defaultLocale,
            ),
        ));
    }

    // Prefixed with the site name when one is set, several sites otherwise sending an inbox the very same subject
    private function subject(): string
    {
        $label = $this->translator->trans('label.report_submitted_notification', [], 'ui', $this->defaultLocale);
        $siteName = (string) $this->configService->get('site-name');

        return '' === $siteName ? $label : $siteName . ' - ' . $label;
    }
}
