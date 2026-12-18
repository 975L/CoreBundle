<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Twig;

use c975L\ConfigBundle\Security\ChildLoginState;
use c975L\ConfigBundle\Security\ChildProfileLoader;
use c975L\ConfigBundle\Service\PasskeyManager;
use Twig\Attribute\AsTwigFunction;

// What the Security/Login component has to know of the site and of the sign-in just refused, an anonymous component having no class to be given them by (see OAuthLoginExtension)
class LoginExtension
{
    public function __construct(
        private readonly ChildProfileLoader $childProfileLoader,
        private readonly ChildLoginState $childLoginState,
        private readonly PasskeyManager $passkeyManager,
    ) {
    }

    // Whether the children of a member sign in on this site
    #[AsTwigFunction('child_profiles_enabled')]
    public function areChildProfilesEnabled(): bool
    {
        return $this->childProfileLoader->isEnabled();
    }

    // The child's sign-in just refused, said once
    /** @return array{pseudo: string, message: string, data: array<string, mixed>}|null */
    #[AsTwigFunction('child_login_state')]
    public function getChildLoginState(): ?array
    {
        return $this->childLoginState->take();
    }

    // Whether the site signs in with a fingerprint or a face
    #[AsTwigFunction('passkeys_enabled')]
    public function arePasskeysEnabled(): bool
    {
        return $this->passkeyManager->isEnabled();
    }
}
