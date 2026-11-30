<?php

namespace App\Tests\Controller;

use App\Entity\ResetPasswordRequest;
use App\Entity\User;
use c975L\ConfigBundle\Contract\InactivityAwareInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

// ConfigBundle's /account/delete, through the site's own firewall and User: the account's owner deleting it, anonymized as c975l:config:users-cleanup does
class AccountDeleteControllerTest extends FunctionalTestCase
{
    // The firewall sends an anonymous visitor to the login form, as for any page reserved to an account
    public function testAnonymousIsRedirectedToLogin(): void
    {
        $client = static::createClient();
        $client->request('GET', '/account/delete');

        $this->assertResponseRedirects('/login');
    }

    private const string PASSWORD = 'functional-password';

    // Another address than the account's own is refused, and the account stays as it was
    public function testAWrongEmailChangesNothing(): void
    {
        $client = $this->authenticatedClient();

        $this->confirm($client, 'someone-else@example.test', self::PASSWORD);

        $this->assertResponseStatusCodeSame(422);
        $user = $this->reloadedUser();
        $this->assertSame('functional-tests@example.test', $user->getEmail());
        $this->assertTrue($user->isEnabled());
    }

    // The account's own address without its password is refused too, a session left open on a shared computer erasing nothing
    public function testAWrongPasswordChangesNothing(): void
    {
        $client = $this->authenticatedClient();

        $this->confirm($client, 'functional-tests@example.test', 'wrong-password');

        $this->assertResponseStatusCodeSame(422);
        $this->assertTrue($this->reloadedUser()->isEnabled());
    }

    // The account's own address and password anonymize it, tell the site through UserAnonymizedEvent - its ResetPasswordRequestAnonymizedListener deleting the pending reset - and log its owner out
    public function testTheRightEmailAnonymizesTheAccountAndLogsOut(): void
    {
        $client = $this->authenticatedClient();

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist(new ResetPasswordRequest($this->authenticatedUser, new \DateTimeImmutable('+1 hour'), 'selector-1', 'hashed-token-1'));
        $entityManager->flush();

        $this->confirm($client, 'functional-tests@example.test', self::PASSWORD);

        $this->assertResponseRedirects('/');
        $this->assertSame(0, $entityManager->getRepository(ResetPasswordRequest::class)->count(['user' => $this->authenticatedUser]));

        $user = $this->reloadedUser();
        $this->assertStringEndsWith('@' . InactivityAwareInterface::ANONYMIZED_DOMAIN, (string) $user->getEmail());
        $this->assertFalse($user->isEnabled());

        // The flash survives the logout, which empties the session - read from the deletion's own session, since a home page rendering the flashes would consume them
        $session = $client->getRequest()->getSession();
        $this->assertInstanceOf(FlashBagAwareSessionInterface::class, $session);
        $this->assertNotEmpty($session->getFlashBag()->peek('success'));

        // Logged out: the page is now the firewall's again
        $client->request('GET', '/account/delete');
        $this->assertResponseRedirects('/login');
    }

    // Kept on one kernel, so the listener above and the entity manager read back below are the ones the requests used
    private function authenticatedClient(): KernelBrowser
    {
        // A site whose User doesn't implement it yet gets a 404 there, as intended (see UPGRADE.md) - checked by reflection, which PHPStan doesn't narrow on a site where it always holds
        if (!new \ReflectionClass(User::class)->implementsInterface(InactivityAwareInterface::class)) {
            $this->markTestSkipped('App\\Entity\\User does not implement InactivityAwareInterface yet.');
        }

        $client = $this->createAuthenticatedClient();
        $client->disableReboot();

        // A password the deletion form can check, then the session opened again: a password changed under a session logs it out
        $user = $this->authenticatedUser;
        $user->setPassword(static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, self::PASSWORD));
        static::getContainer()->get(EntityManagerInterface::class)->flush();
        $client->loginUser($user);

        return $client;
    }

    // Fills and posts the form the page renders, CSRF token included
    private function confirm(KernelBrowser $client, string $email, string $password): void
    {
        $crawler = $client->request('GET', '/account/delete');
        $this->assertResponseIsSuccessful();

        $client->submit($crawler->filter('form[name="account_delete"]')->form(['account_delete[email]' => $email, 'account_delete[currentPassword]' => $password]));
    }

    // Read back from the database rather than from the identity map
    private function reloadedUser(): User
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();

        return $entityManager->find(User::class, $this->authenticatedUser?->getId());
    }
}
