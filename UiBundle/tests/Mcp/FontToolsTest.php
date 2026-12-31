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
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Entity\Font;
use c975L\UiBundle\Mcp\BlockFileReceiver;
use c975L\UiBundle\Mcp\FontTools;
use c975L\UiBundle\Registry\BlockRegistry;
use c975L\UiBundle\Repository\FontRepository;
use c975L\UiBundle\Service\FontFilenameParser;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Validation;

// The fonts an editor uploads, corrects, replaces and deletes through an agent, held to the rules of their screen
class FontToolsTest extends TestCase
{
    /** @var list<object> */
    private array $persisted = [];

    /** @var list<object> */
    private array $removed = [];

    private int $flushes = 0;

    // The family, weight and style come from the file name, those given winning, and the temporary file is gone after the save
    public function testAdd(): void
    {
        $added = $this->tools()->add($this->woff2(), 'OpenSans-SemiBoldItalic.woff2');

        $this->assertSame(['Open Sans', 600, 'italic', false], [$added['name'], $added['weight'], $added['style'], $added['variable']]);
        $this->assertInstanceOf(Font::class, $this->persisted[0]);
        $this->assertNotNull($this->persisted[0]->getFile());
        $this->assertFileDoesNotExist($this->persisted[0]->getFile()->getPathname());

        // A plain ttf, recognized as font/sfnt, then one whose bytes pass for a SIMH tape, its first four found again at offset 260
        $ttf = "\x00\x01\x00\x00\x00\x0b\x00\x80\x00\x03\x00\x30GDEF" . str_repeat("\0", 244);
        foreach ([$ttf . str_repeat("\0", 20), $ttf . "\x00\x01\x00\x00" . str_repeat("\0", 16)] as $bytes) {
            $this->assertSame(700, $this->tools()->add(base64_encode($bytes), 'Catalog-Bold.ttf')['weight']);
        }

        $given = $this->tools()->add($this->woff2(), 'item-1.woff2', ' Catalog ', Font::WEIGHT_VARIABLE, 'normal');
        $this->assertSame(['Catalog', true], [$given['name'], $given['variable']]);
    }

    // A file of another type, a broken base64, a weight or a style out of range and an empty name are refused, nothing written
    public function testAddRefused(): void
    {
        $tools = $this->tools();
        $file = $this->woff2();

        $this->assertStringContainsString('extension', $this->refusal(static fn (): array => $tools->add($file, 'item-1.php')));
        $this->assertStringContainsString('base64', $this->refusal(static fn (): array => $tools->add('***', 'item-1.woff2')));
        $this->assertNotSame('', $this->refusal(static fn (): array => $tools->add(base64_encode('<?php echo 1;'), 'item-1.woff2')));
        $this->assertStringContainsString('weight', $this->refusal(static fn (): array => $tools->add($file, 'item-1.woff2', weight: 1001)));
        $this->assertStringContainsString('style is one of', $this->refusal(static fn (): array => $tools->add($file, 'item-1.woff2', style: 'oblique')));
        $this->assertStringContainsString('family name', $this->refusal(static fn (): array => $tools->add($file, 'item-1.woff2', ' ')));
        $this->assertSame([[], 0], [$this->persisted, $this->flushes]);
    }

    // Only what is given changes, a file put in place of the current one, a refused change leaving the font as it was
    public function testEdit(): void
    {
        $font = $this->font();
        $tools = $this->tools($font);

        $this->assertSame(['Catalog', 500], [$tools->edit(1, weight: 500)['name'], $font->getWeight()]);
        $this->assertNull($font->getFile());

        $tools->edit(1, file: $this->woff2(), filename: 'item-2.woff2');
        $this->assertNotNull($font->getFile());
        $this->assertSame(['Catalog', 500, 'normal'], [$font->getName(), $font->getWeight(), $font->getStyle()]);

        $this->assertStringContainsString('comes with its name', $this->refusal(fn (): array => $tools->edit(1, file: $this->woff2())));
        $this->assertStringContainsString('extension', $this->refusal(fn (): array => $tools->edit(1, 'item-3', file: $this->woff2(), filename: 'item-2.txt')));
        $this->assertSame('Catalog', $font->getName());
        $this->assertStringContainsString('No font 1', $this->refusal(fn (): array => $this->tools()->edit(1, 'item-3')));
    }

    // The list gives the url of each file, and a font deleted is removed
    public function testListAndDelete(): void
    {
        $font = $this->font();
        $tools = $this->tools($font);

        $this->assertSame([['id' => 1, 'name' => 'Catalog', 'weight' => 400, 'variable' => false, 'style' => 'normal', 'file' => 'medias/fonts/item-1.woff2', 'url' => '/medias/fonts/item-1.woff2', 'size' => 1024]], $tools->list());
        $this->assertSame(['id' => 1], $tools->delete(1));
        $this->assertSame([$font], $this->removed);
    }

    // An account that is no editor neither reads nor writes
    public function testRole(): void
    {
        $tools = $this->tools($this->font(), false);

        foreach ([$tools->list(...), fn (): array => $tools->add($this->woff2(), 'item-1.woff2'), static fn (): array => $tools->edit(1, 'item-2'), static fn (): array => $tools->delete(1)] as $call) {
            $this->assertStringContainsString('may not', $this->refusal($call));
        }
        $this->assertSame(0, $this->flushes);
    }

    // The tools over a repository holding the font given, a real validator reading the constraints
    private function tools(?Font $font = null, bool $granted = true): FontTools
    {
        $config = $this->createStub(ConfigServiceInterface::class);
        $config->method('get')->willReturn('ROLE_EDITOR');
        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn($granted);
        $validator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
        $repository = $this->createStub(FontRepository::class);
        $repository->method('find')->willReturn($font);
        $repository->method('findAllOrdered')->willReturn(null === $font ? [] : [$font]);
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('persist')->willReturnCallback(function (object $entity): void {
            $this->persisted[] = $entity;
        });
        $entityManager->method('remove')->willReturnCallback(function (object $entity): void {
            $this->removed[] = $entity;
        });
        $entityManager->method('flush')->willReturnCallback(function (): void {
            ++$this->flushes;
        });

        return new FontTools(new McpGuard($security, $config, $validator), $repository, $entityManager, new FontFilenameParser(), new BlockFileReceiver($this->createStub(BlockRegistry::class), $validator));
    }

    // A font already stored
    private function font(): Font
    {
        $font = new Font()->setName('Catalog')->setFilename('medias/fonts/item-1.woff2')->setSize(1024);
        new \ReflectionProperty(Font::class, 'id')->setValue($font, 1);

        return $font;
    }

    // The header of a woff2 file in base64, enough for its type to be recognized
    private function woff2(): string
    {
        return base64_encode('wOF2' . pack('N', 0x00010000) . str_repeat("\0", 60));
    }

    // The message of the refusal a call ends on, the test failed when it ends on none
    private function refusal(callable $call): string
    {
        try {
            $call();
        } catch (ToolCallException $exception) {
            return $exception->getMessage();
        }

        $this->fail('The call was not refused.');
    }
}
