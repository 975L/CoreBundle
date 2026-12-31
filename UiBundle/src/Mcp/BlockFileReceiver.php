<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Mcp;

use c975L\UiBundle\Form\MediaUploadType;
use c975L\UiBundle\Registry\BlockRegistry;
use Mcp\Server\Exception\ToolCallException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\File as FileConstraint;
use Symfony\Component\Validator\Validator\ValidatorInterface;

// Base64 file from an agent turned into an upload, held to the form's rules and its own size limit, not just php.ini
class BlockFileReceiver
{
    // Largest file an agent sends, base64 growing it by a third on the way
    public const string MAX_SIZE = '10M';

    public function __construct(
        private readonly BlockRegistry $blockRegistry,
        private readonly ValidatorInterface $validator,
    ) {
    }

    // The file decoded and checked against the types the kind accepts, or against those given in their place, refused with every message otherwise
    /** @param ?list<string> $mimeTypes */
    public function receive(string $kind, string $content, string $filename, ?array $mimeTypes = null): UploadedFile
    {
        if (!$this->blockRegistry->hasMediaTypes($kind)) {
            throw new ToolCallException(sprintf('A "%s" block holds no file.', $kind));
        }

        return $this->decode($content, $filename, [new FileConstraint(maxSize: self::MAX_SIZE), ...MediaUploadType::fileConstraints(implode(',', $mimeTypes ?? $this->blockRegistry->getMediaTypes($kind)))]);
    }

    // The file decoded and checked against the constraints given, for what is no block, a font say, refused with every message otherwise
    /** @param list<Constraint> $constraints */
    public function decode(string $content, string $filename, array $constraints): UploadedFile
    {
        $bytes = base64_decode($content, true);
        if (false === $bytes || '' === $bytes) {
            throw new ToolCallException('The file is no valid base64.');
        }
        $path = (string) tempnam(sys_get_temp_dir(), 'ui-block-file-');
        file_put_contents($path, $bytes);
        $file = new UploadedFile($path, basename($filename), null, null, true);
        $messages = [];
        foreach ($this->validator->validate($file, $constraints) as $violation) {
            $messages[] = (string) $violation->getMessage();
        }
        if ([] !== $messages) {
            unlink($path);

            throw new ToolCallException(implode(' ', $messages));
        }

        return $file;
    }

    // The temporary file removed when the upload never moved it, a refused save leaving nothing behind
    public static function discard(?UploadedFile $file): void
    {
        if (null !== $file && is_file($file->getPathname())) {
            unlink($file->getPathname());
        }
    }
}
