<?php

/*
 * (c) 2026: 975L
 * (c) 2026: Laurent Marquet
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Security;

use Symfony\Component\String\UnicodeString;

// The account the sign-in attempts are counted on, shared by the members' door and the children's
trait CountedAccountTrait
{
    // The identifier of the account found, the database ignoring the accents typed. With none found, the one typed without its accents: the count then runs out alike, and tells nobody whether the account exists
    private static function countedAccount(?string $found, string $typed): string
    {
        if (null !== $found) {
            return mb_strtolower($found);
        }

        return new UnicodeString(mb_strtolower(trim($typed)))->normalize(UnicodeString::NFD)->replaceMatches('/\p{Mn}+/u', '')->toString();
    }
}
