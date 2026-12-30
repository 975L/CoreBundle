<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingExceptionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

// Url of a route in the page's reading language, for links generated in templates that would otherwise send "/en/shop" back to the writing language
class LocalizedUrlGenerator
{
    // Name of the second route of the pair, public so a controller can tell them apart (see LocalizedRouteNegotiator::bareRoute)
    public const string LOCALIZED_SUFFIX = '_localized';

    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly SiteLocales $siteLocales,
        private readonly RequestStack $requestStack,
    ) {
    }

    // The route or its localised twin; $locales limits to languages the target answers, $locale overrides, $referenceType allows absolute urls
    /**
     * @param array<string, mixed> $parameters
     * @param list<string>|null    $locales
     */
    public function path(string $route, array $parameters = [], ?array $locales = null, ?string $locale = null, int $referenceType = UrlGeneratorInterface::ABSOLUTE_PATH): string
    {
        $locale = $this->readingLocale($locale);
        if (null === $locale || (null !== $locales && !\in_array($locale, $locales, true))) {
            return $this->urlGenerator->generate($route, $parameters, $referenceType);
        }

        try {
            return $this->urlGenerator->generate($route . self::LOCALIZED_SUFFIX, $parameters + ['_locale' => $locale], $referenceType);
        } catch (RoutingExceptionInterface) {
            // No localised twin, or none answering for these parameters: the bare url is what this link has always been
            return $this->urlGenerator->generate($route, $parameters, $referenceType);
        }
    }

    // Language menu urls for the current screen, as bare urls with "?_locale=xx" so LocaleListener keeps the choice; empty if one language or per row
    /** @return array<string, string> locale => url */
    public function screenLanguages(): array
    {
        $request = $this->requestStack->getCurrentRequest();
        $route = $request?->attributes->get('_route');
        if (!\is_string($route) || '' === $route || !$this->siteLocales->isMultilingual()) {
            return [];
        }

        // The bare route is the one a language menu links to, whichever of the pair is being read
        $bare = str_ends_with($route, self::LOCALIZED_SUFFIX) ? substr($route, 0, -\strlen(self::LOCALIZED_SUFFIX)) : $route;

        $parameters = (array) $request->attributes->get('_route_params');
        unset($parameters['_locale']);

        // Probed with a locale the twin accepts, as its requirement refuses the writing language (see c975LConfigBundle::declareLocalesPattern)
        $spoken = array_values(array_filter($this->siteLocales->all(), fn (string $locale): bool => $locale !== $this->siteLocales->getDefaultLocale()));
        if ([] === $spoken) {
            return [];
        }

        try {
            // Asked of the twin rather than of the bare route: it is its existence that says this screen is answered in several languages at all
            $this->urlGenerator->generate($bare . self::LOCALIZED_SUFFIX, $parameters + ['_locale' => $spoken[0]]);
            $path = $this->urlGenerator->generate($bare, $parameters);
        } catch (RoutingExceptionInterface) {
            return $this->selfLocalizedLanguages($request);
        }

        $languages = [];
        foreach ($this->siteLocales->all() as $locale) {
            $languages[$locale] = $path . (str_contains($path, '?') ? '&' : '?') . '_locale=' . $locale;
        }

        return $languages;
    }

    // The route in another language when its path says so, else null, as a "_locale" in the query would answer the same language again
    /** @param array<string, mixed> $query */
    public function sameRouteIn(Request $request, string $locale, array $query = []): ?string
    {
        $route = $request->attributes->get('_canonical_route') ?? $request->attributes->get('_route');
        $parameters = $request->attributes->get('_route_params');
        if (!\is_string($route) || !\is_array($parameters) || !isset($parameters['_locale'])) {
            return null;
        }

        unset($parameters['_canonical_route']);

        try {
            $url = $this->urlGenerator->generate($route, ['_locale' => $locale] + $parameters + $query);
        } catch (RoutingExceptionInterface) {
            return null;
        }

        parse_str((string) parse_url($url, \PHP_URL_QUERY), $leftOver);

        return isset($leftOver['_locale']) ? null : $url;
    }

    // Twinless route with a localised path, offered per accepted language, none if urls are identical; the menu sends "?_locale=xx" to the first
    /** @return array<string, string> locale => url */
    private function selfLocalizedLanguages(Request $request): array
    {
        $languages = [];
        foreach ($this->siteLocales->all() as $locale) {
            $url = $this->sameRouteIn($request, $locale);
            if (null !== $url) {
                $languages[$locale] = $url;
            }
        }

        return \count(array_unique($languages)) > 1 ? $languages : [];
    }

    // The non-writing language being read: the asked one, else the route attribute (not getLocale()), else the negotiated one
    private function readingLocale(?string $asked): ?string
    {
        $request = $this->requestStack->getCurrentRequest();
        $locale = $asked ?? $request?->attributes->get('_locale') ?? (null === $request ? null : $this->negotiatedLocale($request));

        return \is_string($locale) && '' !== $locale && $locale !== $this->siteLocales->getDefaultLocale() ? $locale : null;
    }

    // getLocale() of a bare url answering in a negotiated language, like a JSON feed; redirected or staying ones are reset to the writing language
    private function negotiatedLocale(Request $request): ?string
    {
        $locale = $request->getLocale();
        $route = $request->attributes->get('_route');
        if ($locale === $this->siteLocales->getDefaultLocale() || !\is_string($route) || '' === $route || str_ends_with($route, self::LOCALIZED_SUFFIX)) {
            return null;
        }

        try {
            $this->urlGenerator->generate($route . self::LOCALIZED_SUFFIX, (array) $request->attributes->get('_route_params') + ['_locale' => $locale]);
        } catch (RoutingExceptionInterface) {
            return null;
        }

        return $locale;
    }
}
