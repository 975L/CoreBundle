<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Templates;

use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Symfony\Component\HttpFoundation\Request;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

// The devices of the account page, changed by a session just signed in and only read by a remembered one
class AccountPasskeysTest extends TestCase
{
    private const string ADD = '<twig:c975LConfig:Security:Passkey mode="add"/>';

    // Signed in for this very session: each device can be removed, this one added
    public function testAFullSessionChangesTheDevices(): void
    {
        $html = $this->render(true);

        $this->assertStringContainsString('config_passkey_delete', $html);
        $this->assertStringContainsString(self::ADD, $html);
        $this->assertStringNotContainsString('app_login', $html);
    }

    // Remembered: the devices are listed, and the one link leads to the sign-in and back
    public function testARememberedSessionIsSentToSignInAgain(): void
    {
        $html = $this->render(false);

        $this->assertStringContainsString('iPhone', $html);
        $this->assertStringContainsString('href="app_login?_target_path=%2Faccount"', $html);
        $this->assertStringNotContainsString('config_passkey_delete', $html);
        $this->assertStringNotContainsString(self::ADD, $html);
    }

    private function render(bool $full): string
    {
        $twig = new Environment(new ArrayLoader([
            'passkeys' => (string) file_get_contents(\dirname(__DIR__, 2) . '/templates/account/_passkeys.html.twig'),
            '@c975LUi/components/Section/_head.html.twig' => '',
        ]), ['strict_variables' => true]);
        $twig->addExtension(new TranslationExtension());
        $twig->addFilter(new TwigFilter('format_datetime', static fn (\DateTimeInterface $date): string => $date->format('Y-m-d')));
        $twig->addFunction(new TwigFunction('is_granted', static fn (string $attribute): bool => 'IS_AUTHENTICATED_FULLY' === $attribute && $full));
        $twig->addFunction(new TwigFunction('csrf_token', static fn (string $id): string => $id));
        $twig->addFunction(new TwigFunction('path', static fn (string $route, array $parameters = []): string => $route . '?' . http_build_query($parameters)));

        return $twig->render('passkeys', [
            'app' => ['request' => Request::create('/account')],
            'anchor_id' => 'account-section-1',
            'passkeys' => [['id' => 1, 'label' => 'iPhone', 'creation' => new \DateTimeImmutable(), 'lastUse' => null]],
        ]);
    }
}
