<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Mcp;

// What the site's own urls answer, on the site's MCP endpoint: the redirects, the broken links and the url descriptions, each joined from its tools class
class ConfigMcpProvider implements McpToolProviderInterface
{
    public function __construct(
        private readonly RedirectTools $redirectTools,
        private readonly NotFoundTools $notFoundTools,
        private readonly UrlMetadataTools $urlMetadataTools,
    ) {
    }

    public function getMcpKey(): string
    {
        return 'config';
    }

    public function getMcpInstructions(): string
    {
        return 'The broken links are the paths of the site visitors were sent to that answer 404, each with the last page linking to it: a link of the site itself is fixed where it is written, any other answered by a redirect. A redirect sends an old path to an url, or answers 410 Gone for a path removed for good; it works at once and takes the path off the broken links, deleting one staying an administrator\'s. The url descriptions give the title, description and share image of the urls no page or item describes; their paths come from the bundles and their image is set by a human, on the back office.';
    }

    public function getMcpTools(): iterable
    {
        yield from $this->notFoundTools->getMcpTools();
        yield from $this->redirectTools->getMcpTools();
        yield from $this->urlMetadataTools->getMcpTools();
    }
}
