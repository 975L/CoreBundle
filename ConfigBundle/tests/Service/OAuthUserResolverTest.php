<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Service;

use App\Entity\User;
use c975L\ConfigBundle\Contract\OAuthSignUpInterface;
use c975L\ConfigBundle\Event\UserCreatedEvent;
use c975L\ConfigBundle\Model\OAuthIdentity;
use c975L\ConfigBundle\Model\OAuthResolution;
use c975L\ConfigBundle\Service\AccountApprover;
use c975L\ConfigBundle\Service\OAuthUserResolver;
use c975L\ConfigBundle\Service\UserCreationNotifier;
use c975L\UiBundle\Contract\FormActionInterface;
use c975L\UiBundle\Entity\Form;
use c975L\UiBundle\Entity\FormField;
use c975L\UiBundle\Registry\FormActionRegistry;
use c975L\UiBundle\Repository\FormRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\User\UserInterface;

// The ways an OAuth identity can end: created, accepted, taken over, refused
class OAuthUserResolverTest extends TestCase
{
    private function createEntityManager(?User $existing, ?array &$persisted = null, ?int &$flushes = null): EntityManagerInterface
    {
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findOneBy')->willReturn($existing);

        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($repository);
        $entityManager->method('persist')->willReturnCallback(static function (object $entity) use (&$persisted): void {
            $persisted[] = $entity;
        });
        $entityManager->method('flush')->willReturnCallback(static function () use (&$flushes): void {
            ++$flushes;
        });

        return $entityManager;
    }

    private function createFormRepository(bool $registrationOpen = true, bool $seeded = true): FormRepository
    {
        $formRepository = $this->createStub(FormRepository::class);
        $formRepository->method('findOneBy')->willReturn($seeded ? new Form()->setEnabled($registrationOpen) : null);

        return $formRepository;
    }

    private function createNotifier(?array &$notified = null): UserCreationNotifier
    {
        $notifier = $this->createStub(UserCreationNotifier::class);
        $notifier->method('notify')->willReturnCallback(static function (object $user) use (&$notified): bool {
            $notified[] = $user;

            return true;
        });

        return $notifier;
    }

    private function createEventDispatcher(?array &$dispatched = null): EventDispatcherInterface
    {
        $eventDispatcher = $this->createStub(EventDispatcherInterface::class);
        $eventDispatcher->method('dispatch')->willReturnCallback(static function (object $event) use (&$dispatched): object {
            $dispatched[] = $event;

            return $event;
        });

        return $eventDispatcher;
    }

    // Hashes to something recognisable, and keeps what it was given so a test can tell two random passwords apart
    private function createPasswordHasher(?array &$hashed = null): UserPasswordHasherInterface
    {
        $passwordHasher = $this->createStub(UserPasswordHasherInterface::class);
        $passwordHasher->method('hashPassword')->willReturnCallback(static function (object $user, string $plain) use (&$hashed): string {
            $hashed[] = $plain;

            return 'hashed-' . $plain;
        });

        return $passwordHasher;
    }

    public function testAnAddressNobodyHoldsYetCreatesAVerifiedAndEnabledAccount(): void
    {
        $persisted = [];
        $flushes = 0;
        $resolver = new OAuthUserResolver($this->createEntityManager(null, $persisted, $flushes), $this->createPasswordHasher(), $this->createNotifier(), $this->createFormRepository(), $this->createEventDispatcher(), new FormActionRegistry(), $this->createStub(AccountApprover::class));

        $resolution = $resolver->resolve(new OAuthIdentity('visitor@example.test', true));

        $this->assertInstanceOf(User::class, $resolution->user);
        $this->assertSame([$resolution->user], $persisted);
        $this->assertSame(1, $flushes);
        $this->assertSame('visitor@example.test', $resolution->user->getEmail());
        // UserChecker refuses a disabled account before even checking a password: created any other way, the account couldn't log in on the very request that created it
        $this->assertTrue($resolution->user->isVerified());
        $this->assertTrue($resolution->user->isEnabled());
        $this->assertNotNull($resolution->user->getCreation());
        $this->assertFalse($resolution->passwordReset);
    }

