<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Twig;

use c975L\ConfigBundle\Security\Voter\BackOfficeAccessVoter;
use c975L\UiBundle\Service\MapProviderResolver;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Attribute\AsTwigFunction;

class MapExtension
{
    // What a marker and its bubble are built from; "icon" is the single marker's image url for mixed listings, else the bundle's default pin is used
    private const array DRAWN_KEYS = ['label', 'latitude', 'longitude', 'text', 'url', 'icon'];

    public function __construct(
        private readonly MapProviderResolver $mapProviderResolver,
        private readonly ?Security $security = null,
    ) {
    }

    // Drops points without coordinates (they would plot at 0,0) and renumbers from zero, since preserved keys encode as a JSON object the controller cannot draw
    #[AsTwigFunction('ui_map_points')]
    public function points(array $points): array
    {
        $drawable = array_filter(
            $points,
            static fn ($point): bool => is_array($point)
                && is_numeric($point['latitude'] ?? null)
                && is_numeric($point['longitude'] ?? null),
        );

        // Only what the page draws: the payload is a public attribute, so "mode", "address" and "geocodedAddress" are left out
        return array_values(array_map(
            static fn (array $point): array => array_intersect_key($point, array_flip(self::DRAWN_KEYS)),
            $drawable,
        ));
    }

    // Attributes the map component needs, read from the provider (see MapProviderInterface); nothing visitor-dependent as the block is cached under CACHE_TAG
    #[AsTwigFunction('ui_map_settings')]
    public function settings(): array
    {
        $provider = $this->mapProviderResolver->getProvider();

        return [
            'provider' => $provider?->getSlug() ?? '',
            'settings' => $provider?->getSettings() ?? [],
            'needsConsent' => $provider?->needsConsent() ?? false,
            // A provider missing its key draws nothing at all, so the component keeps the list of places on screen instead of a grey box the visitor cannot read
            'usable' => $provider?->isUsable() ?? false,
        ];
    }

    // Whether the page may explain a missing map, asked by the layout, never the cached map: only editors see the reason, visitors just the list of places
    #[AsTwigFunction('ui_map_diagnostic')]
    public function diagnostic(): bool
    {
        return $this->security?->isGranted(BackOfficeAccessVoter::ACCESS) ?? false;
    }

    // The place on the provider's own map, the link that works whether or not the page ever drew a map of its own
    #[AsTwigFunction('ui_map_place_url')]
    public function placeUrl(array $point): string
    {
        return $this->mapProviderResolver->getProvider()?->getPlaceUrl((string) $point['latitude'], (string) $point['longitude']) ?? '';
    }
}
