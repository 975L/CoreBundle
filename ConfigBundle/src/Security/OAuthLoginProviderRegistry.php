<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Security;

use c975L\ConfigBundle\Service\OAuthLoginClient;

// Every installed provider and those this site configured, which the login page shows and /connect/{provider} accepts; none by default
class OAuthLoginProviderRegistry
{
    /**
     * @param iterable<OAuthLoginProviderInterface> $providers
     */
    public function __construct(
        private readonly iterable $providers,
        private readonly OAuthLoginClient $oauthLoginClient,
    ) {
    }

    // The providers this site holds credentials for, in the order they were registered.
    /** @return array<OAuthLoginProviderInterface> */
    public function enabled(): array
    {
        $enabled = [];
        foreach ($this->providers as $provider) {
            if ($this->oauthLoginClient->isConfigured($provider)) {
                $enabled[] = $provider;
            }
        }

        return $enabled;
    }

    // Resolves /connect/{provider}; unknown keys and missing credentials answer alike, so a guessed url reveals nothing
    public function get(string $key): ?OAuthLoginProviderInterface
    {
        foreach ($this->enabled() as $provider) {
            if ($provider->getKey() === $key) {
                return $provider;
            }
        }

        return null;
    }
}
