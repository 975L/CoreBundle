<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Security\Voter;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

// Decides who may act on a given User row, EasyAdmin evaluating it per row, so one rule covers every action, later ones included
class UserManagementVoter extends Voter
{
    public const MANAGE = 'C975L_MANAGE_USER';

    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly Security $security,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::MANAGE === $attribute;
    }

    // Only a super admin manages a super admin's account, else an admin could change its email to reset the password, or delete it
    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        // Checked before site-role-admin as no role_hierarchy is shipped, else a ROLE_SUPER_ADMIN-only account would be refused every row
        if ($this->security->isGranted('ROLE_SUPER_ADMIN')) {
            return true;
        }

        if (!$this->security->isGranted((string) $this->configService->get('site-role-admin'))) {
            return false;
        }

        return !$subject instanceof UserInterface || !\in_array('ROLE_SUPER_ADMIN', $subject->getRoles(), true);
    }
}
