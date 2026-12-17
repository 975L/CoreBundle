<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Service;

use c975L\ConfigBundle\Event\UserCreatedEvent;
use c975L\ConfigBundle\Security\SignUpTargetPath;
use c975L\ConfigBundle\Service\AccountApprover;
use c975L\ConfigBundle\Service\EmailVerifier;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use c975L\UiBundle\Model\EmailSendRequest;
use c975L\UiBundle\Service\EmailService;
use c975L\UiBundle\Service\EmailTemplateRenderer;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Contracts\Translation\TranslatorInterface;
use SymfonyCasts\Bundle\VerifyEmail\Exception\InvalidSignatureException;
use SymfonyCasts\Bundle\VerifyEmail\Model\VerifyEmailSignatureComponents;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;

// Moved from the app-copied scaffold (previously App\Tests\Security\EmailVerifierTest) alongside the class it tests - see UPGRADE.md
class EmailVerifierTest extends TestCase
{
    private function createTranslator(): TranslatorInterface
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $id): string => $id);

        return $translator;
    }

    // Keeps what it was handed, in the same list the caller may log other calls into, so a test can tell what came first
    private function createEventDispatcher(?array &$dispatched = null): EventDispatcherInterface
    {
        $eventDispatcher = $this->createStub(EventDispatcherInterface::class);
        $eventDispatcher->method('dispatch')->willReturnCallback(static function (object $event) use (&$dispatched): object {
            $dispatched[] = $event;

            return $event;
        });

        return $eventDispatcher;
    }

    // Without a request by default, as from the console: nothing to carry
    private function createSignUpTargetPath(?Request $request = null): SignUpTargetPath
    {
        $requestStack = new RequestStack();
        if (null !== $request) {
            $requestStack->push($request);
        }

        return new SignUpTargetPath($requestStack, $this->createStub(Security::class));
    }

    // The body comes from the admin-editable "account_validation" EmailTemplate, already wrapped in whichever email layout is registered - so it goes out as pre-rendered html, never as a Twig path this bundle would have to own
    public function testSendEmailConfirmationSignsRendersTheTemplateAndSendsThroughEmailService(): void
    {
        $user = new UserStub('user@example.test')->withId(42);

        $signature = new VerifyEmailSignatureComponents(
            new \DateTimeImmutable('+1 hour'),
            'https://example.test/verification/email?signed=1',
            time()
        );

        $verifyEmailHelper = $this->createMock(VerifyEmailHelperInterface::class);
        $verifyEmailHelper->expects($this->once())
            ->method('generateSignature')
            ->with('app_verify_email', '42', 'user@example.test', ['id' => 42])
            ->willReturn($signature);

        $emailTemplateRenderer = $this->createMock(EmailTemplateRenderer::class);
        $emailTemplateRenderer->expects($this->once())
            ->method('renderNamed')
            ->with(EmailVerifier::EMAIL_TEMPLATE, $this->callback(static fn (array $variables): bool => $variables['signed_url'] === $signature->getSignedUrl()
                && str_starts_with($variables['expires_at'], 'text.link_expires_in ')))
            ->willReturn('<html>rendered</html>');

        $emailService = $this->createMock(EmailService::class);
        $emailService->expects($this->once())
            ->method('send')
            ->with($this->callback(static fn (EmailSendRequest $request): bool => 'Confirm your email' === $request->subject
                && '<html>rendered</html>' === $request->html
                && null === $request->template
                && 'user@example.test' === $request->to))
            ->willReturn(true);

        $entityManager = $this->createStub(EntityManagerInterface::class);

        $emailVerifier = new EmailVerifier($verifyEmailHelper, $emailService, $emailTemplateRenderer, $this->createTranslator(), $entityManager, new ArrayAdapter(), $this->createEventDispatcher(), $this->createStub(AccountApprover::class), $this->createSignUpTargetPath());
        $result = $emailVerifier->sendEmailConfirmation('app_verify_email', $user, 'Confirm your email', 'user@example.test');

        $this->assertTrue($result);
    }

    // An admin who renamed or deleted the template gets no email at all rather than an empty one, and the caller is told
    public function testSendEmailConfirmationReturnsFalseWhenTheTemplateIsGone(): void
    {
        $user = new UserStub('user@example.test')->withId(42);

        $verifyEmailHelper = $this->createStub(VerifyEmailHelperInterface::class);
        $verifyEmailHelper->method('generateSignature')->willReturn(new VerifyEmailSignatureComponents(
            new \DateTimeImmutable('+1 hour'),
            'https://example.test/verification/email?signed=1',
            time()
        ));

        $emailTemplateRenderer = $this->createStub(EmailTemplateRenderer::class);
        $emailTemplateRenderer->method('renderNamed')->willReturn(null);

        $emailService = $this->createMock(EmailService::class);
        $emailService->expects($this->never())->method('send');

        $emailVerifier = new EmailVerifier($verifyEmailHelper, $emailService, $emailTemplateRenderer, $this->createTranslator(), $this->createStub(EntityManagerInterface::class), new ArrayAdapter(), $this->createEventDispatcher(), $this->createStub(AccountApprover::class), $this->createSignUpTargetPath());

        $this->assertFalse($emailVerifier->sendEmailConfirmation('app_verify_email', $user, 'Confirm your email', 'user@example.test'));
    }

    // The registration form never says whether an address is already taken, so anyone may post a stranger's and have this email sent to them. The form's rate limiter counts the caller, and a block of IPv6 addresses opens as many buckets as it holds: the mailbox itself is what has to be capped
    public function testTheSameAddressIsNotWrittenToTwiceWithinTheCooldown(): void
    {
        $emailService = $this->createMock(EmailService::class);
        $emailService->expects($this->once())->method('send')->willReturn(true);

        $emailVerifier = $this->createSendingVerifier($emailService);

        $this->assertTrue($emailVerifier->sendEmailConfirmation('app_verify_email', new UserStub('user@example.test')->withId(42), 'Confirm your email', 'user@example.test'));
        $this->assertFalse($emailVerifier->sendEmailConfirmation('app_verify_email', new UserStub('user@example.test')->withId(42), 'Confirm your email', 'user@example.test'));
    }

    // The very same mailbox, spelled another way: a cap opening a bucket per spelling caps nothing at all
    public function testTheCooldownReadsAnAddressWhateverItsCaseAndSpacing(): void
    {
        $emailService = $this->createMock(EmailService::class);
        $emailService->expects($this->once())->method('send')->willReturn(true);

        $emailVerifier = $this->createSendingVerifier($emailService);

        $this->assertTrue($emailVerifier->sendEmailConfirmation('app_verify_email', new UserStub('user@example.test')->withId(42), 'Confirm your email', 'user@example.test'));
        $this->assertFalse($emailVerifier->sendEmailConfirmation('app_verify_email', new UserStub('user@example.test')->withId(42), 'Confirm your email', '  User@Example.TEST '));
    }

    // Another address is another mailbox, and one flood must not silence everybody else's registration
    public function testAnotherAddressIsWrittenToStraightAway(): void
    {
        $emailService = $this->createMock(EmailService::class);
        $emailService->expects($this->exactly(2))->method('send')->willReturn(true);

        $emailVerifier = $this->createSendingVerifier($emailService);

        $this->assertTrue($emailVerifier->sendEmailConfirmation('app_verify_email', new UserStub('user@example.test')->withId(42), 'Confirm your email', 'user@example.test'));
        $this->assertTrue($emailVerifier->sendEmailConfirmation('app_verify_email', new UserStub('other@example.test')->withId(43), 'Confirm your email', 'other@example.test'));
    }

    // A template an administrator renamed sends nothing, and must not lock the address out for an hour on top of it
    public function testATemplateThatIsGoneDoesNotBurnTheCooldown(): void
    {
        $emailTemplateRenderer = $this->createStub(EmailTemplateRenderer::class);
        $emailTemplateRenderer->method('renderNamed')->willReturn(null, '<html>rendered</html>');

        $emailService = $this->createMock(EmailService::class);
        $emailService->expects($this->once())->method('send')->willReturn(true);

        $emailVerifier = new EmailVerifier(
            $this->createSigningHelper(),
            $emailService,
            $emailTemplateRenderer,
            $this->createTranslator(),
            $this->createStub(EntityManagerInterface::class),
            new ArrayAdapter(),
            $this->createEventDispatcher(),
            $this->createStub(AccountApprover::class),
            $this->createSignUpTargetPath(),
        );

        $this->assertFalse($emailVerifier->sendEmailConfirmation('app_verify_email', new UserStub('user@example.test')->withId(42), 'Confirm your email', 'user@example.test'));
        $this->assertTrue($emailVerifier->sendEmailConfirmation('app_verify_email', new UserStub('user@example.test')->withId(42), 'Confirm your email', 'user@example.test'));
    }

    private function createSigningHelper(): VerifyEmailHelperInterface
    {
        $verifyEmailHelper = $this->createStub(VerifyEmailHelperInterface::class);
        $verifyEmailHelper->method('generateSignature')->willReturn(new VerifyEmailSignatureComponents(
            new \DateTimeImmutable('+1 hour'),
            'https://example.test/verification/email?signed=1',
            time()
        ));

        return $verifyEmailHelper;
    }

    // Everything but the email service stubbed to succeed, the cooldown being the only thing these cases are about
    private function createSendingVerifier(EmailService $emailService): EmailVerifier
    {
        $emailTemplateRenderer = $this->createStub(EmailTemplateRenderer::class);
        $emailTemplateRenderer->method('renderNamed')->willReturn('<html>rendered</html>');

        return new EmailVerifier(
            $this->createSigningHelper(),
            $emailService,
            $emailTemplateRenderer,
            $this->createTranslator(),
            $this->createStub(EntityManagerInterface::class),
            new ArrayAdapter(),
            $this->createEventDispatcher(),
            $this->createStub(AccountApprover::class),
            $this->createSignUpTargetPath(),
        );
    }

    // validateEmailConfirmationFromRequest() is only documented via @method on the interface (it lives on the final VerifyEmailHelper class), so PHPUnit's mock generator can't stub it from the interface alone. A hand-written stub can.
    private function createValidatingHelper(Request $request, UserStub $user): VerifyEmailHelperInterface
    {
        return new class ($request, $user) implements VerifyEmailHelperInterface {
            public int $calls = 0;

            public function __construct(
                private readonly Request $expectedRequest,
                private readonly UserStub $expectedUser,
            ) {
            }

            /** @param array<string, mixed> $extraParams */
            public function generateSignature(string $routeName, string $userId, string $userEmail, array $extraParams = []): VerifyEmailSignatureComponents
            {
                throw new \LogicException('Not expected to be called.');
            }

            public function validateEmailConfirmation(string $signedUrl, string $userId, string $userEmail): void
            {
                throw new \LogicException('Not expected to be called.');
            }

            public function validateEmailConfirmationFromRequest(Request $request, string $userId, string $userEmail): void
            {
                Assert::assertSame($this->expectedRequest, $request);
                Assert::assertSame('', $userId);
                Assert::assertSame($this->expectedUser->getUserIdentifier(), $userEmail);
                ++$this->calls;
            }
        };
    }

    public function testHandleEmailConfirmationMarksUserAsVerifiedAndEnabled(): void
    {
        $user = new UserStub('user@example.test');
        $request = Request::create('/verification/email?id=42');
        $verifyEmailHelper = $this->createValidatingHelper($request, $user);

        $emailService = $this->createStub(EmailService::class);

        $log = [];
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('persist')->with($user);
        $entityManager->expects($this->once())->method('flush')->willReturnCallback(static function () use (&$log): void {
            $log[] = 'flush';
        });

        $emailVerifier = new EmailVerifier($verifyEmailHelper, $emailService, $this->createStub(EmailTemplateRenderer::class), $this->createTranslator(), $entityManager, new ArrayAdapter(), $this->createEventDispatcher($log), $this->createStub(AccountApprover::class), $this->createSignUpTargetPath());
        $emailVerifier->handleEmailConfirmation($request, $user);

        $this->assertSame(1, $verifyEmailHelper->calls);
        $this->assertTrue($user->isVerified());
        $this->assertTrue($user->isEnabled());

        // The account becomes usable here, so this is where the app welcomes it (see UserCreatedEvent) - once it is flushed, a listener reading it back finding it confirmed
        $this->assertCount(2, $log);
        $this->assertSame('flush', $log[0]);
        $this->assertInstanceOf(UserCreatedEvent::class, $log[1]);
        $this->assertSame($user, $log[1]->user);
    }

    // On a site approving registrations, a confirmed address keeps the account closed and writes to the administrator once it is flushed
    public function testHandleEmailConfirmationOfAnAccountAwaitingApprovalKeepsItClosed(): void
    {
        $dispatched = [];
        $user = new UserStub('user@example.test');
        $request = Request::create('/verification/email?id=42');

        $log = [];
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('flush')->willReturnCallback(static function () use (&$log): void {
            $log[] = 'flush';
        });
        $accountApprover = $this->createMock(AccountApprover::class);
        $accountApprover->method('isPending')->willReturn(true);
        $accountApprover->expects($this->once())->method('notifyAdministrator')->with($user)->willReturnCallback(static function () use (&$log): bool {
            $log[] = 'notify';

            return true;
        });

        $emailVerifier = new EmailVerifier($this->createValidatingHelper($request, $user), $this->createStub(EmailService::class), $this->createStub(EmailTemplateRenderer::class), $this->createTranslator(), $entityManager, new ArrayAdapter(), $this->createEventDispatcher($dispatched), $accountApprover, $this->createSignUpTargetPath());
        $emailVerifier->handleEmailConfirmation($request, $user);

        // Welcomed by its approval, when it becomes usable (see AccountApprover::approve())
        $this->assertSame([], $dispatched);
        $this->assertTrue($user->isVerified());
        $this->assertFalse($user->isEnabled());
        $this->assertSame(['flush', 'notify'], $log);
    }

    // A link clicked twice confirms nothing new, and must not welcome the same member twice
    public function testHandleEmailConfirmationOfAnAlreadyVerifiedAccountDispatchesNothing(): void
    {
        $user = new UserStub('user@example.test')->setIsVerified(true);
        $request = Request::create('/verification/email?id=42');

        $dispatched = [];
        $emailVerifier = new EmailVerifier($this->createValidatingHelper($request, $user), $this->createStub(EmailService::class), $this->createStub(EmailTemplateRenderer::class), $this->createTranslator(), $this->createStub(EntityManagerInterface::class), new ArrayAdapter(), $this->createEventDispatcher($dispatched), $this->createStub(AccountApprover::class), $this->createSignUpTargetPath());
        $emailVerifier->handleEmailConfirmation($request, $user);

        $this->assertSame([], $dispatched);
    }

    // Where the visitor was heading (the children's profiles a parent signs up for) travels in the signed link, as a path of the site
    public function testSendEmailConfirmationCarriesWhereTheVisitorWasHeading(): void
    {
        $request = Request::create('/register');
        $request->setSession(new Session(new MockArraySessionStorage()));
        $request->getSession()->set('_security.main.target_path', 'https://example.test/account/children');

        $verifyEmailHelper = $this->createMock(VerifyEmailHelperInterface::class);
        $verifyEmailHelper->expects($this->once())
            ->method('generateSignature')
            ->with('app_verify_email', '42', 'user@example.test', ['id' => 42, SignUpTargetPath::PARAMETER => '/account/children'])
            ->willReturn(new VerifyEmailSignatureComponents(new \DateTimeImmutable('+1 hour'), 'https://example.test/verification/email?signed=1', time()));

        $emailTemplateRenderer = $this->createStub(EmailTemplateRenderer::class);
        $emailTemplateRenderer->method('renderNamed')->willReturn('<html>rendered</html>');
        $emailService = $this->createStub(EmailService::class);
        $emailService->method('send')->willReturn(true);

        $emailVerifier = new EmailVerifier($verifyEmailHelper, $emailService, $emailTemplateRenderer, $this->createTranslator(), $this->createStub(EntityManagerInterface::class), new ArrayAdapter(), $this->createEventDispatcher(), $this->createStub(AccountApprover::class), $this->createSignUpTargetPath($request));

        $this->assertTrue($emailVerifier->sendEmailConfirmation('app_verify_email', new UserStub('user@example.test')->withId(42), 'Confirm your email', 'user@example.test'));
    }

    // The link opened on another device, in a session that never saw the form, still makes signing in land on the page it carries
    public function testHandleEmailConfirmationKeepsTheCarriedPageForTheSignIn(): void
    {
        $user = new UserStub('user@example.test');
        $request = Request::create('/verification/email?id=42&next=%2Faccount%2Fchildren');
        $request->setSession(new Session(new MockArraySessionStorage()));

        $emailVerifier = new EmailVerifier($this->createValidatingHelper($request, $user), $this->createStub(EmailService::class), $this->createStub(EmailTemplateRenderer::class), $this->createTranslator(), $this->createStub(EntityManagerInterface::class), new ArrayAdapter(), $this->createEventDispatcher(), $this->createStub(AccountApprover::class), $this->createSignUpTargetPath());
        $emailVerifier->handleEmailConfirmation($request, $user);

        $this->assertSame('/account/children', $request->getSession()->get('_security.main.target_path'));
    }

    // A link whose signature fails keeps nothing, so a "next" typed by hand never becomes the page signing in lands on
    public function testHandleEmailConfirmationKeepsNothingFromAnInvalidLink(): void
    {
        $request = Request::create('/verification/email?id=42&next=%2Fcatalog');
        $request->setSession(new Session(new MockArraySessionStorage()));
        $verifyEmailHelper = new class implements VerifyEmailHelperInterface {
            /** @param array<string, mixed> $extraParams */
            public function generateSignature(string $routeName, string $userId, string $userEmail, array $extraParams = []): VerifyEmailSignatureComponents
            {
                throw new \LogicException('Not expected to be called.');
            }

            public function validateEmailConfirmation(string $signedUrl, string $userId, string $userEmail): void
            {
                throw new \LogicException('Not expected to be called.');
            }

            public function validateEmailConfirmationFromRequest(Request $request, string $userId, string $userEmail): never
            {
                throw new InvalidSignatureException();
            }
        };

        $emailVerifier = new EmailVerifier($verifyEmailHelper, $this->createStub(EmailService::class), $this->createStub(EmailTemplateRenderer::class), $this->createTranslator(), $this->createStub(EntityManagerInterface::class), new ArrayAdapter(), $this->createEventDispatcher(), $this->createStub(AccountApprover::class), $this->createSignUpTargetPath());

        try {
            $emailVerifier->handleEmailConfirmation($request, new UserStub('user@example.test'));
            $this->fail('An invalid link must be refused.');
        } catch (InvalidSignatureException) {
            $this->assertNull($request->getSession()->get('_security.main.target_path'));
        }
    }
}
