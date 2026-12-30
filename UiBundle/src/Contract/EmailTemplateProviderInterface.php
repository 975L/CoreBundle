<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

// Declares a bundle's transactional emails, read by the seeding command and health check, so none go silently missing (auto-discovered)
interface EmailTemplateProviderInterface
{
    /**
     * @return array<string, array<string, list<array{0: string, 1: ?string, 2: ?string, 3: ?string, 4: ?string, 5: ?string}>>>
     *                                                                                                                          template name => locale => list of [type, heading, level, content, label, url] tuples, the shape FormSeeder::ensureEmailTemplate() seeds from
     */
    public function getEmailTemplates(): array;
}
