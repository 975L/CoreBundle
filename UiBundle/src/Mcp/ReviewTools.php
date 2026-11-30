<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Mcp;

use c975L\ConfigBundle\Mcp\McpGuard;
use c975L\ConfigBundle\Mcp\McpTool;
use c975L\UiBundle\Entity\Review;
use c975L\UiBundle\Enum\ReviewStatus;
use c975L\UiBundle\Registry\FavoriteItemRegistry;
use c975L\UiBundle\Repository\ReviewRepository;
use c975L\UiBundle\Service\ReviewService;
use Mcp\Server\Exception\ToolCallException;

// The reviews on the site's MCP endpoint, for an account that moderates them on the back office (see ReviewCrudController): read without their author's address, those written here published or turned down and answered on the site - an imported review, its showing and its answer on the platform, and deleting stay a human's
class ReviewTools
{
    // Reviews a list gives by default
    public const int LIMIT = 50;

    // Reviews a list gives at most
    public const int MAX_LIMIT = 200;

    // What each owner is called, resolved once per owner for the request
    /** @var array<string, ?string> */
    private array $owners = [];

    public function __construct(
        private readonly ReviewRepository $reviewRepository,
        private readonly ReviewService $reviewService,
        private readonly FavoriteItemRegistry $favoriteItemRegistry,
        private readonly McpGuard $guard,
    ) {
    }

    /** @return iterable<McpTool> */
    public function getMcpTools(): iterable
    {
        yield new McpTool('ui_review_list', 'Reviews', 'The reviews, the latest written first, only those of the status given when asked (pending, published, rejected), each with its source, author name, score, text, answer and what it is about; the author\'s address is never given.', $this->list(...));
        yield new McpTool('ui_review_decide', 'Decide on a review', 'Publishes or turns down a review written on this site, its score put into or taken out of the average of what it is about at once; an imported review is left to the back office.', $this->decide(...), true);
        yield new McpTool('ui_review_reply', 'Answer a review', 'Writes the site\'s answer under a review written on this site, shown at once, an empty one removing it; an imported review is answered from the back office.', $this->reply(...), true);
    }

    // The reviews, the latest first
    /**
     * @param ?string $status pending, published or rejected, every one when left out
     * @param ?int    $limit  reviews given, 50 by default, 200 at most
     *
     * @return list<array<string, mixed>>
     */
    public function list(?string $status = null, ?int $limit = null): array
    {
        $this->editor();

        $filter = '' === trim((string) $status) ? null : self::status((string) $status, ReviewStatus::cases());

        return array_values(array_map($this->summary(...), $this->reviewRepository->findForAgents($filter, max(1, min($limit ?? self::LIMIT, self::MAX_LIMIT)))));
    }

    // A review written here published or turned down, as the moderation screen's two buttons do
    /**
     * @param int    $review id of the review
     * @param string $status published or rejected
     *
     * @return array<string, mixed>
     */
    public function decide(int $review, string $status): array
    {
        $this->editor();
        $decision = self::status($status, [ReviewStatus::Published, ReviewStatus::Rejected]);
        $found = $this->local($review);
        $this->reviewService->decide($found, $decision);

        return $this->summary($found);
    }

    // The site's answer under a review written here, stored as the moderation screen stores it
    /**
     * @param int    $review id of the review
     * @param string $reply  the answer, empty to remove it
     *
     * @return array<string, mixed>
     */
    public function reply(int $review, string $reply): array
    {
        $this->editor();
        $found = $this->local($review);
        if (!$this->reviewService->canReply($found)) {
            throw new ToolCallException(sprintf('The review %d takes no answer.', $review));
        }
        $this->reviewService->reply($found, $reply);

        return $this->summary($found);
    }

    // The reviews are the moderator's business, as on the back office
    private function editor(): void
    {
        $this->guard->role('site-role-editor', 'This account may not moderate the reviews.');
    }

    // A review written on this site, an imported one refused as the moderation screen refuses it
    private function local(int $id): Review
    {
        $review = $this->reviewRepository->find($id);
        if (!$review instanceof Review) {
            throw new ToolCallException(sprintf('No review %d.', $id));
        }
        if (!$review->isLocal()) {
            throw new ToolCallException(sprintf('The review %d comes from %s: it is handled on the back office.', $id, $review->getSource()));
        }

        return $review;
    }

    // The status named, among those allowed
    /** @param list<ReviewStatus> $allowed */
    private static function status(string $value, array $allowed): ReviewStatus
    {
        $status = ReviewStatus::tryFrom(strtolower(trim($value)));
        if (null === $status || !\in_array($status, $allowed, true)) {
            throw new ToolCallException(sprintf('The status is one of: %s.', implode(', ', array_map(static fn (ReviewStatus $case): string => $case->value, $allowed))));
        }

        return $status;
    }

    // What the review is about as a visitor names it, null for the site itself or an owner gone
    private function owner(Review $review): ?string
    {
        if (!$review->hasOwner()) {
            return null;
        }
        $key = $review->getOwnerType() . ':' . $review->getOwnerId();

        return $this->owners[$key] ??= $this->favoriteItemRegistry->resolve([(string) $review->getOwnerType() => [(int) $review->getOwnerId()]])[0]['item']->title ?? null;
    }

    // A review as the tools give it, never its author's address
    /** @return array<string, mixed> */
    private function summary(Review $review): array
    {
        return [
            'id' => $review->getId(),
            'source' => $review->getSource(),
            'status' => $review->getStatus()->value,
            'displayed' => $review->isDisplayed(),
            'author' => $review->getAuthorName(),
            'rating' => $review->getRating(),
            'comment' => $review->getComment(),
            'written' => $review->getPublishedAt()->format('Y-m-d H:i'),
            'reply' => $review->getReplyComment(),
            'about' => $review->hasOwner() ? ['type' => $review->getOwnerType(), 'id' => $review->getOwnerId(), 'title' => $this->owner($review)] : null,
        ];
    }
}
