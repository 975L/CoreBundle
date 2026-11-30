<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Service;

use c975L\ConfigBundle\Entity\AccountApproval;
use c975L\ConfigBundle\Event\UserApprovedEvent;
use c975L\ConfigBundle\Event\UserCreatedEvent;
use c975L\ConfigBundle\Service\AccountApprover;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use c975L\UiBundle\Model\EmailSendRequest;
use c975L\UiBundle\Service\EmailService;
use c975L\UiBundle\Service\EmailTemplateRenderer;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// Registrations approved one by one: put on the list, the administrator written to once with a signed button, the account opened and its holder told once let in
class AccountApproverTest extends TestCase
{
    /** @var list<object> */
    private array $persisted = [];

    /** @var list<EmailSendRequest> */
    private array $sent = [];

    /** @var list<object> */
    private array $dispatched = [];

    public function testNothingIsAskedWhileApprovalsAreOff(): void
    {
        $this->approver(false)->request(new UserStub()->withId(1), 'Item One');

        $this->assertSame([], $this->persisted);
    }

    public function testANewAccountIsPutOnTheList(): void
    {
        $this->approver(true)->request(new UserStub()->withId(1), '  Item One  ');

        $this->assertInstanceOf(AccountApproval::class, $this->persisted[0] ?? null);
        $this->assertSame('Item One', $this->persisted[0]->getName());
    }

    public function testTheAdministratorIsWrittenToOnceWithASignedButton(): void
    {
        $user = new UserStub('member@example.test')->withId(7);
        $approval = new AccountApproval($user, 'Item One', new \DateTimeImmutable('2026-11-30'));
        $approver = $this->approver(true, $approval);

        $this->assertTrue($approver->notifyAdministrator($user));
        $this->assertFalse($approver->notifyAdministrator($user));
        $this->assertCount(1, $this->sent);
        $this->assertSame('admin@example.test', $this->sent[0]->to);
        $this->assertStringContainsString('Item One|member@example.test|https://example.test/approve/7?', (string) $this->sent[0]->html);
        $this->assertStringContainsString('_hash=', (string) $this->sent[0]->html);
    }

    public function testAnApprovedAccountIsOpenedItsHolderToldAndTheAppsToo(): void
    {
        $user = new UserStub('member@example.test')->withId(7);
        $user->setIsVerified(true);
        $approval = new AccountApproval($user, null, new \DateTimeImmutable('2026-11-30'));
        $approver = $this->approver(true, $approval);

        $this->assertTrue($approver->isPending($user));
        $this->assertTrue($approver->approve($user));
        $this->assertTrue($user->isEnabled());
        $this->assertFalse($approver->isPending($user));
        $this->assertSame('member@example.test', $this->sent[0]->to ?? null);
        // Usable only now, so welcomed only now, before the apps are told it was approved
        $this->assertSame([UserCreatedEvent::class, UserApprovedEvent::class], array_map(get_class(...), $this->dispatched));
        $this->assertFalse($approver->approve($user));
    }

    public function testAnAccountNeverAskedIsNotPending(): void
    {
        $this->assertFalse($this->approver(true)->isPending(new UserStub()->withId(1)));
    }

    // Approved before its address is confirmed, the account stays closed and is welcomed by its confirmation
    public function testAnAccountApprovedBeforeItsConfirmationIsNotWelcomedYet(): void
    {
        $user = new UserStub('member@example.test')->withId(7);
        $approver = $this->approver(true, new AccountApproval($user, null, new \DateTimeImmutable('2026-11-30')));

        $this->assertTrue($approver->approve($user));
        $this->assertFalse($user->isEnabled());
        $this->assertSame([UserApprovedEvent::class], array_map(get_class(...), $this->dispatched));
    }

    // The name an administrator reads, from the optional fields of the sign-up
    public function testTheNameComesFromTheFirstAndLastName(): void
    {
        $this->assertSame('Item One', AccountApprover::nameFrom(['firstname' => 'Item', 'lastname' => 'One']));
        $this->assertSame('One', AccountApprover::nameFrom(['lastname' => 'One', 'firstname' => ['not', 'a', 'name']]));
        $this->assertSame('', AccountApprover::nameFrom([]));
    }

    private function approver(bool $required, ?AccountApproval $approval = null): AccountApprover
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnCallback(static fn (string $key): string => match ($key) {
            'site-registration-approval' => $required ? 'true' : 'false',
            'email-to' => 'admin@example.test',
            'site-name' => 'Example',
            default => '',
        });
        $configService->method('getBool')->willReturnCallback(static fn (mixed $value): bool => 'true' === $value);

        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findOneBy')->willReturn($approval);
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($repository);
        $entityManager->method('persist')->willReturnCallback(function (object $entity): void {
            $this->persisted[] = $entity;
        });

        $renderer = $this->createStub(EmailTemplateRenderer::class);
        $renderer->method('renderNamed')->willReturnCallback(static fn (string $name, array $variables): string => implode('|', $variables));
        $emailService = $this->createStub(EmailService::class);
        $emailService->method('send')->willReturnCallback(function (EmailSendRequest $request): bool {
            $this->sent[] = $request;

            return true;
        });

        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturnCallback(static fn (string $route, array $parameters): string => AccountApprover::ROUTE === $route ? 'https://example.test/approve/' . $parameters['id'] : 'https://example.test/login');
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);
        $dispatcher = $this->createStub(EventDispatcherInterface::class);
        $dispatcher->method('dispatch')->willReturnCallback(function (object $event): object {
            $this->dispatched[] = $event;

            return $event;
        });

        return new AccountApprover($entityManager, $configService, $emailService, $renderer, new UriSigner('test-secret'), $urlGenerator, $translator, $dispatcher, new MockClock('2026-12-01'));
    }
}
