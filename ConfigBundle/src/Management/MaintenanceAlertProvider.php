<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use c975L\ConfigBundle\Controller\Management\ConfigCrudController;
use c975L\ConfigBundle\Entity\Config;
use c975L\ConfigBundle\Repository\ConfigRepository;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// Alerts while the site is closed to its visitors (see MaintenanceListener), turning to danger once the outage has lasted long enough for search engines to act on it
class MaintenanceAlertProvider implements AlertProviderInterface
{
    // Days of uninterrupted maintenance after which search engines stop reading the 503 as temporary and start dropping the pages from their index
    private const int DEINDEXING_RISK_DAYS = 2;

    public function __construct(
        private readonly ConfigRepository $configRepository,
        private readonly ConfigServiceInterface $configService,
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function getAlerts(): array
    {
        $config = $this->configRepository->findOneBy(['slug' => 'site-maintenance']);

        // Nothing to say on a site open to its visitors
        if (null === $config || !$this->configService->getBool($config->getValue())) {
            return [];
        }

        $since = $this->maintenanceSince($config);
        $atRisk = $since < new \DateTime(sprintf('-%d days', self::DEINDEXING_RISK_DAYS));
        $severity = $atRisk ? Config::SEVERITY_DANGER : Config::SEVERITY_INFO;

        $alerts = [[
            'label' => $this->translator->trans('label.maintenance_alert', [], 'config'),
            'description' => $this->translator->trans(
                $atRisk ? 'description.maintenance_alert_long' : 'description.maintenance_alert',
                ['%date%' => $since->format('d/m/Y H:i')],
                'config',
            ),
            'severity' => $severity,
            // Its screen is the admin's own (see ConfigCrudController), and so is the shortcut that toggles it back off
            'role' => $this->configService->get('site-role-admin'),
            'url' => $this->adminUrlGenerator
                ->unsetAll()
                ->setController(ConfigCrudController::class)
                ->setAction(Action::EDIT)
                ->setEntityId($config->getId())
                ->generateUrl(),
        ]];

        $previewUrl = $this->previewUrl();
        if (null !== $previewUrl) {
            $alerts[] = [
                'label' => $this->translator->trans('label.maintenance_preview_link', [], 'config'),
                'description' => $this->translator->trans('description.maintenance_preview_link', ['%url%' => $previewUrl], 'config'),
                'severity' => $severity,
                'role' => $this->configService->get('site-role-admin'),
                'url' => $previewUrl,
            ];
        }

        return $alerts;
    }

    // Token url opening a 6-hour session on the closed site, hash missing only if switched on by hand
    private function previewUrl(): ?string
    {
        $siteUrl = rtrim((string) $this->configService->get('site-url'), '/');
        $hash = (string) $this->configService->get('site-maintenance-hash');

        if ('' === $siteUrl || '' === $hash) {
            return null;
        }

        return sprintf('%s/?t=%s', $siteUrl, $hash);
    }

    // Modification date dates the outage, a manual edit resetting it, fallback only for entities not from the database
    private function maintenanceSince(Config $config): \DateTimeInterface
    {
        return $config->getModification() ?? new \DateTime();
    }
}
