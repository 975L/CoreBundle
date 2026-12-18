<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Service;

use c975L\ConfigBundle\Entity\Config;
use c975L\ConfigBundle\Repository\ConfigRepository;
use c975L\ConfigBundle\Service\ConfigService;
use c975L\ConfigBundle\Service\VaultEncryptor;
use Doctrine\DBAL\Driver\PDO\Exception as PdoException;
use Doctrine\DBAL\Exception as DBALException;
use Doctrine\DBAL\Exception\ConnectionLost;
use Doctrine\DBAL\Exception\TableNotFoundException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\MappingException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

class ConfigServiceTest extends TestCase
{
    // What the role settings stand for with nothing read from the database
    private const array DEFAULT_ROLES = ['site-role-admin' => 'ROLE_ADMIN', 'site-role-editor' => 'ROLE_ADMIN', 'site-role-contributor' => 'ROLE_ADMIN'];

    // Builds a Config entity the way the fixtures loader/admin would (fluent setters, no DB needed)
    private function createConfig(
        string $slug,
        mixed $value,
        string $kind = Config::TYPE_TEXT,
        bool $isSensitive = false,
    ): Config {
        $config = new Config();
        $config->setSlug($slug);
        $config->setLabel($slug);
        $config->setKind($kind);
        $config->setIsSensitive($isSensitive);
        $config->setValue($value);
        $config->setCreation(new \DateTime());
        $config->setModification(new \DateTime());

        return $config;
    }

    // The rows ConfigRepository::findAllValues() answers for the given configs
    private function rows(array $configs): array
    {
        return array_map(static fn (Config $config): array => ['slug' => $config->getSlug(), 'value' => $config->getValue(), 'isSensitive' => $config->getIsSensitive(), 'kind' => $config->getKind()], $configs);
    }

    // Builds a ConfigRepository double returning the given configs, recording each findAllValues() call so tests can assert on ConfigService's in-memory memoization without a real database
    private function createConfigRepository(array $configs, array &$callLog): ConfigRepository
    {
        $repository = $this->createStub(ConfigRepository::class);
        $repository->method('findAllValues')->willReturnCallback(function () use ($configs, &$callLog) {
            $callLog[] = true;

            return $this->rows($configs);
        });

        return $repository;
    }

    // The exception DBAL throws on a connection the server closed
    private function createConnectionLost(): ConnectionLost
    {
        return new ConnectionLost(PdoException::new(new \PDOException('MySQL server has gone away')), null);
    }

    // Builds a ConfigRepository double whose read fails the way an unmigrated schema does
    private function createFailingConfigRepository(): ConfigRepository
    {
        $repository = $this->createStub(ConfigRepository::class);
        $unreadable = new class ('Unknown column') extends \RuntimeException implements DBALException {
        };
        $repository->method('findAllValues')->willThrowException($unreadable);

        return $repository;
    }

    // Builds a CacheInterface double that always invokes the callback (a permanent cache miss), since ConfigService already memoizes the result in memory and the cache backend itself isn't under test
    private function createCache(): CacheInterface
    {
        $item = $this->createStub(ItemInterface::class);
        $item->method('expiresAfter')->willReturnSelf();

        $cache = $this->createStub(CacheInterface::class);
        $cache->method('get')->willReturnCallback(
            static fn (string $key, callable $callback) => $callback($item),
        );

        return $cache;
    }

    // Builds a ConfigService wired with test doubles, only the pieces relevant to each test are customized
    private function createService(
        ConfigRepository $repository,
        ?CacheInterface $cache = null,
        ?ParameterBagInterface $params = null,
        ?VaultEncryptor $vaultEncryptor = null,
        ?LoggerInterface $logger = null,
        ?EntityManagerInterface $manager = null,
    ): ConfigService {
        return new ConfigService(
            $repository,
            $cache ?? $this->createCache(),
            $params ?? $this->createStub(ParameterBagInterface::class),
            $manager ?? $this->createStub(EntityManagerInterface::class),
            $vaultEncryptor ?? new VaultEncryptor(null),
            $logger,
        );
    }

    public function testGetReturnsValueForExistingKey(): void
    {
        $callLog = [];
        $repository = $this->createConfigRepository(
            [$this->createConfig('site-name', 'My Site')],
            $callLog,
        );
        $service = $this->createService($repository);

        $this->assertSame('My Site', $service->get('site-name'));
    }

