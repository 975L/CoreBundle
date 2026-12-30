<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Security\Voter;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

// Gates back office entry as "any of the three bars", since no role_hierarchy is shipped and ROLE_ADMIN alone would fail the editor gate
class BackOfficeAccessVoter extends Voter
{
    public const ACCESS = 'C975L_ACCESS_BACK_OFFICE';

    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly Security $security,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::ACCESS === $attribute;
    }

    // Any of four bars: contributor opens the floor only, then editor, admin and ROLE_SUPER_ADMIN, each held outright rather than inherited
    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        foreach (['site-role-contributor', 'site-role-editor', 'site-role-admin'] as $slug) {
            $role = (string) $this->configService->get($slug);

            if ('' !== $role && $this->security->isGranted($role)) {
                return true;
            }
        }

        return $this->security->isGranted('ROLE_SUPER_ADMIN');
    }
}
