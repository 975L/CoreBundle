<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Security;

use c975L\ConfigBundle\Entity\Child;
use c975L\ConfigBundle\Repository\ChildRepository;
use c975L\ConfigBundle\Security\ChildAuthenticator;
use c975L\ConfigBundle\Security\ChildProfileLoader;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;

// The children's door, of the site and of its app
class ChildAuthenticatorTest extends TestCase
{
    // The repository ignores accents, as the database does
    private function authenticator(Child $child, int $limit = 5, int $pseudoLimit = 25): ChildAuthenticator
    {
        $repository = $this->createStub(ChildRepository::class);
        $repository->method('findOneBy')->willReturnCallback(static fn (array $criteria): ?Child => strtr($criteria['pseudo'], ['é' => 'e', 'ö' => 'o']) === $child->getPseudo() ? $child : null);
        $config = $this->createStub(ConfigServiceInterface::class);
        $config->method('getBool')->willReturn(true);
        $hasher = $this->createStub(UserPasswordHasherInterface::class);
        $hasher->method('isPasswordValid')->willReturnCallback(static fn ($user, string $password): bool => 'right' === $password);
        $limiter = static fn (string $id, int $limit): RateLimiterFactory => new RateLimiterFactory(['id' => $id, 'policy' => 'sliding_window', 'limit' => $limit, 'interval' => '15 minutes'], new InMemoryStorage());

        return new ChildAuthenticator(new ChildProfileLoader($repository, $config), $hasher, $this->createStub(EntityManagerInterface::class), $limiter('child', $limit), $limiter('pseudo', $pseudoLimit));
    }

    private function child(): Child
    {
        return new Child()->setPseudo('leo')->setParent(new UserStub()->setIsEnabled(true));
    }

    private function refusal(ChildAuthenticator $authenticator, string $pseudo, string $password): ?AuthenticationException
    {
        try {
            $authenticator->authenticate($pseudo, $password, '127.0.0.1');
        } catch (AuthenticationException $exception) {
            return $exception;
        }

        return null;
    }

    public function testTheRightPasswordOpensTheProfile(): void
    {
        $child = $this->child();

        $this->assertSame($child, $this->authenticator($child)->authenticate(' LEO ', 'right', '127.0.0.1'));
        $this->assertNotNull($child->getLastLogin());
    }

    // Nothing tells a pseudo that has a profile from one that has none
    public function testAnUnknownPseudoAnswersAsAWrongPassword(): void
    {
        $authenticator = $this->authenticator($this->child());

        $this->assertInstanceOf(BadCredentialsException::class, $this->refusal($authenticator, 'leo', 'wrong'));
        $this->assertInstanceOf(BadCredentialsException::class, $this->refusal($authenticator, 'mia', 'right'));
        $this->assertInstanceOf(BadCredentialsException::class, $this->refusal($authenticator, '', ''));
    }

    // The database finds the profile whatever the accents typed: every spelling is counted on that one profile
    public function testAccentsOpenNoFreshCount(): void
    {
        foreach (['limit', 'pseudoLimit'] as $counted) {
            $authenticator = $this->authenticator($this->child(), ...[$counted => 2]);
            $this->refusal($authenticator, 'léo', 'wrong');
            $this->refusal($authenticator, 'leö', 'wrong');
            $this->assertInstanceOf(TooManyLoginAttemptsAuthenticationException::class, $this->refusal($authenticator, 'leo', 'right'));
        }
    }

    // An unknown pseudo runs out of attempts as a known one does
    public function testAccentsDoNotTellWhetherAProfileExists(): void
    {
        $authenticator = $this->authenticator($this->child(), 2);
        $this->refusal($authenticator, 'mïa', 'wrong');
        $this->refusal($authenticator, 'miä', 'wrong');
        $this->assertInstanceOf(TooManyLoginAttemptsAuthenticationException::class, $this->refusal($authenticator, 'mia', 'wrong'));
    }
}