    public function testGetReturnsNullForMissingKey(): void
    {
        $callLog = [];
        $repository = $this->createConfigRepository([], $callLog);
        $service = $this->createService($repository);

        $this->assertNull($service->get('unknown-slug'));
    }

    public function testGetBoolRecognizesTrueAndFalseRepresentationsAndDefaultsUnmatchedToFalse(): void
    {
        $callLog = [];
        $service = $this->createService($this->createConfigRepository([], $callLog));

        $this->assertTrue($service->getBool('true'));
        $this->assertTrue($service->getBool('1'));
        $this->assertTrue($service->getBool('yes'));
        $this->assertFalse($service->getBool('false'));
        $this->assertFalse($service->getBool('0'));
        $this->assertFalse($service->getBool('no'));
        // filter_var() without FILTER_NULL_ON_FAILURE resolves anything unrecognized to false
        $this->assertFalse($service->getBool('not-a-boolean'));
    }

    public function testHasParameterReturnsTrueForExistingKeyAndFalseOtherwise(): void
    {
        $callLog = [];
        $repository = $this->createConfigRepository(
            [$this->createConfig('maintenance-mode', 'false', Config::TYPE_BOOL)],
            $callLog,
        );
        $service = $this->createService($repository);

        $this->assertTrue($service->hasParameter('maintenance-mode'));
        $this->assertFalse($service->hasParameter('unknown-slug'));
    }

    public function testGetContainerParameterDelegatesToParameterBag(): void
    {
        $callLog = [];
        $params = $this->createStub(ParameterBagInterface::class);
        $params->method('get')->willReturnCallback(
            static fn (string $parameter) => 'kernel.environment' === $parameter ? 'prod' : null,
        );
        $service = $this->createService($this->createConfigRepository([], $callLog), params: $params);

        $this->assertSame('prod', $service->getContainerParameter('kernel.environment'));
    }

    public function testLoadAllCastsEachValueAccordingToItsKind(): void
    {
        $callLog = [];
        $repository = $this->createConfigRepository([
            $this->createConfig('is-enabled', 'true', Config::TYPE_BOOL),
            $this->createConfig('max-items', '42', Config::TYPE_INT),
            $this->createConfig('allowed-roles', '["ROLE_ADMIN","ROLE_USER"]', Config::TYPE_JSON),
            $this->createConfig('site-name', 'My Site', Config::TYPE_TEXT),
        ], $callLog);
        $service = $this->createService($repository);

        $configs = $service->loadAll();

        $this->assertTrue($configs['is-enabled']);
        $this->assertSame(42, $configs['max-items']);
        $this->assertSame(['ROLE_ADMIN', 'ROLE_USER'], $configs['allowed-roles']);
        $this->assertSame('My Site', $configs['site-name']);
    }

    public function testLoadAllDecryptsSensitiveValuesEncryptedByVaultEncryptor(): void
    {
        $vaultEncryptor = new VaultEncryptor('a-test-vault-key');
        $encryptedValue = $vaultEncryptor->encrypt('secret-api-key');

        $callLog = [];
        $repository = $this->createConfigRepository(
            [$this->createConfig('api-key', $encryptedValue, Config::TYPE_TEXT, isSensitive: true)],
            $callLog,
        );
        $service = $this->createService($repository, vaultEncryptor: $vaultEncryptor);

        $this->assertSame('secret-api-key', $service->get('api-key'));
    }

    // Every sensitive value of the site is decrypted inside one cache callback, so a single unreadable secret used to take the whole configuration down with it - a 500 on every page for a setting nothing on that page needed. It is left empty instead, as an unfilled setting is, and the rest of the site goes on being configured
    public function testLoadAllLeavesAnUnreadableSensitiveValueEmptyWithoutLosingTheOtherSettings(): void
    {
        $vaultEncryptor = new VaultEncryptor('a-test-vault-key');

        $callLog = [];
        $repository = $this->createConfigRepository([
            $this->createConfig('api-key', new VaultEncryptor('another-key-entirely')->encrypt('secret-api-key'), Config::TYPE_TEXT, isSensitive: true),
            $this->createConfig('site-name', 'My Site', Config::TYPE_TEXT),
        ], $callLog);
        $service = $this->createService($repository, vaultEncryptor: $vaultEncryptor);

        $this->assertNull($service->get('api-key'));
        $this->assertSame('My Site', $service->get('site-name'));
    }

