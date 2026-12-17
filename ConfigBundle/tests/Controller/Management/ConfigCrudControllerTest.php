<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Controller\Management;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Controller\Management\ConfigCrudController;
use c975L\ConfigBundle\Entity\Config;
use c975L\ConfigBundle\Management\AlertBuilder;
use c975L\ConfigBundle\Management\ConfigAlertProvider;
use c975L\ConfigBundle\Management\ConfigExportProvider;
use c975L\ConfigBundle\Management\ConfigGroupLabelResolver;
use c975L\ConfigBundle\Management\ConfigLabelResolver;
use c975L\ConfigBundle\Repository\ConfigRepository;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\ConfigTranslator;
use c975L\ConfigBundle\Service\Export\ConfigSqlExporter;
use c975L\ConfigBundle\Service\Export\ContentExporter;
use c975L\ConfigBundle\Service\Export\ExportFormat;
use c975L\ConfigBundle\Service\Export\TableExporter;
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\ConfigBundle\Service\VaultEncryptor;
use c975L\UiBundle\Contract\FontProviderInterface;
use c975L\UiBundle\Form\FontChoiceType;
use c975L\UiBundle\Registry\FontRegistry;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Context\CrudContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Orm\EntityRepositoryInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Provider\AdminContextProviderInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Provider\AdminContextProviderInterface as EaAdminContextProviderInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Registry\AdminControllerRegistryInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Router\AdminRouteGeneratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\ButtonColor;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\ButtonVariant;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\User\UserInterface as SecurityUserInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class ConfigCrudControllerTest extends TestCase
{
    use ControllerContainerTestTrait;

    // AdminUrlGenerator is final - can't be mocked, so it's built for real with stubbed interface collaborators, same pattern as SiteBundle's PageCrudControllerTest/CollectionItemCrudControllerTest
    private function createAdminUrlGenerator(): AdminUrlGenerator
    {
        $adminControllers = $this->createStub(AdminControllerRegistryInterface::class);
        $adminControllers->method('getDashboardCount')->willReturn(1);
        $adminControllers->method('getFirstDashboard')->willReturn('App\\Controller\\Management\\DashboardController');
        $adminControllers->method('getFirstDashboardRoute')->willReturn('admin');

        $routeGenerator = $this->createStub(AdminRouteGeneratorInterface::class);
        $routeGenerator->method('findRouteName')->willReturn('admin');

        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturn('/management/config');

        return new AdminUrlGenerator(
            $this->createStub(EaAdminContextProviderInterface::class),
            $urlGenerator,
            $adminControllers,
            $routeGenerator,
            new ArrayAdapter(),
        );
    }

    // Simulates browsing the index already scoped to a group (?group=...)
    private function createRequestStackWithGroup(?string $group): RequestStack
    {
        $request = new Request(null !== $group ? ['group' => $group] : []);

        $requestStack = new RequestStack([$request]);

        return $requestStack;
    }

    // Every collaborator the controller takes, each one optional so a test only names the ones it cares about
    // #lizard forgives - no branch here: Lizard counts each nullable "?" and each "??" twice, reading twelve optional parameters as CCN 37
    private function createController(
        ?Security $security = null,
        ?ConfigServiceInterface $configService = null,
        ?VaultEncryptor $vaultEncryptor = null,
        ?Connection $connection = null,
        ?RequestStack $requestStack = null,
        ?TableExporter $tableExporter = null,
        ?ConfigSqlExporter $configSqlExporter = null,
        ?ContentExporter $contentExporter = null,
        ?ConfigExportProvider $configExportProvider = null,
        ?ConfigRepository $configRepository = null,
        ?AdminUrlGenerator $adminUrlGenerator = null,
        ?FontRegistry $fontRegistry = null,
        ?ConfigTranslator $configTranslator = null,
    ): ConfigCrudController {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        $security ??= $this->createStub(Security::class);
        $connection ??= $this->createStub(Connection::class);

        return new ConfigCrudController(
            $security,
            $configService ?? $this->createConfigService(),
            $vaultEncryptor ?? new VaultEncryptor(null),
            $connection,
            $requestStack ?? new RequestStack(),
            $translator,
            new ConfigGroupLabelResolver($translator),
            $tableExporter ?? $this->createStub(TableExporter::class),
            $configSqlExporter ?? $this->createStub(ConfigSqlExporter::class),
            $contentExporter ?? $this->createStub(ContentExporter::class),
            $configExportProvider ?? new ConfigExportProvider($connection, $security),
            $this->createStub(ConfigAlertProvider::class),
            new AlertBuilder([], $security),
            new ConfigLabelResolver($translator),
            $configRepository ?? $this->createStub(ConfigRepository::class),
            $adminUrlGenerator ?? $this->createAdminUrlGenerator(),
            $fontRegistry ?? new FontRegistry(),
            $configTranslator ?? $this->createStub(ConfigTranslator::class),
            $this->createStub(SiteLocales::class),
        );
    }

    // A FontRegistry holding one stub provider, mirroring what FontProviderPass wires in a real app
    private function createFontRegistry(array $fonts): FontRegistry
    {
        $provider = $this->createStub(FontProviderInterface::class);
        $provider->method('getFonts')->willReturn($fonts);

        $registry = new FontRegistry();
        $registry->addProvider($provider);

        return $registry;
    }

    private function createConfigService(): ConfigServiceInterface
    {
        $service = $this->createStub(ConfigServiceInterface::class);
        $service->method('get')->willReturn('site-role-admin');
        $service->method('getBool')->willReturnCallback(
            static fn (mixed $value) => filter_var($value, \FILTER_VALIDATE_BOOL),
        );

        return $service;
    }

    private function invokePrivate(ConfigCrudController $controller, string $method, array $args = []): mixed
    {
        $reflection = new \ReflectionMethod($controller, $method);

        return $reflection->invoke($controller, ...$args);
    }

    // AdminContext is final (can't be mocked); EasyAdmin ships AdminContext::forTesting() precisely for this - export*() never reads $context, so the bare default is enough here
    private function createAdminContext(): AdminContext
    {
        return AdminContext::forTesting();
    }

    // Same factories, but carrying an actual Config instance: edit()/denyAccessToRestrictedConfig() read the entity through the CrudContext
    private function createAdminContextForConfig(Config $config): AdminContext
    {
        return AdminContext::forTesting(crudContext: CrudContext::forTesting(
            entityDto: new EntityDto(Config::class, new ClassMetadata(Config::class), null, $config),
        ));
    }

    // --- currentGroup (private) -----------------------------------------------------------------------

    public function testCurrentGroupReturnsNullWhenNoGroupQueryParam(): void
    {
        $controller = $this->createController(requestStack: $this->createRequestStackWithGroup(null));

        $this->assertNull($this->invokePrivate($controller, 'currentGroup'));
    }

    public function testCurrentGroupReturnsTheGroupQueryParam(): void
    {
        $controller = $this->createController(requestStack: $this->createRequestStackWithGroup('legal'));

        $this->assertSame('legal', $this->invokePrivate($controller, 'currentGroup'));
    }

    // --- showGroupsScreen (private) ----------------------------------------------------------------------

    public function testShowGroupsScreenIsTrueWithNoGroupAndNoQuery(): void
    {
        $requestStack = new RequestStack([new Request()]);

        $controller = $this->createController(requestStack: $requestStack);

        $this->assertTrue($this->invokePrivate($controller, 'showGroupsScreen'));
    }

    public function testShowGroupsScreenIsFalseWhenAGroupIsSelected(): void
    {
        $controller = $this->createController(requestStack: $this->createRequestStackWithGroup('legal'));

        $this->assertFalse($this->invokePrivate($controller, 'showGroupsScreen'));
    }

    // A search query typed on the "pick a group" screen (which displays the search box but previously never read it) now bypasses it, searching across every group at once
    public function testShowGroupsScreenIsFalseWhenASearchQueryIsPresent(): void
    {
        $requestStack = new RequestStack([new Request(['query' => 'ai-help'])]);

        $controller = $this->createController(requestStack: $requestStack);

        $this->assertFalse($this->invokePrivate($controller, 'showGroupsScreen'));
    }

    public function testShowGroupsScreenIsTrueWhenQueryParamIsBlank(): void
    {
        $requestStack = new RequestStack([new Request(['query' => ''])]);

        $controller = $this->createController(requestStack: $requestStack);

        $this->assertTrue($this->invokePrivate($controller, 'showGroupsScreen'));
    }

    // --- index ------------------------------------------------------------------------------------------

    // Without a "group" to scope to, index() renders the "pick a group" screen directly (bypassing EasyAdmin's own grid/parent::index()) - AbstractController::render() only needs a "twig" service in the container, so this is exercised without a real Twig environment or template file
    public function testIndexRendersGroupsScreenWithCountsWhenNoGroupIsSelected(): void
    {
        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn(true);

        $configRepository = $this->createMock(ConfigRepository::class);
        $configRepository->expects($this->once())
            ->method('countsByGroup')
            ->with(false, true)
            ->willReturn(['general' => 3, 'legal' => 2]);

        $controller = $this->createController(
            security: $security,
            configRepository: $configRepository,
            requestStack: $this->createRequestStackWithGroup(null),
        );

        $twig = $this->createMock(\Twig\Environment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with(
                '@c975LConfig/management/config_crud_groups.html.twig',
                $this->callback(function (array $parameters) {
                    // Cut into the bands the screen reads in, the two of them belonging to the site's own (see ConfigGroupLabelResolver::bands)
                    $this->assertSame(['site' => ['general' => 3, 'legal' => 2]], $parameters['bands']);

                    return true;
                })
            )
            ->willReturn('<html>groups</html>');

        $controller->setContainer($this->createContainer([
            'twig' => $twig,
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
        ]));

        $response = $controller->index(AdminContext::forTesting());

        $this->assertSame('<html>groups</html>', $response->getContent());
    }

    // The "pick a group" screen returns before parent::index(), where EasyAdmin enforces the permission configureActions() sets - so index() bars the way itself, for both of its branches
    public function testIndexRefusesAViewerWithoutTheAdminRole(): void
    {
        $controller = $this->createController(requestStack: $this->createRequestStackWithGroup(null));

        $twig = $this->createMock(\Twig\Environment::class);
        $twig->expects($this->never())->method('render');

        $controller->setContainer($this->createContainer([
            'twig' => $twig,
            'security.authorization_checker' => $this->createAuthorizationChecker(false),
        ]));

        $this->expectException(AccessDeniedException::class);

        $controller->index(AdminContext::forTesting());
    }

    // The grid's own "show sensitive data" toggle is a global action of the index page, which this screen replaces - so the screen draws its own
    public function testIndexPassesTheSensitiveToggleToTheGroupsScreen(): void
    {
        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn(true);

        $configRepository = $this->createStub(ConfigRepository::class);
        $configRepository->method('countsByGroup')->willReturn(['general' => 3]);

        $controller = $this->createController(
            security: $security,
            configRepository: $configRepository,
            requestStack: new RequestStack([new Request()]),
            adminUrlGenerator: $this->createParameterEchoingAdminUrlGenerator(),
        );

        $parameters = $this->renderGroupsScreen($controller);

        $this->assertFalse($parameters['showSensitive']);
        $this->assertTrue($parameters['canShowSensitive']);
        $this->assertStringContainsString('showSensitive=1', $parameters['sensitiveToggleUrl']);
    }

    // Showing them already, the same link takes them away again
    public function testIndexTurnsTheSensitiveToggleOffOnceItIsOn(): void
    {
        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn(true);

        $configRepository = $this->createStub(ConfigRepository::class);
        $configRepository->method('countsByGroup')->willReturn(['general' => 3]);

        $controller = $this->createController(
            security: $security,
            configRepository: $configRepository,
            requestStack: new RequestStack([new Request(['showSensitive' => '1'])]),
            adminUrlGenerator: $this->createParameterEchoingAdminUrlGenerator(),
        );

        $parameters = $this->renderGroupsScreen($controller);

        $this->assertTrue($parameters['showSensitive']);
        $this->assertStringNotContainsString('showSensitive', $parameters['sensitiveToggleUrl']);
    }

    // Nothing below the Config permission gets the button at all
    public function testTheSensitiveToggleIsWithheldFromAViewerWithoutThePermission(): void
    {
        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn(false);

        $configRepository = $this->createStub(ConfigRepository::class);
        $configRepository->method('countsByGroup')->willReturn(['general' => 3]);

        $controller = $this->createController(
            security: $security,
            configRepository: $configRepository,
            requestStack: new RequestStack([new Request()]),
            adminUrlGenerator: $this->createParameterEchoingAdminUrlGenerator(),
        );

        $this->assertFalse($this->renderGroupsScreen($controller)['canShowSensitive']);
    }

    // The "to fill in" row, counted apart from the groups: it cuts across all of them and, unlike them, counts the sensitive entries too
    public function testIndexPassesTheEmptyConfigsCountToTheGroupsScreen(): void
    {
        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn(true);

        $configRepository = $this->createStub(ConfigRepository::class);
        $configRepository->method('countsByGroup')->willReturn(['general' => 3]);
        $configRepository->method('countEmpty')->willReturn(7);

        $controller = $this->createController(
            security: $security,
            configRepository: $configRepository,
            requestStack: new RequestStack([new Request()]),
            adminUrlGenerator: $this->createParameterEchoingAdminUrlGenerator(),
        );

        $parameters = $this->renderGroupsScreen($controller);

        $this->assertSame(7, $parameters['emptyCount']);
        $this->assertSame(ConfigCrudController::GROUP_EMPTY, $parameters['emptyGroup']);
    }

    // Renders the "pick a group" screen through a Twig double and hands back the parameters it was given
    private function renderGroupsScreen(ConfigCrudController $controller): array
    {
        $captured = [];

        $twig = $this->createStub(\Twig\Environment::class);
        $twig->method('render')->willReturnCallback(
            static function (string $template, array $parameters) use (&$captured): string {
                $captured = $parameters;

                return '<html>groups</html>';
            }
        );

        $controller->setContainer($this->createContainer([
            'twig' => $twig,
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
        ]));
        $controller->index(AdminContext::forTesting());

        return $captured;
    }

    // Same generator as above, its url generator echoing the parameters back so a link setting or unsetting one can be read
    private function createParameterEchoingAdminUrlGenerator(): AdminUrlGenerator
    {
        $adminControllers = $this->createStub(AdminControllerRegistryInterface::class);
        $adminControllers->method('getDashboardCount')->willReturn(1);
        $adminControllers->method('getFirstDashboard')->willReturn('App\\Controller\\Management\\DashboardController');
        $adminControllers->method('getFirstDashboardRoute')->willReturn('admin');

        $routeGenerator = $this->createStub(AdminRouteGeneratorInterface::class);
        $routeGenerator->method('findRouteName')->willReturn('admin');

        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturnCallback(
            static fn (string $route, array $parameters = []): string => '/management/config?' . http_build_query($parameters),
        );

        return new AdminUrlGenerator(
            $this->createStub(EaAdminContextProviderInterface::class),
            $urlGenerator,
            $adminControllers,
            $routeGenerator,
            new ArrayAdapter(),
        );
    }

    // --- persistEntity / updateEntity / deleteEntity -------------------------------------------------

    public function testPersistEntityEncryptsSensitiveValueSetsDatesAndInvalidatesCache(): void
    {
        $vaultEncryptor = new VaultEncryptor('a-test-vault-key');
        $configService = $this->createMock(ConfigServiceInterface::class);
        $configService->expects($this->once())->method('invalidateCache');

        $controller = $this->createController(configService: $configService, vaultEncryptor: $vaultEncryptor);
        $config = new Config()->setSlug('api-key')->setIsSensitive(true)->setValue('secret');

        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects($this->once())->method('persist')->with($config);
        $manager->expects($this->once())->method('flush');

        $controller->persistEntity($manager, $config);

        $this->assertSame('secret', $vaultEncryptor->decrypt($config->getValue()));
        $this->assertNotNull($config->getCreation());
        $this->assertNotNull($config->getModification());
    }

    public function testPersistEntityStampsTheLoggedInUserOnTheConfig(): void
    {
        $user = $this->createStub(UserInterface::class);
        $security = $this->createStub(Security::class);
        $security->method('getUser')->willReturn($user);

        $controller = $this->createController(security: $security);
        $config = new Config()->setSlug('site-name')->setValue('My Site');

        $controller->persistEntity($this->createStub(EntityManagerInterface::class), $config);

        $this->assertSame($user, $config->getUser());
    }

    // Security only guarantees its own UserInterface: an application whose User doesn't implement the c975L one would otherwise hit a TypeError on save
    public function testPersistEntityLeavesTheUserNullWhenItDoesNotImplementTheContractInterface(): void
    {
        $security = $this->createStub(Security::class);
        $security->method('getUser')->willReturn($this->createStub(SecurityUserInterface::class));

        $controller = $this->createController(security: $security);
        $config = new Config()->setSlug('site-name')->setValue('My Site');

        $controller->persistEntity($this->createStub(EntityManagerInterface::class), $config);

        $this->assertNull($config->getUser());
    }

    public function testUpdateEntityStampsTheLoggedInUserOnTheConfig(): void
    {
        $user = $this->createStub(UserInterface::class);
        $security = $this->createStub(Security::class);
        $security->method('getUser')->willReturn($user);

        $controller = $this->createController(security: $security);
        $config = new Config()->setSlug('site-name')->setValue('My Site');

        $controller->updateEntity($this->createStub(EntityManagerInterface::class), $config);

        $this->assertSame($user, $config->getUser());
    }

    public function testPersistEntityLeavesNonSensitiveValueUntouched(): void
    {
        $configService = $this->createMock(ConfigServiceInterface::class);
        $configService->expects($this->once())->method('invalidateCache');

        $controller = $this->createController(configService: $configService);
        $config = new Config()->setSlug('site-name')->setValue('My Site');

        $manager = $this->createStub(EntityManagerInterface::class);
        $controller->persistEntity($manager, $config);

        $this->assertSame('My Site', $config->getValue());
    }

    public function testPersistEntityDoesNotEncryptAnEmptySensitiveValue(): void
    {
        $controller = $this->createController();
        $config = new Config()->setSlug('api-key')->setIsSensitive(true)->setValue(null);

        $controller->persistEntity($this->createStub(EntityManagerInterface::class), $config);

        $this->assertNull($config->getValue());
    }

    public function testUpdateEntityEncryptsNewNonBlankSensitiveValue(): void
    {
        $vaultEncryptor = new VaultEncryptor('a-test-vault-key');
        $controller = $this->createController(vaultEncryptor: $vaultEncryptor);
        $config = new Config()->setSlug('api-key')->setIsSensitive(true)->setValue('new-secret');

        $controller->updateEntity($this->createStub(EntityManagerInterface::class), $config);

        $this->assertSame('new-secret', $vaultEncryptor->decrypt($config->getValue()));
    }

    // A blank submission on a sensitive field means the admin actively cleared it (the field is pre-filled with the decrypted value on edit), so it must be stored empty, not re-encrypted
    public function testUpdateEntityClearsSensitiveValueOnBlankSubmission(): void
    {
        $controller = $this->createController();
        $config = new Config()->setSlug('api-key')->setIsSensitive(true)->setValue('');

        $controller->updateEntity($this->createStub(EntityManagerInterface::class), $config);

        $this->assertSame('', $config->getValue());
    }

    public function testDeleteEntityInvalidatesCache(): void
    {
        $configService = $this->createMock(ConfigServiceInterface::class);
        $configService->expects($this->once())->method('invalidateCache');

        $controller = $this->createController(configService: $configService);
        $config = new Config()->setSlug('site-name')->setValue('My Site');

        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects($this->once())->method('remove')->with($config);

        $controller->deleteEntity($manager, $config);
    }

    // --- createIndexQueryBuilder ----------------------------------------------------------------------

    public function testCreateIndexQueryBuilderFiltersRestrictedConfigsForNonSuperAdmin(): void
    {
        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn(false);

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->expects($this->exactly(2))->method('andWhere')->willReturnSelf();
        $queryBuilder->expects($this->exactly(2))->method('setParameter')->willReturnSelf();

        $repository = $this->createStub(EntityRepositoryInterface::class);
        $repository->method('createQueryBuilder')->willReturn($queryBuilder);

        $controller = $this->createController(security: $security);
        $controller->setContainer($this->createContainer([
            EntityRepositoryInterface::class => $repository,
        ]));

        $result = $controller->createIndexQueryBuilder(
            new SearchDto(new Request(), null, null, [], [], null),
            new EntityDto(Config::class, new ClassMetadata(Config::class)),
            new FieldCollection([]),
            new FilterCollection([]),
        );

        $this->assertSame($queryBuilder, $result);
    }

    public function testCreateIndexQueryBuilderSkipsRestrictedFilterForSuperAdmin(): void
    {
        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn(true);

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->expects($this->once())->method('andWhere')->willReturnSelf();
        $queryBuilder->expects($this->once())->method('setParameter')->willReturnSelf();

        $repository = $this->createStub(EntityRepositoryInterface::class);
        $repository->method('createQueryBuilder')->willReturn($queryBuilder);

        $controller = $this->createController(security: $security);
        $controller->setContainer($this->createContainer([
            EntityRepositoryInterface::class => $repository,
        ]));

        $controller->createIndexQueryBuilder(
            new SearchDto(new Request(), null, null, [], [], null),
            new EntityDto(Config::class, new ClassMetadata(Config::class)),
            new FieldCollection([]),
            new FilterCollection([]),
        );
    }

    // The index is scoped to one group via ?group=... (see index()/currentGroup()) once a group has been picked on the "groups" screen
    public function testCreateIndexQueryBuilderFiltersByCurrentGroupWhenOneIsSelected(): void
    {
        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn(true);

        $queryBuilder = $this->createMock(QueryBuilder::class);
        // isSensitive + group, isRestricted skipped (super admin)
        $queryBuilder->expects($this->exactly(2))->method('andWhere')->willReturnSelf();
        $queryBuilder->expects($this->exactly(2))->method('setParameter')->willReturnCallback(
            function (string $name, mixed $value) use ($queryBuilder) {
                if ('group' === $name) {
                    $this->assertSame('general', $value);
                }

                return $queryBuilder;
            }
        );

        $repository = $this->createStub(EntityRepositoryInterface::class);
        $repository->method('createQueryBuilder')->willReturn($queryBuilder);

        $controller = $this->createController(security: $security, requestStack: $this->createRequestStackWithGroup('general'));
        $controller->setContainer($this->createContainer([
            EntityRepositoryInterface::class => $repository,
        ]));

        $controller->createIndexQueryBuilder(
            new SearchDto(new Request(), null, null, [], [], null),
            new EntityDto(Config::class, new ClassMetadata(Config::class)),
            new FieldCollection([]),
            new FilterCollection([]),
        );
    }

    // The reserved "_empty" slug scopes on the value instead of the group, and drops the sensitive toggle along the way: an empty secret has nothing to hide, and gathering every empty entry is the whole point of the view
    public function testCreateIndexQueryBuilderScopesToEmptyValuesAndIgnoresTheSensitiveToggle(): void
    {
        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn(true);

        $queryBuilder = $this->createMock(QueryBuilder::class);
        // The empty-value condition alone: no isSensitive, no group, no isRestricted (super admin)
        $queryBuilder->expects($this->once())->method('andWhere')
            ->with("entity.value IS NULL OR entity.value = ''")
            ->willReturnSelf();
        $queryBuilder->expects($this->never())->method('setParameter');

        $repository = $this->createStub(EntityRepositoryInterface::class);
        $repository->method('createQueryBuilder')->willReturn($queryBuilder);

        $controller = $this->createController(
            security: $security,
            requestStack: $this->createRequestStackWithGroup(ConfigCrudController::GROUP_EMPTY),
        );
        $controller->setContainer($this->createContainer([
            EntityRepositoryInterface::class => $repository,
        ]));

        $controller->createIndexQueryBuilder(
            new SearchDto(new Request(), null, null, [], [], null),
            new EntityDto(Config::class, new ClassMetadata(Config::class)),
            new FieldCollection([]),
            new FilterCollection([]),
        );
    }

    // Dropping the sensitive toggle must not drop the restricted guard with it, or the view would hand the backup credentials to any admin
    public function testCreateIndexQueryBuilderKeepsTheRestrictedGuardInTheEmptyView(): void
    {
        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn(false);

        $queryBuilder = $this->createMock(QueryBuilder::class);
        // isRestricted + the empty-value condition
        $queryBuilder->expects($this->exactly(2))->method('andWhere')->willReturnSelf();
        $queryBuilder->expects($this->once())->method('setParameter')
            ->with('isRestricted', false)
            ->willReturnSelf();

        $repository = $this->createStub(EntityRepositoryInterface::class);
        $repository->method('createQueryBuilder')->willReturn($queryBuilder);

        $controller = $this->createController(
            security: $security,
            requestStack: $this->createRequestStackWithGroup(ConfigCrudController::GROUP_EMPTY),
        );
        $controller->setContainer($this->createContainer([
            EntityRepositoryInterface::class => $repository,
        ]));

        $controller->createIndexQueryBuilder(
            new SearchDto(new Request(), null, null, [], [], null),
            new EntityDto(Config::class, new ClassMetadata(Config::class)),
            new FieldCollection([]),
            new FilterCollection([]),
        );
    }

    // EasyAdmin's search only matches raw columns, so a query must restrict to translated matches
    public function testCreateIndexQueryBuilderRestrictsToSlugsMatchingTranslatedLabelOrDescription(): void
    {
        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn(true);

        $connection = $this->createStub(Connection::class);
        $connection->method('fetchAllAssociative')->willReturn([
            ['slug' => 'ai-help-llm-enabled', 'label' => 'stored label', 'description' => 'description.ai_help_llm_enabled'],
            ['slug' => 'site-name', 'label' => 'stored label', 'description' => null],
        ]);

        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnMap([
            ['label.ai_help_llm_enabled', [], 'site_config', 'Donovan (Q&A) - Activé'],
            ['description.ai_help_llm_enabled', [], 'site_config', 'Some description'],
            ['label.site_name', [], 'site_config', 'Site Name'],
        ]);

        $queryBuilder = $this->createMock(QueryBuilder::class);
        // One extra andWhere for the slug allowlist, on top of the usual isSensitive one
        $queryBuilder->expects($this->exactly(2))->method('andWhere')->willReturnSelf();
        $queryBuilder->expects($this->exactly(2))->method('setParameter')->willReturnCallback(
            function (string $name, mixed $value) use ($queryBuilder) {
                if ('matchingSlugs' === $name) {
                    $this->assertSame(['ai-help-llm-enabled'], $value);
                }

                return $queryBuilder;
            }
        );

        $repository = $this->createStub(EntityRepositoryInterface::class);
        $repository->method('createQueryBuilder')->willReturn($queryBuilder);

        $controller = new ConfigCrudController(
            $security,
            $this->createConfigService(),
            new VaultEncryptor(null),
            $connection,
            new RequestStack(),
            $translator,
            new ConfigGroupLabelResolver($translator),
            $this->createStub(TableExporter::class),
            $this->createStub(ConfigSqlExporter::class),
            $this->createStub(ContentExporter::class),
            new ConfigExportProvider($connection, $security),
            $this->createStub(ConfigAlertProvider::class),
            new AlertBuilder([], $security),
            new ConfigLabelResolver($translator),
            $this->createStub(ConfigRepository::class),
            $this->createAdminUrlGenerator(),
            new FontRegistry(),
            $this->createStub(ConfigTranslator::class),
            $this->createStub(SiteLocales::class),
        );
        $controller->setContainer($this->createContainer([
            EntityRepositoryInterface::class => $repository,
        ]));

        $controller->createIndexQueryBuilder(
            new SearchDto(new Request(), null, 'donovan', [], [], null),
            new EntityDto(Config::class, new ClassMetadata(Config::class)),
            new FieldCollection([]),
            new FilterCollection([]),
        );
    }

    // --- edit / denyAccessToRestrictedConfig ------------------------------------------------------------

    // The guard the whole "restricted" promise rests on: NEW/DELETE/DETAIL being disabled, edit() is the only CRUD action left able to reach a config by its id
    public function testEditDeniesAccessToARestrictedConfigBelowRoleSuperAdmin(): void
    {
        $this->expectException(AccessDeniedException::class);

        $controller = $this->createController();
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(false),
        ]));

        $controller->edit($this->createAdminContextForConfig(new Config()->setIsRestricted(true)));
    }

    public function testDenyAccessToRestrictedConfigLetsASuperAdminThrough(): void
    {
        $controller = $this->createController();
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
        ]));

        $this->assertNull($this->invokePrivate($controller, 'denyAccessToRestrictedConfig', [
            $this->createAdminContextForConfig(new Config()->setIsRestricted(true)),
        ]));
    }

    // isRestricted is nullable: a legacy row not yet synced by config:load-all must stay editable by every admin, not be locked away
    public function testDenyAccessToRestrictedConfigLetsANonRestrictedConfigThrough(): void
    {
        $controller = $this->createController();
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(false),
        ]));

        foreach ([false, null] as $isRestricted) {
            $this->assertNull($this->invokePrivate($controller, 'denyAccessToRestrictedConfig', [
                $this->createAdminContextForConfig(new Config()->setIsRestricted($isRestricted)),
            ]));
        }
    }

    // --- fetchExportRows (private) ---------------------------------------------------------------------

    public function testFetchExportRowsExcludesRestrictedConfigsForNonSuperAdmin(): void
    {
        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn(false);

        $connection = $this->createMock(Connection::class);
        $connection->expects($this->once())
            ->method('fetchAllAssociative')
            ->with($this->stringContains('WHERE `is_restricted` IS NULL OR `is_restricted` = 0'))
            ->willReturn([]);

        $controller = $this->createController(security: $security, connection: $connection);
        $this->invokePrivate($controller, 'fetchExportRows');
    }

    public function testFetchExportRowsIncludesRestrictedConfigsForSuperAdmin(): void
    {
        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn(true);

        $connection = $this->createMock(Connection::class);
        $connection->expects($this->once())
            ->method('fetchAllAssociative')
            ->with($this->logicalNot($this->stringContains('WHERE')))
            ->willReturn([]);

        $controller = $this->createController(security: $security, connection: $connection);
        $this->invokePrivate($controller, 'fetchExportRows');
    }

    // --- toDate (private) -------------------------------------------------------------------------------

    public function testToDateParsesAValidDateString(): void
    {
        $controller = $this->createController();

        $date = $this->invokePrivate($controller, 'toDate', ['2026-01-15']);

        $this->assertInstanceOf(\DateTime::class, $date);
        $this->assertSame('2026-01-15', $date->format('Y-m-d'));
    }

    public function testToDateReturnsNullForEmptyOrInvalidValues(): void
    {
        $controller = $this->createController();

        $this->assertNull($this->invokePrivate($controller, 'toDate', [null]));
        $this->assertNull($this->invokePrivate($controller, 'toDate', ['']));
        $this->assertNull($this->invokePrivate($controller, 'toDate', ['not-a-date']));
    }

    // --- exportSql / exportCsv / exportJson --------------------------------------------------------------

    public function testExportCsvDelegatesToTableExporterWithCsvFormat(): void
    {
        $connection = $this->createStub(Connection::class);
        $connection->method('fetchAllAssociative')->willReturn([['slug' => 'site-name']]);

        $tableExporter = $this->createMock(TableExporter::class);
        $tableExporter->expects($this->once())
            ->method('export')
            ->with(ExportFormat::Csv, 'site_config', [['slug' => 'site-name']])
            ->willReturn(new Response());

        $controller = $this->createController(connection: $connection, tableExporter: $tableExporter);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
        ]));

        $controller->exportCsv($this->createAdminContext());
    }

    public function testExportContentMapsRowsIntoTheSiteConfigEnvelope(): void
    {
        $connection = $this->createStub(Connection::class);
        $connection->method('fetchAllAssociative')->willReturn([[
            'slug' => 'site-title',
            'label' => 'Site title',
            'is_sensitive' => 0,
            'is_restricted' => 0,
            'value' => 'My Site',
            'kind' => 'text',
            'choices' => null,
            'group' => 'general',
            'description' => null,
            'severity' => null,
            'creation' => '2026-01-01 00:00:00',
            'modification' => '2026-01-01 00:00:00',
        ]]);

        $expectedItems = [[
            'slug' => 'site-title',
            'label' => 'Site title',
            'isSensitive' => false,
            'isRestricted' => false,
            'value' => 'My Site',
            'kind' => 'text',
            'choices' => null,
            'group' => 'general',
            'description' => null,
            'severity' => null,
        ]];

        $contentExporter = $this->createMock(ContentExporter::class);
        $contentExporter->expects($this->once())
            ->method('export')
            ->with('site_config', $expectedItems)
            ->willReturn(new BinaryFileResponse(tempnam(sys_get_temp_dir(), 'export_test_')));

        $controller = $this->createController(connection: $connection, contentExporter: $contentExporter);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
        ]));

        $controller->exportContent($this->createAdminContext());
    }

    public function testExportSqlDelegatesToConfigSqlExporter(): void
    {
        $exportResponse = new Response();
        $configSqlExporter = $this->createMock(ConfigSqlExporter::class);
        $configSqlExporter->expects($this->once())->method('export')->willReturn($exportResponse);

        $controller = $this->createController(configSqlExporter: $configSqlExporter);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
        ]));

        $response = $controller->exportSql($this->createAdminContext());

        $this->assertSame($exportResponse, $response);
    }

    public function testExportSqlDeniesAccessWithoutRoleAdmin(): void
    {
        $this->expectException(AccessDeniedException::class);

        $controller = $this->createController();
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(false),
        ]));

        $controller->exportSql($this->createAdminContext());
    }

    // Same exporter, asked for the secrets this time - only usable on a target sharing this environment's C975L_VAULT_KEY
    public function testExportSqlWithSensitiveAsksTheExporterForTheSecrets(): void
    {
        $exportResponse = new Response();
        $configSqlExporter = $this->createMock(ConfigSqlExporter::class);
        $configSqlExporter->expects($this->once())->method('export')->with(true)->willReturn($exportResponse);

        $controller = $this->createController(configSqlExporter: $configSqlExporter);
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
        ]));

        $this->assertSame($exportResponse, $controller->exportSqlWithSensitive($this->createAdminContext()));
    }

    public function testExportSqlWithSensitiveDeniesAccessWithoutRoleSuperAdmin(): void
    {
        $this->expectException(AccessDeniedException::class);

        $controller = $this->createController();
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(false),
        ]));

        $controller->exportSqlWithSensitive($this->createAdminContext());
    }

    public function testExportJsonDeniesAccessWithoutRoleAdmin(): void
    {
        $this->expectException(AccessDeniedException::class);

        $controller = $this->createController();
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(false),
        ]));

        $controller->exportJson($this->createAdminContext());
    }

    // --- configureActions ---------------------------------------------------------------------------------

    public function testConfigureActionsBuildsWithoutError(): void
    {
        $requestStack = new RequestStack([new Request()]);

        $controller = $this->createController(requestStack: $requestStack);

        // A real EasyAdmin runtime pre-populates default actions (EDIT...) before calling configureActions() - update() below assumes EDIT already exists on PAGE_INDEX
        $actions = $controller->configureActions(
            Actions::new()
                ->add(Crud::PAGE_INDEX, Action::EDIT)
        );

        $this->assertInstanceOf(Actions::class, $actions);
    }

    // The toggle would be a dead button in the "to fill in" view, which lists sensitive and non-sensitive entries together
    public function testConfigureActionsHidesTheSensitiveToggleInTheEmptyView(): void
    {
        $controller = $this->createController(requestStack: $this->createRequestStackWithGroup(ConfigCrudController::GROUP_EMPTY));

        $toggle = $controller->configureActions(Actions::new()->add(Crud::PAGE_INDEX, Action::EDIT))
            ->getAsDto(Crud::PAGE_INDEX)
            ->getAction(Crud::PAGE_INDEX, 'toggleSensitive');

        $this->assertFalse($toggle->isDisplayed());
    }

    // Anywhere else it is the only way to reach the sensitive entries
    public function testConfigureActionsKeepsTheSensitiveToggleInAGroupView(): void
    {
        $controller = $this->createController(requestStack: $this->createRequestStackWithGroup('general'));

        $toggle = $controller->configureActions(Actions::new()->add(Crud::PAGE_INDEX, Action::EDIT))
            ->getAsDto(Crud::PAGE_INDEX)
            ->getAction(Crud::PAGE_INDEX, 'toggleSensitive');

        $this->assertTrue($toggle->isDisplayed());
    }

    // Drawn as config_crud_groups.html.twig draws it: warning, outline while hidden and solid while shown
    public function testTheSensitiveToggleIsAWarningButtonSolidOnlyWhileShown(): void
    {
        foreach (['0' => ButtonVariant::Outline, '1' => ButtonVariant::Solid] as $showSensitive => $variant) {
            $requestStack = new RequestStack([new Request(['group' => 'general', 'showSensitive' => (string) $showSensitive])]);

            $toggle = $this->createController(requestStack: $requestStack)
                ->configureActions(Actions::new()->add(Crud::PAGE_INDEX, Action::EDIT))
                ->getAsDto(Crud::PAGE_INDEX)
                ->getAction(Crud::PAGE_INDEX, 'toggleSensitive');

            $this->assertSame(ButtonColor::Warning, $toggle->getColor());
            $this->assertSame($variant, $toggle->getButtonVariant());
            $this->assertSame('btn-sm', $toggle->getAddedCssClass());
        }
    }

    // Detail adds no information beyond what edit already shows (sensitive values are revealed there too) - disabled entirely, alongside new/delete since configs are fixed by the bundles' import json
    public function testConfigureActionsDisablesNewDeleteAndDetail(): void
    {
        $requestStack = new RequestStack([new Request()]);

        $controller = $this->createController(requestStack: $requestStack);

        $actions = $controller->configureActions(
            Actions::new()
                ->add(Crud::PAGE_INDEX, Action::EDIT)
        );

        $this->assertSame(
            [],
            array_diff([Action::NEW, Action::DELETE, Action::DETAIL], $actions->getAsDto(null)->getDisabledActions())
        );
    }

    // A "Cancel" action on the edit page lets the admin back out without saving, linking back to the index like EasyAdmin's own built-in actions do
    public function testConfigureActionsAddsCancelActionOnEditPageLinkingToIndex(): void
    {
        $requestStack = new RequestStack([new Request()]);

        $controller = $this->createController(requestStack: $requestStack);

        $actions = $controller->configureActions(
            Actions::new()
                ->add(Crud::PAGE_INDEX, Action::EDIT)
        );

        $cancelAction = $actions->getAsDto(Crud::PAGE_EDIT)->getAction(Crud::PAGE_EDIT, 'cancel');

        $this->assertNotNull($cancelAction);
        $this->assertSame(Action::INDEX, $cancelAction->getCrudActionName());
    }

    // The screen used to be unreachable for want of a menu entry, the dashboard being admin-only - it renders for an editor now, who has no business reading the site's own settings, so both actions state the bar rather than leave it open
    public function testConfigureActionsStatesTheAdminBarOnIndexAndEdit(): void
    {
        $requestStack = new RequestStack([new Request()]);

        $controller = $this->createController(requestStack: $requestStack);

        $actions = $controller->configureActions(
            Actions::new()
                ->add(Crud::PAGE_INDEX, Action::EDIT)
        );

        $permissions = $actions->getAsDto(null)->getActionPermissions();

        $this->assertSame('site-role-admin', $permissions[Action::INDEX] ?? null);
        $this->assertSame('site-role-admin', $permissions[Action::EDIT] ?? null);
    }

    // The "SQL + secrets" export hands over decryptable secrets: its permission must stay stricter than the other exports', whose role is configurable
    public function testConfigureActionsRestrictsTheSqlWithSensitiveExportToSuperAdmin(): void
    {
        $requestStack = new RequestStack([new Request()]);

        $controller = $this->createController(requestStack: $requestStack);

        $actions = $controller->configureActions(
            Actions::new()
                ->add(Crud::PAGE_INDEX, Action::EDIT)
        );

        $this->assertSame(
            'ROLE_SUPER_ADMIN',
            $actions->getAsDto(null)->getActionPermissions()['exportSqlWithSensitive'] ?? null
        );
    }

    // --- configureFilters -----------------------------------------------------------------------------------

    public function testConfigureFiltersBuildsWithoutError(): void
    {
        $controller = $this->createController();

        $filters = $controller->configureFilters(Filters::new());

        $this->assertInstanceOf(Filters::class, $filters);
    }

    // --- configureFields ------------------------------------------------------------------------------------

    public function testConfigureFieldsReturnsFieldsWhenThereIsNoAdminContext(): void
    {
        $contextProvider = $this->createStub(AdminContextProviderInterface::class);
        $contextProvider->method('getContext')->willReturn(null);

        $controller = $this->createController();
        $controller->setContainer($this->createContainer([
            AdminContextProviderInterface::class => $contextProvider,
        ]));

        $fields = iterator_to_array($controller->configureFields('index'));

        $this->assertNotEmpty($fields);
    }

    private function setContextEntity(ConfigCrudController $controller, Config $config): void
    {
        $entityDto = new EntityDto(Config::class, new ClassMetadata(Config::class), null, $config);
        $context = AdminContext::forTesting(crudContext: CrudContext::forTesting(entityDto: $entityDto));

        $contextProvider = $this->createStub(AdminContextProviderInterface::class);
        $contextProvider->method('getContext')->willReturn($context);

        $controller->setContainer($this->createContainer([
            AdminContextProviderInterface::class => $contextProvider,
        ]));
    }

    // The language screen, asked for through the url the language bar links to
    private function createTranslatingRequestStack(string $locale): RequestStack
    {
        return new RequestStack([new Request([ConfigCrudController::CONTENT_LOCALE_PARAM => $locale])]);
    }

    // A translator answering for one language, "translates" being whatever the test is about
    private function createConfigTranslator(bool $translates): ConfigTranslator
    {
        $configTranslator = $this->createStub(ConfigTranslator::class);
        $configTranslator->method('translates')->willReturn($translates);
        $configTranslator->method('getTranslatableLocales')->willReturn(['en']);
        $configTranslator->method('promptValue')->willReturn('[Mon site]');

        return $configTranslator;
    }

    // The language screen shows the setting's label and its value, and the value is unmapped: written here it belongs to the translation table, mapped back it would overwrite the text the site was typed in
    public function testConfigureFieldsShowsOnlyTheValueOnTheLanguageScreen(): void
    {
        $config = new Config()->setSlug('site-name')->setKind(Config::TYPE_TEXT)->setValue('Mon site');
        $controller = $this->createController(
            requestStack: $this->createTranslatingRequestStack('en'),
            configTranslator: $this->createConfigTranslator(true),
        );
        $this->setContextEntity($controller, $config);

        $fields = iterator_to_array($controller->configureFields('edit'));

        $this->assertCount(2, $fields);
        $this->assertFalse($this->findField($fields, 'value')->getAsDto()->getFormTypeOptions()['mapped']);
        $this->assertSame('[Mon site]', $this->findField($fields, 'value')->getAsDto()->getFormTypeOptions()['data']);
    }

    // The url is typed as easily as followed: on a setting holding no words it must open the ordinary edit screen, not a language screen whose every field is unmapped and whose Save writes nothing
    public function testConfigureFieldsIgnoresTheAskedLanguageOnASettingThatHoldsNoWords(): void
    {
        $config = new Config()->setSlug('site-maintenance')->setKind(Config::TYPE_BOOL)->setValue(true);
        $controller = $this->createController(
            requestStack: $this->createTranslatingRequestStack('en'),
            configTranslator: $this->createConfigTranslator(false),
        );
        $this->setContextEntity($controller, $config);

        $fields = iterator_to_array($controller->configureFields('edit'));

        $this->assertGreaterThan(2, \count($fields));
        $this->assertArrayNotHasKey('mapped', $this->findField($fields, 'value')->getAsDto()->getFormTypeOptions());
    }

    // The language bar is drawn from these parameters, and a setting holding no words draws none
    public function testConfigureResponseParametersOffersTheLanguagesOnlyWhereTheySaySomething(): void
    {
        $translating = $this->responseParametersForEdit(new Config()->setSlug('site-name')->setKind(Config::TYPE_TEXT), true);
        $this->assertTrue($translating->has('config_content_urls'));
        $this->assertSame(['en'], $translating->get('config_content_locales'));

        $plain = $this->responseParametersForEdit(new Config()->setSlug('site-maintenance')->setKind(Config::TYPE_BOOL), false);
        $this->assertFalse($plain->has('config_content_urls'));
        $this->assertFalse($plain->has('config_content_locale'));
    }

    private function responseParametersForEdit(Config $config, bool $translates): KeyValueStore
    {
        $controller = $this->createController(
            requestStack: $this->createTranslatingRequestStack('en'),
            configTranslator: $this->createConfigTranslator($translates),
        );
        $this->setContextEntity($controller, $config);

        return $controller->configureResponseParameters(KeyValueStore::new(['pageName' => Crud::PAGE_EDIT]));
    }

    private function findField(iterable $fields, string $property): FieldInterface
    {
        foreach ($fields as $field) {
            if ($property === $field->getAsDto()->getProperty()) {
                return $field;
            }
        }

        $this->fail(sprintf('Field "%s" not found.', $property));
    }

    // The index masks secrets, but an empty sensitive config must read as empty - showing "••••••••" for a setting nobody filled in hides exactly what the dashboard alert asks the admin to fix
    public function testConfigureFieldsMasksOnlyNonEmptySensitiveValuesOnIndexPage(): void
    {
        $contextProvider = $this->createStub(AdminContextProviderInterface::class);
        $contextProvider->method('getContext')->willReturn(null);

        $controller = $this->createController();
        $controller->setContainer($this->createContainer([
            AdminContextProviderInterface::class => $contextProvider,
        ]));

        $formatValue = $this->findField($controller->configureFields('index'), 'value')->getAsDto()->getFormatValueCallable();

        $sensitive = new Config()->setSlug('api-key')->setIsSensitive(true);
        $plain = new Config()->setSlug('site-name')->setIsSensitive(false);

        $this->assertSame('••••••••', $formatValue('encrypted', $sensitive));
        $this->assertSame('', $formatValue(null, $sensitive));
        $this->assertSame('', $formatValue('', $sensitive));
        $this->assertSame('My Site', $formatValue('My Site', $plain));
        $this->assertSame('&lt;img src=x onerror=alert(1)&gt;', $formatValue('<img src=x onerror=alert(1)>', $plain));
    }

    // The bool/int/date kinds must override the raw string value with a real typed value via setValue(), since EasyAdmin's boolean/date templates and formatters read it directly
    public function testConfigureFieldsCastsBoolKindValueOnEditPage(): void
    {
        $config = new Config()->setSlug('site-maintenance')->setKind(Config::TYPE_BOOL)->setValue(true);
        $controller = $this->createController();
        $this->setContextEntity($controller, $config);

        $valueField = $this->findField($controller->configureFields('edit'), 'value');

        $this->assertTrue($valueField->getAsDto()->getValue());
        $this->assertTrue($valueField->getAsDto()->getFormTypeOptions()['data']);
    }

    // Sensitive fields must be pre-filled with the decrypted raw value, not the encrypted one, otherwise re-saving the form without changes would encrypt the already-encrypted string
    public function testConfigureFieldsPreFillsDecryptedValueForSensitiveFieldOnEditPage(): void
    {
        $vaultEncryptor = new VaultEncryptor('a-test-vault-key');
        $config = new Config()
            ->setSlug('api-key')
            ->setIsSensitive(true)
            ->setValue($vaultEncryptor->encrypt('secret-api-key'));

        $controller = $this->createController(vaultEncryptor: $vaultEncryptor);
        $this->setContextEntity($controller, $config);

        $valueField = $this->findField($controller->configureFields('edit'), 'value');

        $this->assertSame('secret-api-key', $valueField->getAsDto()->getFormTypeOptions()['data']);
    }

    // A secret the vault key no longer reads opens empty with a help asking for it again, instead of a 500 on the screen the alert points to
    public function testConfigureFieldsOpensAnUnreadableSecretEmptyOnEditPage(): void
    {
        $config = new Config()
            ->setSlug('api-key')
            ->setIsSensitive(true)
            ->setValue(new VaultEncryptor('another-vault-key')->encrypt('secret-api-key'));

        $controller = $this->createController(vaultEncryptor: new VaultEncryptor('a-test-vault-key'));
        $this->setContextEntity($controller, $config);

        $valueField = $this->findField($controller->configureFields('edit'), 'value');

        $this->assertNull($valueField->getAsDto()->getFormTypeOptions()['data']);
        $this->assertSame('help.value_sensitive_unreadable', (string) $valueField->getAsDto()->getHelp()?->getMessage());
        $this->assertSame(['data-guided-config-value' => ''], $valueField->getAsDto()->getFormTypeOptions()['row_attr']);
    }

    // Non-sensitive json kind is pre-filled with a re-indented value on edit
    public function testConfigureFieldsPrettyPrintsNonSensitiveJsonValueOnEditPage(): void
    {
        $config = new Config()->setSlug('ai-roles')->setKind(Config::TYPE_JSON)->setValue('{"role":"admin","active":true}');
        $expected = "{\n    \"role\": \"admin\",\n    \"active\": true\n}";

        $controller = $this->createController();
        $this->setContextEntity($controller, $config);
        $editField = $this->findField($controller->configureFields('edit'), 'value');
        $this->assertInstanceOf(TextareaField::class, $editField);
        $this->assertSame($expected, $editField->getAsDto()->getFormTypeOptions()['data']);
        $this->assertSame(['data-guided-config-value' => ''], $editField->getAsDto()->getFormTypeOptions()['row_attr']);
    }

    // Textarea kind is multi-line plain text: what it holds ends up verbatim in a .txt file (see SeoFilesWriter), where the tags the html kind's rich editor adds would be read as content
    public function testConfigureFieldsUsesATextareaForTheTextareaKind(): void
    {
        $config = new Config()->setSlug('seo-robots-extra')->setKind(Config::TYPE_TEXTAREA)->setValue("User-agent: BadBot\nDisallow: /");

        $controller = $this->createController();
        $this->setContextEntity($controller, $config);

        $this->assertInstanceOf(TextareaField::class, $this->findField($controller->configureFields('edit'), 'value'));
    }

    // An invalid/malformed json value is kept as-is rather than dropped, so the admin can still see and fix it
    public function testConfigureFieldsKeepsInvalidJsonValueUnchangedOnEditPage(): void
    {
        $config = new Config()->setSlug('ai-roles')->setKind(Config::TYPE_JSON)->setValue('not-json');

        $controller = $this->createController();
        $this->setContextEntity($controller, $config);

        $valueField = $this->findField($controller->configureFields('edit'), 'value');

        $this->assertSame('not-json', $valueField->getAsDto()->getFormTypeOptions()['data']);
    }

    // A sensitive json config (e.g. an authorized-tokens map) needs a multi-line widget, unlike a plain sensitive string/key which uses TextField
    public function testConfigureFieldsUsesTextareaAndPrettyPrintsSensitiveJsonValueOnEditPage(): void
    {
        $vaultEncryptor = new VaultEncryptor('a-test-vault-key');
        $config = new Config()
            ->setSlug('ai-tokens')
            ->setKind(Config::TYPE_JSON)
            ->setIsSensitive(true)
            ->setValue($vaultEncryptor->encrypt('{"token":"abc"}'));

        $controller = $this->createController(vaultEncryptor: $vaultEncryptor);
        $this->setContextEntity($controller, $config);

        $valueField = $this->findField($controller->configureFields('edit'), 'value');

        $this->assertInstanceOf(TextareaField::class, $valueField);
        $this->assertSame("{\n    \"token\": \"abc\"\n}", $valueField->getAsDto()->getFormTypeOptions()['data']);
    }

    // A sensitive textarea config (secret addresses one per line) keeps its multi-line widget, its lines read back as they were stored
    public function testConfigureFieldsUsesTextareaForSensitiveTextareaValueOnEditPage(): void
    {
        $vaultEncryptor = new VaultEncryptor('a-test-vault-key');
        $config = new Config()
            ->setSlug('item-1')
            ->setKind(Config::TYPE_TEXTAREA)
            ->setIsSensitive(true)
            ->setValue($vaultEncryptor->encrypt("https://example.test/a.ics\nhttps://example.test/b.ics"));

        $controller = $this->createController(vaultEncryptor: $vaultEncryptor);
        $this->setContextEntity($controller, $config);

        $valueField = $this->findField($controller->configureFields('edit'), 'value');

        $this->assertInstanceOf(TextareaField::class, $valueField);
        $this->assertSame("https://example.test/a.ics\nhttps://example.test/b.ics", $valueField->getAsDto()->getFormTypeOptions()['data']);
    }

    // Font kind renders a ChoiceField built from FontChoiceType/FontRegistry, always topped up with the 3 CSS generics
    public function testConfigureFieldsRendersChoiceFieldForFontKindWhenRegistryHasFonts(): void
    {
        $config = new Config()->setSlug('theme-font-family-title')->setKind(Config::TYPE_FONT)->setValue('Georgia');

        $controller = $this->createController(fontRegistry: $this->createFontRegistry(['Georgia', 'Roboto']));
        $this->setContextEntity($controller, $config);

        $valueField = $this->findField($controller->configureFields('edit'), 'value');

        $this->assertInstanceOf(ChoiceField::class, $valueField);
        $this->assertSame(FontChoiceType::class, $valueField->getAsDto()->getFormType());
        $this->assertSame(
            ['Georgia' => 'Georgia', 'Roboto' => 'Roboto', 'serif' => 'serif', 'sans-serif' => 'sans-serif', 'monospace' => 'monospace'],
            $valueField->getAsDto()->getFormTypeOptions()['choices'],
        );
    }

    // With no font declared the select still offers the 3 generics, never an unusable empty one
    public function testConfigureFieldsOffersOnlyGenericFontFamiliesWhenRegistryIsEmpty(): void
    {
        $config = new Config()->setSlug('theme-font-family-title')->setKind(Config::TYPE_FONT)->setValue(null);

        $controller = $this->createController();
        $this->setContextEntity($controller, $config);

        $valueField = $this->findField($controller->configureFields('edit'), 'value');

        $this->assertInstanceOf(ChoiceField::class, $valueField);
        $this->assertSame(
            ['serif' => 'serif', 'sans-serif' => 'sans-serif', 'monospace' => 'monospace'],
            $valueField->getAsDto()->getFormTypeOptions()['choices'],
        );
    }

    // A value no longer declared must stay selectable, else re-saving would silently wipe it
    public function testConfigureFieldsKeepsStaleFontValueSelectableWhenNoLongerInRegistry(): void
    {
        $config = new Config()->setSlug('theme-font-family-title')->setKind(Config::TYPE_FONT)->setValue('Old Font');

        $controller = $this->createController(fontRegistry: $this->createFontRegistry(['Georgia', 'Roboto']));
        $this->setContextEntity($controller, $config);

        $valueField = $this->findField($controller->configureFields('edit'), 'value');

        $this->assertSame(
            ['Old Font' => 'Old Font', 'Georgia' => 'Georgia', 'Roboto' => 'Roboto', 'serif' => 'serif', 'sans-serif' => 'sans-serif', 'monospace' => 'monospace'],
            $valueField->getAsDto()->getFormTypeOptions()['choices'],
        );
    }

    // Choice kind renders a select over the values the entry itself declares, so the admin never has to guess them
    public function testConfigureFieldsRendersChoiceFieldForChoiceKind(): void
    {
        $config = new Config()->setSlug('theme-mode')->setKind(Config::TYPE_CHOICE)->setChoices(['auto', 'light', 'dark'])->setValue('dark');

        $controller = $this->createController();
        $this->setContextEntity($controller, $config);

        $valueField = $this->findField($controller->configureFields('edit'), 'value');

        $this->assertInstanceOf(ChoiceField::class, $valueField);
        $this->assertSame(
            ['auto' => 'auto', 'light' => 'light', 'dark' => 'dark'],
            $valueField->getAsDto()->getCustomOption(ChoiceField::OPTION_CHOICES),
        );
    }

    // A value stored before the entry became a choice (or since dropped from the list) keeps its form openable - validation is what tells the admin to replace it, an unopenable form would not
    public function testConfigureFieldsKeepsAnUndeclaredChoiceValueSelectable(): void
    {
        $config = new Config()->setSlug('theme-mode')->setKind(Config::TYPE_CHOICE)->setChoices(['auto', 'light', 'dark'])->setValue('Dark');

        $controller = $this->createController();
        $this->setContextEntity($controller, $config);

        $valueField = $this->findField($controller->configureFields('edit'), 'value');

        $this->assertSame(
            ['Dark' => 'Dark', 'auto' => 'auto', 'light' => 'light', 'dark' => 'dark'],
            $valueField->getAsDto()->getCustomOption(ChoiceField::OPTION_CHOICES),
        );
    }

    // An entry whose kind is ahead of the last c975l:config:load-all run has no declared choice yet: free text beats an empty select
    public function testConfigureFieldsFallsBackToTextFieldForAChoiceKindDeclaringNoChoice(): void
    {
        $config = new Config()->setSlug('theme-mode')->setKind(Config::TYPE_CHOICE)->setValue('auto');

        $controller = $this->createController();
        $this->setContextEntity($controller, $config);

        $this->assertInstanceOf(TextField::class, $this->findField($controller->configureFields('edit'), 'value'));
    }

    // --- prettyJson (private) ---------------------------------------------------------------------------

    public function testPrettyJsonReturnsNullAndEmptyStringUnchanged(): void
    {
        $controller = $this->createController();

        $this->assertNull($this->invokePrivate($controller, 'prettyJson', [null]));
        $this->assertSame('', $this->invokePrivate($controller, 'prettyJson', ['']));
    }

    public function testPrettyJsonReindentsValidJson(): void
    {
        $controller = $this->createController();

        $result = $this->invokePrivate($controller, 'prettyJson', ['{"a":1,"b":[1,2]}']);

        $this->assertSame("{\n    \"a\": 1,\n    \"b\": [\n        1,\n        2\n    ]\n}", $result);
    }

    public function testPrettyJsonReturnsRawValueUnchangedWhenNotValidJson(): void
    {
        $controller = $this->createController();

        $this->assertSame('not-json', $this->invokePrivate($controller, 'prettyJson', ['not-json']));
    }
}
