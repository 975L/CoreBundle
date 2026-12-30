<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

interface GuidedProjectProviderInterface
{
    // Replayable task walkthrough with no "isDone", bundle blocks of 1000, "url" or "highlight" per step, optional narration
    /** @return list<array{slug: string, label: string, description?: ?string, translation_domain: string, order: int, role?: string|list<string>|null, steps: list<array{label: string, description?: ?string, narration?: ?string, url?: ?string, highlight?: ?string}>}> */
    public function getGuidedProjects(): array;
}
