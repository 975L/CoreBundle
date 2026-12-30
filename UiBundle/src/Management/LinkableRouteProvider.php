<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Management;

use c975L\ConfigBundle\Management\LinkableRouteProviderInterface;

// Offers the wishlist page as a Menu target, having no Page; vote and toggle routes are not navigable
class LinkableRouteProvider implements LinkableRouteProviderInterface
{
    public function getLinkableRoutes(): array
    {
        return [
            'ui_favorite_page' => [
                'label' => 'label.favorites',
                'translation_domain' => 'ui',
            ],
        ];
    }
}
