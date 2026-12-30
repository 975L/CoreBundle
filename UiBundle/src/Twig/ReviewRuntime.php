<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Twig;

use c975L\UiBundle\Model\CollectionItem;
use c975L\UiBundle\Repository\ReviewRepository;
use c975L\UiBundle\Service\BlockCacheInvalidator;
use c975L\UiBundle\Service\ReviewCollectionSourceProvider;
use c975L\UiBundle\Service\ReviewService;
use c975L\UiBundle\Service\ReviewTokenSigner;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;
use Twig\Environment;
use Twig\Extension\RuntimeExtensionInterface;
use Twig\Markup;

// Holds ReviewExtension's dependencies (see it for why they live apart)
class ReviewRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        private readonly ReviewRepository $reviewRepository,
        private readonly ReviewService $reviewService,
        private readonly ReviewTokenSigner $tokenSigner,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly Environment $twig,
        private readonly TagAwareCacheInterface $cache,
        private readonly RequestStack $requestStack,
    ) {
    }

    // Published reviews of one thing as CollectionItems, like the review wall; empty rather than absent without reviews, so templates do not break
    /** @return CollectionItem[] */
    public function reviews(string $ownerType, int $ownerId, ?int $limit = null): array
    {
        if (!$this->reviewService->isEnabled()) {
            return [];
        }

        return array_map(
            ReviewCollectionSourceProvider::buildItem(...),
            $this->reviewRepository->findForOwner($ownerType, $ownerId, $limit)
        );
    }

    // Whether the site collects reviews at all, for a template deciding on its own whether to draw the section and its "leave a review" link
    public function reviewsEnabled(): bool
    {
        return $this->reviewService->isEnabled();
    }

    // Renders one item's reviews section once, cached and tagged so publishing clears it, nothing per-visitor; outside an http request it is not stored
    public function section(string $ownerType, int $ownerId): Markup
    {
        if (!$this->reviewService->isEnabled()) {
            return new Markup('', 'UTF-8');
        }

        $request = $this->requestStack->getCurrentRequest();
        if (null === $request) {
            return new Markup($this->render($ownerType, $ownerId), 'UTF-8');
        }

        $html = $this->cache->get(
            sprintf('ui_reviews_section_%s_%d_%s', $ownerType, $ownerId, $request->getLocale()),
            function (ItemInterface $item) use ($ownerType, $ownerId): string {
                $item->expiresAfter(null);
                // Tag cleared on every review write, import or moderation, plus the one the "empty the blocks cache" tile and deployments clear
                $item->tag([ReviewCollectionSourceProvider::CACHE_TAG, BlockCacheInvalidator::CACHE_TAG_ALL]);

                return $this->render($ownerType, $ownerId);
            }
        );

        return new Markup($html, 'UTF-8');
    }

    // Where a visitor writes about one thing - built here rather than with a path() call, the route naming what is reviewed through a signed token and never through its id (see ReviewTokenSigner)
    public function url(string $ownerType, int $ownerId): string
    {
        return $this->urlGenerator->generate('ui_review_new', ['token' => $this->tokenSigner->sign($ownerType, $ownerId)]);
    }

    private function render(string $ownerType, int $ownerId): string
    {
        return $this->twig->render('@c975LUi/components/Review/List.html.twig', [
            'reviews' => $this->reviews($ownerType, $ownerId),
            'ownerType' => $ownerType,
            'ownerId' => $ownerId,
            // No fold while the review form is missing or switched off, the published reviews still shown
            'formOpen' => null !== $this->reviewService->form(),
        ]);
    }
}
