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
use c975L\ConfigBundle\Entity\AccountApproval;
use c975L\ConfigBundle\Event\UserApprovedEvent;
use c975L\ConfigBundle\Event\UserCreatedEvent;
use c975L\UiBundle\Model\EmailSendRequest;
use c975L\UiBundle\Service\EmailService;
use c975L\UiBundle\Service\EmailTemplateRenderer;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// Registrations approved one by one, when "site-registration-approval" is on: the account is kept closed once its address is confirmed, the administrator is written to with a button letting it in, and the member is told once it is
class AccountApprover
{
    // The admin-editable EmailTemplates these emails are composed of, seeded by UserFormSeeder
    public const string REQUEST_TEMPLATE = 'account_approval_request';

    public const string APPROVED_TEMPLATE = 'account_approved';

    public const string ROUTE = 'config_account_approve';

    // How long the button of the administrator's email works
    private const string LINK_LIFETIME = 'P14D';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ConfigServiceInterface $configService,
        private readonly EmailService $emailService,
        private readonly EmailTemplateRenderer $emailTemplateRenderer,
        private readonly UriSigner $uriSigner,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly TranslatorInterface $translator,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly ClockInterface $clock,
    ) {
    }

    public function isRequired(): bool
    {
        return $this->configService->getBool($this->configService->get('site-registration-approval'));
    }

    // The name an administrator reads, from the optional "firstname" and "lastname" fields of a sign-up
    /** @param array<string, mixed> $submittedData */
    public static function nameFrom(array $submittedData): string
    {
        return trim(implode(' ', array_filter([$submittedData['firstname'] ?? null, $submittedData['lastname'] ?? null], is_string(...))));
    }

    // A new account put on the list, under the name its visitor gave, nothing done when approvals are off
    public function request(UserInterface $user, ?string $name): void
    {
        if (!$this->isRequired() || null !== $this->approval($user)) {
            return;
        }

        $name = trim((string) $name);
        $this->entityManager->persist(new AccountApproval($user, '' === $name ? null : mb_substr($name, 0, 255), $this->clock->now()));
        $this->entityManager->flush();
    }

    // Whether the account still waits for an administrator
    public function isPending(UserInterface $user): bool
    {
        return true === $this->approval($user)?->isPending();
    }

    // The administrator written to, once, with the name and address of whoever asks and a button letting them in: sent when the address is confirmed, so that a stranger's address typed in the form never reaches them
    public function notifyAdministrator(UserInterface $user): bool
    {
        $approval = $this->approval($user);
        $to = trim((string) $this->configService->get('email-to'));
        if (null === $approval || !$approval->isPending() || null !== $approval->getNotifiedAt() || '' === $to) {
            return false;
        }

        $approveUrl = $this->uriSigner->sign(
            $this->urlGenerator->generate(self::ROUTE, ['id' => $user->getId()], UrlGeneratorInterface::ABSOLUTE_URL),
            new \DateInterval(self::LINK_LIFETIME)
        );
        $sent = $this->send(self::REQUEST_TEMPLATE, 'label.account_approval_request_subject', $to, [
            'name' => $approval->getName() ?? '',
            'email' => $user->getUserIdentifier(),
            'approve_url' => $approveUrl,
        ]);
        if ($sent) {
            $approval->setNotifiedAt($this->clock->now());
            $this->entityManager->flush();
        }

        return $sent;
    }

    // The account let in: opened once its address is confirmed, its member told, the apps told by UserApprovedEvent, and welcomed by UserCreatedEvent when it becomes usable here rather than at its confirmation. False when it was not waiting
    public function approve(UserInterface $user): bool
    {
        $approval = $this->approval($user);
        if (null === $approval || !$approval->isPending()) {
            return false;
        }

        $approval->setApprovedAt($this->clock->now());
        $verified = method_exists($user, 'isVerified') && $user->isVerified();
        if ($verified && method_exists($user, 'setIsEnabled')) {
            $user->setIsEnabled(true);
        }
        $this->entityManager->flush();

        $this->send(self::APPROVED_TEMPLATE, 'label.account_approved_subject', $user->getUserIdentifier(), [
            'login_url' => $this->urlGenerator->generate('app_login', [], UrlGeneratorInterface::ABSOLUTE_URL),
        ]);
        if ($verified) {
            $this->eventDispatcher->dispatch(new UserCreatedEvent($user));
        }
        $this->eventDispatcher->dispatch(new UserApprovedEvent($user));

        return true;
    }

    // The request of an account, none when it never asked
    public function approval(UserInterface $user): ?AccountApproval
    {
        return null !== $user->getId() ? $this->entityManager->getRepository(AccountApproval::class)->findOneBy(['user' => $user]) : null;
    }

    // An email composed from its admin-editable template, false when the template was renamed or deleted from the back office
    /** @param array<string, string> $variables */
    private function send(string $template, string $subjectKey, string $to, array $variables): bool
    {
        $html = $this->emailTemplateRenderer->renderNamed($template, $variables);
        if (null === $html) {
            return false;
        }

        return $this->emailService->send(new EmailSendRequest(
            subject: $this->configService->get('site-name') . ' - ' . $this->translator->trans($subjectKey, [], 'config'),
            context: [],
            html: $html,
            to: $to,
        ));
    }
}
