<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Registry;

use c975L\UiBundle\Contract\MediaUsageProviderInterface;
use c975L\UiBundle\Entity\Media;

class MediaUsageRegistry
{
    /** @var MediaUsageProviderInterface[] */
    private array $providers = [];

    public function addProvider(MediaUsageProviderInterface $provider): void
    {
        $this->providers[] = $provider;
    }

    // Merges usages contributed by every provider for the given Media rows
    public function getUsages(array $medias): array
    {
        $usages = [];
        foreach ($this->providers as $provider) {
            foreach ($provider->getUsages($medias) as $mediaId => $links) {
                $usages[$mediaId] = array_merge($usages[$mediaId] ?? [], $links);
            }
        }

        return $usages;
    }

    // Ids of media used only by binned owners, per "binned" usages; unused media are never included, to stay findable
    /**
     * @param Media[] $medias
     *
     * @return list<int>
     */
    public function getBinnedOnlyMediaIds(array $medias): array
    {
        $binnedOnly = [];
        foreach ($this->getUsages($medias) as $mediaId => $links) {
            $verdicts = array_column($links, 'binned');

            if ([] !== $verdicts && array_all($verdicts, static fn (bool $binned): bool => $binned)) {
                $binnedOnly[] = $mediaId;
            }
        }

        return $binnedOnly;
    }
}
