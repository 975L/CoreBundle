<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Command;

use c975L\ConfigBundle\Command\UsersCleanupCommand;
use c975L\ConfigBundle\Contract\InactivityAwareInterface;
use c975L\ConfigBundle\Event\UserAnonymizedEvent;
use c975L\ConfigBundle\Event\UserInactivityEvent;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\InactiveUserFinder;
use c975L\ConfigBundle\Service\LastLoginRecorder;
use c975L\UiBundle\Model\EmailSendRequest;
use c975L\UiBundle\Service\EmailService;
use c975L\UiBundle\Service\EmailTemplateRenderer;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class UsersCleanupCommandTest extends TestCase
{
    /** @var array<string, string> */
    private array $variables = [];

    // 0 days keeps every account, without even looking for them
    public function testDoesNothingWhenDisabled(): void
    {
        $finder = $this->createMock(InactiveUserFinder::class);
        $finder->expects($this->never())->method('findUnusedSince');

        $tester = new CommandTester($this->command(['user-inactivity-days' => 0], $finder));

        $this->assertSame(Command::SUCCESS, $tester->execute([]));
        $this->assertStringContainsString('inactive accounts are kept', $tester->getDisplay());
    }

    // A site whose User doesn't track its inactivity yet is left alone
    public function testDoesNothingWhenTheUserDoesNotTrackItsInactivity(): void
    {
        $finder = $this->createMock(InactiveUserFinder::class);
        $finder->method('isSupported')->willReturn(false);
        $finder->expects($this->never())->method('findUnusedSince');

        $tester = new CommandTester($this->command([], $finder));

        $this->assertSame(Command::SUCCESS, $tester->execute([]));
        $this->assertStringContainsString('does not implement InactivityAwareInterface', $tester->getDisplay());
    }

    // A notice as long as the inactivity would warn every account, so the run stops before touching any
    public function testFailsWhenTheNoticeIsNotShorterThanTheInactivity(): void
    {
        $finder = $this->createMock(InactiveUserFinder::class);
        $finder->method('isSupported')->willReturn(true);
        $finder->expects($this->never())->method('startMissingClocks');
        $finder->expects($this->never())->method('findUnusedSince');

        $tester = new CommandTester($this->command(['user-inactivity-days' => 30, 'user-inactivity-notice-days' => 30], $finder));

        $this->assertSame(Command::FAILURE, $tester->execute([]));
        $this->assertStringContainsString('must be lower than', $tester->getDisplay());
    }

    // The accounts created before the clock existed get theirs started, rather than being skipped forever
    public function testStartsTheMissingClocks(): void
    {
        $finder = $this->createMock(InactiveUserFinder::class);
        $finder->method('isSupported')->willReturn(true);
        $finder->method('findUnusedSince')->willReturn([]);
        $finder->expects($this->once())->method('startMissingClocks');

        new CommandTester($this->command([], $finder))->execute([]);
    }

    // The accounts are read from the first reminder's date, from the last one's when the first is off or out of its bounds
    #[TestWith([20, 80])]
    #[TestWith([0, 90])]
    #[TestWith([10, 90])]
    #[TestWith([100, 90])]
    public function testReadsTheAccountsFromTheFirstReminder(int $firstNoticeDays, int $expected): void
    {
        $finder = $this->createMock(InactiveUserFinder::class);
        $finder->method('isSupported')->willReturn(true);
        $finder->expects($this->once())->method('findUnusedSince')
            ->with($this->callback(fn (\DateTimeInterface $date): bool => $this->isDaysAgo($date, $expected)))
            ->willReturn([]);

        new CommandTester($this->command(['user-inactivity-days' => 100, 'user-inactivity-notice-days' => 10, 'user-inactivity-first-notice-days' => $firstNoticeDays], $finder))->execute([]);
    }

    // What an account gets, from its last login and the notice it had, in days ago: a single notice of the former rule, sent 30 days before the limit, counts as the last one
    #[TestWith([1010, null, 'label.account_inactivity_subject', 85], 'first reminder')]
    #[TestWith([1040, 30, null], 'first reminder already sent')]
    #[TestWith([1070, 60, 'label.account_inactivity_final_subject', 30], 'last reminder after the first')]
    #[TestWith([1070, 3, null], 'last reminder already sent')]
    #[TestWith([2000, null, 'label.account_inactivity_final_subject', 30], 'past the limit, never warned')]
    #[TestWith([1200, 195, 'label.account_inactivity_final_subject', 30], 'past the limit, the last reminder never left')]
    #[TestWith([1100, 20, null], 'past the limit, the last reminder still running')]
    #[TestWith([1100, 31, 'anonymized'], 'the last reminder over')]
    #[TestWith([1070, null, null, null, false], 'disabled, within the limit')]
    #[TestWith([1100, null, 'anonymized', null, false], 'disabled, past the limit')]
    public function testGivesEachAccountItsStep(int $lastLogin, ?int $notice, ?string $expected, ?int $deadline = null, bool $enabled = true): void
    {
        $user = $this->user('user@example.test', $lastLogin, $notice, $enabled);
        $user->expects('anonymized' === $expected ? $this->once() : $this->never())->method('anonymize');
        $isWarned = !\in_array($expected, [null, 'anonymized'], true);
        $user->expects($isWarned ? $this->once() : $this->never())->method('setInactivityNoticeSentAt')->with($this->isInstanceOf(\DateTimeInterface::class));

        $emailService = $this->createMock(EmailService::class);
        $emailService->expects($isWarned ? $this->once() : $this->never())->method('send')
            ->with($this->callback(static fn (EmailSendRequest $request): bool => $expected === $request->subject))
            ->willReturn(true);

        $this->assertSame(Command::SUCCESS, new CommandTester($this->command([], $this->finder([$user]), emailService: $emailService))->execute([]));
        if (null !== $deadline) {
            $this->assertStringContainsString(new \DateTime('+' . $deadline . ' days')->format('d/m/Y'), $this->variables['deadline']);
        }
    }

    // The app is told of an anonymized account so it can unlink what the account owned, with the address it held
    public function testAnonymizesAndDispatches(): void
    {
        $user = $this->user('user@example.test', 1200, 31);
        $user->expects($this->once())->method('anonymize');
        $events = [];
        $dispatcher = $this->createStub(EventDispatcherInterface::class);
        $dispatcher->method('dispatch')->willReturnCallback(static function (object $event) use (&$events): object {
            return $events[] = $event;
        });

        $tester = new CommandTester($this->command([], $this->finder([$user]), $dispatcher));

        $this->assertSame(Command::SUCCESS, $tester->execute([]));
        $this->assertStringContainsString('0 account(s) warned, 1 anonymized', $tester->getDisplay());
        $this->assertInstanceOf(UserInactivityEvent::class, $events[0]);
        $this->assertInstanceOf(UserAnonymizedEvent::class, $events[1]);
        $this->assertSame($user, $events[1]->user);
        $this->assertSame('user@example.test', $events[1]->email);
    }

    // An account a listener keeps is neither warned nor anonymized, its clock starting again
    #[TestWith([1070, null])]
    #[TestWith([1200, 31])]
    public function testLeavesAnAccountAListenerKeeps(int $lastLogin, ?int $notice): void
    {
        $user = $this->user('user@example.test', $lastLogin, $notice);
        $user->expects($this->never())->method('anonymize');
        $emailService = $this->createMock(EmailService::class);
        $emailService->expects($this->never())->method('send');
        $recorder = $this->createMock(LastLoginRecorder::class);
        $recorder->expects($this->once())->method('record')->with($user);

        new CommandTester($this->command([], $this->finder([$user]), $this->listener(static fn (UserInactivityEvent $event) => $event->keep()), $emailService, recorder: $recorder))->execute([]);
    }

    // What goes with the account is said in the variable every stored template already holds
    public function testNamesTheConsequencesWithTheDeadline(): void
    {
        $user = $this->user('user@example.test', 1070);
        $user->expects($this->once())->method('setInactivityNoticeSentAt');
        $emailService = $this->createStub(EmailService::class);
        $emailService->method('send')->willReturn(true);
        $dispatcher = $this->listener(static fn (UserInactivityEvent $event) => $event->addConsequence('Your catalog goes with it.'));

        new CommandTester($this->command([], $this->finder([$user]), $dispatcher, $emailService))->execute([]);

        $this->assertStringEndsWith(' Your catalog goes with it.', $this->variables['deadline']);
    }

    // The notice date is only written once the email has left, so an email that failed is tried again next run
    public function testWritesTheNoticeDateOnlyWhenTheEmailLeft(): void
    {
        $sent = $this->user('sent@example.com');
        $sent->expects($this->once())->method('setInactivityNoticeSentAt')->with($this->isInstanceOf(\DateTimeInterface::class));
        $failed = $this->user('failed@example.com');
        $failed->expects($this->never())->method('setInactivityNoticeSentAt');

        $emailService = $this->createStub(EmailService::class);
        $emailService->method('send')->willReturnCallback(fn (EmailSendRequest $request): bool => 'sent@example.com' === $request->to);

        $tester = new CommandTester($this->command([], $this->finder([$sent, $failed]), emailService: $emailService));

        $this->assertSame(Command::SUCCESS, $tester->execute([]));
        $this->assertStringContainsString('1 account(s) warned, 0 anonymized', $tester->getDisplay());
    }

    // A template deleted from the back-office sends nothing rather than an empty email
    public function testSendsNothingWithoutTheTemplate(): void
    {
        $user = $this->user('someone@example.com');
        $user->expects($this->never())->method('setInactivityNoticeSentAt');
        $emailService = $this->createMock(EmailService::class);
        $emailService->expects($this->never())->method('send');

        new CommandTester($this->command([], $this->finder([$user]), emailService: $emailService, html: null))->execute([]);
    }

    /** @param array<string, int> $configs */
    private function command(array $configs, InactiveUserFinder $finder, ?EventDispatcherInterface $dispatcher = null, ?EmailService $emailService = null, ?string $html = '<p>notice</p>', ?LastLoginRecorder $recorder = null): UsersCleanupCommand
    {
        $configs += ['user-inactivity-days' => 1095, 'user-inactivity-first-notice-days' => 90, 'user-inactivity-notice-days' => 30, 'site-url' => 'https://example.com'];
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnCallback(fn (string $slug): mixed => $configs[$slug] ?? null);

        $renderer = $this->createStub(EmailTemplateRenderer::class);
        $renderer->method('renderNamed')->willReturnCallback(function (string $name, array $variables) use ($html): ?string {
            $this->variables = $variables;

            return $html;
        });

        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturn('/login');

        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $id, array $parameters = []): string => implode(' ', [$id, ...$parameters]));

        return new UsersCleanupCommand(
            $configService,
            $emailService ?? $this->createStub(EmailService::class),
            $renderer,
            $this->createStub(EntityManagerInterface::class),
            $dispatcher ?? $this->createStub(EventDispatcherInterface::class),
            $finder,
            $recorder ?? $this->createStub(LastLoginRecorder::class),
            $translator,
            $urlGenerator,
            'fr',
        );
    }

    /** @param list<InactivityAwareInterface> $users */
    private function finder(array $users): InactiveUserFinder
    {
        $finder = $this->createStub(InactiveUserFinder::class);
        $finder->method('isSupported')->willReturn(true);
        $finder->method('findUnusedSince')->willReturn($users);

        return $finder;
    }

    // A dispatcher whose only listener answers the inactivity event
    /** @param \Closure(UserInactivityEvent): void $listener */
    private function listener(\Closure $listener): EventDispatcherInterface
    {
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(UserInactivityEvent::class, $listener);

        return $dispatcher;
    }

    // An account by the days since its last login and since its notice
    private function user(string $email, int $lastLogin = 1070, ?int $notice = null, bool $enabled = true): InactivityAwareInterface & \PHPUnit\Framework\MockObject\MockObject
    {
        $user = $this->createMock(InactivityAwareInterface::class);
        $user->method('getEmail')->willReturn($email);
        $user->method('isEnabled')->willReturn($enabled);
        $user->method('getLastLogin')->willReturn(new \DateTimeImmutable('-' . $lastLogin . ' days'));
        $user->method('getInactivityNoticeSentAt')->willReturn(null === $notice ? null : new \DateTimeImmutable('-' . $notice . ' days'));

        return $user;
    }

    private function isDaysAgo(\DateTimeInterface $date, int $days): bool
    {
        return abs($date->getTimestamp() - new \DateTime('-' . $days . ' days')->getTimestamp()) < 60;
    }
}
