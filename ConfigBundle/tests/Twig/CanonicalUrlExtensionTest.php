<?php

/*
 * (c) 2026: 975L <contact@example.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Twig;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Twig\CanonicalUrlExtension;
use c975L\UiBundle\Service\Paginator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

class CanonicalUrlExtensionTest extends TestCase
{
    private function createExtension(?string $requestUri, ?string $siteUrl = 'https://example.com'): CanonicalUrlExtension
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnMap([
            ['site-url', $siteUrl],
        ]);

        $requestStack = new RequestStack();
        if (null !== $requestUri) {
            $requestStack->push(Request::create($requestUri));
        }

        return new CanonicalUrlExtension($configService, $requestStack, new Paginator($requestStack));
    }

    public function testCanonicalUrlOfAPageIsTheConfiguredHostPlusItsPath(): void
    {
        $extension = $this->createExtension('https://example.com/pages/blocks');

        $this->assertSame('https://example.com/pages/blocks', $extension->getCanonicalUrl());
    }

    public function testCanonicalUrlDropsTheQueryString(): void
    {
        $extension = $this->createExtension('https://example.com/pages/blocks?fbclid=abc&utm_source=newsletter');

        $this->assertSame('https://example.com/pages/blocks', $extension->getCanonicalUrl());
    }

    // A further page of a listing is a page of its own, the infinite scroll's "next" link being what a crawler follows to it
    public function testCanonicalUrlKeepsAFurtherPageNumber(): void
    {
        $extension = $this->createExtension('https://example.com/photos/vehicules?p=2&fbclid=abc');

        $this->assertSame('https://example.com/photos/vehicules?p=2', $extension->getCanonicalUrl());
    }

    // A page number sent as an array is no page number, never a 400 thrown while the error page renders
    public function testCanonicalUrlIgnoresAnArrayPageNumber(): void
    {
        $extension = $this->createExtension('https://example.com/catalog?p%5B0%5D=2');

        $this->assertSame('https://example.com/catalog', $extension->getCanonicalUrl());
    }

    // Page 1, or anything that is not a page number, is the listing itself
    public function testCanonicalUrlDropsAFirstOrInvalidPageNumber(): void
    {
        $this->assertSame('https://example.com/photos', $this->createExtension('https://example.com/photos?p=1')->getCanonicalUrl());
        $this->assertSame('https://example.com/photos', $this->createExtension('https://example.com/photos?p=abc')->getCanonicalUrl());
    }

    public function testCanonicalUrlDropsTheTrailingSlash(): void
    {
        $extension = $this->createExtension('https://example.com/pages/blocks/');

        $this->assertSame('https://example.com/pages/blocks', $extension->getCanonicalUrl());
    }

    public function testCanonicalUrlOfTheSiteRootKeepsItsSlash(): void
    {
        $extension = $this->createExtension('https://example.com/');

        $this->assertSame('https://example.com/', $extension->getCanonicalUrl());
    }

    // A "collection" block's item detail has a path of its own, and must keep it rather than resolve to the Page serving it
    public function testCanonicalUrlOfACollectionItemDetailKeepsItsOwnPath(): void
    {
        $extension = $this->createExtension('https://example.com/pages/blocks-details/mon-item');

        $this->assertSame('https://example.com/pages/blocks-details/mon-item', $extension->getCanonicalUrl());
    }

    // Whichever host and scheme the visitor came through, the canonical is the site's own - "www" and http variants must not each declare themselves canonical
    public function testCanonicalUrlUsesTheConfiguredHostRatherThanTheRequestedOne(): void
    {
        $extension = $this->createExtension('http://www.example.com/pages/blocks');

        $this->assertSame('https://example.com/pages/blocks', $extension->getCanonicalUrl());
    }

    public function testCanonicalUrlIsNullWithoutARequest(): void
    {
        $extension = $this->createExtension(null);

        $this->assertNull($extension->getCanonicalUrl());
    }

    public function testCanonicalUrlIsNullWhenSiteUrlIsNotConfigured(): void
    {
        $extension = $this->createExtension('https://example.com/pages/blocks', null);

        $this->assertNull($extension->getCanonicalUrl());
    }

    public function testCanonicalUrlToleratesASiteUrlWithATrailingSlash(): void
    {
        $extension = $this->createExtension('https://example.com/pages/blocks', 'https://example.com/');

        $this->assertSame('https://example.com/pages/blocks', $extension->getCanonicalUrl());
    }
}
