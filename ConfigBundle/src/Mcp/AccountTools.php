<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Mcp;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Entity\ActivityLog;
use c975L\ConfigBundle\Entity\AgentToken;
use c975L\ConfigBundle\Repository\AccountApprovalRepository;
use c975L\ConfigBundle\Repository\ActivityLogRepository;
use c975L\ConfigBundle\Security\Voter\BackOfficeAccessVoter;
use c975L\ConfigBundle\Security\Voter\UserManagementVoter;
use c975L\ConfigBundle\Service\AccountApprover;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;
use Symfony\Bundle\SecurityBundle\Security;

// The accounts, the agent tokens and the activity log as an agent may touch them: the accounts read and a registration approved by an administrator, roles, switching off and anonymizing staying on the back office; the token's own account's tokens listed and revoked, never made; the activity log read, and a note added to it for what no flush saw
class AccountTools
{
    // Rows a list gives at most
    private const int LIMIT = 100;

    public function __construct(
        private readonly McpGuard $guard,
        private readonly Security $security,
        private readonly AccountApprover $accountApprover,
        private readonly AccountApprovalRepository $approvalRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly ActivityLogRepository $activityLogRepository,
    ) {
    }

    /** @return iterable<McpTool> */
    public function getMcpTools(): iterable
    {
        yield new McpTool('config_accounts', 'Accounts', 'For an administrator: the accounts this one may manage, each with its identifier, roles and whether it waits for approval; roles, switching an account off and anonymizing it stay on the back office.', $this->accounts(...));
        yield new McpTool('config_account_approve', 'Approve a registration', 'For an administrator: lets in an account waiting for approval, its holder told as from the email.', $this->approve(...), true);
        yield new McpTool('config_tokens', 'My agent tokens', 'The agent tokens of the token\'s own account: name, reading or writing, bundles, last day, last use. A token is made on the back office only, signed in with the password.', $this->tokens(...));
        yield new McpTool('config_token_revoke', 'Revoke an agent token', 'Revokes one of the agent tokens of the token\'s own account, this very one included.', $this->revoke(...), true, true);
        yield new McpTool('config_activity_log', 'Activity log', 'For an administrator: the latest writes of the back office and the agents, the latest first: day, account, action, type, id, label and path.', $this->activityLog(...));
        yield new McpTool('config_activity_log_record', 'Note in the activity log', 'For an administrator: adds a note to the activity log, signed by the token\'s account, for a change made outside the back office and these tools, such as SQL run on the server. What a tool writes is logged by itself and needs none.', $this->recordActivity(...), true);
    }

    // The accounts the administrator may manage, the latest first as a registration waiting is a recent one, the super admins left to their peers
    /**
     * @param ?string $search words looked for in the identifier
     *
     * @return list<array{id: int|string|null, identifier: string, roles: list<string>, pending: bool}>
     */
    public function accounts(?string $search = null): array
    {
        $this->admin();
        $pending = $this->approvalRepository->findPendingUserIds();
        $accounts = [];
        foreach ($this->entityManager->getRepository(UserInterface::class)->findBy([], ['id' => 'DESC'], self::LIMIT * 5) as $user) {
            if (\count($accounts) < self::LIMIT && $this->security->isGranted(UserManagementVoter::MANAGE, $user) && ('' === trim((string) $search) || str_contains(strtolower($user->getUserIdentifier()), strtolower(trim((string) $search))))) {
                $accounts[] = ['id' => $user->getId(), 'identifier' => $user->getUserIdentifier(), 'roles' => array_values($user->getRoles()), 'pending' => \in_array($user->getId(), $pending, true)];
            }
        }

        return $accounts;
    }

    // An account waiting for approval let in through the service the screen and the email use
    /**
     * @param string $identifier the account's identifier, its email address
     *
     * @return array{identifier: string, approved: bool}
     */
    public function approve(string $identifier): array
    {
        $this->admin();
        $user = $this->entityManager->getRepository(UserInterface::class)->findOneBy(['email' => trim($identifier)]);
        if (!$user instanceof UserInterface || !$this->security->isGranted(UserManagementVoter::MANAGE, $user)) {
            throw new ToolCallException('No account this one may manage holds this identifier.');
        }
        if (!$this->accountApprover->isPending($user)) {
            throw new ToolCallException('This account does not wait for approval.');
        }

        return ['identifier' => $user->getUserIdentifier(), 'approved' => $this->accountApprover->approve($user)];
    }

