<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

// Implement to add rows needing identifiers after the first flush, like frozen order snapshots; object references belong in getDemoFixtures()
interface DemoFixtureLinkerInterface
{
    // Entities persisted after the first flush, in flush order; a linker may query back seeded rows by natural key
    /** @return iterable<object> */
    public function getLinkedDemoFixtures(): iterable;
}
