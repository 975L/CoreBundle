<?php

/*
 * (c) 2026: 975L
 * (c) 2026: Laurent Marquet
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use c975L\ConfigBundle\Model\OAuthIdentity;
use c975L\ConfigBundle\Security\NativeLoginProviderInterface;
use Cose\Key\Key;
use Cose\Key\RsaKey;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

// Reads who signed in from the id_token a mobile app was handed by Google or Apple. Unlike the web sign-in, the token comes from the phone and not from the provider: nothing in it is believed before its signature, its issuer, its audience, its age and the nonce this site gave are all right (OpenID Connect Core, 3.1.3.7)
class NativeIdentityVerifier
{
    private const string NONCE = 'native_nonce';

    // How long the member has to choose their account, in seconds
    private const int NONCE_TTL = 600;

    // How long the provider's keys are kept, both publishing a new one well before signing with it
    private const int KEYS_TTL = 3600;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly CacheInterface $cache,
        private readonly OneTimeStore $oneTimeStore,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    // What the app hands the provider, found again in the token: one made for another sign-in, or sent twice, is refused
    public function nonce(): string
    {
        return $this->oneTimeStore->keep(self::NONCE, '1', self::NONCE_TTL);
    }

    // Who signed in, null when anything of the token is not what it should be
    public function verify(NativeLoginProviderInterface $provider, string $idToken): ?OAuthIdentity
    {
        $parts = explode('.', $idToken);
        $header = self::decode($parts[0]);
        $claims = self::decode($parts[1] ?? '');
        if (3 !== \count($parts) || 'RS256' !== ($header['alg'] ?? null) || !\is_string($header['kid'] ?? null)) {
            return $this->refuse($provider, 'malformed');
        }

        $key = $this->key($provider, $header['kid']);
        if (null === $key || 1 !== openssl_verify($parts[0] . '.' . $parts[1], self::base64($parts[2]), $key, \OPENSSL_ALGO_SHA256)) {
            return $this->refuse($provider, 'signature');
        }

        if (!self::isMeantForTheApp($provider, $claims)) {
            return $this->refuse($provider, 'claims');
        }

        $nonce = $claims['nonce'] ?? null;
        if (!\is_string($nonce) || null === $this->oneTimeStore->take(self::NONCE, $nonce)) {
            return $this->refuse($provider, 'nonce');
        }

        return \is_string($claims['email'] ?? null)
            ? new OAuthIdentity($claims['email'], true === filter_var($claims['email_verified'] ?? false, \FILTER_VALIDATE_BOOL))
            : $this->refuse($provider, 'email');
    }

    // Issued by the provider, for this site's own app, and not yet expired
    /** @param array<string, mixed> $claims */
    private static function isMeantForTheApp(NativeLoginProviderInterface $provider, array $claims): bool
    {
        return \in_array($claims['iss'] ?? null, $provider->getIssuers(), true)
            && \in_array($claims['aud'] ?? null, $provider->getNativeAudiences(), true)
            && \is_int($claims['exp'] ?? null) && $claims['exp'] >= time();
    }

    // The provider's key of that name, as openssl reads it
    private function key(NativeLoginProviderInterface $provider, string $kid): ?string
    {
        try {
            $keys = $this->cache->get('c975l_native_keys_' . $provider->getKey(), function (ItemInterface $item) use ($provider): array {
                $item->expiresAfter(self::KEYS_TTL);

                return $this->httpClient->request('GET', $provider->getKeysEndpoint(), ['timeout' => 15])->toArray()['keys'] ?? [];
            });
        } catch (\Throwable $exception) {
            $this->logger?->warning('The keys of {provider} could not be read: {error}', ['provider' => $provider->getName(), 'error' => $exception->getMessage()]);

            return null;
        }

        $key = array_find($keys, static fn (mixed $key): bool => \is_array($key) && $kid === ($key['kid'] ?? null) && 'RSA' === ($key['kty'] ?? null));

        return null === $key ? null : RsaKey::create([
            Key::TYPE => Key::TYPE_RSA,
            RsaKey::DATA_N => self::base64((string) ($key['n'] ?? '')),
            RsaKey::DATA_E => self::base64((string) ($key['e'] ?? '')),
        ])->asPem();
    }

    // The reason goes to the log alone, the app being told nothing more than "failed"
    private function refuse(NativeLoginProviderInterface $provider, string $reason): null
    {
        $this->logger?->warning('A token of {provider} sent by the app was refused ({reason}).', ['provider' => $provider->getName(), 'reason' => $reason]);

        return null;
    }

    /** @return array<string, mixed> */
    private static function decode(string $part): array
    {
        $decoded = json_decode(self::base64($part), true);

        return \is_array($decoded) ? $decoded : [];
    }

    private static function base64(string $value): string
    {
        return (string) base64_decode(strtr($value, '-_', '+/'), true);
    }
}
