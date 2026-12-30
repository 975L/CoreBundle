<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Entity\Rating;
use c975L\UiBundle\Repository\RatingRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

// Everything a vote decides, kept out of RatingController so the controller only ever deals with http
class RatingService
{
    // Closed list of rating icons, each a CSS mask since CSP forbids inline styles; ConfigsJsonTest keeps "ui-rating-icon" in sync
    public const array ICONS = ['star', 'heart', 'thumbs-up', 'face-smile'];

    public const string DEFAULT_ICON = 'star';

    // Ten is what components/Progress/Rating.html.twig prints at most, a longer row not fitting a phone; one is the "like" end of the same widget, where the average gives way to a count
    public const int MIN_SCALE = 1;

    public const int MAX_SCALE = 10;

    public const int DEFAULT_SCALE = 5;

    // What a browser-held token has to look like to be accepted (see resolveVoter()) - 32 hex characters, the shape assets/js/rating.js generates
    private const string TOKEN_PATTERN = '/^[0-9a-f]{32}$/';

    public function __construct(
        private readonly RatingRepository $ratingRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly ConfigServiceInterface $configService,
        private readonly Security $security,
    ) {
    }

    // Number of icons, the site setting unless the template asks otherwise
    public function getScale(?int $scale = null): int
    {
        $scale ??= $this->readConfigInt('ui-rating-scale', self::DEFAULT_SCALE);

        return max(self::MIN_SCALE, min(self::MAX_SCALE, $scale));
    }

    // Falls back to the star rather than to nothing: a site whose stored icon no longer exists still gets a widget it can click
    public function getIcon(?string $icon = null): string
    {
        $icon ??= $this->readConfigString('ui-rating-icon', self::DEFAULT_ICON);

        return \in_array($icon, self::ICONS, true) ? $icon : self::DEFAULT_ICON;
    }

    /**
     * @return array{average: float, count: int}
     */
    public function getAggregate(string $ownerType, int $ownerId): array
    {
        return $this->ratingRepository->getAggregate($ownerType, $ownerId);
    }

    // Voter key: account, else a browser token needing no cookie banner or IP, null without a usable one
    public function resolveVoter(?string $token): ?string
    {
        $user = $this->security->getUser();
        if ($user instanceof UserInterface && null !== $user->getId()) {
            return 'u' . $user->getId();
        }

        return null !== $token && 1 === preg_match(self::TOKEN_PATTERN, $token) ? $token : null;
    }

    // Stores a vote, the same value again removing it, bounded by the site's scale rather than the caller
    /** @return array{value: int|null, average: float, count: int} value is the voter's own score once written, null once removed */
    public function vote(string $ownerType, int $ownerId, int $value, string $voter): array
    {
        $value = max(1, min($this->getScale(), $value));

        $rating = $this->ratingRepository->findOneByVoter($ownerType, $ownerId, $voter);

        if (null === $rating) {
            $rating = new Rating()
                ->setOwnerType($ownerType)
                ->setOwnerId($ownerId)
                ->setVoter($voter)
                ->setValue($value)
            ;
            $this->entityManager->persist($rating);
            $own = $value;
        } elseif ($rating->getValue() === $value) {
            $this->entityManager->remove($rating);
            $own = null;
        } else {
            $rating->setValue($value);
            $own = $value;
        }

        // Concurrent votes hit uniq_rating_owner_voter and get a 409, with no retry as the entity manager is closed
        try {
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            throw new ConflictHttpException();
        }

        return ['value' => $own] + $this->ratingRepository->getAggregate($ownerType, $ownerId);
    }

    // Stores a score without vote()'s toggle, so re-publishing a review keeps its score
    public function record(string $ownerType, int $ownerId, int $value, string $voter): void
    {
        $value = max(1, min($this->getScale(), $value));

        $rating = $this->ratingRepository->findOneByVoter($ownerType, $ownerId, $voter);

        if (null === $rating) {
            $rating = new Rating()
                ->setOwnerType($ownerType)
                ->setOwnerId($ownerId)
                ->setVoter($voter)
                ->setValue($value)
            ;
            $this->entityManager->persist($rating);
        } else {
            $rating->setValue($value);
        }

        // Same race as in vote(), same answer: two moderation screens publishing the same review at once both insert, and the second one is told so rather than answering 500
        try {
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            throw new ConflictHttpException();
        }
    }

    // Whether this voter has a score standing on this thing, without touching it
    public function hasVote(string $ownerType, int $ownerId, string $voter): bool
    {
        return null !== $this->ratingRepository->findOneByVoter($ownerType, $ownerId, $voter);
    }

    // Takes a recorded score back, for when what carried it stops being published - a review rejected after the fact must not keep weighing on an average nobody can read it under
    public function withdraw(string $ownerType, int $ownerId, string $voter): void
    {
        $rating = $this->ratingRepository->findOneByVoter($ownerType, $ownerId, $voter);

        if (null === $rating) {
            return;
        }

        $this->entityManager->remove($rating);
        $this->entityManager->flush();
    }

    private function readConfigString(string $key, string $default): string
    {
        if (!$this->configService->hasParameter($key)) {
            return $default;
        }

        $value = $this->configService->get($key);

        return \is_string($value) && '' !== $value ? $value : $default;
    }

    private function readConfigInt(string $key, int $default): int
    {
        if (!$this->configService->hasParameter($key)) {
            return $default;
        }

        $value = $this->configService->get($key);

        return is_numeric($value) ? (int) $value : $default;
    }
}
