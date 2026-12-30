<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Twig;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Service\Paginator;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Attribute\AsTwigFunction;

// Builds the canonical url without query string or trailing slash variants, not via PagePublicUrlResolver, which would collapse collection items
class CanonicalUrlExtension
{
    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly RequestStack $requestStack,
        private readonly Paginator $paginator,
    ) {
    }

    // Null outside http requests or before "site-url" is set, so no canonical is emitted rather than one pointing at a wrong host
    #[AsTwigFunction('canonical_url')]
    public function getCanonicalUrl(): ?string
    {
        $request = $this->requestStack->getCurrentRequest();
        $siteUrl = $this->configService->get('site-url');
        if (null === $request || !$siteUrl) {
            return null;
        }

        // getPathInfo() drops the query string; the site root keeps its slash and other paths lose theirs, as the sitemap declares them
        $path = rtrim($request->getPathInfo(), '/');

        // A further listing page holds other items, so it is canonical to itself, else Google reports a different canonical
        $page = $this->paginator->getPage($request->query);
        $query = $page > 1 ? '?' . Paginator::PAGE_PARAMETER . '=' . $page : '';

        return rtrim((string) $siteUrl, '/') . ('' === $path ? '/' : $path) . $query;
    }
}