    // Nobody knows the password, "forgot password" gives one; filled rather than null to avoid migrations and guards
    public function testACreatedAccountCarriesARandomPassword(): void
    {
        $hashed = [];
        $resolver = new OAuthUserResolver($this->createEntityManager(null), $this->createPasswordHasher($hashed), $this->createNotifier(), $this->createFormRepository(), $this->createEventDispatcher(), new FormActionRegistry(), $this->createStub(AccountApprover::class));

        $first = $resolver->resolve(new OAuthIdentity('visitor@example.test', true));
        $second = $resolver->resolve(new OAuthIdentity('other@example.test', true));

        $this->assertCount(2, $hashed);
        $this->assertNotSame($hashed[0], $hashed[1]);
        $this->assertSame('hashed-' . $hashed[0], $first->user?->getPassword());
        $this->assertSame('hashed-' . $hashed[1], $second->user?->getPassword());
    }

    // An account is an account whichever door it came through: the owner hears about a Google sign-up exactly as they hear about a registration (see UserRegistrar)
    public function testACreatedAccountIsAnnouncedToTheSiteOwner(): void
    {
        $notified = [];
        $resolver = new OAuthUserResolver($this->createEntityManager(null), $this->createPasswordHasher(), $this->createNotifier($notified), $this->createFormRepository(), $this->createEventDispatcher(), new FormActionRegistry(), $this->createStub(AccountApprover::class));

        $resolution = $resolver->resolve(new OAuthIdentity('visitor@example.test', true));

        $this->assertSame([$resolution->user], $notified);
    }

    // The app welcomes it the same way too (see UserCreatedEvent)
    public function testACreatedAccountDispatchesUserCreatedEvent(): void
    {
        $dispatched = [];
        $resolver = new OAuthUserResolver($this->createEntityManager(null), $this->createPasswordHasher(), $this->createNotifier(), $this->createFormRepository(), $this->createEventDispatcher($dispatched), new FormActionRegistry(), $this->createStub(AccountApprover::class));

        $resolution = $resolver->resolve(new OAuthIdentity('visitor@example.test', true));

        $this->assertCount(1, $dispatched);
        $this->assertInstanceOf(UserCreatedEvent::class, $dispatched[0]);
        $this->assertSame($resolution->user, $dispatched[0]->user);
    }

    // Last, after the owner's notification: a listener that throws must not keep it from going out
    public function testACreatedAccountIsAnnouncedBeforeBeingWelcomed(): void
    {
        $log = [];
        $resolver = new OAuthUserResolver($this->createEntityManager(null), $this->createPasswordHasher(), $this->createNotifier($log), $this->createFormRepository(), $this->createEventDispatcher($log), new FormActionRegistry(), $this->createStub(AccountApprover::class));

        $resolution = $resolver->resolve(new OAuthIdentity('visitor@example.test', true));

        $this->assertCount(2, $log);
        $this->assertSame($resolution->user, $log[0]);
        $this->assertInstanceOf(UserCreatedEvent::class, $log[1]);
    }

    // Its real owner arrives with the provider, the account becoming usable only now: the welcome is theirs, whoever registered it at the form never having been handed one
    public function testATakenOverAccountDispatchesUserCreatedEvent(): void
    {
        $squatted = new User()->setEmail('visitor@example.test')->setPassword('chosen-by-whoever-registered-it')->setIsVerified(false)->setIsEnabled(false);

        $dispatched = [];
        $resolver = new OAuthUserResolver($this->createEntityManager($squatted), $this->createPasswordHasher(), $this->createNotifier(), $this->createFormRepository(), $this->createEventDispatcher($dispatched), new FormActionRegistry(), $this->createStub(AccountApprover::class));

        $resolver->resolve(new OAuthIdentity('visitor@example.test', true));

        $this->assertCount(1, $dispatched);
        $this->assertInstanceOf(UserCreatedEvent::class, $dispatched[0]);
        $this->assertSame($squatted, $dispatched[0]->user);
    }

