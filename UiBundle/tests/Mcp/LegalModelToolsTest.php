<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Mcp;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\ConfigBundle\Tests\Mcp\McpGuardTestTrait;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Mcp\LegalModelTools;
use c975L\UiBundle\Registry\BlockLocationRegistry;
use c975L\UiBundle\Repository\BlockRepository;
use c975L\UiBundle\Service\BlockCacheInvalidator;
use c975L\UiBundle\Service\LegalModelCatalog;
use c975L\UiBundle\Service\LegalModelCustomizer;
use c975L\UiBundle\Service\LegalModelPlaceholders;
use c975L\UiBundle\Service\LegalModelRenderer;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\IdentityTranslator;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

class LegalModelToolsTest extends TestCase
{
    use McpGuardTestTrait;

    private const string MODEL = 'france/cookies';

    private const string TEMPLATE = <<<'HTML'
        <div class="legal">
        	<section data-legal-id="one"><h2>One</h2><div>Body one</div></section>
        	<section data-legal-id="two"><h2>Two</h2><div>Lead two</div><h3 data-legal-id="two.a">A</h3><div>Body A</div></section>
        </div>
        HTML;

    // The list and the read read, the customization writes
    public function testTools(): void
    {
        $tools = iterator_to_array($this->tools(new Block())->getMcpTools(), false);

        $this->assertSame(['ui_legal_models', 'ui_legal_model_get', 'ui_legal_model_customize'], array_map(static fn ($tool): string => $tool->name, $tools));
        $this->assertSame([false, false, true], array_map(static fn ($tool): bool => $tool->writes, $tools));
    }

    // Each section in its order, with its parent and the bundle's wording where nothing was changed
    public function testGet(): void
    {
        $read = $this->tools($this->block())->get(1);

        $this->assertSame('fr', $read['locale']);
        $this->assertSame(['one', 'two', 'two.a'], array_column($read['sections'], 'id'));
        $this->assertSame(['', '', 'two'], array_column($read['sections'], 'parent'));
        $this->assertSame([false, false, false], array_column($read['sections'], 'rewritten'));
        $this->assertContains('%site-name%', $read['markers']);
    }

    // A section added first is stored ahead of the bundle's, the others hidden or rewritten as the screen stores them, the cache emptied once
    public function testCustomize(): void
    {
        $block = $this->block();
        $cache = $this->createMock(BlockCacheInvalidator::class);
        $cache->expects($this->once())->method('invalidateAll');

        $read = $this->tools($block, $cache)->customize(1, hide: ['two.a'], rewrite: ['one' => ['content' => '<div>Ours</div>']], sections: [['title' => 'Publisher', 'content' => '<p>%site-name%</p>', 'first' => true]]);

        $customization = $block->getData()['customization'];
        $added = $customization['extra'][0]['id'];
        $this->assertSame(['two.a'], $customization['hidden']);
        $this->assertSame('<div>Ours</div>', $customization['overrides']['fr']['one']['content']);
        $this->assertSame([$added => -1], $customization['positions']);
        $this->assertTrue($read['added'][0]['first']);
        $this->assertTrue($read['sections'][0]['rewritten']);
    }

    // Restoring, showing again and removing bring the block back to the bundle's own document, the model kept
    public function testCustomizeBackToTheBundle(): void
    {
        $block = $this->block();
        $tools = $this->tools($block);
        $tools->customize(1, hide: ['two'], rewrite: ['one' => ['title' => 'Renamed']], sections: [['title' => 'Ours', 'content' => '<p>Added</p>', 'first' => true]]);
        $added = $block->getData()['customization']['extra'][0]['id'];

        $tools->customize(1, show: ['two'], restore: ['one'], remove: [$added]);

        $this->assertSame(['model' => self::MODEL], $block->getData());
    }

    // A pasted style attribute is dropped from what is rewritten or added, as the screen's editor drops it
    public function testCustomizeStripsInlineStyles(): void
    {
        $block = $this->block();

        $this->tools($block)->customize(1, rewrite: ['one' => ['content' => '<p style="color:red">Ours</p>']], sections: [['title' => 'Ours', 'content' => '<p style="color:red">Added</p>']]);

        $customization = $block->getData()['customization'];
        $this->assertSame('<p>Ours</p>', $customization['overrides']['fr']['one']['content']);
        $this->assertStringNotContainsString('style=', json_encode($customization['extra'], \JSON_THROW_ON_ERROR));
    }

    // Unknown or misplaced sections, unoffered languages or missing roles are refused before anything is written
    public function testRefusals(): void
    {
        $block = $this->block();
        $tools = $this->tools($block);

        $this->assertStringContainsString('No section "three"', $this->refusal(static fn () => $tools->customize(1, hide: ['three'])));
        $this->assertStringContainsString('placed first', $this->refusal(static fn () => $tools->customize(1, sections: [['parent' => 'one', 'title' => 'Ours', 'first' => true]])));
        $this->assertStringContainsString('"extra-1" to remove', $this->refusal(static fn () => $tools->customize(1, remove: ['extra-1'])));
        $this->assertStringContainsString('does not offer "de"', $this->refusal(static fn () => $tools->get(1, 'de')));
        $this->assertStringContainsString('may not customize', $this->refusal(fn () => $this->tools($block, roles: [])->list()));
        $this->assertSame(['model' => self::MODEL], $block->getData());
    }

    // Another kind of block is no legal document
    public function testFoundRefusesAnotherKind(): void
    {
        $tools = $this->tools(new Block()->setKind('article')->setData([]));

        $this->assertStringContainsString('No legal document 1', $this->refusal(static fn () => $tools->get(1)));
    }

    private function block(): Block
    {
        return new Block()->setKind('legal_model')->setData(['model' => self::MODEL]);
    }

    /** @param list<string> $roles */
    private function tools(Block $block, ?BlockCacheInvalidator $cache = null, array $roles = ['site-role-editor']): LegalModelTools
    {
        $repository = $this->createStub(BlockRepository::class);
        $repository->method('find')->willReturn($block);
        $repository->method('findByKind')->willReturn([$block]);
        $config = $this->createStub(ConfigServiceInterface::class);
        $config->method('get')->willReturn(null);
        $placeholders = new LegalModelPlaceholders($config);
        $twig = new Environment(new ArrayLoader(['@c975LUi/models/' . self::MODEL . '.fr.html.twig' => self::TEMPLATE]));
        $locales = $this->createStub(SiteLocales::class);
        $locales->method('getDefaultLocale')->willReturn('fr');
        $locales->method('all')->willReturn(['fr', 'en']);

        return new LegalModelTools(
            $repository,
            new BlockLocationRegistry(),
            new LegalModelCatalog(),
            new LegalModelCustomizer(new LegalModelRenderer($twig, $placeholders, new LegalModelCatalog(), new IdentityTranslator(), new SiteLocales(['fr', 'en'], 'fr'))),
            $placeholders,
            $cache ?? $this->createStub(BlockCacheInvalidator::class),
            $this->createStub(EntityManagerInterface::class),
            $locales,
            $this->guard($roles),
        );
    }
}
