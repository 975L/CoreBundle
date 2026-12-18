<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Service;

use c975L\ConfigBundle\Repository\AgentTokenRepository;
use c975L\ConfigBundle\Repository\AppTokenRepository;
use c975L\ConfigBundle\Repository\PasskeyRepository;
use c975L\ConfigBundle\Service\PasswordResetter;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use c975L\UiBundle\Model\EmailSendRequest;
use c975L\UiBundle\Service\EmailService;
use c975L\UiBundle\Service\EmailTemplateRenderer;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class PasswordResetterTest extends TestCase
{
    public function testResetPasswordHashesAndFlushes(): void
    {
        $user = new UserStub('user@example.test');

        $passwordHasher = $this->createStub(UserPasswordHasherInterface::class);
        $passwordHasher->method('hashPassword')->willReturn('new-hashed-password');

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('persist');
        $entityManager->expects($this->once())->method('flush');

        $resetter = $this->resetter($passwordHasher, $entityManager);
        $resetter->resetPassword($user, 'NewStr0ngPassword!');

        $this->assertSame('new-hashed-password', $user->getPassword());
        $this->assertNotNull($user->getModification());
    }

    // A token outlives a session: an app connected by whoever held the password must not outlive the password
    public function testTheAccountsAppTokensAreDeleted(): void
    {
        $user = new UserStub('user@example.test');
        $tokens = $this->createMock(AppTokenRepository::class);
        $tokens->expects($this->once())->method('deleteOfUser')->with($user);

        $this->resetter(appTokenRepository: $tokens)->resetPassword($user, 'NewStr0ngPassword!');
    }

    // An agent token made by whoever held the password goes with it, the "other devices" sign-out included
    public function testTheAccountsAgentTokensAreDeleted(): void
    {
        $user = new UserStub('user@example.test');
        $agents = $this->createMock(AgentTokenRepository::class);
        $agents->expects($this->exactly(2))->method('deleteOfUser')->with($user);

        $this->resetter(agentTokenRepository: $agents)->resetPassword($user, 'NewStr0ngPassword!');
        $this->resetter(agentTokenRepository: $agents)->resetPassword($user, 'NewStr0ngPassword!', notify: false);
    }

    // The "other devices" sign-out reaches the apps too, the same call doing it
    public function testTheAppTokensGoWithTheOtherDevicesToo(): void
    {
        $user = new UserStub('user@example.test');
        $tokens = $this->createMock(AppTokenRepository::class);
        $tokens->expects($this->once())->method('deleteOfUser')->with($user);

        $this->resetter(appTokenRepository: $tokens)->resetPassword($user, 'NewStr0ngPassword!', notify: false);
    }

    // A fingerprint added by whoever held the former password goes with it, the member's own staying when the other devices only are signed out
    public function testANewPasswordForgetsThePasskeysAndTheOtherDevicesSignOutKeepsThem(): void
    {
        $user = new UserStub('user@example.test');
        $passkeys = $this->createMock(PasskeyRepository::class);
        $passkeys->expects($this->once())->method('deleteOfUser')->with($user);

        $this->resetter(passkeyRepository: $passkeys)->resetPassword($user, 'NewStr0ngPassword!');
        $this->resetter(passkeyRepository: $passkeys)->resetPassword($user, 'NewStr0ngPassword!', notify: false);
    }

    // The account's own address is told, so a password changed by somebody else does not go unnoticed
    public function testTheAccountIsToldItsPasswordChanged(): void
    {
        $sent = [];
        $this->resetter(sent: $sent)->resetPassword(new UserStub('user@example.test'), 'NewStr0ngPassword!');

        $this->assertCount(1, $sent);
        $this->assertSame('user@example.test', $sent[0]->to);
    }

    // The same password hashed again (the "other devices" sign-out) tells nobody anything
    public function testNothingIsSentWhenAskedNotTo(): void
    {
        $sent = [];
        $this->resetter(sent: $sent)->resetPassword(new UserStub('user@example.test'), 'NewStr0ngPassword!', notify: false);

        $this->assertSame([], $sent);
    }

    // A template deleted from the back office sends nothing rather than an empty email
    public function testNothingIsSentWithoutTheTemplate(): void
    {
        $sent = [];
        $this->resetter(sent: $sent, html: null)->resetPassword(new UserStub('user@example.test'), 'NewStr0ngPassword!');

        $this->assertSame([], $sent);
    }

    // Collaborators stubbed to succeed, the emails leaving collected in $sent
    /** @param list<EmailSendRequest> $sent */
    private function resetter(?UserPasswordHasherInterface $passwordHasher = null, ?EntityManagerInterface $entityManager = null, ?array &$sent = null, ?string $html = '<html>notice</html>', ?AppTokenRepository $appTokenRepository = null, ?AgentTokenRepository $agentTokenRepository = null, ?PasskeyRepository $passkeyRepository = null): PasswordResetter
    {
        $renderer = $this->createStub(EmailTemplateRenderer::class);
        $renderer->method('renderNamed')->willReturn($html);

        $emailService = $this->createStub(EmailService::class);
        $emailService->method('send')->willReturnCallback(static function (EmailSendRequest $request) use (&$sent): bool {
            $sent[] = $request;

            return true;
        });

        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        return new PasswordResetter(
            $passwordHasher ?? $this->createStub(UserPasswordHasherInterface::class),
            $entityManager ?? $this->createStub(EntityManagerInterface::class),
            $emailService,
            $renderer,
            $translator,
            $appTokenRepository ?? $this->createStub(AppTokenRepository::class),
            $agentTokenRepository ?? $this->createStub(AgentTokenRepository::class),
            $passkeyRepository ?? $this->createStub(PasskeyRepository::class),
        );
    }
}
