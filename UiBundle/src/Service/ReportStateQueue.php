<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\UiBundle\Form\ReportStateType;
use Symfony\Contracts\Service\ResetInterface;

// The report states chosen in a back-office form, held until the thing they belong to is stored (see ReportStateListener): a new thing gets its id only then
class ReportStateQueue implements ResetInterface
{
    /** @var list<array{object, string, string, ?bool}> */
    private array $pending = [];

    public function __construct(
        private readonly ReportService $reportService,
    ) {
    }

    // Holds the state chosen for a thing, replacing one chosen before for it
    public function add(object $entity, string $type, string $keyProperty, ?bool $state): void
    {
        $this->pending = array_values(array_filter($this->pending, static fn (array $row): bool => $row[0] !== $entity || $row[1] !== $type));
        $this->pending[] = [$entity, $type, $keyProperty, $state];
    }

    // Writes what was chosen for a thing now stored, and forgets it
    public function flush(object $entity): void
    {
        foreach ($this->pending as $index => [$pendingEntity, $type, $keyProperty, $state]) {
            if ($pendingEntity !== $entity) {
                continue;
            }
            unset($this->pending[$index]);
            $key = ReportStateType::keyOf($entity, $keyProperty);
            if (null !== $key) {
                $this->reportService->setState($type, $key, $state, false);
            }
        }
        $this->pending = array_values($this->pending);
    }

    public function reset(): void
    {
        $this->pending = [];
    }
}
