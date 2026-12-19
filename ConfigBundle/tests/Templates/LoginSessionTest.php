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

    private function template(string $name): string
    {
        return (string) file_get_contents(\dirname(__DIR__, 2) . '/templates/' . $name . '.html.twig');
    }
}