    // Nothing was created, so there is nothing to announce - the owner already heard about that account when it was registered
    public function testAnExistingAccountIsNotAnnouncedAgain(): void
    {
        $existing = new User()->setEmail('visitor@example.test')->setPassword('chosen-by-its-owner')->setIsEnabled(true);

        $notified = [];
        $dispatched = [];
        $resolver = new OAuthUserResolver($this->createEntityManager($existing), $this->createPasswordHasher(), $this->createNotifier($notified), $this->createFormRepository(), $this->createEventDispatcher($dispatched), new FormActionRegistry(), $this->createStub(AccountApprover::class));

        $resolver->resolve(new OAuthIdentity('visitor@example.test', true));

        $this->assertSame([], $notified);
        $this->assertSame([], $dispatched);
    }

    // Both ways in keep working: the account is its owner's, and signing in through a provider is not a reason to touch what it holds
    public function testAConfirmedAccountIsLoggedInUntouched(): void
    {
        $existing = new User()
            ->setEmail('visitor@example.test')
            ->setPassword('chosen-by-its-owner')
            ->setRoles(['ROLE_EDITOR'])
            ->setIsVerified(true)
            ->setIsEnabled(true);

        $flushes = 0;
        $resolver = new OAuthUserResolver($this->createEntityManager($existing, flushes: $flushes), $this->createPasswordHasher(), $this->createNotifier(), $this->createFormRepository(), $this->createEventDispatcher(), new FormActionRegistry(), $this->createStub(AccountApprover::class));

        $resolution = $resolver->resolve(new OAuthIdentity('visitor@example.test', true));

        $this->assertSame($existing, $resolution->user);
        $this->assertSame('chosen-by-its-owner', $existing->getPassword());
        $this->assertContains('ROLE_EDITOR', $existing->getRoles());
        $this->assertFalse($resolution->passwordReset);
        $this->assertSame(0, $flushes);
    }

    // Pre-account hijacking: enabling an unconfirmed account would hand it over with a password its creator chose
    public function testAnAccountThatNeverConfirmedItsEmailLosesItsPasswordBeforeBeingEnabled(): void
    {
        $squatted = new User()
            ->setEmail('visitor@example.test')
            ->setPassword('chosen-by-whoever-registered-it')
            ->setIsVerified(false)
            ->setIsEnabled(false);

        $flushes = 0;
        $resolver = new OAuthUserResolver($this->createEntityManager($squatted, flushes: $flushes), $this->createPasswordHasher(), $this->createNotifier(), $this->createFormRepository(), $this->createEventDispatcher(), new FormActionRegistry(), $this->createStub(AccountApprover::class));

        $resolution = $resolver->resolve(new OAuthIdentity('visitor@example.test', true));

        $this->assertSame($squatted, $resolution->user);
        $this->assertNotSame('chosen-by-whoever-registered-it', $squatted->getPassword());
        $this->assertTrue($squatted->isVerified());
        $this->assertTrue($squatted->isEnabled());
        $this->assertSame(1, $flushes);
        // Said to the visitor, whose former password stopped working
        $this->assertTrue($resolution->passwordReset);
    }

    // A ban is the one way an account confirmed once loses "enabled", and a provider's door has to hold it: taking it over would have re-enabled it and handed it back
    public function testABannedAccountIsRefusedWithoutTouchingAnything(): void
    {
        $banned = new User()
            ->setEmail('visitor@example.test')
            ->setPassword('chosen-by-its-owner')
            ->setIsVerified(true)
            ->setIsEnabled(false);

        $persisted = [];
        $flushes = 0;
        $resolver = new OAuthUserResolver($this->createEntityManager($banned, $persisted, $flushes), $this->createPasswordHasher(), $this->createNotifier(), $this->createFormRepository(), $this->createEventDispatcher(), new FormActionRegistry(), $this->createStub(AccountApprover::class));

        $resolution = $resolver->resolve(new OAuthIdentity('visitor@example.test', true));

        $this->assertNull($resolution->user);
        $this->assertSame(OAuthResolution::REASON_ACCOUNT_DISABLED, $resolution->reason);
        $this->assertSame([], $persisted);
        $this->assertSame(0, $flushes);
        $this->assertSame('chosen-by-its-owner', $banned->getPassword());
        $this->assertFalse($banned->isEnabled());
    }

