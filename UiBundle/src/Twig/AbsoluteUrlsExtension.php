<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Twig;

use Twig\Attribute\AsTwigFilter;

// Makes root-relative links and pictures of a rendered email absolute, since a mailbox cannot resolve them; applied on the layout wrapping every email
class AbsoluteUrlsExtension
{
    // "(?<![\w-])" keeps "data-src" out of it, and "(?!/)" leaves "//host/…" alone: it already names a host
    private const string PATTERN = '#(?<![\w-])(src|href)="/(?!/)#i';

    #[AsTwigFilter('absolute_urls', isSafe: ['html'])]
    public function absolute(string $html, ?string $baseUrl): string
    {
        $baseUrl = rtrim((string) $baseUrl, '/');

        // No address configured: the relative paths are left as they are rather than turned into "/…" prefixed by nothing
        if ('' === $baseUrl) {
            return $html;
        }

        return preg_replace_callback(
            self::PATTERN,
            static fn (array $match): string => $match[1] . '="' . $baseUrl . '/',
            $html,
        ) ?? $html;
    }
}
