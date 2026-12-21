<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Management;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Controller\Management\SiteGraphicCrudController;
use c975L\UiBundle\Entity\Media;
use c975L\UiBundle\Management\SiteGraphicAlertProvider;
use c975L\UiBundle\Repository\MediaRepository;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

class SiteGraphicAlertProviderTest extends TestCase
{
    // Builds a MediaRepository double whose findBySingletonRoles() holds one row per role of $existingRoles
    private function createMediaRepository(array $existingRoles = []): MediaRepository
    {
        $repository = $this->createStub(MediaRepository::class);
        $repository->method('findBySingletonRoles')->willReturn(array_map(static fn (string $role): Media => new Media()->setRole($role), $existingRoles));

        return $repository;
    }

    // Replays the generated url with the role each alert asked for, the pre-filled "new" form being the whole point of the link
    private function createAdminUrlGenerator(): AdminUrlGeneratorInterface
    {
        $requestedRole = null;

        $generator = $this->createStub(AdminUrlGeneratorInterface::class);
        $generator->method('unsetAll')->willReturnSelf();
        $generator->method('setController')->willReturnSelf();
        $generator->method('setAction')->willReturnSelf();
        $generator->method('set')->willReturnCallback(
            function (string $name, mixed $value) use (&$generator, &$requestedRole): AdminUrlGeneratorInterface {
                if (SiteGraphicCrudController::ROLE_PARAMETER === $name) {
                    $requestedRole = $value;
                }

                return $generator;
            }
        );
        $generator->method('generateUrl')->willReturnCallback(
            static function () use (&$requestedRole): string {
                return '/admin/site-graphic/new?' . SiteGraphicCrudController::ROLE_PARAMETER . '=' . $requestedRole;
            }
        );

        return $generator;
    }

    private function createTranslator(): TranslatorInterface
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $id): string => $id);

        return $translator;
    }

    private function createConfigService(bool $pwaEnabled = false): ConfigServiceInterface
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnMap([['ui-pwa-enabled', $pwaEnabled], ['site-role-editor', 'ROLE_EDITOR']]);
        $configService->method('getBool')->willReturnCallback(static fn (mixed $value): bool => (bool) $value);

        return $configService;
    }

    // With none of the 4 site-wide graphics uploaded yet, every role raises an alert
    public function testGetAlertsReturnsOneAlertPerMissingRole(): void
    {
        $provider = new SiteGraphicAlertProvider($this->createMediaRepository(), $this->createAdminUrlGenerator(), $this->createTranslator(), $this->createConfigService());

        $alerts = $provider->getAlerts();

        $this->assertCount(4, $alerts);
        $this->assertSame('label.favicon', $alerts[0]['label']);
        $this->assertSame('/admin/site-graphic/new?graphicRole=favicon', $alerts[0]['url']);
    }

    // A role already having its Media uploaded must not raise an alert
    public function testGetAlertsSkipsRolesAlreadyUploaded(): void
    {
        $provider = new SiteGraphicAlertProvider(
            $this->createMediaRepository([Media::ROLE_FAVICON, Media::ROLE_LOGO]),
            $this->createAdminUrlGenerator(),
            $this->createTranslator(),
            $this->createConfigService()
        );

        $alerts = $provider->getAlerts();

        $this->assertCount(2, $alerts);
        $labels = array_column($alerts, 'label');
        $this->assertNotContains('label.favicon', $labels);
        $this->assertNotContains('label.logo', $labels);
    }

    // No missing graphic at all: no alert is raised
    public function testGetAlertsReturnsEmptyArrayWhenEveryRoleIsUploaded(): void
    {
        $allRoles = [Media::ROLE_FAVICON, Media::ROLE_APPLE_TOUCH_ICON, Media::ROLE_OG_IMAGE, Media::ROLE_LOGO];
        $provider = new SiteGraphicAlertProvider($this->createMediaRepository($allRoles), $this->createAdminUrlGenerator(), $this->createTranslator(), $this->createConfigService());

        $this->assertSame([], $provider->getAlerts());
    }

    // The app icon is only owed once the site is an installable app
    public function testTheAppIconIsAlertedOnlyWhileTheAppIsOn(): void
    {
        $allRoles = [Media::ROLE_FAVICON, Media::ROLE_APPLE_TOUCH_ICON, Media::ROLE_OG_IMAGE, Media::ROLE_LOGO];
        $repository = $this->createMediaRepository($allRoles);

        $this->assertSame([], new SiteGraphicAlertProvider($repository, $this->createAdminUrlGenerator(), $this->createTranslator(), $this->createConfigService())->getAlerts());

        $alerts = new SiteGraphicAlertProvider($repository, $this->createAdminUrlGenerator(), $this->createTranslator(), $this->createConfigService(true))->getAlerts();
        $this->assertSame(['label.app_icon'], array_column($alerts, 'label'));
        $this->assertSame('/admin/site-graphic/new?graphicRole=app-icon', $alerts[0]['url']);
    }

    // Each alert carries the editor role, so a user who cannot open the upload form never sees it
    public function testEveryAlertCarriesTheEditorRole(): void
    {
        $alerts = new SiteGraphicAlertProvider($this->createMediaRepository(), $this->createAdminUrlGenerator(), $this->createTranslator(), $this->createConfigService())->getAlerts();

        $this->assertNotEmpty($alerts);
        $this->assertSame(['ROLE_EDITOR'], array_values(array_unique(array_column($alerts, 'role'))));
    }
}
