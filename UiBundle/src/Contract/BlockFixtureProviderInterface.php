<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

// Implement to feed block showcases with sample data for your "ui.block" kinds without UiBundle knowing them
interface BlockFixtureProviderInterface
{
    // "data" matches Block::setData()'s shape; a single unlabelled example may use '' as variant key
    /** @return array<string, array<string, array<string, mixed>>> block kind => variant label => data */
    public function getFixtures(): array;
}
