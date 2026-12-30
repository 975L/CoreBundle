<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

// Tells the languages a text can be seeded in without the translator's fallback writing one language under another
interface CatalogueLocalesInterface
{
    // The site's languages having a catalogue for the domain, their own or their parent's, plus English when the default one has none; never empty
    /** @return list<string> */
    public function shipping(string $domain): array;
}
