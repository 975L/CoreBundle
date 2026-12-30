<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use Nelmio\SecurityBundle\EventListener\ContentSecurityPolicyListener;

// Nonce of the response for code writing it outside templates; wraps NelmioSecurityBundle's final listener for testing
class CspNonceProvider
{
    // Null without a csp section, the listener being optionally injected so the container still compiles
    public function __construct(
        private readonly ?ContentSecurityPolicyListener $listener = null,
    ) {
    }

    // Also adds the nonce to style-src; empty when there is no policy, so no nonce attribute is written
    public function styleNonce(): string
    {
        return $this->listener?->getNonce('style') ?? '';
    }
}
