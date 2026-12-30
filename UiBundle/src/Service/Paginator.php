<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\UiBundle\Model\Pagination;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\RequestStack;

// Slices an already loaded array into pages, replacing KnpPaginatorBundle since listings use infinite scroll
class Paginator
{
    // The query parameter the page is read from, short because it is shared and visible in every listing's url
    public const string PAGE_PARAMETER = 'p';

    public function __construct(
        private readonly RequestStack $requestStack,
    ) {
    }

    /**
     * @template T
     *
     * @param T[] $items every item of the listing, the page being cut here
     *
     * @return Pagination<T>
     */
    public function paginate(array $items, int $page, int $perPage): Pagination
    {
        // Never past the page after the last one, which stays empty: a huge "?p=" would overflow the offset into a float that array_slice() refuses
        $size = max(1, $perPage);
        $page = min(max(1, $page), intdiv(count($items) + $size - 1, $size) + 1);

        return $this->paginateSlice(array_slice($items, ($page - 1) * $perPage, $perPage), $page, $perPage, count($items));
    }

    // The same, for a listing that read its page and its total in SQL rather than loading every row to cut one page out of them
    public function paginateSlice(array $pageItems, int $page, int $perPage, int $total): Pagination
    {
        $page = max(1, $page);
        $request = $this->requestStack->getCurrentRequest();

        return new Pagination(
            $pageItems,
            $page,
            $perPage,
            $total,
            (string) $request?->attributes->get('_route', ''),
            // Keeps route parameters too, else "/serie/{slug}" loses the slug in the next page url
            array_merge(
                (array) $request?->attributes->get('_route_params', []),
                $request?->query->all() ?? []
            ),
        );
    }

    // The page a request asks for, 1 when it asks for none or for something that is not a page number, an array ("?p[0]=1") included
    public function getPage(InputBag $query): int
    {
        $page = $query->all()[self::PAGE_PARAMETER] ?? null;

        return \is_scalar($page) ? max(1, (int) $page) : 1;
    }
}
