<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

use c975L\UiBundle\Entity\Review;

// Sends back-office review replies to their platform; declared here so this bundle can get "no" rather than a missing service
interface ReviewReplyPublisherInterface
{
    // Whether this review belongs to a platform this publisher speaks for and still holds the credentials to reach, which is what tells the admin screen to offer the reply field
    public function supports(Review $review): bool;

    // Publishes or removes (if empty) the review reply, throwing on failure so visitors never see an answer the author didn't receive
    public function publish(Review $review): void;
}
