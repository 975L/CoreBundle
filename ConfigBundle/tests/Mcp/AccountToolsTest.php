<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Mcp;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Entity\ActivityLog;
use c975L\ConfigBundle\Entity\AgentToken;
use c975L\ConfigBundle\Entity\Config;
use c975L\ConfigBundle\Mcp\AccountTools;
use c975L\ConfigBundle\Mcp\ConfigEntryTools;
use c975L\ConfigBundle\Mcp\McpGuard;
use c975L\ConfigBundle\Repository\AccountApprovalRepository;
use c975L\ConfigBundle\Repository\ActivityLogRepository;
use c975L\ConfigBundle\Repository\ConfigRepository;
use c975L\ConfigBundle\Security\Voter\BackOfficeAccessVoter;
use c975L\ConfigBundle\Security\Voter\UserManagementVoter;
use c975L\ConfigBundle\Service\AccountApprover;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;

// What an agent touches of the accounts, its own tokens and the configuration: approval only for the accounts its administrator may manage, its own tokens alone, no secret nor any entry deciding who may do what
class AccountToolsTest extends TestCase
{
    use McpGuardTestTrait;

    private UserInterface & Stub $me;

    private UserInterface & Stub $other;

    protected function setUp(): void
    {
        $this->me = $this->createStub(UserInterface::class);
        $this->other = $this->createStub(UserInterface::class);
        $this->other->method('getUserIdentifier')->willReturn('item-1@example.com');
    }

    // An editor reads neither the accounts nor the log, an account the administrator may not manage is no account to approve
    public function testAccountsRefusals(): void
    {
        $editor = $this->accountTools(['site-role-editor']);
        $this->assertStringContainsString('may not', $this->refusal(static fn (): array => $editor->accounts()));
        $this->assertStringContainsString('may not', $this->refusal(static fn (): array => $editor->activityLog()));
        $this->assertStringContainsString('No account', $this->refusal(fn (): array => $this->accountTools(manages: false)->approve('item-1@example.com')));
    }

    // The accounts read the latest first, those holding the search words only, each telling whether it waits for approval
    public function testAccounts(): void
    {
        $this->other->method('getId')->willReturn(7);
        $this->other->method('getRoles')->willReturn(['ROLE_USER']);
        $this->me->method('getUserIdentifier')->willReturn('item-2@example.com');
        $repository = $this->createMock(EntityRepository::class);
        $repository->expects($this->exactly(2))->method('findBy')->with([], ['id' => 'DESC'])->willReturn([$this->other, $this->me]);
        $approvals = $this->createStub(AccountApprovalRepository::class);
        $approvals->method('findPendingUserIds')->willReturn([7]);
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($repository);
        $roles = ['site-role-editor', 'site-role-admin'];
        $tools = new AccountTools($this->guard($roles), $this->security($roles, true), $this->createStub(AccountApprover::class), $approvals, $entityManager, $this->createStub(ActivityLogRepository::class));

        $this->assertSame([['id' => 7, 'identifier' => 'item-1@example.com', 'roles' => ['ROLE_USER'], 'pending' => true]], $tools->accounts(' ITEM-1 '));
        $this->assertCount(2, $tools->accounts());
    }

    // A pending account approved through the approver, one not waiting refused
    public function testApprove(): void
    {
        $approver = $this->createMock(AccountApprover::class);
        $approver->method('isPending')->willReturn(true, false);
        $approver->expects($this->once())->method('approve')->with($this->other)->willReturn(true);
        $tools = $this->accountTools(approver: $approver);

        $this->assertTrue($tools->approve(' item-1@example.com ')['approved']);
        $this->assertStringContainsString('does not wait', $this->refusal(static fn (): array => $tools->approve('item-1@example.com')));
    }

    // Only a token of the account itself is revoked, looked up with the account as criterion
    public function testRevokeOwnTokenOnly(): void
    {
        $repository = $this->createMock(EntityRepository::class);
        $repository->expects($this->exactly(2))->method('findOneBy')->willReturnCallback(fn (array $criteria): ?AgentToken => $criteria['user'] === $this->me && 3 === $criteria['id'] ? new AgentToken() : null);
        $tools = $this->accountTools(repository: $repository);

        $this->assertSame(['id' => 3], $tools->revoke(3));
        $this->assertStringContainsString('no agent token 4', $this->refusal(static fn (): array => $tools->revoke(4)));
    }

