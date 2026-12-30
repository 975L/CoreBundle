<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Security;

use c975L\ConfigBundle\Security\MemberAuthenticator;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\Exception\DisabledException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;

// What the members' firewall checks, checked for the app too
class MemberAuthenticatorTest extends TestCase
{
    private function authenticator(?UserStub $user, ?UserCheckerInterface $checker = null, int $limit = 5, int $accountLimit = 25): MemberAuthenticator
    {
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findOneBy')->willReturnCallback(static fn (array $criteria): ?UserStub => strtr(mb_strtolower($criteria['email']), ['é' => 'e', 'ü' => 'u']) === $user?->getEmail() ? $user : null);
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($repository);
        $hasher = $this->createStub(UserPasswordHasherInterface::class);
        $hasher->method('isPasswordValid')->willReturnCallback(static fn ($user, string $password): bool => 'right' === $password);
        $checkers = new Container();
        if (null !== $checker) {
            $checkers->set('main', $checker);
        }
        $limiter = static fn (string $id, int $limit): RateLimiterFactory => new RateLimiterFactory(['id' => $id, 'policy' => 'sliding_window', 'limit' => $limit, 'interval' => '15 minutes'], new InMemoryStorage());

        return new MemberAuthenticator($entityManager, $hasher, $checkers, $limiter('app', $limit), $limiter('account', $accountLimit));
    }

    private function refusal(MemberAuthenticator $authenticator, string $email, string $password, string $address = '127.0.0.1'): ?AuthenticationException
    {
        try {
            $authenticator->authenticate($email, $password, $address);
        } catch (AuthenticationException $exception) {
            return $exception;
        }

        return null;
    }

    public function testTheRightPasswordOpensTheAccount(): void
    {
        $user = new UserStub()->setIsEnabled(true);

        $this->assertSame($user, $this->authenticator($user)->authenticate(' user@example.test ', 'right', '127.0.0.1'));
    }

    // Nothing tells an address that has an account from one that has none
    public function testAnUnknownAddressAnswersAsAWrongPassword(): void
    {
        $authenticator = $this->authenticator(new UserStub()->setIsEnabled(true));

        $this->assertInstanceOf(BadCredentialsException::class, $this->refusal($authenticator, 'user@example.test', 'wrong'));
        $this->assertInstanceOf(BadCredentialsException::class, $this->refusal($authenticator, 'other@example.test', 'right'));
        $this->assertInstanceOf(BadCredentialsException::class, $this->refusal($authenticator, '', ''));
    }

    // Counted per address then per account, a right password clearing the count
    public function testTooManyWrongPasswordsMustWait(): void
    {
        $authenticator = $this->authenticator(new UserStub()->setIsEnabled(true), limit: 2);
        $this->refusal($authenticator, 'user@example.test', 'wrong');
        $this->assertNull($this->refusal($authenticator, 'user@example.test', 'right'));
        $this->refusal($authenticator, 'user@example.test', 'wrong');
        $this->refusal($authenticator, 'USER@example.test', 'wrong');
        $this->assertInstanceOf(TooManyLoginAttemptsAuthenticationException::class, $this->refusal($authenticator, 'user@example.test', 'right'));

        $authenticator = $this->authenticator(new UserStub()->setIsEnabled(true), accountLimit: 2);
        $this->refusal($authenticator, 'user@example.test', 'wrong', '192.0.2.1');
        $this->refusal($authenticator, 'user@example.test', 'wrong', '192.0.2.2');
        $this->assertInstanceOf(TooManyLoginAttemptsAuthenticationException::class, $this->refusal($authenticator, 'user@example.test', 'right', '192.0.2.3'));
    }

    // The database finds the account whatever the accents typed: every spelling is counted on that one account
    public function testAccentsOpenNoFreshCount(): void
    {
        $user = new UserStub()->setIsEnabled(true);
        foreach (['limit', 'accountLimit'] as $counted) {
            $authenticator = $this->authenticator($user, ...[$counted => 2]);
            $this->refusal($authenticator, 'usér@example.test', 'wrong');
            $this->refusal($authenticator, 'üser@example.test', 'wrong');
            $this->assertInstanceOf(TooManyLoginAttemptsAuthenticationException::class, $this->refusal($authenticator, 'user@example.test', 'right'));
        }
    }

    // Accents typed, composed or not, then left out: an unknown address runs out of attempts as a known one does
    public function testAccentsDoNotTellWhetherAnAccountExists(): void
    {
        foreach ([new UserStub()->setIsEnabled(true), null] as $user) {
            $authenticator = $this->authenticator($user, limit: 2);
            $this->assertInstanceOf(BadCredentialsException::class, $this->refusal($authenticator, 'usér@example.test', 'wrong'));
            $this->assertInstanceOf(BadCredentialsException::class, $this->refusal($authenticator, 'ÜSER@example.test', 'wrong'));
            $this->assertInstanceOf(TooManyLoginAttemptsAuthenticationException::class, $this->refusal($authenticator, 'user@example.test', 'wrong'));
        }

        $authenticator = $this->authenticator(null, limit: 1);
        $this->refusal($authenticator, "use\u{0301}r@example.test", 'wrong');
        $this->assertInstanceOf(TooManyLoginAttemptsAuthenticationException::class, $this->refusal($authenticator, 'user@example.test', 'wrong'));
    }

    // Said to whoever holds the password only
    public function testAnAccountTheSiteKeepsOutIsKeptOut(): void
    {
        $this->assertInstanceOf(DisabledException::class, $this->refusal($this->authenticator(new UserStub()), 'user@example.test', 'right'));
        $this->assertInstanceOf(BadCredentialsException::class, $this->refusal($this->authenticator(new UserStub()), 'user@example.test', 'wrong'));

        $checker = $this->createStub(UserCheckerInterface::class);
        $checker->method('checkPreAuth')->willThrowException(new CustomUserMessageAccountStatusException('Not confirmed yet.'));
        $refusal = $this->refusal($this->authenticator(new UserStub()->setIsEnabled(true), $checker), 'user@example.test', 'right');
        $this->assertSame('Not confirmed yet.', $refusal?->getMessageKey());
    }
}
