<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Service;

use c975L\ConfigBundle\Contract\InactivityAwareInterface;
use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Entity\AppToken;
use c975L\ConfigBundle\Entity\Child;
use c975L\ConfigBundle\Repository\AppTokenRepository;
use c975L\ConfigBundle\Security\ChildProfileLoader;
use c975L\ConfigBundle\Service\AppTokenManager;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

// A code is traded once, in time, and only by whoever holds the verifier its challenge was made from
class AppTokenManagerTest extends TestCase
{
    private const string VERIFIER = 'a-verifier-only-the-app-holds-0123456789-abcdef';

    /** @var list<AppToken> the rows the manager persisted and did not remove */
    private array $rows = [];

    private function createManager(string $schemes = 'papacalin', bool $childProfiles = true): AppTokenManager
    {
        $repository = $this->createStub(AppTokenRepository::class);
        $repository->method('findOneByCodeHash')->willReturnCallback(
            fn (string $hash): ?AppToken => array_find($this->rows, static fn (AppToken $row): bool => $hash === $row->getCodeHash())
        );
        $repository->method('findOneByTokenHash')->willReturnCallback(
            fn (string $hash): ?AppToken => array_find($this->rows, static fn (AppToken $row): bool => $hash === $row->getTokenHash())
        );

        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('persist')->willReturnCallback(function (object $row): void {
            $this->rows[] = $row;
        });
        $entityManager->method('remove')->willReturnCallback(function (object $row): void {
            $this->rows = array_values(array_filter($this->rows, static fn (AppToken $kept): bool => $kept !== $row));
        });

        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturn($schemes);

        $childProfileLoader = $this->createStub(ChildProfileLoader::class);
        $childProfileLoader->method('isEnabled')->willReturn($childProfiles);

        return new AppTokenManager($repository, $entityManager, $configService, $childProfileLoader);
    }

    private function code(AppTokenManager $manager): string
    {
        return $manager->createCode($this->createStub(UserInterface::class), AppTokenManager::challengeOf(self::VERIFIER), 'Pixel');
    }

    // The site's own apps and nothing else: a code sent anywhere else is an account given away
    public function testOnlyTheSchemesTheSiteNamesAreSentACode(): void
    {
        $manager = $this->createManager('papacalin, RunAs');

        $this->assertTrue($manager->isAllowedRedirect('papacalin://connect'));
        $this->assertTrue($manager->isAllowedRedirect('runas://connect'));
        $this->assertFalse($manager->isAllowedRedirect('https://evil.example/connect'));
        $this->assertFalse($manager->isAllowedRedirect('other://connect'));
        $this->assertFalse($manager->isAllowedRedirect('not an address'));
    }

    // A web or script scheme is never an app's own, even when the site names it: a code sent there lands on a page or runs
    public function testAWebOrScriptSchemeIsRefusedEvenWhenNamed(): void
    {
        $manager = $this->createManager('papacalin, https, HTTP, javascript, data, file, vbscript, blob');

        $this->assertSame(['papacalin'], $manager->schemes());
        $this->assertFalse($manager->isAllowedRedirect('https://evil.example/connect'));
        $this->assertFalse($manager->isAllowedRedirect('javascript:alert(1)'));
        $this->assertFalse($manager->isAllowedRedirect('data:text/html,item-1'));
        $this->assertTrue($manager->isAllowedRedirect('papacalin://connect'));
    }

    // A site with no app offers no connection at all
    public function testASiteNamingNoSchemeAllowsNothing(): void
    {
        $manager = $this->createManager('');

        $this->assertSame([], $manager->schemes());
        $this->assertFalse($manager->isAllowedRedirect('papacalin://connect'));
    }

    // The whole road: code, token, then the account behind the token
    public function testACodeIsTradedForATokenThatFindsItsAccount(): void
    {
        $manager = $this->createManager();
        $code = $this->code($manager);

        $token = $manager->exchange($code, self::VERIFIER);

        $this->assertNotNull($token);
        $this->assertNotSame($code, $token);
        $this->assertNotNull($manager->find($token));
        $this->assertSame('Pixel', $manager->find($token)->getLabel());
        // Neither the code nor the token is kept as it is
        $this->assertNotSame($token, $this->rows[0]->getTokenHash());
        $this->assertNull($this->rows[0]->getCodeHash());
    }

    // Signed in from the app's own screens, no code in between: the token opens its account, a phone unnamed being kept as such
    public function testATokenOpenedDirectlyFindsItsAccount(): void
    {
        $manager = $this->createManager();
        $token = $manager->open($this->createStub(UserInterface::class), ' Pixel ');

        $this->assertSame('Pixel', $manager->find($token)?->getLabel());
        $this->assertNotSame($token, $this->rows[0]->getTokenHash());
        $this->assertNull($this->rows[0]->getCodeHash());

        $manager->open($this->createStub(UserInterface::class), ' ');
        $this->assertNull($this->rows[1]->getLabel());
    }

    // The tokens left idle a year are deleted as another one is made, a connection or a code
    public function testTheIdleTokensAreDeletedAsAnotherIsMade(): void
    {
        $repository = $this->createMock(AppTokenRepository::class);
        $repository->expects($this->exactly(2))->method('deleteIdle')->with($this->callback(
            static fn (\DateTimeImmutable $before): bool => abs($before->getTimestamp() - new \DateTimeImmutable(AppTokenManager::IDLE_LIFETIME)->getTimestamp()) < 5
        ));
        $manager = new AppTokenManager($repository, $this->createStub(EntityManagerInterface::class), $this->createStub(ConfigServiceInterface::class), $this->createStub(ChildProfileLoader::class));

        $manager->open($this->createStub(UserInterface::class), 'Pixel');
        $this->code($manager);
    }

