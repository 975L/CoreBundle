<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Storage;

use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Vich\UploaderBundle\Mapping\PropertyMappingInterface;
use Vich\UploaderBundle\Storage\AbstractStorage;

// Vich's final FileSystemStorage duplicated but for doUpload(), as File::move() drops the subdirectories a namer returns and removal would miss the file
class NestedFileSystemStorage extends AbstractStorage
{
    protected function doUpload(PropertyMappingInterface $mapping, File $file, ?string $dir, string $name): ?File
    {
        $name = str_replace('\\', '/', $name);
        $subDir = dirname($name);
        $basename = basename($name);
        $nestedDir = '.' === $subDir ? $dir : trim(($dir ?? '') . '/' . $subDir, '/');

        $uploadDir = $mapping->getUploadDestination() . \DIRECTORY_SEPARATOR . $nestedDir;

        if (!file_exists($uploadDir) && !@mkdir($uploadDir, recursive: true) && !is_dir($uploadDir)) {
            throw new \Exception('Could not create directory "' . $uploadDir . '"');
        }
        if (!is_dir($uploadDir)) {
            throw new \Exception('Tried to move file to directory "' . $uploadDir . '" but it is a file');
        }

        if ($file instanceof UploadedFile) {
            return $file->move($uploadDir, $basename);
        }

        $targetPathname = $uploadDir . \DIRECTORY_SEPARATOR . $basename;
        if (!copy($file->getPathname(), $targetPathname)) {
            throw new \RuntimeException('Could not copy file');
        }

        return new File($targetPathname);
    }

    protected function doRemove(PropertyMappingInterface $mapping, ?string $dir, string $name): ?bool
    {
        $file = $this->doResolvePath($mapping, $dir, $name);

        if (!file_exists($file) || !unlink($file)) {
            throw new \Exception('Cannot remove file ' . $file);
        }

        return true;
    }

    protected function doResolvePath(PropertyMappingInterface $mapping, ?string $dir, string $name, ?bool $relative = false): string
    {
        $path = (is_string($dir) && '' !== $dir) ? $dir . \DIRECTORY_SEPARATOR . $name : $name;

        if ($relative) {
            return $path;
        }

        return $mapping->getUploadDestination() . \DIRECTORY_SEPARATOR . $path;
    }

    // Lists nothing for Vich 3, since vich:cleanup would delete shared-folder files and derivative siblings in use
    public function listFiles(PropertyMappingInterface $mapping): iterable
    {
        return [];
    }
}
