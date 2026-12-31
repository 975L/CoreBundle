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
use c975L\UiBundle\Entity\Font;
use c975L\UiBundle\Repository\FontRepository;
use c975L\UiBundle\Service\FontFilenameParser;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints\File as FileConstraint;

// The uploaded fonts of the site, an editor's as on their screen, each save compiled into the stylesheet by FontCssListener
class FontTools
{
    private const array STYLES = ['normal', 'italic'];

    public function __construct(
        private readonly McpGuard $guard,
        private readonly FontRepository $fontRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly FontFilenameParser $filenameParser,
        private readonly BlockFileReceiver $fileReceiver,
    ) {
    }

    /** @return iterable<McpTool> */
    public function getMcpTools(): iterable
    {
        yield new McpTool('ui_font_list', 'Fonts', 'The fonts uploaded to the site: family name, weight (0 for a variable font), style, file, url and size.', $this->list(...));
        yield new McpTool('ui_font_add', 'Add a font', 'Adds a font file sent in base64 (ttf, woff, woff2, ' . Font::MAX_FILE_SIZE . ' at most), its family name, weight and style read off its file name unless given. The theme uses it once its family is written in a theme-font-family entry of the configuration.', $this->add(...), true);
        yield new McpTool('ui_font_edit', 'Change a font', 'Changes only what is given of a font: family name, weight, style, or its file sent in base64, the old file deleted. A family renamed is no longer the one the configuration names.', $this->edit(...), true, true);
        yield new McpTool('ui_font_delete', 'Delete a font', 'Deletes a font and its file; the texts of the site using it fall back on a generic font.', $this->delete(...), true, true);
    }

    // The fonts by family then weight
    /** @return list<array<string, mixed>> */
    public function list(): array
    {
        $this->editor();

        return array_values(array_map(self::describe(...), $this->fontRepository->findAllOrdered()));
    }

    // A font added, what is not given guessed from its file name as the bulk import does
    /**
     * @param string  $file     the font file in base64
     * @param string  $filename its name, "Family-WeightStyle.woff2" telling the family, the weight and the style
     * @param ?string $name     the family name the stylesheets use
     * @param ?int    $weight   from 1 to 1000, 0 for a variable font
     * @param ?string $style    normal or italic
     *
     * @return array<string, mixed>
     */
    public function add(string $file, string $filename, ?string $name = null, ?int $weight = null, ?string $style = null): array
    {
        $this->editor();
        $guess = $this->filenameParser->parse(basename($filename));

        return $this->save(new Font(), $name ?? $guess['name'], $weight ?? $guess['weight'], $style ?? $guess['style'], $file, $filename);
    }

    // A font changed in what is given only, its file kept unless another is sent
    /**
     * @param int     $font     id of the font, as ui_font_list gives it
     * @param ?string $name     the family name the stylesheets use
     * @param ?int    $weight   from 1 to 1000, 0 for a variable font
     * @param ?string $style    normal or italic
     * @param ?string $file     the file put in place of the current one, in base64
     * @param ?string $filename its name, its extension telling its type
     *
     * @return array<string, mixed>
     */
    public function edit(int $font, ?string $name = null, ?int $weight = null, ?string $style = null, ?string $file = null, ?string $filename = null): array
    {
        $this->editor();
        $row = $this->found($font);
        if (null !== $file && null === $filename) {
            throw new ToolCallException('A file comes with its name, its extension telling its type.');
        }

        return $this->save($row, $name ?? (string) $row->getName(), $weight ?? $row->getWeight(), $style ?? $row->getStyle(), $file, (string) $filename);
    }

    // A font deleted, Vich removing its file
    /**
     * @param int $font id of the font
     *
     * @return array{id: int}
     */
    public function delete(int $font): array
    {
        $this->editor();
        $this->entityManager->remove($this->found($font));
        $this->entityManager->flush();

        return ['id' => $font];
    }

    // The fonts are the editor's, as on their screen
    private function editor(): void
    {
        $this->guard->role('site-role-editor', 'This account may not work on the fonts.');
    }

    // A font by its id
    private function found(int $id): Font
    {
        return $this->fontRepository->find($id) ?? throw new ToolCallException(sprintf('No font %d.', $id));
    }

    // The values and the file checked before any is written, the temporary file never left behind
    /** @return array<string, mixed> */
    private function save(Font $font, string $name, int $weight, string $style, ?string $file, string $filename): array
    {
        $name = trim($name);
        if ('' === $name) {
            throw new ToolCallException('A font takes a family name.');
        }
        if (!\in_array($style, self::STYLES, true)) {
            throw new ToolCallException(sprintf('The style is one of %s.', implode(', ', self::STYLES)));
        }

        $this->guard->valid(new Font()->setName($name)->setWeight($weight)->setStyle($style));
        $upload = null === $file ? null : $this->received($file, $filename);
        $font->setName($name)->setWeight($weight)->setStyle($style);
        if (null !== $upload) {
            $font->setFile($upload);
        }

        try {
            $this->entityManager->persist($font);
            $this->entityManager->flush();
        } finally {
            BlockFileReceiver::discard($upload);
        }

        return self::describe($font);
    }

    // The file held to the type and the size of the screen's own field
    private function received(string $file, string $filename): UploadedFile
    {
        return $this->fileReceiver->decode($file, $filename, [new FileConstraint(maxSize: Font::MAX_FILE_SIZE, extensions: Font::FILE_EXTENSIONS)]);
    }

    // A font as the tools give it
    /** @return array<string, mixed> */
    private static function describe(Font $font): array
    {
        $filename = $font->getFilename();

        return ['id' => $font->getId(), 'name' => $font->getName(), 'weight' => $font->getWeight(), 'variable' => $font->isVariable(), 'style' => $font->getStyle(), 'file' => $filename, 'url' => null === $filename ? null : '/' . $filename, 'size' => $font->getSize()];
    }
}
