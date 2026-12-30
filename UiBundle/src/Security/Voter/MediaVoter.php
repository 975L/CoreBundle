<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Security\Voter;

use c975L\UiBundle\Entity\Media;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

// Decides who opens a media file: public for all, members-only for any signed-in user, no role on purpose
/** @extends Voter<string, Media> */
class MediaVoter extends Voter
{
    public const string VIEW = 'C975L_VIEW_MEDIA';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::VIEW === $attribute && $subject instanceof Media;
    }

    // An anonymous visitor carries a token too, one holding no user
    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return !$subject->isMembersOnly() || null !== $token->getUser();
    }
}
