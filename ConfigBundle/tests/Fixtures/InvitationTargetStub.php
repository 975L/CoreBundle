<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Fixtures;

use c975L\ConfigBundle\Contract\InvitationTargetInterface;
use c975L\ConfigBundle\Contract\UserInterface;

// What a bundle ties an invited account to: a catalog holding "item-1" alone, the accounts tied kept to be read back
class InvitationTargetStub implements InvitationTargetInterface
{
    /** @var list<array{string, UserInterface}> */
    public array $accepted = [];

    public function getInvitationTargetKey(): string
    {
        return 'catalog';
    }

    public function getInvitationSubject(string $reference): ?string
    {
        return 'item-1' === $reference ? 'Item 1' : null;
    }

    public function acceptInvitation(string $reference, UserInterface $user): ?string
    {
        $this->accepted[] = [$reference, $user];

        return '/catalog/' . $reference;
    }
}