    public function testLoadAllFallsBackOnTheDefaultAdminRoleWhenMissingFromDatabase(): void
    {
        $callLog = [];
        $repository = $this->createConfigRepository([], $callLog);
        $service = $this->createService($repository);

        $this->assertSame('ROLE_ADMIN', $service->get('site-role-admin'));
    }

    // An emptied role is never one EasyAdmin grants to anybody: it takes the level above's, up to ROLE_SUPER_ADMIN, while a role that is set stays as it is
    public function testAnEmptiedRoleTakesTheOneAboveIt(): void
    {
        $callLog = [];
        $service = $this->createService($this->createConfigRepository([
            $this->createConfig('site-role-admin', ''),
            $this->createConfig('site-role-editor', null),
            $this->createConfig('site-role-contributor', ' '),
        ], $callLog));

        $this->assertSame('ROLE_SUPER_ADMIN', $service->get('site-role-admin'));
        $this->assertSame('ROLE_SUPER_ADMIN', $service->get('site-role-editor'));
        $this->assertSame('ROLE_SUPER_ADMIN', $service->get('site-role-contributor'));

        $service = $this->createService($this->createConfigRepository([
            $this->createConfig('site-role-admin', 'ROLE_ADMIN'),
            $this->createConfig('site-role-editor', 'ROLE_EDITOR'),
            $this->createConfig('site-role-contributor', ''),
        ], $callLog));

        $this->assertSame('ROLE_ADMIN', $service->get('site-role-admin'));
        $this->assertSame('ROLE_EDITOR', $service->get('site-role-contributor'));
    }

    public function testLoadAllKeepsTheAdminRoleStoredInDatabase(): void
    {
        $callLog = [];
        $repository = $this->createConfigRepository(
            [$this->createConfig('site-role-admin', 'ROLE_MANAGER')],
            $callLog,
        );
        $service = $this->createService($repository);

        $this->assertSame('ROLE_MANAGER', $service->get('site-role-admin'));
    }

    // A schema predating the current entity answers nothing readable, and loadAll() runs on every console command through TimezoneListener - so the very commands that would migrate that schema could no longer boot
    public function testLoadAllLeavesTheConfigurationEmptyWhenTheDatabaseCannotBeRead(): void
    {
        $repository = $this->createFailingConfigRepository();
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('error')
            ->with('Configuration left empty, the database could not be read', $this->anything());

        $service = $this->createService($repository, logger: $logger);

        $this->assertSame(self::DEFAULT_ROLES, $service->loadAll());
    }

    // A worker left idle finds its connection closed by the server: the second read opens a new one, and nothing is logged
    public function testLoadAllReadsAgainOnceTheConnectionIsLost(): void
    {
        $reads = 0;
        $repository = $this->createStub(ConfigRepository::class);
        $repository->method('findAllValues')->willReturnCallback(function () use (&$reads): array {
            if (1 === ++$reads) {
                throw $this->createConnectionLost();
            }

            return $this->rows([$this->createConfig('site-name', 'Example')]);
        });
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->never())->method('error');

        $service = $this->createService($repository, logger: $logger);

