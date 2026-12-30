<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

// Implement to give a demo site a bundle's own dataset, recorded as written and only that removed on reload, never whole tables
interface DemoFixtureProviderInterface
{
    // Entities in flush order; give VichUploader a temporary file copy, as it moves it; only yielded ones and cascades are removed
    /** @return iterable<object> */
    public function getDemoFixtures(): iterable;
}
