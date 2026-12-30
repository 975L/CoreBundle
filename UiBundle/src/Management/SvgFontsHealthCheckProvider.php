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
use c975L\UiBundle\Controller\Management\MediaCrudController;
use c975L\UiBundle\Entity\Media;
use c975L\UiBundle\Registry\MediaUsageRegistry;
use c975L\UiBundle\Repository\MediaRepository;
use c975L\UiBundle\Service\SvgTextDetector;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Translation\TranslatorInterface;

// Flags served SVGs still drawing text with a font, including existing and imported ones, read from disk
class SvgFontsHealthCheckProvider implements HealthCheckExhaustiveInterface
{
    // Named here rather than restated as a literal wherever a row of this kind is picked out - SvgFontsHealthCheckAdviceProvider does exactly that
    public const string KIND = 'svg-fonts';

    public function __construct(
        private readonly MediaRepository $mediaRepository,
        private readonly SvgTextDetector $svgTextDetector,
        private readonly MediaUsageRegistry $mediaUsageRegistry,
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
        $siteUrl = rtrim((string) $this->configService->get('site-url'), '/');

        $candidates = $this->mediaRepository->findSvgCandidates();

        // Ignores files only binned pages draw, read once per batch; restoring brings them back on the next run
        $binnedOnly = array_flip($this->mediaUsageRegistry->getBinnedOnlyMediaIds($candidates));

        $rows = [];
        foreach ($candidates as $media) {
            if (isset($binnedOnly[$media->getId()])) {
                continue;
            }

            $filename = (string) $media->getFilename();
            $absolutePath = $this->projectDir . '/public/' . $filename;

            // Mime type and extension both lie for renamed or missing files, so only what is on disk decides
            if (!$this->svgTextDetector->isSvg($absolutePath)) {
                continue;
            }

            // OK rows turn corrected files green on stable names, the exhaustive purge retiring old urls elsewhere
            if (!$this->svgTextDetector->drawsText($absolutePath)) {
                $rows[] = $this->row($media, $siteUrl, HealthCheckResult::STATUS_OK, 'label.health_check_svg_fonts_ok');

                continue;
            }

            $fonts = $this->svgTextDetector->fontFamilies($absolutePath);
            $rows[] = $this->row(
                $media,
                $siteUrl,
                HealthCheckResult::STATUS_WARNING,
                'label.health_check_svg_fonts_not_vectorized',
                ['%fonts%' => [] === $fonts ? '' : ' (' . implode(', ', $fonts) . ')'],
                ['fonts' => $fonts],
            );
        }

        return $rows;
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
