<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

// Implement to have bundle urls written to sitemap-<name>.xml and the index, without SiteBundle
interface SitemapProviderInterface
{
    // Name identifying the sub-sitemap, used as-is for the file name: 'book' gives public/sitemap-book.xml. Keep it short and stable, it ends up in a public url.
    public function getSitemapName(): string;

    // Urls with 0-10 priority, defaults filled by SitemapWriter, 'title'/'description' for llms.txt, optional 'videos'
    /** @return list<array{loc: string, lastmod?: string, changefreq?: string, priority?: int, title?: string, description?: string, videos?: list<array<string, string>>}> */
    public function getUrls(): array;
}
