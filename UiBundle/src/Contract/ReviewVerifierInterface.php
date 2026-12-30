<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

// Tells whether a reviewer really got the thing, for the "vérifié" badge; auto-discovered, other kinds stay unverified
interface ReviewVerifierInterface
{
    // The owner vocabulary this verifier answers for ("shop_product"...), the same word the review is filed under
    public function supports(string $ownerType): bool;

    // Whether that address got hold of that thing. False on anything it cannot establish: the badge says the site checked, so an unanswerable question is not a yes
    public function hasObtained(string $ownerType, int $ownerId, string $email): bool;
}