    // Unchecking the "register" Form closes registration to every door: the OAuth one was letting accounts in behind it
    public function testAClosedRegistrationRefusesToCreateAnAccount(): void
    {
        $persisted = [];
        $resolver = new OAuthUserResolver($this->createEntityManager(null, $persisted), $this->createPasswordHasher(), $this->createNotifier(), $this->createFormRepository(registrationOpen: false), $this->createEventDispatcher(), new FormActionRegistry(), $this->createStub(AccountApprover::class));

        $resolution = $resolver->resolve(new OAuthIdentity('visitor@example.test', true));

        $this->assertNull($resolution->user);
        $this->assertSame(OAuthResolution::REASON_REGISTRATION_CLOSED, $resolution->reason);
        $this->assertSame([], $persisted);
    }

    // Closed to new accounts, open to the ones that exist: somebody who registered while it was open goes on signing in
    public function testAClosedRegistrationStillLogsAnExistingAccountIn(): void
    {
        $existing = new User()->setEmail('visitor@example.test')->setPassword('chosen-by-its-owner')->setIsEnabled(true);
        $resolver = new OAuthUserResolver($this->createEntityManager($existing), $this->createPasswordHasher(), $this->createNotifier(), $this->createFormRepository(registrationOpen: false), $this->createEventDispatcher(), new FormActionRegistry(), $this->createStub(AccountApprover::class));

        $this->assertSame($existing, $resolver->resolve(new OAuthIdentity('visitor@example.test', true))->user);
    }

    // An accent-insensitive collation finds the account from a look-alike address, which proves nothing about the one it holds; the case alone changes nothing
    public function testALookAlikeAddressDoesNotOpenTheAccount(): void
    {
        $existing = new User()->setEmail('visitor@example.test')->setPassword('untouched')->setIsVerified(true)->setIsEnabled(true);
        $resolver = new OAuthUserResolver($this->createEntityManager($existing), $this->createPasswordHasher(), $this->createNotifier(), $this->createFormRepository(), $this->createEventDispatcher(), new FormActionRegistry(), $this->createStub(AccountApprover::class));

        $refused = $resolver->resolve(new OAuthIdentity('vísitor@example.test', true));

        $this->assertNull($refused->user);
        $this->assertSame(OAuthResolution::REASON_EMAIL_NOT_VERIFIED, $refused->reason);
        $this->assertSame($existing, $resolver->resolve(new OAuthIdentity('Visitor@example.test', true))->user);
    }

    // The whole safety of linking accounts by email alone: without this, anyone could declare someone else's address at a provider that doesn't check it and be handed their account
    public function testAnUnverifiedAddressIsRefusedWithoutTouchingAnything(): void
    {
        $existing = new User()->setEmail('visitor@example.test')->setPassword('untouched')->setIsEnabled(true);

        $persisted = [];
        $flushes = 0;
        $resolver = new OAuthUserResolver($this->createEntityManager($existing, $persisted, $flushes), $this->createPasswordHasher(), $this->createNotifier(), $this->createFormRepository(), $this->createEventDispatcher(), new FormActionRegistry(), $this->createStub(AccountApprover::class));

        $resolution = $resolver->resolve(new OAuthIdentity('visitor@example.test', false));

        $this->assertNull($resolution->user);
        $this->assertSame(OAuthResolution::REASON_EMAIL_NOT_VERIFIED, $resolution->reason);
        $this->assertSame([], $persisted);
        $this->assertSame(0, $flushes);
        $this->assertSame('untouched', $existing->getPassword());
    }

