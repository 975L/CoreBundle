<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

use c975L\UiBundle\Model\ReportTarget;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Contracts\Translation\TranslatableInterface;

// Implement to let visitors report problems on your bundle's things, naming kinds and resolving them; autoconfigured
#[AutoconfigureTag(self::TAG)]
interface ReportTargetProviderInterface
{
    public const string TAG = 'c975l.ui.report_target_provider';

    // The kinds of things this bundle lets visitors report on, each under the short stable string it is stored by ("page", "book"...), as the settings screen and the agents list them
    /** @return array<string, TranslatableInterface> */
    public function getReportTypes(): array;

    // Whether a kind accepts reports before an admin sets it: true for rarely wrong things, false for ones a site may not want
    public function isReportedByDefault(string $type): bool;

    // The reported thing from your own data, never visitor input, or null if not visible; url absolute or root path
    /**
     * @param string $key  the thing's id or slug, as the template placing the link gave it
     * @param int    $step 0 for the whole thing, else the 1-based number of one of its steps
     */
    public function resolveReportTarget(string $type, string $key, int $step = 0): ?ReportTarget;
}
