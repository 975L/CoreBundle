<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Request;

// An age verification service, auto-tagged and named in "age-verification-provider"; AgeVerifier alone judges the returned result
#[AutoconfigureTag('c975l.age_verification_provider')]
interface AgeVerificationProviderInterface
{
    // What "age-verification-provider" names it by ("gocam"), and the key of its script in assets/js/age-gate.js
    public function getSlug(): string;

    // The name the visitor is told verifies them ("go.cam")
    public function getName(): string;

    // Whether the site holds the credentials it needs - an unconfigured provider closes no gate at all
    public function isConfigured(): bool;

    // The url its frame opens, carrying the nonce the result has to bring back
    public function getFrameUrl(Request $request, string $nonce): string;

    // The nonce a result carries when it is genuine (signed by the service), recent and a success; null for anything else
    public function readVerifiedNonce(string $payload): ?string;
}
