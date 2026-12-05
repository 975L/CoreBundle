<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Model;

// What a report is about, as the bundle owning it resolved it: its name, the page showing it, and the step concerned when there is one
final readonly class ReportTarget
{
    public function __construct(
        public string $label,
        public string $url,
        public ?string $where = null,
    ) {
    }
}
