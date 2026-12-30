<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Entity\Form;
use c975L\UiBundle\Entity\Review;
use c975L\UiBundle\Enum\ReviewStatus;
use c975L\UiBundle\Registry\ReviewReplyRegistry;
use c975L\UiBundle\Registry\ReviewVerifierRegistry;
use c975L\UiBundle\Repository\FormRepository;
use c975L\UiBundle\Repository\ReviewRepository;
use Doctrine\ORM\EntityManagerInterface;

// Shared review rules for the public form and moderation: initial status, average effect and replies
class ReviewService
{
    // Maximum visitor review length, ours to set since the column is TEXT, refusing pasted novels
    public const int MAX_COMMENT_LENGTH = 4000;

    public function __construct(
        private readonly ReviewRepository $reviewRepository,
        private readonly RatingService $ratingService,
        private readonly ReviewReplyRegistry $reviewReplyRegistry,
        private readonly ReviewVerifierRegistry $reviewVerifierRegistry,
        private readonly EntityManagerInterface $entityManager,
        private readonly ConfigServiceInterface $configService,
        private readonly ReviewNotifier $reviewNotifier,
        private readonly FormRepository $formRepository,
        private readonly FormSubmissionLabeller $labeller,
        // Optional so an app wiring this by hand keeps working - without it, no address is proven and no review is verified
        private readonly ?CurrentAccountAddress $currentAccountAddress = null,
    ) {
    }

    // Whether the site collects and displays reviews at all - read at every entry point rather than at one, a feature turned off having to be off on the public form as much as in the menu
    public function isEnabled(): bool
    {
        return $this->configService->hasParameter('ui-enable-reviews')
            && $this->configService->getBool($this->configService->get('ui-enable-reviews'));
    }

    // The review form the visitors fill (see ReviewFormSeeder), null when it is missing or switched off, the fold and its route then offering nothing to write
    public function form(): ?Form
    {
        return $this->formRepository->findEnabledByName(ReviewFormSeeder::FORM_NAME);
    }

    // Stores what a visitor typed in the review form: the three fields a review reads, every field an administrator added going to the site in the notification, never published
    public function submitForm(Review $review, Form $form, array $data): void
    {
        $review
            ->setAuthorName(self::text($data[ReviewFormSeeder::NAME_FIELD] ?? null))
            ->setAuthorEmail(self::text($data[ReviewFormSeeder::EMAIL_FIELD] ?? null))
            ->setComment(self::text($data[ReviewFormSeeder::COMMENT_FIELD] ?? null))
            ->setRating(\is_int($data['rating'] ?? null) ? $data['rating'] : null)
        ;

        $extra = [];
        foreach ($this->labeller->labelledFields($form, $data, [ReviewFormSeeder::NAME_FIELD, ReviewFormSeeder::EMAIL_FIELD, ReviewFormSeeder::COMMENT_FIELD]) as $label => $value) {
            if (\is_scalar($value) && '' !== trim((string) $value)) {
                $extra[$label] = trim((string) $value);
            }
        }

        $this->submit($review, $extra);
    }

    // A submitted value as the column keeps it, trimmed, null when nothing was typed
    private static function text(mixed $value): ?string
    {
        $value = \is_scalar($value) ? trim((string) $value) : '';

        return '' === $value ? null : $value;
    }

    // Stores a review as pending, "verified" snapshotted once and only for the signing account's address
    /** @param array<string, string> $extra the fields an administrator added to the form, label => value, told to the site and never stored */
    public function submit(Review $review, array $extra = []): void
    {
        $review
            ->setSource(Review::SOURCE_SITE)
            ->setExternalId(null)
            ->setStatus(ReviewStatus::Pending)
            ->setVerified(true === $this->currentAccountAddress?->owns($review->getAuthorEmail()) && $this->reviewVerifierRegistry->verify($review))
            ->setPublishedAt(new \DateTimeImmutable())
        ;

        $this->entityManager->persist($review);
        $this->entityManager->flush();

        // After the flush and its result ignored: what the visitor wrote is stored whatever the mailer answers, and a site with no "email-to" seeded still collects reviews
        $this->reviewNotifier->notify($review, $extra);
    }

    // A moderator's decision on a review written here, the moderation screen and the agents alike: its status written, then its score put into the owner's average or taken back out
    public function decide(Review $review, ReviewStatus $status): void
    {
        $review->setStatus($status);
        $this->entityManager->flush();
        $this->syncRating($review);
    }

