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
use c975L\ConfigBundle\Entity\Child;
use c975L\ConfigBundle\Entity\ChildInvitation;
use c975L\ConfigBundle\Repository\ChildInvitationRepository;
use c975L\UiBundle\Model\EmailSendRequest;
use c975L\UiBundle\Service\EmailService;
use c975L\UiBundle\Service\EmailTemplateRenderer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// Another parent invited to follow a child's profile: the invitation kept under the hash of its token and mailed to the address given, then accepted by the account holding that very address, which becomes a parent of the profile
class ChildInvitationService
{
    // The email, composed in the back office (see UserFormSeeder)
    public const string EMAIL_TEMPLATE = 'child_invitation';

    public const string STATE_VALID = 'valid';
    public const string STATE_INVALID = 'invalid';
    public const string STATE_PARENT = 'parent';
    public const string STATE_OTHER = 'other';

    public function __construct(
        private readonly ChildInvitationRepository $invitationRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly EmailTemplateRenderer $emailTemplateRenderer,
        private readonly EmailService $emailService,
        private readonly ConfigServiceInterface $configService,
        private readonly TranslatorInterface $translator,
        private readonly LocalizedUrlGenerator $localizedUrl,
    ) {
    }

    // A new invitation mailed to the address, one sent before to it for the same profile replaced; the link carries the token alone, its hash only being kept
    public function invite(Child $child, string $email, UserInterface $inviter): void
    {
        foreach ($this->invitationRepository->findBy(['child' => $child, 'email' => mb_strtolower(trim($email))]) as $previous) {
            $this->entityManager->remove($previous);
        }
        $token = bin2hex(random_bytes(32));
        $invitation = new ChildInvitation()
            ->setChild($child)
            ->setEmail($email)
            ->setTokenHash(hash('sha256', $token))
            ->setExpiresAt(new \DateTimeImmutable(ChildInvitation::VALIDITY));
        $this->entityManager->persist($invitation);
        $this->entityManager->flush();

        $locale = $this->translator->getLocale();
        $html = $this->emailTemplateRenderer->renderNamed(self::EMAIL_TEMPLATE, [
            'parent' => $inviter->getUserIdentifier(),
            'pseudo' => (string) $child->getPseudo(),
            'invitation_url' => $this->localizedUrl->path('config_child_invitation', ['token' => $token], locale: $locale, referenceType: UrlGeneratorInterface::ABSOLUTE_URL),
        ], $locale) ?? throw new \LogicException(sprintf('No email template named "%s" is declared or stored, so this email has no body to send.', self::EMAIL_TEMPLATE));

        $this->emailService->send(new EmailSendRequest(
            subject: $this->translator->trans('label.child_invitation_subject', ['%pseudo%' => $child->getPseudo(), '%site%' => (string) $this->configService->get('site-name')], 'config', $locale),
            context: [],
            html: $html,
            to: $invitation->getEmail(),
            wrapLayout: false,
        ));
    }

    // What an invitation's link offers the account opening it: to accept it, nothing once used up or out of date, nothing more to a parent of the profile already, nothing to an account holding another address than the one it was sent to
    public function state(?ChildInvitation $invitation, UserInterface $user): string
    {
        return match (true) {
            null === $invitation || !$invitation->isValid() => self::STATE_INVALID,
            true === $invitation->getChild()?->hasParent($user) => self::STATE_PARENT,
            mb_strtolower($user->getUserIdentifier()) !== $invitation->getEmail() => self::STATE_OTHER,
            default => self::STATE_VALID,
        };
    }

    // The account made a parent of the profile, the invitation used up
    public function accept(ChildInvitation $invitation, UserInterface $user): void
    {
        $invitation->getChild()?->addCoParent($user);
        $this->entityManager->remove($invitation);
        $this->entityManager->flush();
    }
}
