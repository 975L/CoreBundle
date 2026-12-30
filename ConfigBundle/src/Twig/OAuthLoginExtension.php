<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Twig;

use c975L\ConfigBundle\Security\OAuthLoginProviderInterface;
use c975L\ConfigBundle\Security\OAuthLoginProviderRegistry;
use Twig\Attribute\AsTwigFunction;

// Passes the enabled login providers to Security/OAuthLogin as a function, since anonymous template components take no dependency
class OAuthLoginExtension
{
    public function __construct(
        private readonly OAuthLoginProviderRegistry $providerRegistry,
    ) {
    }

    // The providers holding credentials, empty on a site that configured none - which is how every site starts.
    /** @return array<OAuthLoginProviderInterface> */
    #[AsTwigFunction('oauth_login_providers')]
    public function getOAuthLoginProviders(): array
    {
        return $this->providerRegistry->enabled();
    }
}
