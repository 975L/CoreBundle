<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Security;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

// Sends anonymous visitors to the login form in the page's language through "?_locale=", as "/login" has no localised url
class LoginEntryPoint implements AuthenticationEntryPointInterface
{
    // Name of the login route, as scaffolded by this bundle and used across the c975L apps
    private const string LOGIN_ROUTE = 'app_login';

    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    // Redirects to the login form, with the language the asked route says, if it says one
    public function start(Request $request, ?AuthenticationException $authException = null): RedirectResponse
    {
        $locale = $request->attributes->get('_locale');

        return new RedirectResponse($this->urlGenerator->generate(self::LOGIN_ROUTE, \is_string($locale) ? ['_locale' => $locale] : []));
    }
}
