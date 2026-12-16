<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Twig;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Model\AiSearchScope;
use c975L\UiBundle\Service\AiSiteSearch;
use c975L\UiBundle\Service\AiSiteSearchClient;
use c975L\UiBundle\Twig\AiSearchExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

class AiSearchExtensionTest extends TestCase
{
    // The block needs an index to answer from, the privacy policy only the config its cache can be invalidated on
    public function testEnabledReadsTheSearchAndConfiguredReadsTheClient(): void
    {
        $search = $this->createStub(AiSiteSearch::class);
        $search->method('isEnabled')->willReturn(false);
        $client = $this->createStub(AiSiteSearchClient::class);
        $client->method('isEnabled')->willReturn(true);

        $functions = $this->functions($search, $client, $this->createStub(ConfigServiceInterface::class));

        $this->assertSame(['ai_search_enabled', 'ai_search_configured', 'ai_search_label', 'ai_search_scope'], array_keys($functions));
        $this->assertFalse($functions['ai_search_enabled']());
        $this->assertTrue($functions['ai_search_configured']());
    }

    // The name a site gave its assistant, trimmed; empty when it named none, the template then writing the translated default
    public function testLabelReadsTheConfigEntry(): void
    {
        $config = $this->createStub(ConfigServiceInterface::class);
        $config->method('get')->willReturnMap([
            ['ui-ai-assistant-site-label', '  Aide en ligne  '],
        ]);

        $functions = $this->functions($this->createStub(AiSiteSearch::class), $this->createStub(AiSiteSearchClient::class), $config);

        $this->assertSame('Aide en ligne', $functions['ai_search_label']());
    }

    public function testLabelIsEmptyWhenTheSiteNamedNone(): void
    {
        $functions = $this->functions($this->createStub(AiSiteSearch::class), $this->createStub(AiSiteSearchClient::class), $this->createStub(ConfigServiceInterface::class));

        $this->assertSame('', $functions['ai_search_label']());
    }

    // The scope a page set on its main request, none outside a request or for a page that set none
    public function testScopeReadsTheMainRequest(): void
    {
        $this->assertNull($this->scopeFunction(new RequestStack())());

        $request = new Request();
        $scope = $this->scopeFunction(new RequestStack([$request]));
        $this->assertNull($scope());

        $set = new AiSearchScope('/catalog/item-1/ask', 'A question about item-1?');
        $set->applyTo($request);
        $this->assertSame($set, $scope());
    }

    // The ai_search_scope() function read on the request stack given
    private function scopeFunction(RequestStack $requestStack): callable
    {
        return $this->functions($this->createStub(AiSiteSearch::class), $this->createStub(AiSiteSearchClient::class), $this->createStub(ConfigServiceInterface::class), $requestStack)['ai_search_scope'];
    }

    /** @return array<string, callable> */
    private function functions(AiSiteSearch $search, AiSiteSearchClient $client, ConfigServiceInterface $config, RequestStack $requestStack = new RequestStack()): array
    {
        $functions = [];
        foreach (new AiSearchExtension($search, $client, $config, $requestStack)->getFunctions() as $function) {
            $functions[$function->getName()] = $function->getCallable();
        }

        return $functions;
    }
}
