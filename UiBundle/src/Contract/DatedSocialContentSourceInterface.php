<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

use c975L\UiBundle\Model\SocialContent;

// Optional, for content tied to a date: SocialBundle picks by the post's planned date, passing over empty days
interface DatedSocialContentSourceInterface extends SocialContentSourceInterface
{
    // The content to post on $date (site time zone), or null, used instead of getNextContent() whenever the date is known
    /** @param list<string> $excludedIds */
    public function getContentForDate(\DateTimeImmutable $date, array $excludedIds): ?SocialContent;
}
