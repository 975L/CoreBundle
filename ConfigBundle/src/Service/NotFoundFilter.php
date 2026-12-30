<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use c975L\ConfigBundle\Entity\Redirect;

// Tells a broken link from other 404 traffic by shape only, as referers are unverifiable; shared by NotFoundSubscriber and the cleanup command
class NotFoundFilter
{
    // Scanner paths this site never serves (dotfiles, WordPress, CGI, GraphQL, scripts, config), told by path shape since referers are forged
    public const string PROBE_PATH_PATTERN = '#(?:^|/)(?:\.|wp-|cgi-bin|graphql)|\.(?:php\d?|aspx?|axd|jsp|cgi|cc|env|ini|ya?ml|sql|bak|old|log|properties|py|sh|alfa)$#i';

    // Files nobody links to (scripts, styles, fonts, data, sitemaps, archives); images are kept, as a missing one is linked like a page
    public const string FILE_PATH_PATTERN = '#\.(?:m?js|css|map|woff2?|ttf|eot|json|xml|txt|gz|zip)$#i';

    // A referer that reads as a web page, a path this site could have served, and both of them short enough to be a url someone published rather than an attack
    public function isWorthRecording(string $path, string $referer): bool
    {
        if (!$this->isWebUrl($referer) || !$this->isPublishablePath($path)) {
            return false;
        }

        // A robots.txt or a sitemap is what a crawler reads, never a page a visitor clicked a link on
        $refererPath = (string) parse_url($referer, \PHP_URL_PATH);
        if (1 === preg_match(self::FILE_PATH_PATTERN, $refererPath)) {
            return false;
        }

        // A page linking to itself does not 404 - a referer naming the very url asked for is forged, "//upload/server/php" for "/upload/server/php/" included
        if (0 === strcasecmp($this->normalize($refererPath), $this->normalize($path))) {
            return false;
        }

        // Skipped rather than truncated - a path or a referer past the column's length is a probe, and half of one would be a row nobody could act on anyway
        return mb_strlen($path) <= 255 && mb_strlen($referer) <= 255;
    }

    // Whether the referer carries this very host, which makes the link one of our own pages' (see NotFoundAlertProvider)
    public function isInternal(string $referer, string $host): bool
    {
        return 0 === strcasecmp((string) $this->hostOf($referer), $host);
    }

    // The paths RedirectSubscriber declines to answer for, the probes and the files no link points to
    private function isPublishablePath(string $path): bool
    {
        return 1 !== preg_match(Redirect::STATIC_PATH_PATTERN, $path)
            && 1 !== preg_match(self::PROBE_PATH_PATTERN, $path)
            && 1 !== preg_match(self::FILE_PATH_PATTERN, $path);
    }

    // Scheme checked with the host, as a forged "javascript://" referer would be listed as one of our broken links to click
    private function isWebUrl(string $referer): bool
    {
        $scheme = parse_url($referer, \PHP_URL_SCHEME);

        return \in_array($scheme, ['http', 'https'], true) && null !== $this->hostOf($referer);
    }

    // The host of a referer, null when it carries none
    private function hostOf(string $referer): ?string
    {
        $host = parse_url($referer, \PHP_URL_HOST);

        return \is_string($host) && '' !== $host ? $host : null;
    }

    // Repeated and trailing slashes collapsed, which a forged referer adds and a server ignores
    private function normalize(string $path): string
    {
        return '/' . trim((string) preg_replace('#/+#', '/', $path), '/');
    }
}
