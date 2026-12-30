<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Translation\LocaleSwitcher;

// Shared handling for "/shop" and "/en/shop" pairs: refuse an unsupported language, redirect for the asked one, set cache Vary
class LocalizedRouteNegotiator
{
    public function __construct(
        private readonly SiteLocales $siteLocales,
        private readonly LocaleSwitcher $localeSwitcher,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    // Refuses a localised url the thing says nothing in: it would otherwise answer the writing language's words under another language's address, duplicate content under a lying hreflang
    /** @param list<string> $translatedLocales */
    public function isTranslated(Request $request, array $translatedLocales): bool
    {
        $locale = $request->attributes->get('_locale');

        return !\is_string($locale) || '' === $locale || \in_array($locale, $translatedLocales, true);
    }

    // Redirect target only for a language actually asked (browser, menu query, session "_locale"), else null and the writing language is restored
    /**
     * @param list<string>         $translatedLocales
     * @param array<string, mixed> $parameters
     */
    public function redirectToAskedLanguage(Request $request, array $translatedLocales, string $route, array $parameters = []): ?RedirectResponse
    {
        if (null !== $request->attributes->get('_locale')) {
            return null;
        }

        $locale = $request->getLocale();

        $asked = $locale === $request->getPreferredLanguage($this->siteLocales->all())
            || $locale === $request->query->get('_locale')
            || ($request->hasPreviousSession() && $locale === $request->getSession()->get('_locale'));

        if ($asked && $locale !== $this->siteLocales->getDefaultLocale() && \in_array($locale, $translatedLocales, true)) {
            // Keeps the query string, with route params then language first so a visitor's own "?page=" or "?_locale=" cannot override them
            return new RedirectResponse($this->urlGenerator->generate($route . '_localized', $parameters + ['_locale' => $locale] + $request->query->all()));
        }

        $this->localeSwitcher->setLocale($this->siteLocales->getDefaultLocale());
        $request->setLocale($this->siteLocales->getDefaultLocale());

        return null;
    }

    // The route as the bundle declared it, whichever of the pair answered, so controllers comparing route names still recognise it
    public function bareRoute(Request $request): ?string
    {
        $route = $request->attributes->get('_route');
        if (!\is_string($route) || '' === $route) {
            return null;
        }

        return str_ends_with($route, LocalizedUrlGenerator::LOCALIZED_SUFFIX)
            ? substr($route, 0, -\strlen(LocalizedUrlGenerator::LOCALIZED_SUFFIX))
            : $route;
    }

    // A bare url's response depends on the browser language, which shared caches must be told; a localised url varies on nothing
    public function vary(Request $request, Response $response): Response
    {
        if (null === $request->attributes->get('_locale') && $this->siteLocales->isMultilingual()) {
            $response->setVary('Accept-Language', false);
        }

        return $response;
    }
}