    // An account holding the admin role alone works on its tokens, one outside the back office does not
    public function testTokensOpenToTheWholeBackOffice(): void
    {
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findOneBy')->willReturn(new AgentToken());

        $this->assertSame(['id' => 3], $this->accountTools(['site-role-admin'], repository: $repository)->revoke(3));
        $this->assertStringContainsString('may not', $this->refusal(fn (): array => $this->accountTools([], repository: $repository)->revoke(3)));
    }

    // A note signed by the token's own account, an admin holding no contributor role, told apart from what was seen written, an empty id kept as none
    public function testRecordActivity(): void
    {
        $this->me->method('getUserIdentifier')->willReturn('item-2@example.com');
        $repository = $this->createMock(ActivityLogRepository::class);
        $repository->expects($this->once())->method('record')->with($this->callback(function (array $logs): bool {
            [$log] = $logs;

            return 1 === \count($logs) && $this->me === $log->getUser() && 'update' === $log->getAction() && 'catalog' === $log->getEntityType() && null === $log->getEntityId() && 'Item 1 renamed' === $log->getLabel() && ActivityLog::PATH_NOTE === $log->getPath();
        }));

        $this->assertSame(
            ['account' => 'item-2@example.com', 'action' => 'update', 'type' => 'catalog', 'id' => null, 'label' => 'Item 1 renamed'],
            $this->accountTools(['site-role-admin'], activityLogRepository: $repository)->recordActivity('update', ' catalog ', ' Item 1 renamed ', ' '),
        );
    }

    // No note from an editor, for an unknown action, without a type or a label, nor past what a column holds
    public function testRecordActivityRefusals(): void
    {
        $repository = $this->createMock(ActivityLogRepository::class);
        $repository->expects($this->never())->method('record');
        $tools = $this->accountTools(activityLogRepository: $repository);

        foreach ([['item', 'catalog', 'item-1'], ['update', ' ', 'item-1'], ['update', 'catalog', ' ']] as $arguments) {
            $this->assertStringContainsString('are required', $this->refusal(static fn (): array => $tools->recordActivity(...$arguments)));
        }
        $this->assertStringContainsString('may not', $this->refusal(fn (): array => $this->accountTools(['site-role-editor', 'site-role-contributor'], activityLogRepository: $repository)->recordActivity('update', 'catalog', 'item-1')));
        $this->assertStringContainsString('too long', $this->refusal(fn (): array => $this->accountTools(activityLogRepository: $repository, violation: 'too long')->recordActivity('update', 'catalog', 'item-1', str_repeat('1', 65))));
    }

    // A secret or the maintenance bypass code says only whether it is set, a restricted entry stays out of sight, the roles, the endpoint and the entries deciding who gets in are never written
    public function testConfigEntries(): void
    {
        $plain = new Config()->setSlug('site-name')->setValue('item-1');
        $secret = new Config()->setSlug('stripe-secret')->setValue('sk_live')->setIsSensitive(true);
        $restricted = new Config()->setSlug('backup-password')->setValue('item-2')->setIsRestricted(true);
        $role = new Config()->setSlug('site-role-admin')->setValue('ROLE_ADMIN');
        $bypass = new Config()->setSlug('site-maintenance-hash')->setValue('item-6');
        $gate = new Config()->setSlug('login-admin-code')->setValue('true');
        $tools = $this->configTools([$plain, $secret, $restricted, $role, $bypass, $gate]);

        $entries = array_column($tools->entries(), 'value', 'key');
        $this->assertSame(['site-name' => 'item-1', 'stripe-secret' => 'set', 'site-role-admin' => 'ROLE_ADMIN', 'site-maintenance-hash' => 'set', 'login-admin-code' => 'true'], $entries);
        $this->assertSame('item-3', $tools->edit('site-name', ' item-3 ')['value']);
        foreach (['stripe-secret', 'site-role-admin', 'site-maintenance-hash', 'login-admin-code'] as $key) {
            $this->assertStringContainsString('back office only', $this->refusal(static fn (): array => $tools->edit($key, 'item-4')));
        }
        $this->assertStringContainsString('No configuration entry', $this->refusal(static fn (): array => $tools->edit('backup-password', 'item-4')));
        $this->assertStringContainsString('may not', $this->refusal(fn (): array => $this->configTools([$plain], ['site-role-editor'])->edit('site-name', 'item-5')));
    }

