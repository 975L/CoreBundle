<?php

/*
 * (c) 2026: 975L
 * (c) 2026: Laurent Marquet
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

// The site's own mobile app as the two systems know it, read from the "app-*" settings: what its native sign-in is checked against, and what the site publishes for the phones to trust it (see AppAssociationController)
class MobileApp
{
    // A SHA-256 fingerprint as the Play Console and keytool write it, its colons gone
    private const string FINGERPRINT_PATTERN = '/^[0-9A-F]{64}$/';

    public function __construct(
        private readonly ConfigServiceInterface $configService,
    ) {
    }

    // The bundle identifier of the iPhone app ("com.example.app"), which Apple names in the tokens it hands it
    public function iosBundleId(): ?string
    {
        return $this->value('app-ios-bundle-id');
    }

    // The iPhone app as Apple's association file names it, its team before its bundle identifier
    public function iosAppId(): ?string
    {
        $bundleId = $this->iosBundleId();
        $teamId = $this->value('login-apple-team-id');

        return null === $bundleId || null === $teamId ? null : $teamId . '.' . $bundleId;
    }

    // The package name of the Android app
    public function androidPackage(): ?string
    {
        return $this->value('app-android-package');
    }

    // The certificates the Android app is signed with, Google Play's and the local builds' ones, anything that is no SHA-256 left out
    /** @return list<string> in hexadecimal, without colons */
    public function androidFingerprints(): array
    {
        $fingerprints = array_map(
            static fn (string $fingerprint): string => strtoupper(str_replace(':', '', $fingerprint)),
            preg_split('/[\s,;]+/', (string) $this->value('app-android-fingerprints')) ?: []
        );

        return array_values(array_unique(array_filter($fingerprints, static fn (string $fingerprint): bool => 1 === preg_match(self::FINGERPRINT_PATTERN, $fingerprint))));
    }

    // The origins Android writes in what a passkey signs, one per certificate, where a browser writes the site's address
    /** @return list<string> */
    public function androidOrigins(): array
    {
        return array_map(
            static fn (string $fingerprint): string => 'android:apk-key-hash:' . rtrim(strtr(base64_encode((string) hex2bin($fingerprint)), '+/', '-_'), '='),
            $this->androidFingerprints()
        );
    }

    // The addresses of the site an iPhone opens in the app, as Apple's association file matches them ("/items/*"), anything that is no path of the site left out; an Android app names its own
    /** @return list<string> */
    public function linkPaths(): array
    {
        $paths = preg_split('/[\s,;]+/', (string) $this->value('app-link-paths')) ?: [];

        return array_values(array_unique(array_filter($paths, static fn (string $path): bool => str_starts_with($path, '/'))));
    }

    private function value(string $slug): ?string
    {
        $value = trim((string) $this->configService->get($slug));

        return '' === $value ? null : $value;
    }
}
