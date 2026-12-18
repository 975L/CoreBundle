<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Entity\Passkey;
use c975L\ConfigBundle\Repository\PasskeyRepository;
use Cose\Algorithms;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;
use Symfony\Component\Serializer\SerializerInterface;
use Webauthn\AttestationStatement\AttestationStatementSupportManager;
use Webauthn\AttestationStatement\NoneAttestationStatementSupport;
use Webauthn\AuthenticatorAssertionResponse;
use Webauthn\AuthenticatorAssertionResponseValidator;
use Webauthn\AuthenticatorAttestationResponse;
use Webauthn\AuthenticatorAttestationResponseValidator;
use Webauthn\AuthenticatorSelectionCriteria;
use Webauthn\CeremonyStep\CeremonyStepManagerFactory;
use Webauthn\CredentialRecord;
use Webauthn\Denormalizer\WebauthnSerializerFactory;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialOptions;
use Webauthn\PublicKeyCredentialParameters;
use Webauthn\PublicKeyCredentialRequestOptions;
use Webauthn\PublicKeyCredentialRpEntity;
use Webauthn\PublicKeyCredentialUserEntity;

// Signing in with a fingerprint or a face (WebAuthn, "passkeys"): the device makes a pair of keys for this site, keeps the private one behind its own lock and signs a challenge with it. Two round trips each, the options first, whose challenge waits in the session for one answer only, then that answer checked by web-auth/webauthn-lib
class PasskeyManager
{
    // The setting opening the feature, off until the site has its table
    public const string CONFIG = 'login-passkeys';

    private const string SESSION_CREATION = 'config_passkey_creation';

    private const string SESSION_REQUEST = 'config_passkey_request';

    // How long the device is given to answer, in seconds
    private const int TTL = 300;

    // What a browser says of its device => the name shown, "Android" before "Linux" and "iPhone" before "Mac OS", each naming the other too
    private const array DEVICES = [
        'iPhone' => 'iPhone',
        'iPad' => 'iPad',
        'Android' => 'Android',
        'Windows' => 'Windows',
        'Mac OS' => 'Mac',
        'CrOS' => 'Chromebook',
        'Linux' => 'Linux',
    ];