    // A switch takes a yes or no stored as the screen stores it, a number a whole one, anything else refused
    public function testConfigEntryTypedValues(): void
    {
        $switch = new Config()->setSlug('item-switch')->setKind(Config::TYPE_BOOL)->setValue('false');
        $number = new Config()->setSlug('item-number')->setKind(Config::TYPE_INT)->setValue('30');
        $tools = $this->configTools([$switch, $number]);

        $this->assertSame('true', $tools->edit('item-switch', 'yes')['value']);
        $this->assertSame('false', $tools->edit('item-switch', '0')['value']);
        $this->assertStringContainsString('true or false', $this->refusal(static fn (): array => $tools->edit('item-switch', 'item-1')));
        $this->assertSame('45', $tools->edit('item-number', '45')['value']);
        $this->assertStringContainsString('whole number', $this->refusal(static fn (): array => $tools->edit('item-number', '4.5')));
        $this->assertNull($tools->edit('item-number', ' ')['value']);
    }

    // The account tools for an administrator managing or not the other account
    /** @param list<string> $roles */
    private function accountTools(array $roles = ['site-role-editor', 'site-role-admin', 'site-role-contributor'], bool $manages = true, ?AccountApprover $approver = null, ?EntityRepository $repository = null, ?ActivityLogRepository $activityLogRepository = null, ?string $violation = null): AccountTools
    {
        if (null === $repository) {
            $repository = $this->createStub(EntityRepository::class);
            $repository->method('findOneBy')->willReturn($this->other);
        }
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($repository);

        return new AccountTools($this->guard($roles, $violation), $this->security($roles, $manages), $approver ?? $this->createStub(AccountApprover::class), $this->createStub(AccountApprovalRepository::class), $entityManager, $activityLogRepository ?? $this->createStub(ActivityLogRepository::class));
    }

    // The configuration tools over the entries given
    /**
     * @param list<Config> $configs
     * @param list<string> $roles
     */
    private function configTools(array $configs, array $roles = ['site-role-editor', 'site-role-admin']): ConfigEntryTools
    {
        $repository = $this->createStub(ConfigRepository::class);
        $repository->method('findBy')->willReturn($configs);
        $repository->method('findOneBy')->willReturnCallback(static fn (array $criteria): ?Config => array_values(array_filter($configs, static fn (Config $config): bool => $config->getSlug() === $criteria['slug']))[0] ?? null);
        $validator = $this->createStub(ValidatorInterface::class);
        $validator->method('validate')->willReturn(new ConstraintViolationList());
        $config = $this->createStub(ConfigServiceInterface::class);
        $config->method('get')->willReturnCallback(static fn (string $key): string => 'ROLE_' . $key);
        $security = $this->security($roles, true);

        return new ConfigEntryTools(new McpGuard($security, $config, $validator), $security, $repository, $this->createStub(ConfigServiceInterface::class), $this->createStub(EntityManagerInterface::class));
    }

    // An account holding the role entries given, signed in as the account of the test, managing the other one or not, never super admin
    /** @param list<string> $roles */
    private function security(array $roles, bool $manages): Security
    {
        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturnCallback(static fn (string $attribute): bool => match ($attribute) {
            UserManagementVoter::MANAGE => $manages,
            BackOfficeAccessVoter::ACCESS => [] !== $roles,
            default => \in_array(substr($attribute, 5), $roles, true),
        });
        $security->method('getUser')->willReturn($this->me);

        return $security;
    }
}