    // Played once: the second try finds nothing
    public function testACodeWorksOnlyOnce(): void
    {
        $manager = $this->createManager();
        $code = $this->code($manager);

        $this->assertNotNull($manager->exchange($code, self::VERIFIER));
        $this->assertNull($manager->exchange($code, self::VERIFIER));
    }

    // Another app that caught the code on its way cannot trade it, and the code is spent by its try
    public function testACodeIsRefusedToWhoeverDoesNotHoldTheVerifier(): void
    {
        $manager = $this->createManager();
        $code = $this->code($manager);

        $this->assertNull($manager->exchange($code, 'another-verifier'));
        $this->assertNull($manager->exchange($code, self::VERIFIER));
        $this->assertSame([], $this->rows);
    }

    // The time of a redirection, not of a coffee
    public function testACodeLeftTooLongIsRefused(): void
    {
        $manager = $this->createManager();
        $code = $this->code($manager);
        $this->rows[0]->setCodeExpiration(new \DateTimeImmutable('-1 second'));

        $this->assertNull($manager->exchange($code, self::VERIFIER));
    }

    // Signed out, the app's token opens nothing
    public function testARevokedTokenFindsNothing(): void
    {
        $manager = $this->createManager();
        $token = (string) $manager->exchange($this->code($manager), self::VERIFIER);

        $manager->revoke($token);

        $this->assertNull($manager->find($token));
        $this->assertNull($manager->find('a-token-nobody-issued'));
    }

    // A token of a disabled account opens nothing, the same token opening again once the account is enabled
    public function testATokenOfADisabledAccountFindsNothing(): void
    {
        $enabled = false;
        $user = $this->createStub(InactivityAwareInterface::class);
        $user->method('isEnabled')->willReturnCallback(static function () use (&$enabled): bool {
            return $enabled;
        });
        $manager = $this->createManager();
        $code = $manager->createCode($user, AppTokenManager::challengeOf(self::VERIFIER), 'Pixel');
        $token = (string) $manager->exchange($code, self::VERIFIER);

        $this->assertNull($manager->find($token));

        $enabled = true;
        $this->assertNotNull($manager->find($token));
    }

    // A token of a disabled account opens nothing, even when its User does not implement InactivityAwareInterface
    public function testATokenOfADisabledAccountWithoutInactivityFindsNothing(): void
    {
        $user = new UserStub();
        $manager = $this->createManager();
        $code = $manager->createCode($user, AppTokenManager::challengeOf(self::VERIFIER), 'Pixel');
        $token = (string) $manager->exchange($code, self::VERIFIER);

        $this->assertNull($manager->find($token));

        $user->setIsEnabled(true);
        $this->assertNotNull($manager->find($token));
    }

    // A child's code is traded for a token that finds the child's profile, not their parent's account
    public function testAChildCodeIsTradedForATokenThatFindsTheChild(): void
    {
        $parent = new UserStub();
        $parent->setIsEnabled(true);
        $child = new Child()->setPseudo('item-1')->setParent($parent);
        $manager = $this->createManager();
        $token = (string) $manager->exchange($manager->createCode($child, AppTokenManager::challengeOf(self::VERIFIER), 'Pixel'), self::VERIFIER);

        $this->assertSame($child, $manager->find($token)?->getHolder());
        $this->assertNull($this->rows[0]->getUser());
    }

    // A child's token opens nothing once their parent's account is switched off, nor while the profiles are off
    public function testAChildTokenClosesWithTheParentOrTheProfiles(): void
    {
        $parent = new UserStub();
        $child = new Child()->setPseudo('item-1')->setParent($parent);
        $manager = $this->createManager();
        $token = (string) $manager->exchange($manager->createCode($child, AppTokenManager::challengeOf(self::VERIFIER), 'Pixel'), self::VERIFIER);

        $this->assertNull($manager->find($token));

        $parent->setIsEnabled(true);
        $this->assertNotNull($manager->find($token));

        $this->rows = [];
        $off = $this->createManager(childProfiles: false);
        $token = (string) $off->exchange($off->createCode($child, AppTokenManager::challengeOf(self::VERIFIER), 'Pixel'), self::VERIFIER);
        $this->assertNull($off->find($token));
    }

    // A token left unused for a year opens nothing, nor does one never used since it was made a year ago
    public function testATokenLeftIdleForAYearFindsNothing(): void
    {
        $manager = $this->createManager();
        $token = (string) $manager->exchange($this->code($manager), self::VERIFIER);

        $this->rows[0]->setLastUse(new \DateTimeImmutable('-11 months'));
        $this->assertNotNull($manager->find($token));

        $this->rows[0]->setLastUse(new \DateTimeImmutable('-13 months'));
        $this->assertNull($manager->find($token));

        $this->rows[0]->setLastUse(null);
        new \ReflectionProperty(AppToken::class, 'creation')->setValue($this->rows[0], new \DateTimeImmutable('-13 months'));
        $this->assertNull($manager->find($token));
    }

    // The "S256" method of RFC 7636, checked on the example the RFC itself gives
    public function testTheChallengeIsTheOneTheRfcGives(): void
    {
        $this->assertSame('E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM', AppTokenManager::challengeOf('dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk'));
    }
}
