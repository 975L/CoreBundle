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
use c975L\ConfigBundle\Entity\Config;
use c975L\ConfigBundle\Repository\ConfigRepository;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;
use Symfony\Bundle\SecurityBundle\Security;

// The configuration entries as an administrator reads and writes them on their screen, with what an agent never touches: a secret is never given nor written, an entry restricted to the super admin stays out of sight below them, and an entry deciding who may do what (the roles, the MCP endpoint itself) is never written by an agent
class ConfigEntryTools
{
    // The entries deciding who may do what or who gets in: written by an agent, they would let it grant itself more than its token gives or open or close the site
    private const array DENYLIST = ['login-admin-code', 'mcp-enabled', 'site-maintenance', 'site-maintenance-hash', 'site-registration-approval', 'user-roles-available'];

    // Entries not flagged sensitive yet given as a secret: the maintenance bypass code opens the site closed
    private const array MASKED = ['site-maintenance-hash'];

    public function __construct(
        private readonly McpGuard $guard,
        private readonly Security $security,
        private readonly ConfigRepository $configRepository,
        private readonly ConfigServiceInterface $configService,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /** @return iterable<McpTool> */
    public function getMcpTools(): iterable
    {
        yield new McpTool('config_entries', 'Configuration', 'For an administrator: the configuration entries of the site whose key, label or group holds the search words, with their value, kind and group; a secret says only whether it is set, an entry restricted to the super admin shows to them alone.', $this->entries(...));
        yield new McpTool('config_entry_edit', 'Write a configuration entry', 'For an administrator: writes the value of a configuration entry, seen at once by the whole site, true or false for a switch and a whole number for a number; a secret, a restricted entry and the entries deciding who may do what or who gets in (roles, the MCP endpoint, maintenance, the admin login code, registration approval) are refused.', $this->edit(...), true);
    }

    // The entries, secrets masked, restricted ones left to the super admin
    /**
     * @param ?string $search words looked for in the key, label or group
     *
     * @return list<array{key: string, label: string, group: ?string, kind: string, value: ?string, secret: bool}>
     */
    public function entries(?string $search = null): array
    {
        $this->guard->role('site-role-admin', 'This account may not read the configuration.');
        $words = strtolower(trim((string) $search));
        $entries = [];
        foreach ($this->configRepository->findBy([], ['group' => 'ASC', 'slug' => 'ASC']) as $config) {
            if (!$this->visible($config) || ('' !== $words && !str_contains(strtolower($config->getSlug() . ' ' . $config->getLabel() . ' ' . $config->getGroup()), $words))) {
                continue;
            }
            $secret = true === $config->getIsSensitive() || \in_array($config->getSlug(), self::MASKED, true);
            $entries[] = ['key' => $config->getSlug(), 'label' => $config->getLabel(), 'group' => $config->getGroup(), 'kind' => $config->getKind(), 'value' => $secret ? (null === $config->getValue() ? null : 'set') : $config->getValue(), 'secret' => $secret];
        }

        return $entries;
    }

    // An entry's value written, checked by its own constraints, the configuration cache emptied as the screen does
    /**
     * @param string $key   the entry's key, as config_entries gives it
     * @param string $value its new value, empty to clear it
     *
     * @return array{key: string, value: ?string}
     */
    public function edit(string $key, string $value): array
    {
        $this->guard->role('site-role-admin', 'This account may not write the configuration.');
        $config = $this->configRepository->findOneBy(['slug' => trim($key)]);
        if (!$config instanceof Config || !$this->visible($config)) {
            throw new ToolCallException(sprintf('No configuration entry "%s".', $key));
        }
        if (true === $config->getIsSensitive() || true === $config->getIsRestricted() || str_starts_with($config->getSlug(), 'site-role-') || \in_array($config->getSlug(), self::DENYLIST, true)) {
            throw new ToolCallException('This entry is a secret or decides who may do what: it is written on the back office only.');
        }
        $config->setValue(self::typed($config, trim($value)))->setModification(new \DateTimeImmutable());
        $user = $this->security->getUser();
        $config->setUser($user instanceof UserInterface ? $user : null);
        $this->guard->valid($config);
        $this->entityManager->flush();
        $this->configService->invalidateCache();

        return ['key' => $config->getSlug(), 'value' => $config->getValue()];
    }

    // The value as the screen's field of its kind stores it, a yes or no for a switch and a whole number for a number, anything else refused rather than read as false or 0
    private static function typed(Config $config, string $value): ?string
    {
        if ('' === $value) {
            return null;
        }

        return match ($config->getKind()) {
            Config::TYPE_BOOL => (filter_var($value, \FILTER_VALIDATE_BOOLEAN, \FILTER_NULL_ON_FAILURE) ?? throw new ToolCallException('This entry is a switch: true or false.')) ? 'true' : 'false',
            Config::TYPE_INT => false !== filter_var($value, \FILTER_VALIDATE_INT) ? $value : throw new ToolCallException('This entry is a whole number.'),
            default => $value,
        };
    }

    // An entry restricted to the super admin is out of sight below them, as on the screen
    private function visible(Config $config): bool
    {
        return true !== $config->getIsRestricted() || $this->security->isGranted('ROLE_SUPER_ADMIN');
    }
}
