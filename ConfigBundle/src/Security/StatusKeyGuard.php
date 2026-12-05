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

// The one door a console reading this site goes through: the "site-status-key" presented in a header, compared in constant time, shared by every route a console asks (the status report, the visitors' reports) so none of them weakens what the others check
class StatusKeyGuard
{
    // The key travels in a header, never in the query string: an url ends up in the access log and in the Referer of anything the site serves, a header does not
    public const string KEY_HEADER = 'X-Status-Key';

    // Signing what left the site let a short key be merely weak; authenticating who may read it makes it guessable online, against a route that can be asked as often as wanted. Below this length a key is treated as no key at all, the site answering nobody rather than answering weakly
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
