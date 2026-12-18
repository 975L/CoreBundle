<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\UiBundle\Model\EmailSendRequest;
use c975L\UiBundle\Service\EmailService;
use c975L\UiBundle\Service\EmailTemplateRenderer;
use Symfony\Contracts\Translation\TranslatorInterface;

// Tells an account by email that a new device opens it, so that one added by somebody else does not go unnoticed
class PasskeyNotifier
{
    // The email, composed in the back office (see UserFormSeeder)
    public const string EMAIL_TEMPLATE = 'passkey_added';

    public function __construct(
        private readonly EmailService $emailService,
        private readonly EmailTemplateRenderer $emailTemplateRenderer,
        private readonly TranslatorInterface $translator,
    ) {
    }

    // Nothing sent without an address, or when the template was deleted from the back office
    public function notifyAdded(UserInterface $user): void
    {
        $to = method_exists($user, 'getEmail') ? (string) $user->getEmail() : '';
        $html = str_contains($to, '@') ? $this->emailTemplateRenderer->renderNamed(self::EMAIL_TEMPLATE) : null;

        if (null !== $html) {
            $this->emailService->send(new EmailSendRequest(
                subject: $this->translator->trans('label.passkey_added_heading', [], 'config'),
                context: [],
                html: $html,
                to: $to,
            ));
        }
    }
}
