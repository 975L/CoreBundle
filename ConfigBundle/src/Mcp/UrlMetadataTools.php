<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Mcp;

use c975L\ConfigBundle\Entity\UrlMetadata;
use c975L\ConfigBundle\Repository\UrlMetadataRepository;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;

// The url descriptions on the site's MCP endpoint, as their back office screen allows an editor (see UrlMetadataCrudController): listed, their title and description written, the paths coming from the bundles and the share image left to a human - written through the ORM, so the cached descriptions are emptied as on the back office
class UrlMetadataTools
{
    // Descriptions a list gives by default
    public const int LIMIT = 50;

    // Descriptions a list gives at most
    public const int MAX_LIMIT = 200;

    public function __construct(
        private readonly UrlMetadataRepository $urlMetadataRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly McpGuard $guard,
    ) {
    }

    /** @return iterable<McpTool> */
    public function getMcpTools(): iterable
    {
        yield new McpTool('config_url_metadata_list', 'Url descriptions', 'The title, description and share image of the urls no page or item describes (a listing, an index, a tool page), those whose path or title holds the search words, every one without them, only those without a description when asked, by path.', $this->list(...));
        yield new McpTool('config_url_metadata_edit', 'Write an url description', 'Changes only the title or description given of an url, an empty one clearing it, shown at once in its meta tags, its shares and llms.txt.', $this->edit(...), true);
    }

    // The descriptions holding the words, by path
    /**
     * @param ?string $search             words looked for in the path and the title
     * @param bool    $withoutDescription only the urls without a description
     * @param ?int    $limit              descriptions given, 50 by default, 200 at most
     *
     * @return list<array{id: ?int, path: ?string, title: ?string, description: ?string, image: ?int}>
     */
    public function list(?string $search = null, bool $withoutDescription = false, ?int $limit = null): array
    {
        $this->editor();

        return array_values(array_map($this->summary(...), $this->urlMetadataRepository->findForAgents($search, $withoutDescription, max(1, min($limit ?? self::LIMIT, self::MAX_LIMIT)))));
    }

    // A description's title or text changed, only those given, an empty one clearing it, refused by the entity's constraints
    /**
     * @param int     $urlMetadata id of the url description
     * @param ?string $title       new title, empty to clear it
     * @param ?string $description new description, empty to clear it
     *
     * @return array{id: ?int, path: ?string, title: ?string, description: ?string, image: ?int}
     */
    public function edit(int $urlMetadata, ?string $title = null, ?string $description = null): array
    {
        $this->editor();
        $found = $this->urlMetadataRepository->find($urlMetadata);
        if (!$found instanceof UrlMetadata) {
            throw new ToolCallException(sprintf('No url description %d.', $urlMetadata));
        }
        if (null !== $title) {
            $found->setTitle(self::text($title));
        }
        if (null !== $description) {
            $found->setSummarySocialNetwork(self::text($description));
        }
        $this->guard->valid($found);
        $this->entityManager->flush();

        return $this->summary($found);
    }

    // The descriptions are the editor's business, as on the back office
    private function editor(): void
    {
        $this->guard->role('site-role-editor', 'This account may not work on the url descriptions.');
    }

    // A text trimmed, null when empty
    private static function text(string $value): ?string
    {
        return '' === trim($value) ? null : trim($value);
    }

    // A description as the tools give it, its share image by the id of its media
    /** @return array{id: ?int, path: ?string, title: ?string, description: ?string, image: ?int} */
    private function summary(UrlMetadata $urlMetadata): array
    {
        return [
            'id' => $urlMetadata->getId(),
            'path' => $urlMetadata->getPath(),
            'title' => $urlMetadata->getTitle(),
            'description' => $urlMetadata->getSummarySocialNetwork(),
            'image' => $urlMetadata->getOgImage()?->getId(),
        ];
    }
}
