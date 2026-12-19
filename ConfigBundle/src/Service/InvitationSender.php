<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use c975L\ConfigBundle\Entity\Invitation;
use c975L\ConfigBundle\Repository\InvitationRepository;
use c975L\UiBundle\Model\EmailSendRequest;
use c975L\UiBundle\Service\EmailService;
use c975L\UiBundle\Service\EmailTemplateRenderer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// Someone invited to enter the site by email: the invitation prepared for what it ties the account to, then kept under the hash of a token only the link mailed carries (see InvitationAccepter for the other end)
class InvitationSender
{
    // The email, composed in the back office (see UserFormSeeder)
    public const string EMAIL_TEMPLATE = 'invitation';

    public function __construct(
        private readonly InvitationRepository $invitationRepository,
        private readonly InvitationTargetRegistry $targetRegistry,
        private readonly EntityManagerInterface $entityManager,
        private readonly EmailTemplateRenderer $emailTemplateRenderer,
        private readonly EmailService $emailService,
        private readonly ConfigServiceInterface $configService,
        private readonly TranslatorInterface $translator,
        private readonly LocalizedUrlGenerator $localizedUrl,
    ) {
    }

    // An invitation not sent yet, tied to the reference of a target when one is named, null when they lead to nothing
    public function prepare(?string $target = null, ?string $reference = null): ?Invitation
    {
        if (null === $target && null === $reference) {
            return new Invitation();
        }

        $subject = $this->targetRegistry->get($target)?->getInvitationSubject((string) $reference);

        return null === $subject ? null : new Invitation()->tieTo((string) $target, (string) $reference, $subject);
    }

    // The invitation kept and mailed with a new link, for the first time or again: the link sent before stops working, as do the ones waiting for the same address and the same reference. False when the email did not leave, the invitation staying in the list to be sent again
    public function send(Invitation $invitation): bool
    {
        foreach ($this->invitationRepository->findBy(['email' => $invitation->getEmail(), 'target' => $invitation->getTarget(), 'reference' => $invitation->getReference()]) as $previous) {
            if ($previous !== $invitation) {
                $this->entityManager->remove($previous);
            }
        }
        $token = bin2hex(random_bytes(32));
        $invitation->setTokenHash(hash('sha256', $token))->setExpiresAt(new \DateTimeImmutable(Invitation::VALIDITY));
        $this->entityManager->persist($invitation);
        $this->entityManager->flush();

        $locale = $this->translator->getLocale();
        $site = (string) $this->configService->get('site-name');
        $html = $this->emailTemplateRenderer->renderNamed(self::EMAIL_TEMPLATE, [
            'site' => $site,
            'invitation_url' => $this->localizedUrl->path('config_invitation', ['token' => $token], locale: $locale, referenceType: UrlGeneratorInterface::ABSOLUTE_URL),
        ], $locale);

        // A template renamed or deleted from the back office leaves no body to send
        return null !== $html && $this->emailService->send(new EmailSendRequest(
            subject: $this->translator->trans('label.invitation_subject', ['%site%' => $site], 'config', $locale),
            context: [],
            html: $html,
            to: $invitation->getEmail(),
        ));
    }
}
