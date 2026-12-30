<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

// Implemented by whatever publishes guided project films on the site, "Watch the film" falling back to EcosystemUrls::TUTORIAL_FILM for unanswered projects
interface TutorialFilmUrlProviderInterface
{
    // Where this site shows the film of the given project, null when it has none of its own
    public function getFilmUrl(string $slug): ?string;
}
