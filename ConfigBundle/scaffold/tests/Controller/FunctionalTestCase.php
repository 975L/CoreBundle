<?php

namespace App\Tests\Controller;

use App\Entity\User;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

// Maintenance returns 503 to anonymous visitors, so tests log in as admin to hold regardless of the toggle
abstract class FunctionalTestCase extends WebTestCase
{
    // Exposed so a test can call $client->loginUser($this->authenticatedUser) again mid-scenario, after a route with a session side effect (e.g. app_logout) runs in the same test.
    protected ?User $authenticatedUser = null;

    // Persists the user for a real id, rolled back after the test, $extraRoles adding to admin, as for ROLE_SUPER_ADMIN
    /** @param list<string> $extraRoles */
    protected function createAuthenticatedClient(array $extraRoles = []): KernelBrowser
    {
        $client = static::createClient();

        $container = static::getContainer();
        // With no header BrowserKit calls itself an English browser, and a multilingual site would send every page to its "/en/..." url: the client reads the site in the language it is written in
        $client->setServerParameter('HTTP_ACCEPT_LANGUAGE', (string) $container->getParameter('kernel.default_locale'));
        // Cast because ConfigServiceInterface::get() returns mixed, which would leave the roles array untyped
        $adminRole = (string) $container->get(ConfigServiceInterface::class)->get('site-role-admin');

        $user = new User()
            ->setEmail('functional-tests@example.test')
            ->setPassword('not-used')
            ->setRoles(array_values(array_unique([$adminRole, ...$extraRoles])))
            ->setIsEnabled(true)
            ->setIsVerified(true)
            ->setCreation(new \DateTime())
            ->setModification(new \DateTime());

        $entityManager = $container->get(EntityManagerInterface::class);
        $entityManager->persist($user);
        $entityManager->flush();

        $this->authenticatedUser = $user;
        $client->loginUser($user);

        return $client;
    }
}
