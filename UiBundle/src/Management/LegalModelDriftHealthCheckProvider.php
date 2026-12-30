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
use c975L\ConfigBundle\Management\HealthCheckProviderInterface;
use c975L\UiBundle\Controller\Management\LegalModelController;
use c975L\UiBundle\Registry\BlockLocationRegistry;
use c975L\UiBundle\Repository\BlockRepository;
use c975L\UiBundle\Service\LegalModelCatalog;
use c975L\UiBundle\Service\LegalModelCustomizer;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// Informs, as STATUS_OK without alerts, when rewritten legal passages were reworded; needs a public url
class LegalModelDriftHealthCheckProvider implements HealthCheckProviderInterface
{
    // Constant shared with the advice provider, deliberately the same string as the block kind it reads
    public const string KIND = 'legal_model';

    public function __construct(
        private readonly BlockRepository $blockRepository,
        private readonly BlockLocationRegistry $blockLocationRegistry,
        private readonly LegalModelCustomizer $customizer,
        private readonly LegalModelCatalog $catalog,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function getKind(): string
    {
        return self::KIND;
    }

    public function runChecks(): array
    {
        $blocks = $this->blockRepository->findByKind('legal_model');
        $locations = $this->blockLocationRegistry->getLocations($blocks);

        $results = [];

        foreach ($blocks as $block) {
            $data = $block->getData();
            $model = (string) ($data['model'] ?? '');

            if (!$this->catalog->has($model)) {
                continue;
            }

            $drifted = $this->customizer->drifted($model, (array) ($data['customization'] ?? []));
            if ([] === $drifted) {
                continue;
            }

            $location = $locations[$block->getId()] ?? null;
            if (null === $location || null === $location['url']) {
                continue;
            }

            // The drifted sections are named in the summary rather than in "details": one line says all there is to say here, and the row stays readable straight from the Health check table
            $results[] = [
                'url' => $location['url'],
                'label' => $location['label'],
                'status' => HealthCheckResult::STATUS_OK,
                'summary' => $this->translator->trans(
                    'label.health_check_legal_model_drift',
                    [
                        '%count%' => \count($drifted),
                        '%model%' => $this->translator->trans($this->catalog->label($model), [], 'ui'),
                        '%sections%' => implode(' · ', array_map(
                            static fn (array $unit): string => '' !== $unit['title'] ? $unit['title'] : $unit['id'],
                            $drifted,
                        )),
                    ],
                    'ui',
                ),
                'editUrl' => $this->urlGenerator->generate(
                    LegalModelController::CUSTOMIZE_ROUTE,
                    ['block' => $block->getId()],
                ),
            ];
        }

        return $results;
    }
}
