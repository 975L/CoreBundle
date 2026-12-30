<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Registry;

use c975L\UiBundle\Contract\PlaceholderMediaProviderInterface;

// Collects the app's placeholder media for the block showcase, the bundle shipping none
class PlaceholderMediaRegistry
{
    /**
     * @var array<string, mixed>
     */
    private array $media = [];

    // Called once per provider by ProviderPass - a later provider overrides an earlier one key by key, an empty value never overriding anything (see the interface: a partial declaration is legitimate)
    public function addProvider(PlaceholderMediaProviderInterface $provider): void
    {
        $declared = array_filter($provider->getPlaceholderMedia());

        // Merges "keyed_images" per name so one provider doesn't erase others, ignoring empty ones
        $declaredKeyed = array_filter($declared['keyed_images'] ?? []);
        $keyed = array_merge($this->media['keyed_images'] ?? [], $declaredKeyed);
        unset($declared['keyed_images']);

        $this->media = array_merge($this->media, $declared);

        if ([] !== $keyed) {
            $this->media['keyed_images'] = $keyed;
        }
    }

    /**
     * @return list<string>
     */
    public function getImages(): array
    {
        return $this->media['images'] ?? [];
    }

    // The pictures of one named thing, in the order they were declared - empty for anything the site has none of, which is what every site starts as and what each caller falls back from on its own.
    /** @return list<string> */
    public function getImagesFor(string $key): array
    {
        return $this->media['keyed_images'][$key] ?? [];
    }

    public function getVideo(): ?string
    {
        return $this->media['video'] ?? null;
    }

    public function getVideoEmbed(): ?string
    {
        return $this->media['video_embed'] ?? null;
    }

    public function getAudio(): ?string
    {
        return $this->media['audio'] ?? null;
    }

    public function getDocument(): ?string
    {
        return $this->media['document'] ?? null;
    }

    // The font file the demo dataset imports - null on a site declaring none, which then simply seeds no font
    public function getFont(): ?string
    {
        return $this->media['font'] ?? null;
    }
}
