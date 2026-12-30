<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Model;

// What a provider tells about a sign-in; $emailVerified secures email-only account linking, so it must be false unless the provider guarantees ownership
readonly class OAuthIdentity
{
    public function __construct(
        public string $email,
        public bool $emailVerified,
    ) {
    }
}
