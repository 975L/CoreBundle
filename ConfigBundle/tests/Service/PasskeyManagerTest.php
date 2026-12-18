<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Service;

use c975L\ConfigBundle\Entity\Passkey;
use c975L\ConfigBundle\Repository\PasskeyRepository;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\MobileApp;
use c975L\ConfigBundle\Service\OneTimeStore;
use c975L\ConfigBundle\Service\PasskeyManager;
use c975L\ConfigBundle\Service\SiteUrlResolver;
use c975L\ConfigBundle\Tests\Fixtures\SoftAuthenticator;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

// Both ceremonies run for real, a key made in PHP signing what the manager asks and the library checking it
class PasskeyManagerTest extends TestCase
{
    private const string ORIGIN = 'https://example.test';

    private const string PHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 26_0 like Mac OS X)';

    /** @var array<string, Passkey> */
    private array $rows = [];

    // What the app's challenges wait in, shared by every manager of a test as the site's own cache is
    private ?ArrayAdapter $cache = null;

    // A device added then used: its account comes back, its use is dated, its name and the provider of the session kept
    public function testADeviceAddedSignsItsAccountIn(): void
    {
        $device = new SoftAuthenticator(self::ORIGIN, 'example.test');
        $user = new UserStub()->withId(7);
        $passkey = $this->add($device, $user);

        $this->assertNotNull($passkey);
        $this->assertSame('iPhone', $passkey->getLabel());
        $this->assertSame('Google', $passkey->getProvider());
        $this->assertNull($passkey->getLastUse());

        $request = $this->request();
        $options = $this->options($this->manager()->requestOptions($request));
        $this->assertSame('example.test', $options['rpId']);
        $this->assertSame('required', $options['userVerification']);
        $this->assertEmpty($options['allowCredentials'] ?? []);

        $found = $this->manager()->authenticate($request, $device->sign($options, $this->handle($user)));
        $this->assertSame($user, $found?->getUser());
        $this->assertNotNull($found->getLastUse());
    }

    // The options name the account to its own device and never by its id, and leave out a device already added
    public function testTheCreationOptionsLeaveOutTheDevicesAlreadyAdded(): void
    {
        $user = new UserStub()->withId(7);
        $first = $this->options($this->manager()->creationOptions($this->request(), $user));
        $this->assertEmpty($first['excludeCredentials'] ?? []);
        $this->assertNotSame('7', base64_decode(strtr($first['user']['id'], '-_', '+/'), true));
        $this->assertSame('required', $first['authenticatorSelection']['residentKey']);

        $this->add(new SoftAuthenticator(self::ORIGIN, 'example.test'), $user);
        $this->assertCount(1, $this->options($this->manager()->creationOptions($this->request(), $user))['excludeCredentials']);
    }

    // An answer is good once: the same one sent again finds no challenge left
    public function testAnAnswerIsGoodOnce(): void
    {
        $device = new SoftAuthenticator(self::ORIGIN, 'example.test');
        $user = new UserStub()->withId(7);
        $this->add($device, $user);
        $request = $this->request();
        $answer = $device->sign($this->options($this->manager()->requestOptions($request)), $this->handle($user));

        $this->assertNotNull($this->manager()->authenticate($request, $answer));
        $this->assertNull($this->manager()->authenticate($request, $answer));
    }

    // Another site's answer, another account's handle, a device that checked nobody, a key unknown here, a signature of another challenge and plain nonsense all prove nothing
    public function testWhatProvesNothingIsRefused(): void
    {
        $device = new SoftAuthenticator(self::ORIGIN, 'example.test');
        $user = new UserStub()->withId(7);
        $this->add($device, $user);
        $phishing = new SoftAuthenticator('https://example.invalid', 'example.test');
        $this->assertNull($this->add($phishing, $user));

        $handle = $this->handle($user);
        $answers = [
            static fn (array $options): string => $device->sign($options, 'b3RoZXI'),
            static fn (array $options): string => $device->sign($options, $handle, flags: 0x01),
            static fn (array $options): string => new SoftAuthenticator(self::ORIGIN, 'example.test')->sign($options, $handle),
            static fn (array $options): string => $device->sign(['challenge' => 'YW5vdGhlcg'] + $options, $handle),
            static fn (array $options): string => 'nonsense',
        ];
        foreach ($answers as $position => $answer) {
            $request = $this->request();
            $options = $this->options($this->manager()->requestOptions($request));
            $this->assertNull($this->manager()->authenticate($request, $answer($options)), 'Answer ' . $position);
        }
    }

    // A challenge asked by one account adds nothing to another, and nothing is added without one
    public function testAChallengeBelongsToTheAccountThatAskedIt(): void
    {
        $device = new SoftAuthenticator(self::ORIGIN, 'example.test');
        $request = $this->request();
        $answer = $device->create($this->options($this->manager()->creationOptions($request, new UserStub()->withId(7))));

        $this->assertNull($this->manager()->register($request, new UserStub()->withId(8), $answer, null));
        $this->assertNull($this->manager()->register($request, new UserStub()->withId(7), $answer, null));
        $this->assertSame([], $this->rows);
    }

    // The site's app holds no session: its challenge is found again by the answer itself, whose origin is the site's domain on an iPhone and the app's certificate on Android
    public function testTheAppAnswersWithoutASession(): void
    {
        $user = new UserStub()->withId(7);
        $android = 'android:apk-key-hash:' . rtrim(strtr(base64_encode(str_repeat("\xAB", 32)), '+/', '-_'), '=');
        foreach ([self::ORIGIN => 'iPhone', $android => 'Android'] as $origin => $phone) {
            $device = new SoftAuthenticator($origin, 'example.test');
            $options = $this->options($this->manager()->creationOptions($this->appRequest(), $user, true));
            $this->assertNotSame('', $options['rp']['name']);
            $passkey = $this->manager()->register($this->appRequest(), $user, $this->asTheAppSends($device->create($options)), 'Apple', $phone);
            $this->assertSame($phone, $passkey?->getLabel());
            $this->assertSame('Apple', $passkey->getProvider());

            $answer = $this->asTheAppSends($device->sign($this->options($this->manager()->requestOptions($this->appRequest(), true)), $this->handle($user)));
            $this->assertSame($user, $this->manager()->authenticate($this->appRequest(), $answer, true)?->getUser());
            $this->assertNull($this->manager()->authenticate($this->appRequest(), $answer, true));
        }
    }

    // Another app's certificate is no origin of the site's, and neither is the app's own on the site's page
    public function testAnotherAppsCertificateIsRefused(): void
    {
        $user = new UserStub()->withId(7);
        $other = new SoftAuthenticator('android:apk-key-hash:' . str_repeat('B', 43), 'example.test');
        $options = $this->options($this->manager()->creationOptions($this->appRequest(), $user, true));
        $this->assertNull($this->manager()->register($this->appRequest(), $user, $other->create($options), null, 'Android'));

        $android = new SoftAuthenticator('android:apk-key-hash:' . rtrim(strtr(base64_encode(str_repeat("\xAB", 32)), '+/', '-_'), '='), 'example.test');
        $this->assertNull($this->add($android, $user));
        $this->assertNull($this->manager()->authenticate($this->appRequest(), 'nonsense', true));
    }

    // The domain of "site-url" is shared with its subdomains, an address elsewhere (a local copy) using its own
    public function testTheKeysAreMadeForTheSitesDomain(): void
    {
        $domain = fn (string $url): string => $this->options($this->manager()->requestOptions($this->request($url)))['rpId'];

        $this->assertSame('example.test', $domain('https://www.example.test/login'));
        $this->assertSame('localhost', $domain('https://localhost/login'));
        $this->assertSame('notexample.test', $domain('https://notexample.test/login'));
    }

    // Asked then added, null when refused
    private function add(SoftAuthenticator $device, UserStub $user): ?Passkey
    {
        $request = $this->request();

        return $this->manager()->register($request, $user, $device->create($this->options($this->manager()->creationOptions($request, $user))), 'Google');
    }

    private function handle(UserStub $user): string
    {
        return $this->options($this->manager()->creationOptions($this->request(), $user))['user']['id'];
    }

    /** @return array<string, mixed> */
    private function options(string $json): array
    {
        return json_decode($json, true, flags: \JSON_THROW_ON_ERROR);
    }

    // A call of the app, which has no session to read
    private function appRequest(): Request
    {
        return Request::create(self::ORIGIN . '/app/api/login/passkey', 'POST');
    }

    // The answer as the app's native window writes it, with the members a browser leaves out
    private function asTheAppSends(string $answer): string
    {
        $answer = $this->options($answer);
        $answer['response'] += ['transports' => ['internal'], 'publicKey' => null, 'userHandle' => null];

        return json_encode($answer + ['authenticatorAttachment' => 'platform', 'clientExtensionResults' => []], \JSON_THROW_ON_ERROR);
    }

    private function request(string $url = self::ORIGIN . '/login'): Request
    {
        $request = Request::create($url, 'POST', server: ['HTTP_USER_AGENT' => self::PHONE]);
        $request->setSession(new Session(new MockArraySessionStorage()));

        return $request;
    }

    // Over the rows kept in memory, "example.test" being the site
    private function manager(): PasskeyManager
    {
        $repository = $this->createStub(PasskeyRepository::class);
        $repository->method('findOneByCredentialHash')->willReturnCallback(fn (string $hash): ?Passkey => $this->rows[$hash] ?? null);
        $repository->method('findByUser')->willReturnCallback(fn (): array => array_values($this->rows));
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('persist')->willReturnCallback(function (Passkey $passkey): void {
            $this->rows[(string) $passkey->getCredentialHash()] = $passkey;
        });
        $config = $this->createStub(ConfigServiceInterface::class);
        $config->method('get')->willReturnMap([['site-url', self::ORIGIN], ['app-android-fingerprints', str_repeat('AB:', 31) . 'AB']]);

        return new PasskeyManager($config, new SiteUrlResolver($config), $repository, $entityManager, new MobileApp($config), new OneTimeStore($this->cache ??= new ArrayAdapter()), 'secret');
    }
}
