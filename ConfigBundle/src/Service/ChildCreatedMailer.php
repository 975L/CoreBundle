<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use c975L\ConfigBundle\Entity\Child;
use c975L\UiBundle\Model\EmailSendRequest;
use c975L\UiBundle\Service\EmailService;
use c975L\UiBundle\Service\EmailTemplateRenderer;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// A child's profile just created: its summary mailed to the parent (the pseudo and where the child signs in, never the password), and the site told as for a new account (see UserCreationNotifier)
class ChildCreatedMailer
{
    // The email, composed in the back office (see UserFormSeeder)
    public const string EMAIL_TEMPLATE = 'child_created';

    public function __construct(
        private readonly EmailTemplateRenderer $emailTemplateRenderer,
        private readonly EmailService $emailService,
        private readonly ConfigServiceInterface $configService,
        private readonly TranslatorInterface $translator,
        private readonly LocalizedUrlGenerator $localizedUrl,
        private readonly UserCreationNotifier $userCreationNotifier,
    ) {
    }

    // Both emails sent, neither failing the creation: the profile exists once flushed, whatever the mailer answers
    public function send(Child $child, UserInterface $parent): void
    {
        $this->sendSummary($child, $parent);
        $this->userCreationNotifier->notifyChild($child, $parent);
    }

    // The summary in the parent's language, skipped when the template was deleted with nothing declared to fall back on
    private function sendSummary(Child $child, UserInterface $parent): void
    {
        $locale = $this->translator->getLocale();
        $pseudo = (string) $child->getPseudo();
        $html = $this->emailTemplateRenderer->renderNamed(self::EMAIL_TEMPLATE, [
            'pseudo' => $pseudo,
            'login_url' => $this->localizedUrl->path('config_child_login', locale: $locale, referenceType: UrlGeneratorInterface::ABSOLUTE_URL),
        ], $locale);
        if (null === $html) {
            return;
        }

        $this->emailService->send(new EmailSendRequest(
            subject: $this->translator->trans('label.child_created_subject', ['%pseudo%' => $pseudo, '%site%' => (string) $this->configService->get('site-name')], 'config', $locale),
            context: [],
            html: $html,
            to: $parent->getUserIdentifier(),
            wrapLayout: false,
        ));
    }
}
