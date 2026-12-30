<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

// Reads visibility and target like the sidebar, kept in sync by hand with getMenuItems() for the tour
class MenuEntryResolver
{
    public function __construct(
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly Security $security,
        private readonly ConfigServiceInterface $configService,
    ) {
    }

    // Same role defaults as the sidebar, since undrawn entries have nothing to point at
    public function isGranted(array $entry): bool
    {
        if (isset($entry['controller'])) {
            return $this->security->isGranted($entry['role'] ?? $this->configService->get('site-role-admin'));
        }

        return !isset($entry['role']) || $this->security->isGranted($entry['role']);
    }

    // The sidebar's href the tour matches, a literal link url winning and absolute only when leaving
    public function url(array $entry): string
    {
        if (isset($entry['controller'])) {
            return $this->adminUrlGenerator->unsetAll()
                ->setController($entry['controller'])
                ->setAction($entry['action'] ?? Action::INDEX)
                ->generateUrl();
        }

        $referenceType = isset($entry['target']) ? UrlGeneratorInterface::ABSOLUTE_URL : UrlGeneratorInterface::ABSOLUTE_PATH;

        return $entry['url'] ?? $this->urlGenerator->generate($entry['name'], [], $referenceType);
    }
}
