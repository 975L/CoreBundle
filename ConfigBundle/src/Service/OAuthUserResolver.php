<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use App\Entity\User;
use c975L\ConfigBundle\Contract\OAuthSignUpInterface;
use c975L\ConfigBundle\Event\UserCreatedEvent;
use c975L\ConfigBundle\Model\OAuthIdentity;
use c975L\ConfigBundle\Model\OAuthResolution;
use c975L\UiBundle\Entity\Form;
use c975L\UiBundle\Entity\FormField;
use c975L\UiBundle\Registry\FormActionRegistry;
use c975L\UiBundle\Repository\FormRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

// Turns a provider-verified address into the account (create, accept or take over), refusing unverified ones as email alone links accounts
class OAuthUserResolver
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly UserCreationNotifier $userCreationNotifier,
        private readonly FormRepository $formRepository,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly FormActionRegistry $formActionRegistry,
        private readonly AccountApprover $accountApprover,
    ) {
    }

    // Says what becomes of an identity, an account to create waiting while the "register" Form has fields to ask (see signUp())
    public function resolve(OAuthIdentity $identity): OAuthResolution
    {
        return $this->resolveAs($identity, false);
    }

    // Creates the first sign-in account from the signUpFields() answers unless refused; an address found meanwhile signs in as resolve() would
    /** @param array<string, mixed> $submittedData */
    public function signUp(OAuthIdentity $identity, array $submittedData): OAuthResolution
    {
        return $this->resolveAs($identity, true, $submittedData);
    }

    // The "register" Form fields a provider first sign-in must answer, in order, none when its action asks nothing (see OAuthSignUpInterface)
    /** @return list<FormField> */
    public function signUpFields(string ...$always): array
    {
        $names = [...$always, ...$this->signUpAction()?->getOAuthFieldNames() ?? []];
        $form = [] === $names ? null : $this->registerForm();
        if (null === $form) {
            return [];
        }

        return array_values(array_filter($form->getFields()->toArray(), static fn (FormField $field): bool => \in_array($field->getName(), $names, true)));
    }

    // The account handed to the application before it is written, with the answers to the fields asked: where to send a visitor it turns down, null otherwise
    /** @param array<string, mixed> $submittedData */
    public function prepareSignUp(User $user, array $submittedData): ?string
    {
        return $this->signUpAction()?->prepareOAuthUser($user, $submittedData);
    }

    // The decision shared by both doors, a new account waiting for its answers until $answered
    /** @param array<string, mixed> $submittedData */
    private function resolveAs(OAuthIdentity $identity, bool $answered, array $submittedData = []): OAuthResolution
    {
        // The condition holding everything else up, checked before anything is read or written
        if (!$identity->emailVerified) {
            return OAuthResolution::refused(OAuthResolution::REASON_EMAIL_NOT_VERIFIED);
        }

        $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $identity->email]);

        if (!$user instanceof User) {
            // A site that closed its registration form closed it to every door, this one included - an account that already exists goes on signing in below
            if (!$this->isRegistrationOpen()) {
                return OAuthResolution::refused(OAuthResolution::REASON_REGISTRATION_CLOSED);
            }

            return $this->createAnswered($identity->email, $answered, $submittedData);
        }

        // Found by an accent-insensitive collation: the provider proved a look-alike address, not the one this account holds
        if (mb_strtolower((string) $user->getEmail()) !== mb_strtolower($identity->email)) {
            return OAuthResolution::refused(OAuthResolution::REASON_EMAIL_NOT_VERIFIED);
        }

        // Confirmed and disabled means awaiting approval or banned; refused here, before the password gets replaced, rather than in UserChecker
        if ($user->isVerified() && !$user->isEnabled()) {
            return OAuthResolution::refused($this->accountApprover->isPending($user) ? OAuthResolution::REASON_APPROVAL_PENDING : OAuthResolution::REASON_ACCOUNT_DISABLED);
        }

        // An account that confirmed its email is its owner's: it's logged in as it stands, its password and roles untouched, so both ways in keep working
        if ($user->isEnabled()) {
            return new OAuthResolution($user);
        }

        return $this->opened($this->takeOver($user), true);
    }

    // A never-confirmed account may be planted with someone else's address, so its password is replaced now the provider has proven ownership
    private function takeOver(User $user): User
    {
        // Registered while approvals are on, it stays closed until an administrator lets it in, written to now that the address is proven
        $awaitsApproval = $this->accountApprover->isPending($user);
        $user->setPassword($this->hashRandomPassword($user));
        $user->setIsVerified(true);
        $user->setIsEnabled(!$awaitsApproval);
        $user->setModification(new \DateTime());

        $this->entityManager->flush();

        // The real owner arrives here, the account becoming usable only now (or at its approval, see AccountApprover::approve()): the squatter who created it never had a welcome to be given
        $this->welcome($user, $awaitsApproval);

        return $user;
    }

    // A new account, once the fields the application asks are answered: waiting for them, then handed to the application which may still turn it down
    /** @param array<string, mixed> $submittedData */
    private function createAnswered(string $email, bool $answered, array $submittedData): OAuthResolution
    {
        $user = new User()->setEmail($email);
        // Pending as soon as the action names a field, even one its Form lost since: the questions page then refuses, never an account created without them
        if (!$answered) {
            return [] === ($this->signUpAction()?->getOAuthFieldNames() ?? []) ? $this->opened($this->create($user, '')) : OAuthResolution::refused(OAuthResolution::REASON_SIGN_UP_PENDING);
        }

        $redirect = $this->prepareSignUp($user, $submittedData);

        return null === $redirect ? $this->opened($this->create($user, AccountApprover::nameFrom($submittedData))) : OAuthResolution::redirected($redirect);
    }

    // The account logged in once open, else told that it waits for an administrator
    private function opened(User $user, bool $passwordReset = false): OAuthResolution
    {
        return $user->isEnabled() ? new OAuthResolution($user, $passwordReset) : OAuthResolution::refused(OAuthResolution::REASON_APPROVAL_PENDING);
    }

    // The account welcomed by UserCreatedEvent once usable; one waiting for approval is put before the administrator instead, the address being already proven
    private function welcome(User $user, bool $awaitsApproval): void
    {
        if ($awaitsApproval) {
            $this->accountApprover->notifyAdministrator($user);

            return;
        }

        $this->eventDispatcher->dispatch(new UserCreatedEvent($user));
    }

    // A verified new address: the account is created verified and enabled, unless the site approves registrations one by one
    private function create(User $user, string $name): User
    {
        $now = new \DateTime();
        $awaitsApproval = $this->accountApprover->isRequired();

        $user->setPassword($this->hashRandomPassword($user));
        $user->setIsVerified(true);
        $user->setIsEnabled(!$awaitsApproval);
        $user->setCreation($now);
        $user->setModification($now);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        // Same owner notification as any registration; its result is ignored so it never fails the visitor's sign-in
        $this->userCreationNotifier->notify($user);

        if ($awaitsApproval) {
            $this->accountApprover->request($user, $name);
        }

        // Last, so a listener that throws can't keep the notification from going out
        $this->welcome($user, $awaitsApproval);

        return $user;
    }

    // The "register" Form's switch, found by its action since the name is editable; an unseeded form counts as closed
    private function isRegistrationOpen(): bool
    {
        return $this->registerForm()?->isEnabled() ?? false;
    }

    private function registerForm(): ?Form
    {
        $form = $this->formRepository->findOneBy(['action' => UserFormSeeder::REGISTER_ACTION]);

        return $form instanceof Form ? $form : null;
    }

    // The application's "register" action when it asks something of a sign-up through a provider
    private function signUpAction(): ?OAuthSignUpInterface
    {
        $action = $this->formActionRegistry->has(UserFormSeeder::REGISTER_ACTION) ? $this->formActionRegistry->get(UserFormSeeder::REGISTER_ACTION) : null;

        return $action instanceof OAuthSignUpInterface ? $action : null;
    }

    // A random unknown password instead of a nullable column, avoiding a migration on every site and null guards; "forgot password" resets it
    private function hashRandomPassword(User $user): string
    {
        return $this->passwordHasher->hashPassword($user, bin2hex(random_bytes(32)));
    }
}
