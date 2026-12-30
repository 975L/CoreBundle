<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use Symfony\Bundle\SecurityBundle\Security;

// Whether a typed address is the signed-in account's, the only proof, as unconfirmed accounts can't sign in
class CurrentAccountAddress
{
    public function __construct(
        private readonly Security $security,
    ) {
    }

    // Signed-in account's address to prefill forms, getEmail() checked since no ecosystem interface declares it
    public function address(): ?string
    {
        $user = $this->security->getUser();
        $address = null !== $user && method_exists($user, 'getEmail') ? $user->getEmail() : null;

        return \is_string($address) && '' !== trim($address) ? $address : null;
    }

    // Whether this address is the one of the account signed in, whatever its case or surrounding spaces
    public function owns(?string $email): bool
    {
        $address = $this->address();

        return null !== $address && self::normalize($address) === self::normalize($email);
    }

    private static function normalize(?string $email): string
    {
        return strtolower(trim((string) $email));
    }
}
