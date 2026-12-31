<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Templates;

use c975L\ConfigBundle\Controller\ChildLoginController;
use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\TwigFunction;

// Every token the sign-in page gives is stateless, any other starting a session for each anonymous visitor
class LoginSessionTest extends TestCase
{
    // The password forms, a member's and a child's, share the token the applications declare stateless, its value drawn by the csrf-protection script
    public function testThePasswordFormsCarryTheStatelessToken(): void
    {
        foreach (['components/Security/Login', 'security/_child_form'] as $template) {
            $this->assertStringContainsString('name="_csrf_token" data-controller="csrf-protection" value="{{ csrf_token(\'' . ChildLoginController::CSRF_ID . '\') }}"', $this->template($template), $template);
        }
    }

    // The fingerprint's button asks for its token to add a device only, the member having a session already
    public function testThePasskeyButtonAsksForNoTokenToSignIn(): void
    {
        $this->assertStringContainsString("{{ adding ? csrf_token('config_passkey') }}", $this->template('components/Security/Passkey'));
    }

    // The scaffolded page gives its form to a remembered session, sent there to sign in again, and only the way out to a full one
    public function testARememberedSessionGetsTheForm(): void
    {
        $this->assertStringContainsString('<twig:c975LConfig:Security:Login', $this->scaffoldedPage(false));
        $this->assertStringNotContainsString('/logout', $this->scaffoldedPage(false));

        $this->assertStringContainsString('/logout', $this->scaffoldedPage(true));
        $this->assertStringNotContainsString('<twig:c975LConfig:Security:Login', $this->scaffoldedPage(true));
    }

    // The scaffolded sign-in page as read by a member already known, signed in for this very session or only remembered
    private function scaffoldedPage(bool $full): string
    {
        $twig = new Environment(new ArrayLoader([
            'layout.html.twig' => '{% block content %}{% endblock %}',
            'login' => (string) file_get_contents(\dirname(__DIR__, 2) . '/scaffold/templates/security/login.html.twig'),
        ]), ['strict_variables' => true]);
        $twig->addExtension(new TranslationExtension());
        $twig->addFunction(new TwigFunction('is_granted', static fn (string $attribute): bool => $full && 'IS_AUTHENTICATED_FULLY' === $attribute));
        $twig->addFunction(new TwigFunction('logout_path', static fn (): string => '/logout'));
        $twig->addFunction(new TwigFunction('render_shared_block', static fn (string $name): string => ''));

        return $twig->render('login', ['app' => ['user' => ['userIdentifier' => 'member@example.test']]]);
    }

    private function template(string $name): string
    {
        return (string) file_get_contents(\dirname(__DIR__, 2) . '/templates/' . $name . '.html.twig');
    }
}
