<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\UserRepository;
use c975L\ConfigBundle\Service\AccountApprover;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\EmailVerifier;
use c975L\ConfigBundle\Service\UserRegistrar;
use c975L\UiBundle\Contract\FormActionInterface;
use c975L\UiBundle\Contract\RequiresAnonymousInterface;
use c975L\UiBundle\Entity\Form;
use Symfony\Contracts\Translation\TranslatorInterface;

// Form action "register" for the generic form block, auto-registered by ProviderPass, anonymous visitors only
class RegisterFormAction implements FormActionInterface, RequiresAnonymousInterface
{
    // What the email column of App\Entity\User holds
    private const int EMAIL_MAX_LENGTH = 180;

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly UserRegistrar $userRegistrar,
        private readonly EmailVerifier $emailVerifier,
        private readonly ConfigServiceInterface $configService,
        private readonly TranslatorInterface $translator,
        private readonly AccountApprover $accountApprover,
    ) {
    }

    public function getKey(): string
    {
        return 'register';
    }

    // $submittedData keyed by FormField::getName() - "email"/"plainPassword"/"cgu". CGU's own required-checkbox constraint is already enforced generically by FormSubmissionType, nothing to check here.
    public function handle(Form $form, array $submittedData): bool
    {
        $email = $this->requireField($submittedData, 'email');
        $plainPassword = $this->requireField($submittedData, 'plainPassword');

        // The generic form checks the format of the address, not the length its column holds
        if (mb_strlen($email) > self::EMAIL_MAX_LENGTH) {
            return false;
        }

        // Silently succeed without creating anything - same "never reveal" stance as password-reset, avoids leaking which emails are already registered
        $existing = $this->userRepository->findOneBy(['email' => $email]);
        if (null !== $existing) {
            // Resends links only to unverified accounts, never re-hashing passwords, answering true even within the cooldown
            if (!$existing->isVerified()) {
                $this->emailVerifier->sendEmailConfirmation(
                    'app_verify_email',
                    $existing,
                    $this->confirmationSubject(),
                    (string) $existing->getEmail(),
                );
            }

            return true;
        }

        $user = new User()->setEmail($email);

        // Registration succeeds as soon as the account is persisted: register() returns void on purpose, an undelivered confirmation email leaving a usable account the visitor can ask a new email for
        $this->userRegistrar->register(
            $user,
            $plainPassword,
            'app_verify_email',
            $this->confirmationSubject(),
            (string) $user->getEmail(),
        );

        // On a site approving registrations one by one, the account waits for an administrator, who will read the name given here: optional fields an administrator adds to the form, "firstname" and "lastname"
        $this->accountApprover->request($user, AccountApprover::nameFrom($submittedData));

        return true;
    }

    // Shared by both paths, a first confirmation and a new one being the same email to the visitor
    private function confirmationSubject(): string
    {
        return $this->configService->get('site-name') . ' - ' . $this->translator->trans('label.confirm_your_email', [], 'config');
    }

    // LogicException when a back office edit removed a register field, instead of a silent TypeError 500
    /** @param array<string, mixed> $submittedData */
    private function requireField(array $submittedData, string $name): string
    {
        if (!is_string($submittedData[$name] ?? null)) {
            throw new \LogicException(sprintf('The "register" form must keep a field named "%s"; restore it in the back-office, accounts cannot be created without it.', $name));
        }

        return $submittedData[$name];
    }
}