    // The agent tokens of the token's own account
    /** @return list<array<string, mixed>> */
    public function tokens(): array
    {
        return array_map(static fn (AgentToken $token): array => [
            'id' => $token->getId(),
            'name' => $token->getName(),
            'writable' => $token->isWritable(),
            'bundles' => $token->getBundles(),
            'expiration' => $token->getExpiration()?->format('Y-m-d'),
            'lastUse' => $token->getLastUse()?->format('Y-m-d H:i'),
        ], $this->entityManager->getRepository(AgentToken::class)->findBy(['user' => $this->account()], ['creation' => 'DESC']));
    }

    // One of the token's own account's tokens revoked
    /**
     * @param int $token id of the token, as config_tokens lists it
     *
     * @return array{id: int}
     */
    public function revoke(int $token): array
    {
        $found = $this->entityManager->getRepository(AgentToken::class)->findOneBy(['id' => $token, 'user' => $this->account()]);
        if (!$found instanceof AgentToken) {
            throw new ToolCallException(sprintf('This account has no agent token %d.', $token));
        }
        $this->entityManager->remove($found);
        $this->entityManager->flush();

        return ['id' => $token];
    }

    // The latest writes, the latest first
    /**
     * @param ?string $type  only the writes of this type, as the log names it
     * @param ?int    $limit lines given, 100 at most
     *
     * @return list<array<string, mixed>>
     */
    public function activityLog(?string $type = null, ?int $limit = null): array
    {
        $this->admin();
        $criteria = '' === trim((string) $type) ? [] : ['entityType' => trim((string) $type)];

        return array_map(static fn (ActivityLog $log): array => [
            'day' => $log->getOccurredAt()->format('Y-m-d H:i'),
            'account' => $log->getUser()?->getUserIdentifier(),
            'action' => $log->getAction(),
            'type' => $log->getEntityType(),
            'id' => $log->getEntityId(),
            'label' => $log->getLabel(),
            'path' => $log->getPath(),
        ], $this->entityManager->getRepository(ActivityLog::class)->findBy($criteria, ['occurredAt' => 'DESC'], max(1, min($limit ?? self::LIMIT, self::LIMIT))));
    }

    // A note for what no flush went through, signed by the token's own account, refused rather than cut when a column can't hold it
    /**
     * @param string  $action what was done: create, update, delete, trash or restore
     * @param string  $type   what was touched, eg. the table, 100 characters at most
     * @param string  $label  what the change was, in a sentence holding no secret nor personal data, 255 characters at most
     * @param ?string $id     id of the row touched, if there is only one
     *
     * @return array{account: string, action: string, type: string, id: ?string, label: string}
     */
    public function recordActivity(string $action, string $type, string $label, ?string $id = null): array
    {
        $this->admin();
        $user = $this->account();
        [$action, $type, $label, $id] = array_map(trim(...), [$action, $type, $label, (string) $id]);
        if (!\in_array($action, ActivityLog::ACTIONS, true) || '' === $type || '' === $label) {
            throw new ToolCallException(sprintf('A type, a label and an action among "%s" are required.', implode('", "', ActivityLog::ACTIONS)));
        }

        $id = '' === $id ? null : $id;
        $log = new ActivityLog(new \DateTimeImmutable(), $user, $action, $type, $id, $label, [], ActivityLog::PATH_NOTE);
        $this->guard->valid($log);
        $this->activityLogRepository->record([$log]);

        return ['account' => $user->getUserIdentifier(), 'action' => $action, 'type' => $type, 'id' => $id, 'label' => $label];
    }

    // The accounts and the log are the administrator's, as on their screens
    private function admin(): void
    {
        $this->guard->role('site-role-admin', 'This account may not manage the accounts nor the activity log.');
    }

    // The account the token belongs to, the firewall having signed it in, standing in the back office as the agent tokens' screen asks
    private function account(): UserInterface
    {
        if (!$this->security->isGranted(BackOfficeAccessVoter::ACCESS)) {
            throw new ToolCallException('This account may not work on its agent tokens.');
        }
        $user = $this->security->getUser();

        return $user instanceof UserInterface ? $user : throw new ToolCallException('No account is signed in.');
    }
}
