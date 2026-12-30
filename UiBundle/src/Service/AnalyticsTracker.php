<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Contract\AnalyticsProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

// Single check whether the site measures audience, whatever provider, for the snippet and bundle events
class AnalyticsTracker
{
    use ConfigChosenProviderTrait;

    /**
     * @param iterable<AnalyticsProviderInterface> $providers
     */
    public function __construct(
        private readonly ConfigServiceInterface $configService,
        #[AutowireIterator('c975l.analytics_provider')]
        iterable $providers = [],
    ) {
        $this->indexProviders($providers);
    }

    // The provider "analytics-provider" names, when it is registered and configured: null measures nothing
    public function getProvider(): ?AnalyticsProviderInterface
    {
        $provider = $this->namedProvider('analytics-provider');

        return $provider instanceof AnalyticsProviderInterface && $provider->isConfigured() ? $provider : null;
    }

    public function isEnabled(): bool
    {
        return null !== $this->getProvider();
    }
}
