<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Registry;

use c975L\UiBundle\Contract\ReportTargetProviderInterface;
use c975L\UiBundle\Model\ReportTarget;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Contracts\Translation\TranslatableInterface;

// Every kind of thing the installed bundles let visitors report on, and the provider answering for each
class ReportTargetRegistry
{
    /** @var array<string, ReportTargetProviderInterface>|null */
    private ?array $providersByType = null;

    /** @var array<string, TranslatableInterface>|null */
    private ?array $types = null;

    /** @param iterable<ReportTargetProviderInterface> $providers */
    public function __construct(
        #[AutowireIterator(ReportTargetProviderInterface::TAG)]
        private readonly iterable $providers,
    ) {
    }

    // The kinds offered, type => label, the first provider claiming a type keeping it
    /** @return array<string, TranslatableInterface> */
    public function types(): array
    {
        $this->load();

        return (array) $this->types;
    }

    public function has(string $type): bool
    {
        $this->load();

        return isset($this->providersByType[$type]);
    }

    // The thing behind a type and a key, null for a type nobody claims or a thing its owner does not show
    public function resolve(string $type, string $key, int $step = 0): ?ReportTarget
    {
        $this->load();

        return ($this->providersByType[$type] ?? null)?->resolveReportTarget($type, $key, $step);
    }

    // Whether a kind is open while no administrator has set it, as its provider says; false for a type nobody claims
    public function isReportedByDefault(string $type): bool
    {
        $this->load();

        return true === ($this->providersByType[$type] ?? null)?->isReportedByDefault($type);
    }

    private function load(): void
    {
        if (null !== $this->providersByType) {
            return;
        }

        $this->providersByType = [];
        $this->types = [];
        foreach ($this->providers as $provider) {
            foreach ($provider->getReportTypes() as $type => $label) {
                $this->providersByType[$type] ??= $provider;
                $this->types[$type] ??= $label;
            }
        }
    }
}
