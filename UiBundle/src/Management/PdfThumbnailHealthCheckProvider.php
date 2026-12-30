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
use c975L\ConfigBundle\Service\EnvironmentProbe;
use c975L\UiBundle\Controller\Management\MediaCrudController;
use c975L\UiBundle\Entity\Media;
use c975L\UiBundle\Listener\VichPdfThumbnailListener;
use c975L\UiBundle\Registry\PdfDocumentRegistry;
use c975L\UiBundle\Repository\MediaRepository;
use c975L\UiBundle\Storage\PrivateDirectory;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Translation\TranslatorInterface;

// Lists PDFs lacking a thumbnail, a silent failure, with why, reading Ghostscript and exec() per run
class PdfThumbnailHealthCheckProvider implements HealthCheckExhaustiveInterface
{
    // Named here rather than restated wherever a row of this kind is picked out
    public const string KIND = 'pdf-thumbnail';

    // What VichPdfThumbnailListener shells out to. Named once, so the row saying it is missing and the listener needing it cannot come to mean two different binaries
    private const string THUMBNAIL_BINARY = 'gs';

    public function __construct(
        private readonly MediaRepository $mediaRepository,
        private readonly PdfDocumentRegistry $pdfDocumentRegistry,
        private readonly EnvironmentProbe $environmentProbe,
        private readonly ConfigServiceInterface $configService,
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
        private readonly TranslatorInterface $translator,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
    }

    public function getKind(): string
    {
        return self::KIND;
    }

    public function runChecks(): array
    {
        $medias = $this->mediaRepository->findPdfs();

        // What the satellite bundles hold in tables of their own (BookBundle's book_media, say): without them the check would report a clean site while every press document renders the fallback picture
        $declared = $this->pdfDocumentRegistry->getDocuments();

        // A site with no PDF at all has nothing to report: whether the server could make a thumbnail is not a defect until something needs one
        if ([] === $medias && [] === $declared) {
            return [];
        }

        $siteUrl = rtrim((string) $this->configService->get('site-url'), '/');
        $canGenerate = $this->canGenerate();

        $rows = [];
        foreach ($medias as $media) {
            $filename = (string) $media->getFilename();

            // A row with no filename is a fixture or a placeholder media, never a document a visitor can reach
            if ('' === $filename) {
                continue;
            }

            // Path resolved by the listener's own method, as DocumentExtension does, under private/ for members-only files
            $thumbnail = VichPdfThumbnailListener::toWebpPath($filename);

            // The OK row is what lets a fixed media go back to green: results are kept per url and kind, so dropping it would leave the previous warning standing for good
            if (file_exists($this->projectDir . '/' . (PrivateDirectory::resolve($media) ?? 'public') . '/' . $thumbnail)) {
                $rows[] = $this->row($media, $siteUrl, HealthCheckResult::STATUS_OK, 'label.health_check_pdf_thumbnail_ok');

                continue;
            }

            $rows[] = $this->row(
                $media,
                $siteUrl,
                HealthCheckResult::STATUS_WARNING,
                $canGenerate
                    ? 'label.health_check_pdf_thumbnail_missing'
                    : 'label.health_check_pdf_thumbnail_unavailable',
                [],
                [
                    'thumbnail' => $thumbnail,
                    'sapi' => $this->environmentProbe->getSapi(),
                    'exec' => $this->environmentProbe->canExec(),
                    'ghostscript' => $this->environmentProbe->getBinaryVersion(self::THUMBNAIL_BINARY),
                ],
            );
        }

        foreach ($declared as $document) {
            $rows[] = $this->documentRow($document, $siteUrl, $canGenerate);
        }

        return $rows;
    }

    // The same verdict as above, for a document held outside this bundle's library: it carries its own label and its own edit screen, this bundle knowing neither the entity nor the controller behind it
    /**
     * @param array{filename: string, label: string, editUrl: ?string} $document
     *
     * @return array<string, mixed>
     */
    private function documentRow(array $document, string $siteUrl, bool $canGenerate): array
    {
        $filename = $document['filename'];
        $thumbnail = VichPdfThumbnailListener::toWebpPath($filename);
        $exists = file_exists($this->projectDir . '/public/' . $thumbnail);

        return [
            'url' => $siteUrl . '/' . $filename,
            'label' => '' !== $document['label'] ? $document['label'] : $filename,
            'status' => $exists ? HealthCheckResult::STATUS_OK : HealthCheckResult::STATUS_WARNING,
            'summary' => $this->translator->trans(
                match (true) {
                    $exists => 'label.health_check_pdf_thumbnail_ok',
                    $canGenerate => 'label.health_check_pdf_thumbnail_missing',
                    default => 'label.health_check_pdf_thumbnail_unavailable',
                },
                ['%file%' => $filename],
                'ui'
            ),
            'details' => $exists ? [] : [
                'thumbnail' => $thumbnail,
                'sapi' => $this->environmentProbe->getSapi(),
                'exec' => $this->environmentProbe->canExec(),
                'ghostscript' => $this->environmentProbe->getBinaryVersion(self::THUMBNAIL_BINARY),
            ],
            'editUrl' => $document['editUrl'],
        ];
    }

    // exec() is checked before the version, as the binary is unreachable without it
    private function canGenerate(): bool
    {
        return $this->environmentProbe->canExec()
            && null !== $this->environmentProbe->getBinaryVersion(self::THUMBNAIL_BINARY);
    }

    private function row(Media $media, string $siteUrl, string $status, string $translationId, array $params = [], array $details = []): array
    {
        $filename = (string) $media->getFilename();

        return [
            'url' => $siteUrl . '/' . $filename,
            'label' => $media->getName() ?: $filename,
            'status' => $status,
            'summary' => $this->translator->trans($translationId, $params + ['%file%' => $filename], 'ui'),
            'details' => $details,
            'editUrl' => $this->adminUrlGenerator
                ->unsetAll()
                ->setController(MediaCrudController::class)
                ->setAction(Action::EDIT)
                ->setEntityId($media->getId())
                ->generateUrl(),
        ];
    }
}
