<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Twig;

use c975L\UiBundle\Entity\Media;
use c975L\UiBundle\Repository\MediaRepository;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;
use Twig\Attribute\AsTwigFunction;

class MediaExtension
{
    // Shared with BlockCacheInvalidationListener, which invalidates this same tag on a singleton-role Media save/removal
    public const MEDIA_SINGLETONS_CACHE_TAG = 'media_singletons';

    // Same for the repeatable roles site_random_media() draws from, invalidated on any save/removal of one of their rows
    public const MEDIA_ROLES_CACHE_TAG = 'media_roles';

    // Per-request memoization of site_media() per role, not applied to getRandomSiteMedia() which must pick afresh each time
    private array $requestCache = [];
    private bool $singletonRolesPreloaded = false;

    public function __construct(
        private readonly MediaRepository $mediaRepository,
        private readonly TagAwareCacheInterface $cache,
    ) {
    }

    #[AsTwigFunction('site_media')]
    public function getSiteMedia(string $role): ?Media
    {
        $this->preloadSingletonRoles();

        if (!array_key_exists($role, $this->requestCache)) {
            $this->requestCache[$role] = $this->mediaRepository->findOneByRole($role);
        }

        return $this->requestCache[$role];
    }

    // Singleton roles (logo, favicon) are cached across requests, invalidated on save or removal; serializing Media entities is safe, owner $user being excluded
    private function preloadSingletonRoles(): void
    {
        if ($this->singletonRolesPreloaded) {
            return;
        }
        $this->singletonRolesPreloaded = true;

        $medias = $this->cache->get(self::MEDIA_SINGLETONS_CACHE_TAG, function (ItemInterface $item): array {
            $item->expiresAfter(null);
            $item->tag([self::MEDIA_SINGLETONS_CACHE_TAG]);

            return $this->mediaRepository->findBySingletonRoles();
        });

        foreach ($medias as $media) {
            $this->requestCache[$media->getRole()] = $media;
        }

        // A singleton role with no row yet (e.g. no favicon uploaded) must still be memoized as null, otherwise getSiteMedia() would keep re-querying it individually on every call
        foreach (Media::getSingletonRoles() as $role) {
            $this->requestCache[$role] ??= null;
        }
    }

    // Only the role's ids are cached; PHP draws one on each call, then loads it by primary key as a live entity
    #[AsTwigFunction('site_random_media')]
    public function getRandomSiteMedia(string $role): ?Media
    {
        $ids = $this->cache->get('media_role_ids_' . $role, function (ItemInterface $item) use ($role): array {
            $item->expiresAfter(null);
            $item->tag([self::MEDIA_ROLES_CACHE_TAG]);

            return $this->mediaRepository->findIdsByRole($role);
        });

        return [] === $ids ? null : $this->mediaRepository->find($ids[array_rand($ids)]);
    }
}
