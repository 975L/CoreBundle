<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

// Marks an entity whose original upload is copied aside before VichImageResizeListener converts it, the served derivatives staying in place
interface VichOriginalKeepableInterface
{
    /**
     * @return string|null directory relative to the project root (e.g. "private"), null to keep no original at all - decided per entity, an upload screen being free to offer the choice
     */
    public function getOriginalDirectory(): ?string;

    // Called back with the path the original was written to, relative to that directory, so the entity can serve and delete it afterwards - null when nothing was kept.
    public function setOriginalFilename(?string $filename): void;
}
