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

// Implement to let visitors report a problem on the things your bundle shows (a page, a book, a film...): the bundle owning them names their kinds and resolves one of them, this bundle never depending on it. Picked up by autoconfiguration, nothing to declare
#[AutoconfigureTag(self::TAG)]
interface ReportTargetProviderInterface
{
    public const string TAG = 'c975l.ui.report_target_provider';

    // The kinds of things this bundle lets visitors report on, each under the short stable string it is stored by ("page", "book"...), as the settings screen and the agents list them
    /** @return array<string, TranslatableInterface> */
    public function getReportTypes(): array;

    // Whether a kind is open to reports while no administrator has set it: true for what a site rarely gets wrong alone (a film's steps), false for what a public bundle's every site may not want (a book, a product), turned on from the Report settings screen
    public function isReportedByDefault(string $type): bool;

    // The thing a report is about, read from this bundle's own data and never from what the visitor sent, or null for anything a visitor may not see (unknown, draft, trashed, a step out of range). Its url is an absolute one or a path from the site's root, which the report route makes absolute
    /**
     * @param string $key  the thing's id or slug, as the template placing the link gave it
     * @param int    $step 0 for the whole thing, else the 1-based number of one of its steps
     */
    public function resolveReportTarget(string $type, string $key, int $step = 0): ?ReportTarget;
}
