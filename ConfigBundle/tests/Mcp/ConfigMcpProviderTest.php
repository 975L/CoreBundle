<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Mcp;

use c975L\ConfigBundle\Mcp\AccountTools;
use c975L\ConfigBundle\Mcp\ChildTools;
use c975L\ConfigBundle\Mcp\ConfigEntryTools;
use c975L\ConfigBundle\Mcp\ConfigMcpProvider;
use c975L\ConfigBundle\Mcp\InvitationTools;
use c975L\ConfigBundle\Mcp\NotFoundTools;
use c975L\ConfigBundle\Mcp\RedirectTools;
use c975L\ConfigBundle\Mcp\UrlMetadataTools;
use c975L\ConfigBundle\Repository\AccountApprovalRepository;
use c975L\ConfigBundle\Repository\ActivityLogRepository;
use c975L\ConfigBundle\Repository\ChildRepository;
use c975L\ConfigBundle\Repository\ConfigRepository;
use c975L\ConfigBundle\Repository\InvitationRepository;
use c975L\ConfigBundle\Repository\NotFoundRepository;
use c975L\ConfigBundle\Repository\RedirectRepository;
use c975L\ConfigBundle\Repository\UrlMetadataRepository;
use c975L\ConfigBundle\Security\ChildProfileLoader;
use c975L\ConfigBundle\Service\AccountApprover;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\InvitationSender;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;

class ConfigMcpProviderTest extends TestCase
{
    use McpGuardTestTrait;

    // The tools of the three classes under the "config" key, the broken links first as the redirects answer them
    public function testTools(): void
    {
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $provider = new ConfigMcpProvider(
            new RedirectTools($this->createStub(RedirectRepository::class), $entityManager, $this->guard()),
            new NotFoundTools($this->createStub(NotFoundRepository::class), $entityManager, $this->guard()),
            new UrlMetadataTools($this->createStub(UrlMetadataRepository::class), $entityManager, $this->guard()),
            new AccountTools($this->guard(), $this->createStub(Security::class), $this->createStub(AccountApprover::class), $this->createStub(AccountApprovalRepository::class), $entityManager, $this->createStub(ActivityLogRepository::class)),
            new ConfigEntryTools($this->guard(), $this->createStub(Security::class), $this->createStub(ConfigRepository::class), $this->createStub(ConfigServiceInterface::class), $entityManager),
            new ChildTools($this->guard(), $this->createStub(Security::class), $this->createStub(ChildProfileLoader::class), $this->createStub(ChildRepository::class), $entityManager),
            new InvitationTools($this->guard(), $this->createStub(Security::class), $this->createStub(InvitationRepository::class), $this->createStub(InvitationSender::class), $entityManager),
        );

        $this->assertSame('config', $provider->getMcpKey());
        $this->assertNotSame('', $provider->getMcpInstructions());
        $this->assertSame(
            ['config_not_found_list', 'config_not_found_delete', 'config_redirect_list', 'config_redirect_create', 'config_redirect_edit', 'config_redirect_delete', 'config_url_metadata_list', 'config_url_metadata_edit', 'config_accounts', 'config_account_approve', 'config_tokens', 'config_token_revoke', 'config_activity_log', 'config_activity_log_record', 'config_invitations', 'config_invitation_send', 'config_invitation_resend', 'config_invitation_cancel', 'config_account_children', 'config_entries', 'config_entry_edit'],
            array_map(static fn ($tool): string => $tool->name, iterator_to_array($provider->getMcpTools(), false)),
        );

        // The tools added for the accounts and the configuration: reading ones flagged so, revoking a token and cancelling an invitation destructive
        $tools = array_slice(iterator_to_array($provider->getMcpTools(), false), 8);
        $this->assertSame([false, true, false, true, false, true, false, true, true, true, false, false, true], array_map(static fn ($tool): bool => $tool->writes, $tools));
        $this->assertSame(['config_token_revoke', 'config_invitation_cancel'], array_values(array_map(static fn ($tool): string => $tool->name, array_filter($tools, static fn ($tool): bool => $tool->destroys))));
    }
}
