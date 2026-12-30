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
use c975L\ConfigBundle\Repository\ChildRepository;
use c975L\ConfigBundle\Security\EnabledAccountTrait;
use c975L\UiBundle\Model\EmailSendRequest;
use c975L\UiBundle\Service\EmailService;
use c975L\UiBundle\Service\EmailTemplateRenderer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// Mails a parent the pseudos of the profiles they follow with a reset link; hashed passwords cannot be told
class ChildRecoveryMailer
{
    use EnabledAccountTrait;

    // The email, composed in the back office (see UserFormSeeder)
    public const string EMAIL_TEMPLATE = 'child_recovery';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ChildRepository $childRepository,
        private readonly EmailTemplateRenderer $emailTemplateRenderer,
        private readonly EmailService $emailService,
        private readonly ConfigServiceInterface $configService,
        private readonly TranslatorInterface $translator,
        private readonly LocalizedUrlGenerator $localizedUrl,
    ) {
    }

    // Nothing sent to an address holding no account, one switched off, or no profile, the caller being told nothing of it
    public function send(string $email): void
    {
        $parent = '' === $email ? null : $this->entityManager->getRepository(UserInterface::class)->findOneBy(['email' => $email]);
        if (!$parent instanceof UserInterface || !self::isEnabled($parent)) {
            return;
        }

        $children = $this->childRepository->findByParent($parent);
        if ([] === $children) {
            return;
        }

        $locale = $this->translator->getLocale();
        $html = $this->emailTemplateRenderer->renderNamed(self::EMAIL_TEMPLATE, [
            'pseudos' => implode(', ', array_map(static fn (Child $child): string => (string) $child->getPseudo(), $children)),
            'children_url' => $this->localizedUrl->path('config_children', locale: $locale, referenceType: UrlGeneratorInterface::ABSOLUTE_URL),
        ], $locale);
        if (null === $html) {
            return;
        }

        // To the address the account holds, never the one typed: an accent-insensitive collation finds an account from a look-alike address
        $this->emailService->send(new EmailSendRequest(
            subject: $this->translator->trans('label.child_recovery_subject', ['%site%' => (string) $this->configService->get('site-name')], 'config', $locale),
            context: [],
            html: $html,
            to: $parent->getUserIdentifier(),
            wrapLayout: false,
        ));
    }
}
