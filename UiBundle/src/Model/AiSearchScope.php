<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Model;

use Symfony\Component\HttpFoundation\Request;

// What a page hands the search dialog the layout places (components/AiSearch/Dialog.html.twig) to answer its own questions rather than the site's: a route answering in the site search's shape ({answer, sources: [{url, title}], found, cards}), its placeholder and up to four suggestions, one per line. Set by the page's controller on its request, read by ai_search_scope()
final readonly class AiSearchScope
{
    // The request attribute the scope travels on
    public const string ATTRIBUTE = '_c975l_ai_search_scope';

    public function __construct(
        public string $url,
        public string $placeholder = '',
        public string $suggestions = '',
    ) {
    }

    // Hands the dialog of this request's page to the scope
    public function applyTo(Request $request): void
    {
        $request->attributes->set(self::ATTRIBUTE, $this);
    }

    // The scope a page set on its request, null for the site search
    public static function of(?Request $request): ?self
    {
        $scope = $request?->attributes->get(self::ATTRIBUTE);

        return $scope instanceof self ? $scope : null;
    }
}
