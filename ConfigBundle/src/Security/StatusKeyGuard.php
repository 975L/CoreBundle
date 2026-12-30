<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Security;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;

// The one door for consoles reading the site: "site-status-key" header compared in constant time, shared by every console route
class StatusKeyGuard
{
    // The key travels in a header, never in the query string: an url ends up in the access log and in the Referer of anything the site serves, a header does not
    public const string KEY_HEADER = 'X-Status-Key';

    // Too short a key would be guessable online, so below this length it counts as no key and the site answers nobody
    private const int MIN_KEY_LENGTH = 32;

    // The logger is optional: an app without Monolog leaves it null and everything else works the same, only the refusals go unrecorded
    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    // Whether the request holds this site's key; an empty configured key is the default state and answers nobody, installing the bundle never making a site answer to a stranger
    public function isGranted(Request $request): bool
    {
        $key = trim((string) $this->configService->get('site-status-key'));
        $given = trim((string) $request->headers->get(self::KEY_HEADER));

        if (\strlen($key) >= self::MIN_KEY_LENGTH && '' !== $given && hash_equals($key, $given)) {
            return true;
        }

        // Only a presented key is logged: a bare request is any scanner walking urls, and logging those would bury the attempts that mean something under the noise
        if ('' !== $given) {
            $this->logger?->warning('Status key refused', [
                'reason' => \strlen($key) < self::MIN_KEY_LENGTH ? 'no usable key configured' : 'wrong key',
                'path' => $request->getPathInfo(),
                'ip' => $request->getClientIp(),
            ]);
        }

        return false;
    }
}
