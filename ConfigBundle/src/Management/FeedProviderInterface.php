<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

// Implement to serve the bundle's latest content as an Atom feed, collected by FeedRenderer
interface FeedProviderInterface
{
    // Name identifying the feed, used as-is in its url: 'strip' gives /feed/strip.xml. Lowercase letters only, short and stable
    public function getFeedName(): string;

    // Title of the feed, as a feed reader shows it. Must not query the database: it is read on every page to build the <head> links
    public function getFeedTitle(): string;

    // Newest entries up to $limit with absolute urls, [] disabling the feed when content is off the site
    /** @return list<array{url: string, title: string, updated: \DateTimeInterface, summary?: ?string, image?: ?string}> */
    public function getEntries(int $limit): array;
}
