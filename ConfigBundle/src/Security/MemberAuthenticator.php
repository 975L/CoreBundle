<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Security;

use App\Entity\User;
use c975L\ConfigBundle\Contract\UserInterface;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\CompoundLimiter;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\DisabledException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;

// A member signing in from the site's app, whose stateless firewall has neither a form_login, nor its throttling, nor a user checker: the three of them done here, as the members' own firewall does them
class MemberAuthenticator
{
    use CountedAccountTrait;
    use EnabledAccountTrait;

    // The firewall the members sign in through on the site, whose user checker is asked
    private const string FIREWALL = 'main';

    // The minutes a member waits once too many passwords were wrong, the window of c975l_app_login
    private const int WAIT_MINUTES = 15;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $hasher,
        #[Autowire(service: 'security.user_checker_locator')]
        private readonly ContainerInterface $userCheckers,
        #[Autowire(service: 'limiter.c975l_app_login')]
        private readonly RateLimiterFactoryInterface $appLoginLimiter,
        #[Autowire(service: 'limiter.c975l_app_login_account')]
        private readonly RateLimiterFactoryInterface $appAccountLimiter,
    ) {
    }

    // The member whose address and password these are. An unknown address and a wrong password answer the same, and what the account has become is said to whoever holds its password only
    /** @throws AuthenticationException */
    public function authenticate(string $email, #[\SensitiveParameter] string $password, ?string $address): UserInterface
    {
        $email = trim($email);
        $user = '' === $email ? null : $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);

        $account = self::countedAccount($user instanceof UserInterface ? $user->getUserIdentifier() : null, $email);
        $limiter = new CompoundLimiter([
            $this->appLoginLimiter->create($account . '-' . $address),
            $this->appAccountLimiter->create($account),
        ]);
        if (!$limiter->consume()->isAccepted()) {
            throw new TooManyLoginAttemptsAuthenticationException(self::WAIT_MINUTES);
        }

        if (!$user instanceof UserInterface || !$this->hasher->isPasswordValid($user, $password)) {
            throw new BadCredentialsException('Invalid credentials.');
        }

        $limiter->reset();
        $this->check($user);

        return $user;
    }

    // Refuses an account the site itself would not let in, for the reason its own user checker gives
    /** @throws AuthenticationException */
    public function check(UserInterface $user): void
    {
        $checker = $this->userCheckers->has(self::FIREWALL) ? $this->userCheckers->get(self::FIREWALL) : null;
        if ($checker instanceof UserCheckerInterface) {
            $checker->checkPreAuth($user);
        }

        if (!self::isEnabled($user)) {
            throw new DisabledException();
        }
    }
}
