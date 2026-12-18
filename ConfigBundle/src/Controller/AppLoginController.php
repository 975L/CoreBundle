<?php

/*
 * (c) 2026: 975L
 * (c) 2026: Laurent Marquet
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Controller;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Entity\Child;
use c975L\ConfigBundle\Model\OAuthResolution;
use c975L\ConfigBundle\Security\ChildAuthenticator;
use c975L\ConfigBundle\Security\LoginCode;
use c975L\ConfigBundle\Security\MemberAuthenticator;
use c975L\ConfigBundle\Security\NativeLoginProviderInterface;
use c975L\ConfigBundle\Security\OAuthLoginProviderRegistry;
use c975L\ConfigBundle\Service\AppLoginOffer;
use c975L\ConfigBundle\Service\AppTokenManager;
use c975L\ConfigBundle\Service\LastLoginRecorder;
use c975L\ConfigBundle\Service\NativeIdentityVerifier;
use c975L\ConfigBundle\Service\OAuthUserResolver;
use c975L\ConfigBundle\Service\OneTimeStore;
use c975L\ConfigBundle\Service\PasskeyManager;
use c975L\ConfigBundle\Service\PasskeyNotifier;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Contracts\Translation\TranslatorInterface;

// Signing in from the site's own app, in its own screens: the same ways as on the site (password, child's pseudo, Google, Apple, passkey), each answering the token the app sends from then on (see AppTokenManager). No session and no cookie, so nothing for another site to ride. What only a page of the site can ask (an admin's emailed code, the questions of a first sign-up) is answered "browser": the app then opens /app/connect, as it does for a way its phone does not have
class AppLoginController extends AbstractController
{
    // The right to add a passkey, given by a sign-in and not by the token: a phone stolen unlocked adds no key to the account
    private const string GRANT = 'passkey_grant';

    // How long the member has to say yes to it, in seconds
    private const int GRANT_TTL = 900;

    public function __construct(
        private readonly AppTokenManager $appTokenManager,
        private readonly PasskeyManager $passkeyManager,
        private readonly OneTimeStore $oneTimeStore,
        private readonly MemberAuthenticator $memberAuthenticator,
        private readonly LastLoginRecorder $lastLoginRecorder,
        private readonly TranslatorInterface $translator,
    ) {
    }

    // The ways this site offers, for the app to show no button that would fail
    #[Route('/app/api/login', name: 'config_app_login_offer', methods: ['GET'])]
    public function offer(Request $request, AppLoginOffer $offer): Response
    {
        $this->denyUnlessOffered();

        return self::private($offer->describe($request));
    }

    // A member's address and password
    #[Route('/app/api/login/password', name: 'config_app_login_password', methods: ['POST'])]
    public function password(Request $request, LoginCode $loginCode): Response
    {
        $this->denyUnlessOffered();
        $body = self::body($request);

        try {
            $user = $this->memberAuthenticator->authenticate(self::text($body, 'email'), self::text($body, 'password'), $request->getClientIp());
        } catch (AuthenticationException $exception) {
            return $this->refuseFor($exception);
        }

        // The code mailed to an admin is typed on the site, whose trusted browsers are known
        if ($loginCode->isRequired(new UsernamePasswordToken($user, 'main', $user->getRoles()))) {
            return self::browser();
        }

        return $this->open($user, $body);
    }

    // A child's pseudo and password
    #[Route('/app/api/login/child', name: 'config_app_login_child', methods: ['POST'])]
    public function child(Request $request, ChildAuthenticator $childAuthenticator): Response
    {
        $this->denyUnlessOffered();
        $body = self::body($request);

        try {
            return $this->open($childAuthenticator->authenticate(self::text($body, 'pseudo'), self::text($body, 'password'), $request->getClientIp()), $body);
        } catch (AuthenticationException $exception) {
            return $this->refuseFor($exception);
        }
    }

    // What the app hands Google or Apple before opening their window
    #[Route('/app/api/login/nonce', name: 'config_app_login_nonce', methods: ['POST'])]
    public function nonce(NativeIdentityVerifier $verifier): Response
    {
        $this->denyUnlessOffered();

        return self::private(['nonce' => $verifier->nonce()]);
    }

    // The id_token their window handed the app, its account found or created as on the site
    #[Route('/app/api/login/provider/{key}', name: 'config_app_login_provider', requirements: ['key' => '[a-z]+'], methods: ['POST'])]
    public function provider(string $key, Request $request, OAuthLoginProviderRegistry $registry, NativeIdentityVerifier $verifier, OAuthUserResolver $resolver): Response
    {
        $this->denyUnlessOffered();
        $provider = $registry->get($key);
        if (!$provider instanceof NativeLoginProviderInterface || [] === $provider->getNativeAudiences()) {
            throw $this->createNotFoundException();
        }

        $body = self::body($request);
        $identity = $verifier->verify($provider, self::text($body, 'token'));
        if (null === $identity) {
            return $this->refuse('flash.oauth_login_failed');
        }

        $resolution = $resolver->resolve($identity);
        if (OAuthResolution::REASON_SIGN_UP_PENDING === $resolution->reason || null !== $resolution->redirect) {
            return self::browser();
        }

        if (null === $resolution->user) {
            return $this->refuse($resolution->refusalMessage());
        }

        // The site's own user checker, which Security::login() asks on the web
        try {
            $this->memberAuthenticator->check($resolution->user);
        } catch (AuthenticationException $exception) {
            return $this->refuseFor($exception);
        }

        return $this->open($resolution->user, $body, $provider->getName(), notice: $resolution->passwordReset ? 'flash.oauth_password_reset' : null);
    }

    // The challenge the phone signs with a key it holds for this site
    #[Route('/app/api/login/passkey/options', name: 'config_app_login_passkey_options', methods: ['POST'])]
    public function passkeyOptions(Request $request): Response
    {
        $this->denyUnlessPasskeys();

        return self::encoded($this->passkeyManager->requestOptions($request, true));
    }

    // The signed challenge, the account of its key signed in
    #[Route('/app/api/login/passkey', name: 'config_app_login_passkey', methods: ['POST'])]
    public function passkey(Request $request): Response
    {
        $this->denyUnlessPasskeys();
        $body = self::body($request);

        $user = $this->passkeyManager->authenticate($request, self::answer($body), true)?->getUser();
        if (null === $user) {
            return $this->refuse('text.passkey_unknown');
        }

        try {
            $this->memberAuthenticator->check($user);
        } catch (AuthenticationException $exception) {
            return $this->refuseFor($exception);
        }

        return $this->open($user, $body, grant: false);
    }

    // What the phone makes its key with, for the member who just signed in
    #[Route('/app/api/passkey/options', name: 'config_app_passkey_options', methods: ['POST'])]
    public function addOptions(Request $request): Response
    {
        $this->denyUnlessPasskeys();
        $member = $this->member();
        if (null === $this->granted($this->oneTimeStore->read(self::GRANT, self::text(self::body($request), 'grant')), $member)) {
            return $this->refuse('text.passkey_failed');
        }

        return self::encoded($this->passkeyManager->creationOptions($request, $member, true));
    }

    // The phone added, and the member told by email as from the site
    #[Route('/app/api/passkey', name: 'config_app_passkey_add', methods: ['POST'])]
    public function add(Request $request, PasskeyNotifier $notifier): Response
    {
        $this->denyUnlessPasskeys();
        $member = $this->member();
        $body = self::body($request);
        $grant = $this->granted($this->oneTimeStore->take(self::GRANT, self::text($body, 'grant')), $member);

        if (null === $grant || null === $this->passkeyManager->register($request, $member, self::answer($body), $grant['provider'], self::text($body, 'device'))) {
            return $this->refuse('text.passkey_failed');
        }
        $notifier->notifyAdded($member);

        return new Response(null, Response::HTTP_NO_CONTENT);
    }

    // The app connected to the account, whether this phone may be offered a passkey, and what the member has to be told first
    /** @param array<string, mixed> $body */
    private function open(UserInterface | Child $holder, array $body, ?string $provider = null, bool $grant = true, ?string $notice = null): Response
    {
        $this->lastLoginRecorder->record($holder);
        $child = $holder instanceof Child;

        return self::private([
            'token' => $this->appTokenManager->open($holder, self::text($body, 'label')),
            'identifier' => $holder->getUserIdentifier(),
            'child' => $child,
            'notice' => null === $notice ? null : $this->translator->trans($notice, [], 'config'),
            'passkey' => !$grant || $child || !$this->passkeyManager->isEnabled() ? null : $this->oneTimeStore->keep(
                self::GRANT,
                json_encode(['user' => $holder->getId(), 'provider' => $provider], \JSON_THROW_ON_ERROR),
                self::GRANT_TTL
            ),
        ]);
    }

    // The grant when it was given to this very account
    /** @return array{provider: ?string}|null */
    private function granted(?string $grant, UserInterface $member): ?array
    {
        $grant = null === $grant ? null : json_decode($grant, true);

        return \is_array($grant) && $member->getId() === $grant['user'] ? ['provider' => $grant['provider']] : null;
    }

    // The member the app's token opens, a child's profile holding no key
    private function member(): UserInterface
    {
        $user = $this->getUser();

        return $user instanceof UserInterface ? $user : throw $this->createAccessDeniedException();
    }

    // A site naming no scheme has no app (see AppConnectController)
    private function denyUnlessOffered(): void
    {
        if ([] === $this->appTokenManager->schemes()) {
            throw $this->createNotFoundException();
        }
    }

    private function denyUnlessPasskeys(): void
    {
        $this->denyUnlessOffered();
        if (!$this->passkeyManager->isEnabled()) {
            throw $this->createNotFoundException();
        }
    }

    // What the phone's passkey window answered, as the library reads it
    /** @param array<string, mixed> $body */
    private static function answer(array $body): string
    {
        return json_encode($body['credential'] ?? null, \JSON_THROW_ON_ERROR);
    }

    /** @return array<string, mixed> */
    private static function body(Request $request): array
    {
        try {
            return $request->toArray();
        } catch (JsonException) {
            return [];
        }
    }

    /** @param array<string, mixed> $body */
    private static function text(array $body, string $key): string
    {
        $value = $body[$key] ?? null;

        return \is_string($value) ? $value : '';
    }

    // To be gone on with on the site, in the browser
    private static function browser(): JsonResponse
    {
        return new JsonResponse(['error' => 'browser'], Response::HTTP_CONFLICT);
    }

    // The reason a firewall would have given, in the language the app speaks
    private function refuseFor(AuthenticationException $exception): JsonResponse
    {
        return new JsonResponse(['error' => 'refused', 'message' => $this->translator->trans($exception->getMessageKey(), $exception->getMessageData(), 'security')], Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    private function refuse(string $message): JsonResponse
    {
        return new JsonResponse(['error' => 'refused', 'message' => $this->translator->trans($message, [], 'config')], Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    // Kept by nothing on the way: a token, a nonce or a grant is one member's alone
    /** @param array<string, mixed> $content */
    private static function private(array $content): JsonResponse
    {
        return new JsonResponse($content, headers: ['Cache-Control' => 'no-store']);
    }

    private static function encoded(string $json): JsonResponse
    {
        return new JsonResponse($json, Response::HTTP_OK, ['Cache-Control' => 'no-store'], true);
    }
}
