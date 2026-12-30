<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Map;

// OpenFreeMap with MapLibre, no key or cookie; extends Leaflet as its fallback without WebGL or service
class OpenFreeMapProvider extends LeafletProvider
{
    private const string HOST = 'https://tiles.openfreemap.org';

    public function getSlug(): string
    {
        return 'openfreemap';
    }

    // Adds style and MapLibre files to Leaflet settings; the worker url is passed as AssetMapper versions its name
    public function getSettings(): array
    {
        return [
            ...parent::getSettings(),
            'style' => self::HOST . '/styles/liberty',
            'maplibreScript' => $this->packages->getUrl('bundles/c975lui/js/maplibre-gl.js'),
            'maplibreWorker' => $this->packages->getUrl('bundles/c975lui/js/maplibre-gl-worker.js'),
            'maplibreStylesheet' => $this->packages->getUrl('bundles/c975lui/css/maplibre-gl.css'),
        ];
    }

    // The style, its tiles, its sprites and its fonts are all fetched by script, hence "connect" and not "img"
    public static function getOrigins(): array
    {
        return [...parent::getOrigins(), 'connect' => [self::HOST]];
    }
}
