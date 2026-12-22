<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use Symfony\Bundle\SecurityBundle\Security;

// Merges the essential actions contributed by every EssentialActionProvider (ConfigBundle's own core actions, plus any bundle satellite adding its own), sorted by "order" - a deliberate sequence, not the alphabetical merge MenuBuilder/AlertBuilder use
class EssentialActionBuilder
{
    public function __construct(
        private readonly iterable $essentialActionProviders,
        private readonly Security $security,
    ) {
    }

    // Every action the user may open, across every provider, sorted by "order" - an action whose "role" they lack is left out, rather than a link leading to a 403
    public function getActions(): array
    {
        $actions = array_filter(
            ProviderMerger::merge($this->essentialActionProviders, fn (EssentialActionProviderInterface $provider) => $provider->getEssentialActions()),
            fn (array $action) => !isset($action['role']) || $this->security->isGranted($action['role']),
        );

        usort($actions, fn (array $a, array $b) => $a['order'] <=> $b['order']);

        return $actions;
    }

    // {done: int, total: int} - the count shown beside the actions left to do, the panel going away once none is (see management/index.html.twig)
    public function getProgress(): array
    {
        $actions = $this->getActions();

        return [
            'done' => \count(array_filter($actions, fn (array $action) => $action['isDone'])),
            'total' => \count($actions),
        ];
    }
}
