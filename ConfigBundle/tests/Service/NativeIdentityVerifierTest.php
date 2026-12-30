<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Service;

use c975L\ConfigBundle\Security\NativeLoginProviderInterface;
use c975L\ConfigBundle\Service\NativeIdentityVerifier;
use c975L\ConfigBundle\Service\OneTimeStore;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

// Tokens really signed by a key made here, the provider publishing its public half
class NativeIdentityVerifierTest extends TestCase
{
    private \OpenSSLAsymmetricKey $key;

    private MockHttpClient $httpClient;

    private NativeIdentityVerifier $verifier;

    protected function setUp(): void
    {
        $this->key = self::newKey();
        $rsa = openssl_pkey_get_details($this->key)['rsa'];
        $keys = ['keys' => [['kty' => 'EC', 'kid' => 'other'], ['kty' => 'RSA', 'kid' => 'key-1', 'n' => self::encode($rsa['n']), 'e' => self::encode($rsa['e'])]]];
        $this->httpClient = new MockHttpClient(static fn (): MockResponse => new MockResponse(json_encode($keys)));
        $cache = new ArrayAdapter();
        $this->verifier = new NativeIdentityVerifier($this->httpClient, $cache, new OneTimeStore($cache));
    }

    // A right token names its member once, the provider's keys being read once for all
    public function testARightTokenIsGoodOnce(): void
    {
        $token = $this->token();
        $identity = $this->verifier->verify($this->provider(), $token);

        $this->assertSame('member@example.test', $identity?->email);
        $this->assertTrue($identity->emailVerified);
        $this->assertNull($this->verifier->verify($this->provider(), $token));
        $this->assertNotNull($this->verifier->verify($this->provider(), $this->token()));
        $this->assertSame(1, $this->httpClient->getRequestsCount());
    }

    // Apple writes "true" where Google writes true, and an address nobody vouches for is said so
    public function testTheAddressIsVouchedForInEitherWriting(): void
    {
        $this->assertTrue($this->verifier->verify($this->provider(), $this->token(['email_verified' => 'true']))?->emailVerified);
        $this->assertFalse($this->verifier->verify($this->provider(), $this->token(['email_verified' => 'false']))?->emailVerified);
        $this->assertFalse($this->verifier->verify($this->provider(), $this->token(['email_verified' => null]))?->emailVerified);
    }

    /** @return iterable<string, array{array<string, mixed>, array<string, mixed>}> */
    public static function wrongTokens(): iterable
    {
        yield 'another issuer' => [['iss' => 'https://evil.example'], []];
        yield 'another app' => [['aud' => 'com.example.other'], []];
        yield 'several audiences' => [['aud' => ['com.example.app']], []];
        yield 'expired' => [['exp' => time() - 10], []];
        yield 'no expiry' => [['exp' => null], []];
        yield 'a nonce made elsewhere' => [['nonce' => 'made-elsewhere'], []];
        yield 'no nonce' => [['nonce' => null], []];
        yield 'no address' => [['email' => null], []];
        yield 'no signature asked' => [[], ['alg' => 'none']];
        yield 'another algorithm' => [[], ['alg' => 'HS256']];
        yield 'an unknown key' => [[], ['kid' => 'key-2']];
    }

    /**
     * @param array<string, mixed> $claims
     * @param array<string, mixed> $header
     */
    #[DataProvider('wrongTokens')]
    public function testAWrongTokenNamesNobody(array $claims, array $header): void
    {
        $this->assertNull($this->verifier->verify($this->provider(), $this->token($claims, $header)));
    }

    // Signed by someone else, changed on the way, or no token at all
    public function testAForgedTokenNamesNobody(): void
    {
        $this->assertNull($this->verifier->verify($this->provider(), $this->token(key: self::newKey())));
        [$header, , $signature] = explode('.', $this->token());
        $this->assertNull($this->verifier->verify($this->provider(), $header . '.' . self::encode('{"email":"admin@example.test"}') . '.' . $signature));
        $this->assertNull($this->verifier->verify($this->provider(), 'nonsense'));
        $this->assertNull($this->verifier->verify($this->provider(), ''));
    }

    // The provider out of reach refuses the sign-in, and is asked again at the next one
    public function testAProviderOutOfReachNamesNobody(): void
    {
        $cache = new ArrayAdapter();
        $verifier = new NativeIdentityVerifier(new MockHttpClient(static fn (): MockResponse => new MockResponse('', ['http_code' => 503])), $cache, new OneTimeStore($cache));

        $this->assertNull($verifier->verify($this->provider(), $this->token(['nonce' => $verifier->nonce()])));
    }

    private function provider(): NativeLoginProviderInterface
    {
        $provider = $this->createStub(NativeLoginProviderInterface::class);
        $provider->method('getKey')->willReturn('item');
        $provider->method('getName')->willReturn('Item');
        $provider->method('getKeysEndpoint')->willReturn('https://provider.example/keys');
        $provider->method('getIssuers')->willReturn(['https://provider.example']);
        $provider->method('getNativeAudiences')->willReturn(['com.example.app']);

        return $provider;
    }

    /**
     * @param array<string, mixed> $claims
     * @param array<string, mixed> $header
     */
    private function token(array $claims = [], array $header = [], ?\OpenSSLAsymmetricKey $key = null): string
    {
        $signed = self::encode((string) json_encode($header + ['alg' => 'RS256', 'kid' => 'key-1'])) . '.' . self::encode((string) json_encode($claims + [
            'iss' => 'https://provider.example',
            'aud' => 'com.example.app',
            'exp' => time() + 600,
            'nonce' => $this->verifier->nonce(),
            'email' => 'member@example.test',
            'email_verified' => true,
        ]));
        openssl_sign($signed, $signature, $key ?? $this->key, \OPENSSL_ALGO_SHA256);

        return $signed . '.' . self::encode($signature);
    }

    private static function newKey(): \OpenSSLAsymmetricKey
    {
        return openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => \OPENSSL_KEYTYPE_RSA]) ?: throw new \RuntimeException('No RSA key.');
    }

    private static function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
