<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\UiBundle\Contract\DemoFixtureProviderInterface;
use c975L\UiBundle\Entity\Font;
use c975L\UiBundle\Entity\Review;
use c975L\UiBundle\Enum\ReviewStatus;
use c975L\UiBundle\Registry\PlaceholderMediaRegistry;
use Symfony\Contracts\Translation\TranslatorInterface;

// Demo data for local reviews in all three states plus a font, which nothing else seeds
class UiDemoFixtureProvider implements DemoFixtureProviderInterface
{
    // Written down rather than taken from the clock: a demo is reloaded often, and "posted three days ago" would say something else in every take of the same recorded sequence
    private const string POSTED_PENDING = '2026-02-19 09:12:00';
    private const string POSTED_PUBLISHED = '2026-01-27 18:40:00';
    private const string POSTED_REJECTED = '2026-02-02 22:05:00';
    private const string REPLIED = '2026-01-28 08:15:00';

    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly PlaceholderMediaRegistry $placeholderMediaRegistry,
        private readonly FontFilenameParser $fontFilenameParser,
        private readonly DemoFixtureMediaCopier $demoFixtureMediaCopier,
    ) {
    }

    public function getDemoFixtures(): iterable
    {
        // Waiting to be read, which is the row the guided project opens: nothing of it shows on the site yet
        yield $this->review(ReviewStatus::Pending, 'pending', 5, self::POSTED_PENDING);

        // Let through and answered, the pair a visitor sees on the site
        yield $this->review(ReviewStatus::Published, 'published', 4, self::POSTED_PUBLISHED)
            ->setReplyComment($this->trans('label.ui_sample_review_published_reply'))
            ->setRepliedAt(new \DateTimeImmutable(self::REPLIED));

        // Turned down, so the screen shows the decision can go the other way - a rejected review is kept, never deleted
        yield $this->review(ReviewStatus::Rejected, 'rejected', 2, self::POSTED_REJECTED);

        $font = $this->font();

        if (null !== $font) {
            yield $font;
        }
    }

    // The demo font named and weighted as bulk import would, leaving something for the guided project to fix
    private function font(): ?Font
    {
        $path = $this->placeholderMediaRegistry->getFont();

        if (null === $path) {
            return null;
        }

        $file = $this->demoFixtureMediaCopier->copy($path);

        if (null === $file) {
            return null;
        }

        $guess = $this->fontFilenameParser->parse(basename($path));

        return new Font()
            ->setName($guess['name'])
            ->setWeight($guess['weight'])
            ->setStyle($guess['style'])
            ->setFile($file);
    }

    private function review(ReviewStatus $status, string $key, int $rating, string $postedAt): Review
    {
        return new Review()
            ->setStatus($status)
            ->setAuthorName($this->trans('label.ui_sample_review_' . $key . '_author'))
            // Never displayed, and the only thing telling two anonymous scores apart - a demo carries one all the same, the screen showing the column
            ->setAuthorEmail($key . '@example.com')
            ->setRating($rating)
            ->setComment($this->trans('label.ui_sample_review_' . $key . '_comment'))
            ->setPublishedAt(new \DateTimeImmutable($postedAt))
            // Nothing proves the person ever bought anything here, and saying otherwise is what L111-7-2 forbids
            ->setVerified(false)
        ;
    }

    private function trans(string $key): string
    {
        return $this->translator->trans($key, [], 'ui');
    }
}
