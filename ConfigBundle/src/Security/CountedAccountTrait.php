<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Security;

use Symfony\Component\String\UnicodeString;

// The account the sign-in attempts are counted on, shared by the members' door and the children's
trait CountedAccountTrait
{
    // The found account's identifier, accents ignored by the database; else the typed one unaccented, so throttling doesn't reveal whether it exists
    private static function countedAccount(?string $found, string $typed): string
    {
        if (null !== $found) {
            return mb_strtolower($found);
        }

        return new UnicodeString(mb_strtolower(trim($typed)))->normalize(UnicodeString::NFD)->replaceMatches('/\p{Mn}+/u', '')->toString();
    }
}
