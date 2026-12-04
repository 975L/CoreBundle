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
use c975L\ConfigBundle\Entity\Child;
use c975L\ConfigBundle\Repository\ChildRepository;
use c975L\ConfigBundle\Security\ChildProfileLoader;
use c975L\ConfigBundle\Security\Voter\UserManagementVoter;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;
use Symfony\Bundle\SecurityBundle\Security;

// The children's profiles of an account as an administrator reads them, as the data export gives them: created, changed and deleted by their parents alone, from their account, never by an agent nor from the back office
class ChildTools
{
    public function __construct(
        private readonly McpGuard $guard,
        private readonly Security $security,
        private readonly ChildProfileLoader $childProfileLoader,
        private readonly ChildRepository $childRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /** @return iterable<McpTool> */
    public function getMcpTools(): iterable
    {
        yield new McpTool('config_account_children', 'Children\'s profiles of an account', 'For an administrator, on a site offering children\'s profiles: the profiles an account follows, each with its pseudo, year of birth, creation, last sign-in and parents; a parent alone creates, changes and deletes them, from their account.', $this->children(...));
    }

    // The profiles an account follows, created by it or by another parent who invited it
    /**
     * @param string $identifier the account's identifier, its email address
     *
     * @return list<array{pseudo: ?string, birthYear: ?int, creation: ?string, lastLogin: ?string, parents: list<string>}>
     */
    public function children(string $identifier): array
    {
        $this->guard->role('site-role-admin', 'This account may not read the accounts.');
        if (!$this->childProfileLoader->isEnabled()) {
            throw new ToolCallException('This site does not offer children\'s profiles ("child-profiles" is off).');
        }

        $user = $this->entityManager->getRepository(UserInterface::class)->findOneBy(['email' => trim($identifier)]);
        if (!$user instanceof UserInterface || !$this->security->isGranted(UserManagementVoter::MANAGE, $user)) {
            throw new ToolCallException('No account this one may manage holds this identifier.');
        }

        return array_map(static fn (Child $child): array => [
            'pseudo' => $child->getPseudo(),
            'birthYear' => $child->getBirthYear(),
            'creation' => $child->getCreation()?->format('Y-m-d H:i'),
            'lastLogin' => $child->getLastLogin()?->format('Y-m-d H:i'),
            'parents' => array_map(static fn (UserInterface $parent): string => $parent->getUserIdentifier(), $child->getParents()),
        ], $this->childRepository->findByParent($user));
    }
}
