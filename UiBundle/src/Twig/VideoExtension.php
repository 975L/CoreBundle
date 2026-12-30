<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Twig;

use c975L\UiBundle\Video\VideoPlatform;
use Twig\Attribute\AsTwigFilter;

class VideoExtension
{
    // Rewrites pasted urls to the canonical privacy embed url (youtube-nocookie.com, "dnt=1"), leaving unknown urls untouched; player parameters are dropped
    #[AsTwigFilter('privacy_embed_url')]
    public function toPrivacyEmbedUrl(?string $url): ?string
    {
        return VideoPlatform::resolve($url)?->embedUrl() ?? $url;
    }

    // Returns the platform watch page url for any stored form, leaving urls of undeclared platforms untouched
    #[AsTwigFilter('video_watch_url')]
    public function toWatchUrl(?string $url): ?string
    {
        return VideoPlatform::resolve($url)?->watchUrl() ?? $url;
    }
}