    // A "register" Form of an email, a password and a date of birth, whose action asks the date of a sign-up through a provider and turns down whoever answers $refusedDate
    private function createSignUpResolver(?string $refusedDate = null, ?array &$persisted = null, ?User $existing = null, ?AccountApprover $accountApprover = null): OAuthUserResolver
    {
        $form = new Form()->setEnabled(true);
        foreach (['email' => FormField::TYPE_EMAIL, 'plainPassword' => FormField::TYPE_PASSWORD_REPEATED, 'birthDate' => FormField::TYPE_DATE] as $name => $type) {
            $form->addField(new FormField()->setName($name)->setType($type));
        }
        $formRepository = $this->createStub(FormRepository::class);
        $formRepository->method('findOneBy')->willReturn($form);

        $action = new readonly class ($refusedDate) implements FormActionInterface, OAuthSignUpInterface {
            public function __construct(private ?string $refusedDate)
            {
            }

            public function getKey(): string
            {
                return 'register';
            }

            public function handle(Form $form, array $submittedData): bool
            {
                return true;
            }

            public function getOAuthFieldNames(): array
            {
                return ['birthDate', 'unknown'];
            }

            public function prepareOAuthUser(UserInterface $user, array $submittedData): ?string
            {
                // The address is already on the account it fills
                return $this->refusedDate === $submittedData['birthDate'] || 'visitor@example.test' !== $user->getUserIdentifier() ? '/item-1' : null;
            }
        };
        $registry = new FormActionRegistry();
        $registry->addProvider($action);

        return new OAuthUserResolver($this->createEntityManager($existing, $persisted), $this->createPasswordHasher(), $this->createNotifier(), $formRepository, $this->createEventDispatcher(), $registry, $accountApprover ?? $this->createStub(AccountApprover::class));
    }

    // An application asking something of a sign-up holds the account back until it is answered, and offers only the fields of its Form it named
    public function testASignUpAskingFieldsCreatesNothingBeforeTheyAreAnswered(): void
    {
        $persisted = [];
        $resolver = $this->createSignUpResolver(null, $persisted);

        $resolution = $resolver->resolve(new OAuthIdentity('visitor@example.test', true));

        $this->assertNull($resolution->user);
        $this->assertSame(OAuthResolution::REASON_SIGN_UP_PENDING, $resolution->reason);
        $this->assertSame([], $persisted);
        $this->assertSame(['birthDate'], array_map(static fn (FormField $field): ?string => $field->getName(), $resolver->signUpFields()));
    }

    // An invitation asks for a password beside those fields, and hands the account to the same application hook
    public function testAnInvitationAsksItsOwnFieldsAndTheApplicationHook(): void
    {
        $resolver = $this->createSignUpResolver('2020-01-01');

        $this->assertEqualsCanonicalizing(['plainPassword', 'birthDate'], array_map(static fn (FormField $field): ?string => $field->getName(), $resolver->signUpFields('plainPassword')));
        $this->assertNull($resolver->prepareSignUp(new User()->setEmail('visitor@example.test'), ['birthDate' => '1980-01-01']));
        $this->assertSame('/item-1', $resolver->prepareSignUp(new User()->setEmail('visitor@example.test'), ['birthDate' => '2020-01-01']));
    }

    // Answered, the account is created as any first sign-in
    public function testAnAnsweredSignUpCreatesTheAccount(): void
    {
        $persisted = [];

        $resolution = $this->createSignUpResolver('2020-01-01', $persisted)->signUp(new OAuthIdentity('visitor@example.test', true), ['birthDate' => '1980-01-01']);

        $this->assertInstanceOf(User::class, $resolution->user);
        $this->assertSame([$resolution->user], $persisted);
        $this->assertTrue($resolution->user->isEnabled());
    }

    // Turned down by the application, nothing is created and the visitor goes where it says
    public function testATurnedDownSignUpCreatesNothing(): void
    {
        $persisted = [];

        $resolution = $this->createSignUpResolver('2020-01-01', $persisted)->signUp(new OAuthIdentity('visitor@example.test', true), ['birthDate' => '2020-01-01']);

        $this->assertNull($resolution->user);
        $this->assertSame('/item-1', $resolution->redirect);
        $this->assertSame([], $persisted);
    }

    // An account that exists asks nothing: it signs in as it stands, also when it appeared while the questions were on screen
    public function testAnExistingAccountSignsInWithoutTheQuestions(): void
    {
        $existing = new User()->setEmail('visitor@example.test')->setIsVerified(true)->setIsEnabled(true);
        $resolver = $this->createSignUpResolver('2020-01-01', existing: $existing);

        $this->assertSame($existing, $resolver->resolve(new OAuthIdentity('visitor@example.test', true))->user);
        $this->assertSame($existing, $resolver->signUp(new OAuthIdentity('visitor@example.test', true), ['birthDate' => '2020-01-01'])->user);
    }

