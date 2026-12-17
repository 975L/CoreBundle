<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Security;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

// Where a visitor was heading when they signed up (the children's profiles, a protected page), kept in the session as the page signing in lands on, carried through the signed confirmation link (see EmailVerifier) and kept again when it is opened, so that signing in lands there even on another browser or device than the one the form was filled in on
class SignUpTargetPath
{
    use TargetPathTrait;

    // The query parameter of the confirmation link holding it, signed with the rest of the link
    public const string PARAMETER = 'next';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly Security $security,
    ) {
    }

    // The page the visitor of the current request is heading to, as a path of this site; null without a request, a session or such a page
    public function current(): ?string
    {
        $request = $this->requestStack->getCurrentRequest();
        if (null === $request || !$request->hasSession()) {
            return null;
        }

        return self::localPath($this->getTargetPath($request->getSession(), $this->firewall($request)));
    }

    // Kept as the page signing in lands on, as a path of this site
    public function keep(Request $request, ?string $url): void
    {
        $path = self::localPath($url);
        if (null === $path || !$request->hasSession()) {
            return;
        }

        $this->saveTargetPath($request->getSession(), $this->firewall($request), $path);
    }

    // The firewall of that request, "main" outside any
    private function firewall(Request $request): string
    {
        return $this->security->getFirewallConfig($request)?->getName() ?? 'main';
    }

    // The path and query of a URL, its host dropped, null for what a browser could read as another host ("//host", "/\host")
    private static function localPath(?string $url): ?string
    {
        $parts = null === $url ? false : parse_url($url);
        $path = false === $parts ? '' : $parts['path'] ?? '';
        if (!str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, '\\')) {
            return null;
        }

        return $path . (isset($parts['query']) ? '?' . $parts['query'] : '');
    }
}
