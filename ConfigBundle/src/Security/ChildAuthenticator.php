<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Security;

use c975L\ConfigBundle\Entity\Child;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\CompoundLimiter;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;

// Checks a child's pseudo and password for site and app, throttled per pseudo and address, then per pseudo alone, counts cleared on success
class ChildAuthenticator
{
    use CountedAccountTrait;

    // The minutes a child waits once too many passwords were wrong, the window of c975l_child_login
    private const int WAIT_MINUTES = 15;

    public function __construct(
        private readonly ChildProfileLoader $childProfileLoader,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly EntityManagerInterface $entityManager,
        #[Autowire(service: 'limiter.c975l_child_login')]
        private readonly RateLimiterFactoryInterface $childLoginLimiter,
        #[Autowire(service: 'limiter.c975l_child_login_pseudo')]
        private readonly RateLimiterFactoryInterface $childPseudoLimiter,
    ) {
    }

    // The child, their sign-in dated
    /** @throws AuthenticationException */
    public function authenticate(string $pseudo, #[\SensitiveParameter] string $password, ?string $address): Child
    {
        $child = $this->childProfileLoader->byPseudo($pseudo);
        $pseudo = self::countedAccount($child?->getPseudo(), $pseudo);
        $limiter = new CompoundLimiter([
            $this->childLoginLimiter->create($pseudo . '-' . $address),
            $this->childPseudoLimiter->create($pseudo),
        ]);
        if (!$limiter->consume()->isAccepted()) {
            throw new TooManyLoginAttemptsAuthenticationException(self::WAIT_MINUTES);
        }

        if (null === $child || !$this->hasher->isPasswordValid($child, $password)) {
            throw new BadCredentialsException('Invalid credentials.');
        }

        $limiter->reset();
        $child->setLastLogin(new \DateTimeImmutable());
        $this->entityManager->flush();

        return $child;
    }
}
