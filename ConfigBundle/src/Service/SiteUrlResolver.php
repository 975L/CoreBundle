<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

// The one spelling of the site root for site-wide checks, so the dashboard never shows two rows; matches SiteBundle's home Page url
class SiteUrlResolver
{
    public function __construct(
        private readonly ConfigServiceInterface $configService,
    ) {
    }

    // "https://example.com/", or null while "site-url" isn't configured yet - every caller treats that the same way (nothing to check)
    public function siteRoot(): ?string
    {
        $siteUrl = $this->siteUrl();

        return null === $siteUrl ? null : $siteUrl . '/';
    }

    // The configured host without its trailing slash, null when unconfigured - a path appended to it already opens with a slash, and a "site-url" saved as "https://example.com/" would otherwise double it
    public function siteUrl(): ?string
    {
        $siteUrl = trim((string) $this->configService->get('site-url'));

        return '' === $siteUrl ? null : rtrim($siteUrl, '/');
    }
}
