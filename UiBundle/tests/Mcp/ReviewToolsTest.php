<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Mcp;

use c975L\ConfigBundle\Mcp\McpGuard;
use c975L\ConfigBundle\Tests\Mcp\McpGuardTestTrait;
use c975L\UiBundle\Entity\Review;
use c975L\UiBundle\Enum\ReviewStatus;
use c975L\UiBundle\Mcp\ReviewTools;
use c975L\UiBundle\Model\CollectionItem;
use c975L\UiBundle\Registry\FavoriteItemRegistry;
use c975L\UiBundle\Repository\ReviewRepository;
use c975L\UiBundle\Service\ReviewService;
use PHPUnit\Framework\TestCase;

class ReviewToolsTest extends TestCase
{
    use McpGuardTestTrait;

    // The list reads, the decision and the answer write
    public function testTools(): void
    {
        $tools = iterator_to_array($this->tools()->getMcpTools(), false);

        $this->assertSame(['ui_review_list', 'ui_review_decide', 'ui_review_reply'], array_map(static fn ($tool): string => $tool->name, $tools));
        $this->assertSame([false, true, true], array_map(static fn ($tool): bool => $tool->writes, $tools));
    }

    // The reviews of the status asked, what each is about named, the author's address never given
    public function testList(): void
    {
        $repository = $this->createMock(ReviewRepository::class);
        $repository->expects($this->once())->method('findForAgents')->with(ReviewStatus::Pending, ReviewTools::LIMIT)->willReturn([$this->review(1)]);
        $registry = $this->createStub(FavoriteItemRegistry::class);
        $registry->method('resolve')->willReturn([['ownerType' => 'book', 'ownerId' => 12, 'item' => new CollectionItem(title: 'item-12')]]);

        $list = $this->tools($repository, registry: $registry)->list(' Pending ');

        $this->assertSame(['id' => 1, 'source' => 'site', 'status' => 'pending', 'author' => 'author-1', 'rating' => 4, 'about' => ['type' => 'book', 'id' => 12, 'title' => 'item-12']], array_intersect_key($list[0], array_flip(['id', 'source', 'status', 'author', 'rating', 'about'])));
        $this->assertStringNotContainsString('@', (string) json_encode($list));
    }

    // A status the list does not know is refused
    public function testListRefusesAnUnknownStatus(): void
    {
        $this->assertSame('The status is one of: pending, published, rejected.', $this->refusal(fn () => $this->tools()->list('hidden')));
    }

    // A decision goes through the moderation's own rule
    public function testDecide(): void
    {
        $review = $this->review(1);
        $service = $this->createMock(ReviewService::class);
        $service->expects($this->once())->method('decide')->with($review, ReviewStatus::Published);

        $this->tools($this->holding($review), $service)->decide(1, 'published');
    }

    // Only published and rejected are decisions
    public function testDecideRefusesPending(): void
    {
        $service = $this->createMock(ReviewService::class);
        $service->expects($this->never())->method('decide');

        $this->assertSame('The status is one of: published, rejected.', $this->refusal(fn () => $this->tools($this->holding($this->review(1)), $service)->decide(1, 'pending')));
    }

    // An imported review is neither decided nor answered here, as on the moderation screen
    public function testImportedReviewRefused(): void
    {
        $review = $this->review(1)->setSource('google');
        $service = $this->createMock(ReviewService::class);
        $service->expects($this->never())->method('decide');
        $service->expects($this->never())->method('reply');
        $tools = $this->tools($this->holding($review), $service);

        $this->assertSame('The review 1 comes from google: it is handled on the back office.', $this->refusal(static fn () => $tools->decide(1, 'rejected')));
        $this->assertSame('The review 1 comes from google: it is handled on the back office.', $this->refusal(static fn () => $tools->reply(1, 'reply-1')));
    }

    // An answer is stored by the moderation's own rule, when the review takes one
    public function testReply(): void
    {
        $review = $this->review(1);
        $service = $this->createMock(ReviewService::class);
        $service->method('canReply')->willReturn(true);
        $service->expects($this->once())->method('reply')->with($review, 'reply-1');

        $this->tools($this->holding($review), $service)->reply(1, 'reply-1');
    }

    // A review taking no answer is refused
    public function testReplyRefusedWhenNoAnswerGoes(): void
    {
        $this->assertSame('The review 1 takes no answer.', $this->refusal(fn () => $this->tools($this->holding($this->review(1)))->reply(1, 'reply-1')));
    }

    // An unknown id is refused, an account without the editor role before anything is looked up
    public function testRefusals(): void
    {
        $repository = $this->createMock(ReviewRepository::class);
        $repository->expects($this->never())->method('findForAgents');
        $repository->expects($this->never())->method('find');

        $this->assertSame('No review 9.', $this->refusal(fn () => $this->tools()->decide(9, 'published')));
        $this->assertSame('This account may not moderate the reviews.', $this->refusal(fn () => $this->tools($repository, guard: $this->guard([]))->list()));
        $this->assertSame('This account may not moderate the reviews.', $this->refusal(fn () => $this->tools($repository, guard: $this->guard([]))->reply(1, 'reply-1')));
    }

    // A repository finding the review given by its id
    private function holding(Review $review): ReviewRepository
    {
        $repository = $this->createStub(ReviewRepository::class);
        $repository->method('find')->willReturn($review);

        return $repository;
    }

    // A review written on this site, with its id set as Doctrine would
    private function review(int $id): Review
    {
        $review = new Review()
            ->setOwnerType('book')
            ->setOwnerId(12)
            ->setAuthorName('author-' . $id)
            ->setAuthorEmail('author-' . $id . '@example.test')
            ->setRating(4)
            ->setComment('comment-' . $id)
            ->setStatus(ReviewStatus::Pending);
        new \ReflectionProperty(Review::class, 'id')->setValue($review, $id);

        return $review;
    }

    // The tools over the services given, an editor account by default
    private function tools(?ReviewRepository $repository = null, ?ReviewService $service = null, ?FavoriteItemRegistry $registry = null, ?McpGuard $guard = null): ReviewTools
    {
        return new ReviewTools(
            $repository ?? $this->createStub(ReviewRepository::class),
            $service ?? $this->createStub(ReviewService::class),
            $registry ?? $this->createStub(FavoriteItemRegistry::class),
            $guard ?? $this->guard(['site-role-editor']),
        );
    }
}
