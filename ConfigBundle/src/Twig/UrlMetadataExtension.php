<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Twig;

use c975L\ConfigBundle\Entity\UrlMetadata;
use c975L\ConfigBundle\Service\UrlMetadataResolver;
use Twig\Attribute\AsTwigFunction;

// Gives layouts the url metadata for pages no entity answers for, called last so entities and templates speak first
class UrlMetadataExtension
{
    public function __construct(private readonly UrlMetadataResolver $urlMetadataResolver)
    {
    }

    // Null when no metadata was written for this url; $path names another url when one template serves several, preferably via path()
    #[AsTwigFunction('url_metadata')]
    public function getUrlMetadata(?string $path = null): ?UrlMetadata
    {
        return null === $path
            ? $this->urlMetadataResolver->forCurrentRequest()
            : $this->urlMetadataResolver->forPath($path);
    }

    // A listing passes its translated label here, so an editor's stored title wins over it instead of being unreachable
    #[AsTwigFunction('url_metadata_title')]
    public function getTitle(string $fallback, ?string $path = null): string
    {
        return $this->getUrlMetadata($path)?->getTitle() ?: $fallback;
    }

    // The same for the sentence a listing is shared and indexed with
    #[AsTwigFunction('url_metadata_summary')]
    public function getSummary(string $fallback, ?string $path = null): string
    {
        return $this->getUrlMetadata($path)?->getSummarySocialNetwork() ?: $fallback;
    }
}
