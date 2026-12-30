<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Management;

use c975L\ConfigBundle\Entity\HealthCheckResult;
use c975L\ConfigBundle\Management\HealthCheckExhaustiveInterface;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// Checks on disk that each declared file exists, a missing one being otherwise silent; one subclass per bundle
abstract class AbstractDeclaredFilesHealthCheckProvider implements HealthCheckExhaustiveInterface
{
    // Where a declared file hangs off by default - a row saying otherwise names a directory of its own (e.g. ShopBundle's digital items, which VichImageResizeListener moves out of public/ once uploaded)
    public const string PUBLIC_DIRECTORY = 'public';

    public function __construct(
        protected readonly ConfigServiceInterface $configService,
        protected readonly TranslatorInterface $translator,
        protected readonly string $projectDir,
    ) {
    }

    // One entry per declared file: "label" on the dashboard, "editUrl" to upload it again, "directory" when not under public/
    /**
     * @return iterable<array{filename: string, label: string, editUrl: ?string, directory?: string}>
     */
    abstract protected function declaredFiles(): iterable;

    public function runChecks(): array
    {
        $siteUrl = rtrim((string) $this->configService->get('site-url'), '/');

        $rows = [];
        foreach ($this->declaredFiles() as $file) {
            $filename = $file['filename'];

            // A row that names no file declares nothing, and there is nothing to look for: a media created for its caption alone, a fixture, an entity whose upload never landed
            if ('' === $filename) {
                continue;
            }

            // OK rows turn re-uploads green on stable names, the exhaustive purge retiring old urls elsewhere
            $found = is_file($this->projectDir . '/' . ($file['directory'] ?? self::PUBLIC_DIRECTORY) . '/' . $filename);

            $rows[] = [
                // Row identity stays the public url even for private files, as the purge retires rows by that value
                'url' => $siteUrl . '/' . $filename,
                'label' => '' === $file['label'] ? $filename : $file['label'],
                'status' => $found ? HealthCheckResult::STATUS_OK : HealthCheckResult::STATUS_ERROR,
                'summary' => $this->translator->trans(
                    $found ? 'label.health_check_declared_file_found' : 'label.health_check_declared_file_missing',
                    ['%file%' => $filename],
                    'ui'
                ),
                'editUrl' => $file['editUrl'],
            ];
        }

        return $rows;
    }
}
