<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Video;

// The single definition of video platforms (urls, embed url, player shape, CSP origin); no raw embed code is accepted, as it would be an XSS and CSP hole
enum VideoPlatform: string
{
    case Youtube = 'youtube';
    case Tiktok = 'tiktok';
    case Vimeo = 'vimeo';
    case Dailymotion = 'dailymotion';

    // Builds the player url from the id alone, in privacy mode where offered; consent is still required
    // #lizard forgives - Lizard parses no PHP enum: it reads every method below as part of this one, and reports the whole enum's length and complexity here
    public function embedUrl(string $id, array $carriedParams = []): string
    {
        $url = sprintf(match ($this) {
            self::Youtube => 'https://www.youtube-nocookie.com/embed/%s',
            self::Tiktok => 'https://www.tiktok.com/embed/v2/%s',
            self::Vimeo => 'https://player.vimeo.com/video/%s?dnt=1',
            self::Dailymotion => 'https://www.dailymotion.com/embed/video/%s',
        }, rawurlencode($id));

        if ([] === $carriedParams) {
            return $url;
        }

        return $url . (str_contains($url, '?') ? '&' : '?') . http_build_query($carriedParams);
    }

    // Watch page url on the platform, not the embed url; carried params kept, and TikTok uses its legacy mobile permalink since the author handle is unknown
    public function watchUrl(string $id, array $carriedParams = []): string
    {
        $id = rawurlencode($id);

        return match ($this) {
            self::Youtube => match (true) {
                !isset($carriedParams['list']) => sprintf('https://www.youtube.com/watch?v=%s', $id),
                // A playlist is stored with the literal "videoseries" for an id, which names no video: the list is the whole address
                'videoseries' === $id => sprintf('https://www.youtube.com/playlist?list=%s', rawurlencode($carriedParams['list'])),
                default => sprintf('https://www.youtube.com/watch?v=%s&list=%s', $id, rawurlencode($carriedParams['list'])),
            },
            self::Tiktok => sprintf('https://m.tiktok.com/v/%s.html', $id),
            // An unlisted video is only reachable with its access token, the page naming it after the id
            self::Vimeo => isset($carriedParams['h'])
                ? sprintf('https://vimeo.com/%s/%s', $id, rawurlencode($carriedParams['h']))
                : sprintf('https://vimeo.com/%s', $id),
            self::Dailymotion => sprintf('https://www.dailymotion.com/video/%s', $id),
        };
    }

    // Candidate poster stills, best first; only YouTube has guessable urls (i.ytimg.com, cookie-free), "maxresdefault" often missing, "hqdefault" letterboxed
    public function posterUrls(string $id): array
    {
        return match ($this) {
            self::Youtube => [
                sprintf('https://i.ytimg.com/vi/%s/maxresdefault.jpg', rawurlencode($id)),
                sprintf('https://i.ytimg.com/vi/%s/hqdefault.jpg', rawurlencode($id)),
            ],
            default => [],
        };
    }

    // Only the query params a player needs are kept (Vimeo "h", YouTube "list"), so playback and tracking options are never stored (see UPGRADE.md)
    public function carriedParams(string $url): array
    {
        $whitelist = match ($this) {
            self::Youtube => ['list'],
            self::Vimeo => ['h'],
            default => [],
        };

        $query = [] === $whitelist ? null : parse_url(trim($url), PHP_URL_QUERY);
        if (!is_string($query)) {
            return [];
        }

        parse_str($query, $params);

        return array_filter(
            array_intersect_key($params, array_flip($whitelist)),
            static fn ($value): bool => is_string($value) && '' !== $value,
        );
    }

    // Origins for `frame-src` (and `child-src`, fullscreen `Permissions-Policy`) so the player renders; missing ones give an empty frame in production only
    public function cspOrigins(): array
    {
        return match ($this) {
            self::Youtube => ['https://www.youtube-nocookie.com'],
            self::Tiktok => ['https://www.tiktok.com'],
            self::Vimeo => ['https://player.vimeo.com'],
            // The embed url redirects to the geo host, which is where the player itself ends up being framed
            self::Dailymotion => ['https://www.dailymotion.com', 'https://geo.dailymotion.com'],
        };
    }

    // The shape of the player, for whoever reserves its box before it loads - portrait for the platforms built for phones, landscape for the rest
    public function aspectRatio(): string
    {
        return match ($this) {
            self::Tiktok => '9 / 16',
            default => '16 / 9',
        };
    }

    // Accepts address bar, embed or share urls, storing only the id; unrecognized urls resolve to null so undeclared platforms are never framed
    public static function resolve(?string $url): ?ResolvedVideo
    {
        if (null === $url || '' === trim($url)) {
            return null;
        }

        foreach (self::cases() as $platform) {
            foreach ($platform->urlPatterns() as $pattern) {
                if (1 === preg_match($pattern, trim($url), $matches)) {
                    return new ResolvedVideo($platform, $matches[1], $platform->carriedParams($url));
                }
            }
        }

        return null;
    }

    // Every origin every declared platform needs, for a site building its CSP from the registry rather than from a list in a README (see the "c975l_ui.video.embed_origins" container parameter)
    public static function allCspOrigins(): array
    {
        $origins = [];
        foreach (self::cases() as $platform) {
            $origins = array_merge($origins, $platform->cspOrigins());
        }

        return array_values(array_unique($origins));
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    // Ids are matched loosely since length is a platform detail; a wrong id errors in the player instead of rejecting a valid url on save
    private function urlPatterns(): array
    {
        return match ($this) {
            self::Youtube => [
                // "/watch?v=" is the address bar's own form, the id being anywhere in the query string ("?list=...&v=...")
                '#^https?://(?:www\.|m\.)?youtube\.com/watch\?(?:[^\#]*&)?v=([A-Za-z0-9_-]+)#i',
                '#^https?://(?:www\.|m\.)?youtube\.com/(?:embed|shorts|live|v)/([A-Za-z0-9_-]+)#i',
                // Only the "/embed/" path: a bare path on the nocookie host is a deliberate choice made upstream, left untouched rather than second-guessed
                '#^https?://(?:www\.)?youtube-nocookie\.com/embed/([A-Za-z0-9_-]+)#i',
                '#^https?://youtu\.be/([A-Za-z0-9_-]+)#i',
            ],
            // vm.tiktok.com and www.tiktok.com/t/ short links are deliberately absent: they carry no id at all, only a redirect nobody can follow without a request to TikTok from the server
            self::Tiktok => [
                '#^https?://(?:www\.)?tiktok\.com/@[^/]+/video/(\d+)#i',
                '#^https?://(?:www\.)?tiktok\.com/embed/(?:v2/)?(\d+)#i',
                '#^https?://m\.tiktok\.com/v/(\d+)#i',
            ],
            self::Vimeo => [
                '#^https?://player\.vimeo\.com/video/(\d+)#i',
                '#^https?://(?:www\.)?vimeo\.com/(?:channels/[^/]+/|groups/[^/]+/videos/)?(\d+)#i',
            ],
            self::Dailymotion => [
                '#^https?://(?:www\.)?dailymotion\.com/(?:embed/)?video/([A-Za-z0-9]+)#i',
                '#^https?://geo\.dailymotion\.com/player[^?]*\?(?:[^\#]*&)?video=([A-Za-z0-9]+)#i',
                '#^https?://dai\.ly/([A-Za-z0-9]+)#i',
            ],
        };
    }
}