        $this->assertSame('Example', $service->get('site-name'));
        $this->assertSame(2, $reads);
    }

    // A server that is really down is read twice, no more, then the configuration is left empty with a single error
    public function testLoadAllGivesUpWhenTheConnectionIsLostTwice(): void
    {
        $reads = 0;
        $repository = $this->createStub(ConfigRepository::class);
        $repository->method('findAllValues')->willReturnCallback(function () use (&$reads): array {
            ++$reads;

            throw $this->createConnectionLost();
        });
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');

        $service = $this->createService($repository, logger: $logger);

        $this->assertSame(self::DEFAULT_ROLES, $service->loadAll());
        $this->assertSame(2, $reads);
    }

    // A schema still to be built has no table yet: the configuration is left empty with a notice, never an error
    public function testLoadAllOnlyNoticesATableNotBuiltYet(): void
    {
        $repository = $this->createStub(ConfigRepository::class);
        $repository->method('findAllValues')->willThrowException(new TableNotFoundException(PdoException::new(new \PDOException('no such table: site_config')), null));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->never())->method('error');
        $logger->expects($this->once())->method('notice')->with('Configuration left empty, its table does not exist yet', $this->anything());

        $service = $this->createService($repository, logger: $logger);

        $this->assertSame(self::DEFAULT_ROLES, $service->loadAll());
    }

    // A site that has yet to be created has no App\Entity\User for Config::$user to resolve to, so its metadata cannot be read at all - and "make:user", the very command that would write that class, boots through TimezoneListener like any other
    public function testLoadAllLeavesTheConfigurationEmptyWhenTheMappingCannotBeResolved(): void
    {
        $repository = $this->createStub(ConfigRepository::class);
        $repository->method('findAllValues')->willThrowException(
            MappingException::invalidTargetEntityClass(\App\Entity\User::class, Config::class, 'user')
        );

        $service = $this->createService($repository);

        $this->assertSame(self::DEFAULT_ROLES, $service->loadAll());
    }

    // Neither memoized nor cached, so the run that finally migrates the schema sees the real values
    public function testLoadAllRetriesAfterAnUnreadableDatabase(): void
    {
        $configs = [$this->createConfig('site-name', 'My Site')];
        $attempt = 0;

        $repository = $this->createStub(ConfigRepository::class);
        $repository->method('findAllValues')->willReturnCallback(function () use ($configs, &$attempt) {
            if (0 === $attempt++) {
                throw new class ('Unknown column') extends \RuntimeException implements DBALException {
                };
            }

            return $this->rows($configs);
        });

        $service = $this->createService($repository);

        $this->assertSame(self::DEFAULT_ROLES, $service->loadAll());
        $this->assertSame('My Site', $service->get('site-name'));
    }

    public function testLoadAllIsMemoizedAndDoesNotQueryRepositoryTwice(): void
    {
        $callLog = [];
        $repository = $this->createConfigRepository(
            [$this->createConfig('site-name', 'My Site')],
            $callLog,
        );
        $service = $this->createService($repository);

        $service->loadAll();
        $service->loadAll();

        $this->assertCount(1, $callLog);
    }

    public function testInvalidateCacheForcesRepositoryToBeQueriedAgainOnNextLoadAll(): void
    {
        $callLog = [];
        $repository = $this->createConfigRepository(
            [$this->createConfig('site-name', 'My Site')],
            $callLog,
        );
        $service = $this->createService($repository);

        $service->loadAll();
        $service->invalidateCache();
        $service->loadAll();

        $this->assertCount(2, $callLog);
    }

    public function testResetForcesTheConfigsToBeReadAgainWithoutClearingTheSharedCache(): void
    {
        $callLog = [];
        $repository = $this->createConfigRepository(
            [$this->createConfig('site-name', 'My Site')],
            $callLog,
        );
        $item = $this->createStub(ItemInterface::class);
        $cache = $this->createMock(CacheInterface::class);
        $cache->method('get')->willReturnCallback(
            static fn (string $key, callable $callback) => $callback($item),
        );
        $cache->expects($this->never())->method('delete');
        $service = $this->createService($repository, $cache);

        $service->loadAll();
        $service->reset();
        $service->loadAll();

        $this->assertCount(2, $callLog);
    }

    // An entry renamed by its bundle takes the row of its former slug, the value an admin set there kept, and its metadata synced
    public function testLoadDefaultConfigRenamesTheRowOfAFormerSlug(): void
    {
        $config = $this->createConfig('ui-ai-assistant-rephrase-model', 'claude-opus');
        $service = $this->createService($this->createRepositoryIndexedBySlug($config));

        $service->loadDefaultConfig($this->createDeclarationFile([
            'slug' => 'ui-ai-assistant-writer-model', 'label' => 'label.ui_ai_assistant_writer_model', 'value' => null,
            'former_slugs' => ['ui-ai-assistant-rephrase-model'],
        ]));

        $this->assertSame('ui-ai-assistant-writer-model', $config->getSlug());
        $this->assertSame('label.ui_ai_assistant_writer_model', $config->getLabel());
        $this->assertSame('claude-opus', $config->getValue());
    }

    // A former row recreated after the rename (an old export imported once load-all created the new row) gives its value to the still empty new row and is dropped
    public function testLoadDefaultConfigMergesAFormerRowIntoAnEmptyNewRow(): void
    {
        $config = $this->createConfig('ui-ai-assistant-writer-api-key', null);
        $former = $this->createConfig('ui-ai-assistant-rephrase-api-key', 'sk-secret');
        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects($this->once())->method('remove')->with($former);
        $service = $this->createService($this->createRepositoryIndexedBySlug($config, $former), manager: $manager);

        $service->loadDefaultConfig($this->createDeclarationFile([
            'slug' => 'ui-ai-assistant-writer-api-key', 'label' => 'label.ui_ai_assistant_writer_api_key', 'value' => null,
            'former_slugs' => ['ui-ai-assistant-rephrase-api-key'],
        ]));

        $this->assertSame('sk-secret', $config->getValue());
    }

    // A new row an admin already filled in wins: the former row is left alone
    public function testLoadDefaultConfigKeepsAFilledNewRowOverAFormerOne(): void
    {
        $config = $this->createConfig('ui-ai-assistant-writer-api-key', 'sk-current');
        $former = $this->createConfig('ui-ai-assistant-rephrase-api-key', 'sk-old');
        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects($this->never())->method('remove');
        $service = $this->createService($this->createRepositoryIndexedBySlug($config, $former), manager: $manager);

        $service->loadDefaultConfig($this->createDeclarationFile([
            'slug' => 'ui-ai-assistant-writer-api-key', 'label' => 'label.ui_ai_assistant_writer_api_key', 'value' => null,
            'former_slugs' => ['ui-ai-assistant-rephrase-api-key'],
        ]));

        $this->assertSame('sk-current', $config->getValue());
        $this->assertSame('ui-ai-assistant-rephrase-api-key', $former->getSlug());
    }

    // findOneBySlug() is a magic EntityRepository method, hence a hand-written double rather than a PHPUnit stub
    private function createRepositoryIndexedBySlug(Config ...$configs): ConfigRepository
    {
        return new class ($configs, $this->rows(...)) extends ConfigRepository {
            public function __construct(private readonly array $configs, private readonly \Closure $rows)
            {
            }

            public function findOneBySlug(string $slug): ?Config
            {
                foreach ($this->configs as $config) {
                    if ($config->getSlug() === $slug) {
                        return $config;
                    }
                }

                return null;
            }

            public function findAllValues(): array
            {
                return ($this->rows)($this->configs);
            }
        };
    }

    // Writes a one-entry configs.json the way a bundle ships it, and returns its path
    private function createDeclarationFile(array $declaration): string
    {
        $file = tempnam(sys_get_temp_dir(), 'configs') . '.json';
        file_put_contents($file, json_encode([$declaration]));
        $this->declarationFiles[] = $file;

        return $file;
    }

    private array $declarationFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->declarationFiles as $file) {
            @unlink($file);
        }

        $this->declarationFiles = [];
    }

    // An entry turning into a choice reaches production as a plain text row already holding an admin-set value: the declared choices land on it, its value does not move
    public function testLoadDefaultConfigSyncsDeclaredChoicesWithoutTouchingTheStoredValue(): void
    {
        $config = $this->createConfig('theme-mode', 'light');
        $service = $this->createService($this->createRepositoryIndexedBySlug($config));

        $service->loadDefaultConfig($this->createDeclarationFile([
            'slug' => 'theme-mode', 'label' => 'label.theme_mode', 'value' => 'auto',
            'kind' => Config::TYPE_CHOICE, 'choices' => ['auto', 'light', 'dark'],
        ]));

        $this->assertSame(Config::TYPE_CHOICE, $config->getKind());
        $this->assertSame(['auto', 'light', 'dark'], $config->getChoices());
        $this->assertSame('light', $config->getValue());
    }

    // Nothing here rejects a value the declaration no longer offers - the row stays as it is, and it is the admin form/c975l:config:set that says so, once someone edits it
    public function testLoadDefaultConfigKeepsAStoredValueThatIsNotDeclaredAnymore(): void
    {
        $config = $this->createConfig('ui-watermark-position', 'middle-left');
        $service = $this->createService($this->createRepositoryIndexedBySlug($config));

        $service->loadDefaultConfig($this->createDeclarationFile([
            'slug' => 'ui-watermark-position', 'label' => 'label.ui_watermark_position',
            'kind' => Config::TYPE_CHOICE, 'choices' => ['top-left', 'bottom-right'],
        ]));

        $this->assertSame('middle-left', $config->getValue());
    }

    // A site installed before an entry gained a default holds it empty, where a fresh install holds the value - so the two answered differently on the same version, and the back office showed an empty field whose real answer lived in a fallback nobody could read
    #[DataProvider('provideRowsHoldingNothing')]
    public function testLoadDefaultConfigSeedsARowHoldingNothing(?string $stored): void
    {
        $config = $this->createConfig('theme-color-gallery-backdrop', $stored);
        $service = $this->createService($this->createRepositoryIndexedBySlug($config));

        $service->loadDefaultConfig($this->createDeclarationFile([
            'slug' => 'theme-color-gallery-backdrop', 'label' => 'label.backdrop', 'value' => 'rgba(0, 0, 0, 0.9)',
        ]));

        $this->assertSame('rgba(0, 0, 0, 0.9)', $config->getValue());
    }

    public static function provideRowsHoldingNothing(): iterable
    {
        yield 'never filled in' => [null];
        yield 'emptied' => [''];
    }

    // The whole reason an entry whose emptiness means something (0 for a retention, "none" for a crawler source) has to name it with a value: anything stored is left alone, and only that is
    public function testLoadDefaultConfigLeavesAStoredValueAloneOverADeclaredOne(): void
    {
        $config = $this->createConfig('site-backup-retention-days', '0', kind: Config::TYPE_INT);
        $service = $this->createService($this->createRepositoryIndexedBySlug($config));

        $service->loadDefaultConfig($this->createDeclarationFile([
            'slug' => 'site-backup-retention-days', 'label' => 'label.retention', 'value' => 15, 'kind' => Config::TYPE_INT,
        ]));

        $this->assertSame('0', $config->getValue());
    }

    // An entry with nothing sensible to seed - a key, a site's own url - declares no value and keeps its empty row, so the dashboard alert asking an admin to fill it in still fires
    public function testLoadDefaultConfigLeavesAnEmptyRowAloneWhenNothingIsDeclared(): void
    {
        $config = $this->createConfig('stripe-secret', null);
        $service = $this->createService($this->createRepositoryIndexedBySlug($config));

        $service->loadDefaultConfig($this->createDeclarationFile([
            'slug' => 'stripe-secret', 'label' => 'label.stripe_secret',
        ]));

        $this->assertNull($config->getValue());
    }

    // Seeded through the same encryption a fresh install goes through, or the row would hold in clear what the entry is declared to keep encrypted
    public function testLoadDefaultConfigEncryptsAValueSeededIntoASensitiveEntry(): void
    {
        $vaultEncryptor = new VaultEncryptor('a-test-vault-key');
        $config = $this->createConfig('api-endpoint', null, isSensitive: true);
        $service = $this->createService($this->createRepositoryIndexedBySlug($config), vaultEncryptor: $vaultEncryptor);

        $service->loadDefaultConfig($this->createDeclarationFile([
            'slug' => 'api-endpoint', 'label' => 'label.api_endpoint', 'sensitive' => true, 'value' => 'https://example.com',
        ]));

        $this->assertNotSame('https://example.com', $config->getValue());
        $this->assertSame('https://example.com', $vaultEncryptor->decrypt($config->getValue()));
    }

    public function testLoadDefaultConfigLeavesChoicesEmptyForAnEntryDeclaringNone(): void
    {
        $config = $this->createConfig('site-name', 'My site');
        $service = $this->createService($this->createRepositoryIndexedBySlug($config));

        $service->loadDefaultConfig($this->createDeclarationFile([
            'slug' => 'site-name', 'label' => 'label.site_name', 'kind' => Config::TYPE_TEXT,
        ]));

        $this->assertNull($config->getChoices());
    }

    public function testLoadDefaultConfigEncryptsValueWhenEntryBecomesSensitive(): void
    {
        $config = $this->createConfig('api-key', 'plain-secret', isSensitive: false);
        $vaultEncryptor = new VaultEncryptor('a-test-vault-key');
        $service = $this->createService($this->createRepositoryIndexedBySlug($config), vaultEncryptor: $vaultEncryptor);

        $service->loadDefaultConfig($this->createDeclarationFile([
            'slug' => 'api-key', 'label' => 'api-key', 'sensitive' => true,
        ]));

        $this->assertTrue($config->getIsSensitive());
        $this->assertSame('plain-secret', $vaultEncryptor->decrypt($config->getValue()));
    }

    // Without this, dropping "sensitive" from a declaration would leave an unreadable "C975L:..." string in a plain-text setting
    public function testLoadDefaultConfigDecryptsValueWhenEntryStopsBeingSensitive(): void
    {
        $vaultEncryptor = new VaultEncryptor('a-test-vault-key');
        $config = $this->createConfig('site-matomo-id', $vaultEncryptor->encrypt('17'), isSensitive: true);
        $service = $this->createService($this->createRepositoryIndexedBySlug($config), vaultEncryptor: $vaultEncryptor);

        $service->loadDefaultConfig($this->createDeclarationFile([
            'slug' => 'site-matomo-id', 'label' => 'site-matomo-id', 'sensitive' => false,
        ]));

        $this->assertFalse($config->getIsSensitive());
        $this->assertSame('17', $config->getValue());
    }

    public function testLoadDefaultConfigKeepsSensitiveFlagWhenValueCannotBeDecrypted(): void
    {
        $config = $this->createConfig('api-key', new VaultEncryptor('another-key')->encrypt('secret'), isSensitive: true);
        $service = $this->createService(
            $this->createRepositoryIndexedBySlug($config),
            vaultEncryptor: new VaultEncryptor('a-test-vault-key'),
        );

        $service->loadDefaultConfig($this->createDeclarationFile([
            'slug' => 'api-key', 'label' => 'api-key', 'sensitive' => false,
        ]));

        $this->assertTrue($config->getIsSensitive());
        $this->assertStringStartsWith('C975L:', $config->getValue());
    }

    public function testLoadDefaultConfigKeepsSensitiveFlagWhenNoVaultKeyIsDefined(): void
    {
        $config = $this->createConfig('api-key', 'plain-secret', isSensitive: false);
        $service = $this->createService($this->createRepositoryIndexedBySlug($config), vaultEncryptor: new VaultEncryptor(null));

        $service->loadDefaultConfig($this->createDeclarationFile([
            'slug' => 'api-key', 'label' => 'api-key', 'sensitive' => true,
        ]));

        $this->assertFalse($config->getIsSensitive());
        $this->assertSame('plain-secret', $config->getValue());
    }

    public function testLoadDefaultConfigFlipsSensitiveFlagOfAnEmptyValueWithoutVaultKey(): void
    {
        $config = $this->createConfig('api-key', null, isSensitive: false);
        $service = $this->createService($this->createRepositoryIndexedBySlug($config), vaultEncryptor: new VaultEncryptor(null));

        $service->loadDefaultConfig($this->createDeclarationFile([
            'slug' => 'api-key', 'label' => 'api-key', 'sensitive' => true,
        ]));

        $this->assertTrue($config->getIsSensitive());
        $this->assertNull($config->getValue());
    }

    public function testLoadDefaultConfigLeavesValueAloneWhenSensitiveFlagIsUnchanged(): void
    {
        $config = $this->createConfig('site-name', 'My Site', isSensitive: false);
        $service = $this->createService(
            $this->createRepositoryIndexedBySlug($config),
            vaultEncryptor: new VaultEncryptor('a-test-vault-key'),
        );

        $service->loadDefaultConfig($this->createDeclarationFile([
            'slug' => 'site-name', 'label' => 'Renamed', 'sensitive' => false,
        ]));

        $this->assertSame('My Site', $config->getValue());
        $this->assertSame('Renamed', $config->getLabel());
    }

    // Silently skipping a malformed file would have c975l:config:load-all report the bundle as loaded, and c975l:config:prune take its entries for orphans
    public function testLoadDefaultConfigThrowsOnMalformedFile(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'configs') . '.json';
        file_put_contents($file, '{ not json');
        $this->declarationFiles[] = $file;

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageIsOrContains($file);

        $this->createService($this->createRepositoryIndexedBySlug($this->createConfig('site-name', 'My Site')))
            ->loadDefaultConfig($file);
    }
}
