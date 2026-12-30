<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

// Per-user localStorage key as an HMAC with the app secret, so it never exposes the email on shared machines
class GuidedProjectKeyGenerator
{
    private const int LENGTH = 16;

    public function __construct(
        private readonly Security $security,
        #[Autowire(param: 'kernel.secret')]
        private readonly string $secret,
    ) {
    }

    // 16 hex chars (64 bits), far beyond what telling a site's handful of admins apart needs - an empty string when nobody is logged in, the panel then storing nothing at all (see GuidedProjectMountBuilder)
    public function getKey(): string
    {
        $user = $this->security->getUser();
        if (null === $user) {
            return '';
        }

        return substr(hash_hmac('sha256', $user->getUserIdentifier(), $this->secret), 0, self::LENGTH);
    }
}
