<?php

namespace App\Tests\Controller;

use c975L\ConfigBundle\Test\SessionStartRecorder;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

// A started session costs a connection to its store on every single request, so nothing rendered for an anonymous visitor may start one - see the flash guards in SiteBundle's and UiBundle's layouts, the regression this covers
class AnonymousSessionTest extends WebTestCase
{
    public function testAnonymousRequestStartsNoSession(): void
    {
        $client = static::createClient();

        $client->request('GET', '/');

        // Recorded on kernel.response by ConfigBundle's listener of the test container, before the session is closed
        $this->assertFalse(static::getContainer()->get(SessionStartRecorder::class)->started, 'Une requête anonyme a démarré une session : chaque visiteur ouvre donc une connexion inutile à son stockage');
    }
}
