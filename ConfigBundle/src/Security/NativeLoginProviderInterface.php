<?php

/*
 * (c) 2026: 975L
 * (c) 2026: Laurent Marquet
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Security;

// A provider whose own window opens inside a mobile app (Google's account picker, Apple's sheet): the app is handed an id_token and passes it on, so everything in it is checked here, its signature first (see NativeIdentityVerifier)
interface NativeLoginProviderInterface extends OAuthLoginProviderInterface
{
    // Where the provider publishes the keys it signs its tokens with (JWKS)
    public function getKeysEndpoint(): string;

    // The names the provider signs under
    /** @return list<string> */
    public function getIssuers(): array;

    // Who the tokens handed to this site's app are made for, empty while the app is not declared: its native window is then not offered
    /** @return list<string> */
    public function getNativeAudiences(): array;

    // What the app's native window is opened with on an iPhone, null when it cannot be there
    public function getIosClientId(): ?string;

    // Whether the native window opens on Android too, the app going through the browser otherwise
    public function isNativeOnAndroid(): bool;
}
