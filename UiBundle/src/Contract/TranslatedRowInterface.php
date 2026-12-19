<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

// Implement on an entity whose texts are translated through an AbstractRowTranslator
interface TranslatedRowInterface
{
    public function getId(): ?int;

    // Lays what a language says over the texts of the row, for the render being built and never persisted
    /** @param array<string, string|null> $values field => value */
    public function setTranslated(array $values): void;

    // The text the row itself carries, whatever language is being rendered
    public function getUntranslated(string $field): ?string;
}
