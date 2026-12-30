<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use c975L\ConfigBundle\Security\ChildProfileLoader;
use c975L\ConfigBundle\Security\NativeLoginProviderInterface;
use c975L\ConfigBundle\Security\OAuthLoginProviderInterface;
use c975L\ConfigBundle\Security\OAuthLoginProviderRegistry;
use c975L\UiBundle\Twig\FormUrlExtension;
use Symfony\Component\HttpFoundation\Request;

// The ways to sign in this site offers, told to its own app: what its sign-in screen shows, and the pages of the site it opens for what stays there (a new account, a password lost)
class AppLoginOffer
{
    public function __construct(
        private readonly OAuthLoginProviderRegistry $providerRegistry,
        private readonly PasskeyManager $passkeyManager,
        private readonly ChildProfileLoader $childProfileLoader,
        private readonly FormUrlExtension $formUrl,
        private readonly LocalizedUrlGenerator $localizedUrl,
    ) {
    }

    // "children" is null on a site without children's profiles, whose app then asks no age
    /** @return array<string, mixed> */
    public function describe(Request $request): array
    {
        $absolute = static fn (string $url): string => str_starts_with($url, '/') ? $request->getSchemeAndHttpHost() . $url : $url;

        return [
            'passkeys' => $this->passkeyManager->isEnabled(),
            'providers' => array_map(self::provider(...), $this->providerRegistry->enabled()),
            'register' => $absolute($this->formUrl->getFormUrl('register')),
            'forgotten' => $absolute($this->formUrl->getFormUrl('reset_password_request')),
            'children' => $this->childProfileLoader->isEnabled() ? [
                'forgotten' => $absolute($this->localizedUrl->path('config_child_recovery')),
                'register' => $absolute($this->localizedUrl->path('config_child_sign_up')),
            ] : null,
        ];
    }

    // A provider and where its own window opens inside the app, the browser standing in everywhere else
    /** @return array{key: string, name: string, clientId: ?string, iosClientId: ?string, android: bool} */
    private static function provider(OAuthLoginProviderInterface $provider): array
    {
        $native = $provider instanceof NativeLoginProviderInterface;

        return [
            'key' => $provider->getKey(),
            'name' => $provider->getName(),
            'clientId' => $provider->getClientId(),
            'iosClientId' => $native ? $provider->getIosClientId() : null,
            'android' => $native && $provider->isNativeOnAndroid(),
        ];
    }
}