    private ?SerializerInterface $serializer = null;

    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly SiteUrlResolver $siteUrlResolver,
        private readonly PasskeyRepository $passkeyRepository,
        private readonly EntityManagerInterface $entityManager,
        #[Autowire(param: 'kernel.secret')]
        private readonly string $secret,
    ) {
    }

    // Whether the site offers it
    public function isEnabled(): bool
    {
        return $this->configService->getBool($this->configService->get(self::CONFIG));
    }

    // What the browser is asked to make a key with: one the device finds by itself, so that signing in needs no address typed, those it already holds left out so none is added twice
    public function creationOptions(Request $request, UserInterface $user): string
    {
        $name = $user->getUserIdentifier();

        return $this->issue($request, self::SESSION_CREATION, PublicKeyCredentialCreationOptions::create(
            PublicKeyCredentialRpEntity::create('', $this->relyingPartyId($request)),
            PublicKeyCredentialUserEntity::create($name, $this->userHandle($user), $name),
            random_bytes(32),
            [
                PublicKeyCredentialParameters::create('public-key', Algorithms::COSE_ALGORITHM_ES256),
                PublicKeyCredentialParameters::create('public-key', Algorithms::COSE_ALGORITHM_RS256),
            ],
            AuthenticatorSelectionCriteria::create(
                userVerification: AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_REQUIRED,
                residentKey: AuthenticatorSelectionCriteria::RESIDENT_KEY_REQUIREMENT_REQUIRED,
            ),
            PublicKeyCredentialCreationOptions::ATTESTATION_CONVEYANCE_PREFERENCE_NONE,
            array_map(fn (Passkey $passkey) => $this->record($passkey)->getPublicKeyCredentialDescriptor(), $this->passkeyRepository->findByUser($user)),
            self::TTL * 1000,
        ));
    }

    // The device's key kept for the account, null when its answer is not the one asked for
    public function register(Request $request, UserInterface $user, string $answer, ?string $provider): ?Passkey
    {
        $options = $this->claim($request, self::SESSION_CREATION, PublicKeyCredentialCreationOptions::class);
        if (!$options instanceof PublicKeyCredentialCreationOptions || !hash_equals($this->userHandle($user), $options->user->id)) {
            return null;
        }

        // The answer is a visitor's own input: whatever the library finds wrong with it is a refusal, never an error page
        try {
            $response = $this->credential($answer)->response;
            if (!$response instanceof AuthenticatorAttestationResponse) {
                return null;
            }
            $record = AuthenticatorAttestationResponseValidator::create($this->ceremonies($request)->creationCeremony())->check($response, $options, $request->getHost());
        } catch (\Throwable) {
            return null;
        }

        $hash = self::hash($record->publicKeyCredentialId);
        if (null !== $this->passkeyRepository->findOneByCredentialHash($hash)) {
            return null;
        }

        $passkey = new Passkey()
            ->setUser($user)
            ->setCredentialHash($hash)
            ->setRecord($this->serializer()->serialize($record, 'json'))
            ->setLabel(self::deviceName((string) $request->headers->get('User-Agent')))
            ->setProvider(null === $provider ? null : mb_substr($provider, 0, 50))
        ;
        $this->entityManager->persist($passkey);
        $this->entityManager->flush();

        return $passkey;
    }

    // What the browser is asked to sign, naming no account: the device offers those it holds for this site
    public function requestOptions(Request $request): string
    {
        return $this->issue($request, self::SESSION_REQUEST, PublicKeyCredentialRequestOptions::create(
            random_bytes(32),
            $this->relyingPartyId($request),
            [],
            PublicKeyCredentialRequestOptions::USER_VERIFICATION_REQUIREMENT_REQUIRED,
            self::TTL * 1000,
        ));
    }

    // The key that signed the challenge, its account being the one to sign in, null when the answer proves nothing
    public function authenticate(Request $request, string $answer): ?Passkey
    {
        $options = $this->claim($request, self::SESSION_REQUEST, PublicKeyCredentialRequestOptions::class);
        if (!$options instanceof PublicKeyCredentialRequestOptions) {
            return null;
        }

        try {
            $credential = $this->credential($answer);
            $response = $credential->response;
            $passkey = $this->passkeyRepository->findOneByCredentialHash(self::hash($credential->rawId));
            if (!$response instanceof AuthenticatorAssertionResponse || null === $passkey) {
                return null;
            }
            $record = AuthenticatorAssertionResponseValidator::create($this->ceremonies($request)->requestCeremony())->check($this->record($passkey), $response, $options, $request->getHost(), null);
        } catch (\Throwable) {
            return null;
        }

        $passkey->setRecord($this->serializer()->serialize($record, 'json'))->setLastUse(new \DateTimeImmutable());
        $this->entityManager->flush();

        return $passkey;
    }

    // The device forgotten: its key opens nothing any more
    public function remove(Passkey $passkey): void
    {
        $this->entityManager->remove($passkey);
        $this->entityManager->flush();
    }

    // The options sent to the browser, kept in the session until its answer
    private function issue(Request $request, string $key, PublicKeyCredentialOptions $options): string
    {
        $json = $this->serializer()->serialize($options, 'json', [AbstractObjectNormalizer::SKIP_NULL_VALUES => true]);
        $request->getSession()->set($key, ['options' => $json, 'expires' => time() + self::TTL]);

        return $json;
    }

    // The options an answer is for, taken out of the session whatever comes next: a challenge is good for one try
    /** @param class-string<PublicKeyCredentialOptions> $class */
    private function claim(Request $request, string $key, string $class): ?PublicKeyCredentialOptions
    {
        $pending = $request->getSession()->remove($key);
        if (!\is_array($pending) || time() > (int) ($pending['expires'] ?? 0)) {
            return null;
        }

        // The library writes "rp.name" for the browsers, which require it, and deprecates reading it back
        $options = json_decode((string) ($pending['options'] ?? ''), true, flags: \JSON_THROW_ON_ERROR);
        unset($options['rp']['name']);

        return $this->serializer()->deserialize(json_encode($options, \JSON_THROW_ON_ERROR), $class, 'json');
    }

    // The steps of a ceremony, this very address being the only origin an answer may come from
    private function ceremonies(Request $request): CeremonyStepManagerFactory
    {
        $factory = new CeremonyStepManagerFactory();
        $factory->setAllowedOrigins([$request->getSchemeAndHttpHost()]);

        return $factory;
    }

    // The domain the keys are made for: the one of "site-url", shared with its subdomains, or the address being read where that is another (a local copy)
    private function relyingPartyId(Request $request): string
    {
        $host = $request->getHost();
        $siteHost = strtolower((string) parse_url((string) $this->siteUrlResolver->siteUrl(), \PHP_URL_HOST));

        return '' !== $siteHost && str_ends_with('.' . $host, '.' . $siteHost) ? $siteHost : $host;
    }

    // The account as the device knows it: stable, and saying nothing of who it is, the address being free to change
    private function userHandle(UserInterface $user): string
    {
        return hash_hmac('sha256', 'passkey-' . $user->getId(), $this->secret, true);
    }

    // The key kept for a device, as the library checks a signature with it
    private function record(Passkey $passkey): CredentialRecord
    {
        return $this->serializer()->deserialize((string) $passkey->getRecord(), CredentialRecord::class, 'json');
    }

    // The device's answer as the browser sent it
    private function credential(string $answer): PublicKeyCredential
    {
        return $this->serializer()->deserialize($answer, PublicKeyCredential::class, 'json');
    }

    // The library's own serializer, built when a ceremony needs it only
    private function serializer(): SerializerInterface
    {
        return $this->serializer ??= new WebauthnSerializerFactory(new AttestationStatementSupportManager([new NoneAttestationStatementSupport()]))->create();
    }

    // The id of a key as the unique index holds it
    private static function hash(string $credentialId): string
    {
        return hash('sha256', $credentialId);
    }

    // The device its browser says it is, null when it says none known
    private static function deviceName(string $userAgent): ?string
    {
        foreach (self::DEVICES as $needle => $name) {
            if (str_contains($userAgent, $needle)) {
                return $name;
            }
        }

        return null;
    }
}