    // A "register" action asking nothing, as the scaffold's, keeps the first sign-in creating its account at once
    public function testAnActionAskingNothingOffersNoField(): void
    {
        $resolver = new OAuthUserResolver($this->createEntityManager(null), $this->createPasswordHasher(), $this->createNotifier(), $this->createFormRepository(), $this->createEventDispatcher(), new FormActionRegistry(), $this->createStub(AccountApprover::class));

        $this->assertSame([], $resolver->signUpFields());
        $this->assertInstanceOf(User::class, $resolver->resolve(new OAuthIdentity('visitor@example.test', true))->user);
    }

    // On a site approving registrations, a first sign-in creates the account closed, puts it on the list under the name answered and writes to the administrator at once, the welcome waiting for the approval
    public function testAnAnsweredSignUpAwaitingApprovalIsCreatedClosed(): void
    {
        $persisted = [];
        $accountApprover = $this->createMock(AccountApprover::class);
        $accountApprover->method('isRequired')->willReturn(true);
        $accountApprover->expects($this->once())->method('request')->with($this->isInstanceOf(User::class), 'Item One');
        $accountApprover->expects($this->once())->method('notifyAdministrator');

        $resolution = $this->createSignUpResolver(null, $persisted, null, $accountApprover)->signUp(new OAuthIdentity('visitor@example.test', true), ['birthDate' => '1980-01-01', 'firstname' => 'Item', 'lastname' => 'One']);

        $this->assertNull($resolution->user);
        $this->assertSame(OAuthResolution::REASON_APPROVAL_PENDING, $resolution->reason);
        $this->assertFalse($persisted[0]->isEnabled());
        $this->assertTrue($persisted[0]->isVerified());
    }

    // A confirmed account waiting for an administrator is told so, not that it was disabled
    public function testAnAccountAwaitingApprovalIsToldSo(): void
    {
        $waiting = new User()->setEmail('visitor@example.test')->setPassword('chosen-by-its-owner')->setIsVerified(true)->setIsEnabled(false);
        $accountApprover = $this->createStub(AccountApprover::class);
        $accountApprover->method('isPending')->willReturn(true);
        $resolver = new OAuthUserResolver($this->createEntityManager($waiting), $this->createPasswordHasher(), $this->createNotifier(), $this->createFormRepository(), $this->createEventDispatcher(), new FormActionRegistry(), $accountApprover);

        $resolution = $resolver->resolve(new OAuthIdentity('visitor@example.test', true));

        $this->assertSame(OAuthResolution::REASON_APPROVAL_PENDING, $resolution->reason);
        $this->assertSame('chosen-by-its-owner', $waiting->getPassword());
    }

    // An account registered while approvals are on, never confirmed, is taken over closed: the administrator is written to, nobody welcomed yet
    public function testATakenOverAccountAwaitingApprovalStaysClosed(): void
    {
        $squatted = new User()->setEmail('visitor@example.test')->setPassword('chosen-by-whoever-registered-it')->setIsVerified(false)->setIsEnabled(false);
        $accountApprover = $this->createMock(AccountApprover::class);
        $accountApprover->method('isPending')->willReturn(true);
        $accountApprover->expects($this->once())->method('notifyAdministrator')->with($squatted);
        $dispatched = [];
        $resolver = new OAuthUserResolver($this->createEntityManager($squatted), $this->createPasswordHasher(), $this->createNotifier(), $this->createFormRepository(), $this->createEventDispatcher($dispatched), new FormActionRegistry(), $accountApprover);

        $resolution = $resolver->resolve(new OAuthIdentity('visitor@example.test', true));

        $this->assertSame(OAuthResolution::REASON_APPROVAL_PENDING, $resolution->reason);
        $this->assertTrue($squatted->isVerified());
        $this->assertFalse($squatted->isEnabled());
        $this->assertNotSame('chosen-by-whoever-registered-it', $squatted->getPassword());
        $this->assertSame([], $dispatched);
    }
}
