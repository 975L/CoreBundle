<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Map;

// OpenFreeMap's vector tiles drawn by MapLibre: no key, no cookie, sharp at every zoom. It extends the Leaflet provider because it falls back on it, settings and origins included, in a browser without WebGL or when OpenFreeMap does not answer (see assets/js/map-openfreemap.js), and because both link to the same OpenStreetMap pages
class OpenFreeMapProvider extends LeafletProvider
{
    private const string HOST = 'https://tiles.openfreemap.org';

    public function getSlug(): string
    {
        return 'openfreemap';
    }

    // Leaflet's own settings, plus the style and MapLibre's files. The worker's url is handed over because the versioned file name AssetMapper serves is not the one the library looks for beside itself. The credit is carried by the style's sources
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
