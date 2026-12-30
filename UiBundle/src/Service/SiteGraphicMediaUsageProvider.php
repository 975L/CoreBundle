<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\UiBundle\Contract\MediaUsageProviderInterface;
use c975L\UiBundle\Controller\Management\SiteGraphicCrudController;
use c975L\UiBundle\Entity\Media;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// Media library usage of site graphic roles, which have no Block and their own screen
class SiteGraphicMediaUsageProvider implements MediaUsageProviderInterface
{
    private const array ROLE_LABELS = [
        Media::ROLE_FAVICON => 'label.favicon',
        Media::ROLE_APPLE_TOUCH_ICON => 'label.apple_touch_icon',
        Media::ROLE_APP_ICON => 'label.app_icon',
        Media::ROLE_OG_IMAGE => 'label.og_image',
        Media::ROLE_LOGO => 'label.logo',
        Media::ROLE_LOGO_ON_DARK => 'label.logo_on_dark',
        Media::ROLE_ERROR_IMAGE => 'label.error_image',
        Media::ROLE_APP_SCREENSHOT => 'label.app_screenshot',
        Media::ROLE_APP_OPENING => 'label.app_opening',
    ];

    public function __construct(
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function getUsages(array $medias): array
    {
        $usages = [];

        foreach ($medias as $media) {
            if (null === $media->getRole()) {
                continue;
            }

            $usages[$media->getId()][] = [
                'label' => $this->translator->trans(self::ROLE_LABELS[$media->getRole()] ?? $media->getRole(), [], 'ui'),
                'url' => $this->adminUrlGenerator
                    ->unsetAll()
                    ->setController(SiteGraphicCrudController::class)
                    ->setAction(Action::EDIT)
                    ->setEntityId($media->getId())
                    ->generateUrl(),
                // Site graphics are always served, so never binned, keeping them out of hidden media
                'binned' => false,
            ];
        }

        return $usages;
    }
}