    // Recomputes the owner's average from the current status after any change, so repeats are no-ops
    public function syncRating(Review $review): void
    {
        if (!$review->hasOwner()) {
            return;
        }

        $ownerType = (string) $review->getOwnerType();
        $ownerId = (int) $review->getOwnerId();
        $voter = $this->voterFor($review);

        if (null === $voter) {
            return;
        }

        // Ahead of what follows, so a site that has not run the command yet does not count a score under both keys
        $this->rekeyLegacyRating($review);

        if (ReviewStatus::Published === $review->getStatus() && null !== $review->getRating()) {
            $this->ratingService->record($ownerType, $ownerId, $this->onSiteScale($review->getRating()), $voter);

            return;
        }

        $this->ratingService->withdraw($ownerType, $ownerId, $voter);
    }

    // Moves old address-keyed scores onto their reviews, idempotent, keeping one for a verified review
    /** @return int how many reviews got a score of their own, or would have on a dry run */
    public function rekeyLegacyRating(Review $review, bool $dryRun = false): int
    {
        $address = $this->addressKey($review);

        if (null === $address || $review->isVerified() || !$review->hasOwner()) {
            return 0;
        }

        $ownerType = (string) $review->getOwnerType();
        $ownerId = (int) $review->getOwnerId();

        if (!$this->ratingService->hasVote($ownerType, $ownerId, $address)) {
            return 0;
        }

        $scored = array_filter(
            $this->reviewRepository->findLocalByOwnerAndAddress($ownerType, $ownerId, (string) $review->getAuthorEmail()),
            static fn (Review $candidate): bool => ReviewStatus::Published === $candidate->getStatus() && null !== $candidate->getRating(),
        );
        $verified = array_filter($scored, static fn (Review $candidate): bool => $candidate->isVerified());
        $pending = array_filter(
            $scored,
            fn (Review $candidate): bool => !$candidate->isVerified() && !$this->ratingService->hasVote($ownerType, $ownerId, (string) $this->voterFor($candidate)),
        );

        if ($dryRun) {
            return \count($pending);
        }

        foreach ($pending as $candidate) {
            $this->ratingService->record($ownerType, $ownerId, $this->onSiteScale((int) $candidate->getRating()), (string) $this->voterFor($candidate));
        }

        if ([] === $verified) {
            $this->ratingService->withdraw($ownerType, $ownerId, $address);
        } elseif ([] !== $pending || !\in_array($review, $scored, true)) {
            // The review handed being taken out, nothing will carry its score elsewhere, and it may have written over this one
            $this->ratingService->record($ownerType, $ownerId, $this->onSiteScale((int) end($verified)->getRating()), $address);
        }

        return \count($pending);
    }

    // Sends the reply to the source platform first, so nothing shows that the author never received
    public function reply(Review $review, ?string $comment): void
    {
        $comment = self::normalizeComment($comment);

        $review
            ->setReplyComment($comment)
            ->setRepliedAt(null === $comment ? null : new \DateTimeImmutable())
        ;

        $this->reviewReplyRegistry->publish($review);
        $this->entityManager->flush();
    }

    // Converts a five-point review score to "ui-rating-scale", rounded and at least one
    private function onSiteScale(int $rating): int
    {
        $scale = $this->ratingService->getScale();

        return Review::SCALE === $scale ? $rating : max(1, (int) round($rating * $scale / Review::SCALE));
    }

    // Empty textarea means removing the reply, hence null; static so moderation compares without "" vs null
    public static function normalizeComment(?string $comment): ?string
    {
        $comment = null === $comment ? null : trim($comment);

        return '' === $comment ? null : $comment;
    }

    // Whether an answer can be written on this review, which the moderation screen asks before offering the field
    public function canReply(Review $review): bool
    {
        return $this->reviewReplyRegistry->supports($review);
    }

    // How many reviews are waiting for a decision, for the badge the management menu shows
    public function countPending(): int
    {
        return $this->reviewRepository->countPending();
    }

    // Rating key hashed, address-based only for verified reviews so typed addresses can't overwrite scores
    public function voterFor(Review $review): ?string
    {
        $address = $this->addressKey($review);

        if (null === $address || $review->isVerified()) {
            return $address;
        }

        return null === $review->getId() ? null : substr(hash('sha256', 'review|' . $review->getId()), 0, 32);
    }

    // The key of a review's address, null when it carries none or was not written here
    private function addressKey(Review $review): ?string
    {
        $email = $review->getAuthorEmail();

        if (!$review->isLocal() || null === $email || '' === trim($email)) {
            return null;
        }

        return substr(hash('sha256', strtolower(trim($email))), 0, 32);
    }
}
