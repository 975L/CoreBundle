<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Controller;

use c975L\ConfigBundle\Model\OAuthIdentity;
use c975L\ConfigBundle\Model\OAuthResolution;
use c975L\ConfigBundle\Security\OAuthLoginProviderInterface;
use c975L\ConfigBundle\Security\OAuthLoginProviderRegistry;
use c975L\ConfigBundle\Service\OAuthLoginClient;
use c975L\ConfigBundle\Service\OAuthUserResolver;
use c975L\UiBundle\Form\FormSubmissionType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// "Sign in with Google" or Apple and where it comes back to, one pair of routes for every provider OAuthLoginProviderRegistry holds. No custom authenticator: the account is logged in programmatically through Security::login(), which runs the firewall's own user checker on the way.
class OAuthLoginController extends AbstractController
{
    private const string SESSION_STATE_PREFIX = 'config_oauth_state_';

    private const string SESSION_REDIRECT = 'config_oauth_redirect';

    // The address a provider vouched for, waiting for the fields of the sign-up (see signUp()), and how long it waits
    private const string SESSION_SIGN_UP_PREFIX = 'config_oauth_sign_up_';

    private const int SIGN_UP_TTL = 900;

    // The name of the provider that opened the session ("Google"): its account may hold a password nobody knows, so AccountController offers no password change for it, and says how the member signed in
    public const string SESSION_OAUTH_LOGIN = 'config_oauth_login';

    public function __construct(
        private readonly OAuthLoginProviderRegistry $providerRegistry,
        private readonly OAuthLoginClient $oauthLoginClient,
        private readonly OAuthUserResolver $oauthUserResolver,
        private readonly TranslatorInterface $translator,
    ) {
    }

    // Sends the visitor to the provider's consent screen
    #[Route('/connect/{provider}', name: 'config_oauth_connect', methods: ['GET'])]
    public function connect(Request $request, string $provider): Response
    {
        $oauthProvider = $this->providerRegistry->get($provider);

        // Unknown provider and provider this site never configured answer the same 404: an url guessed for one that isn't enabled says no more than a typo does
        if (null === $oauthProvider) {
            throw $this->createNotFoundException();
        }

        if ($this->getUser()) {
            return $this->redirect($this->afterLoginUrl());
        }

        // Where the visitor was when they clicked, so they come back to it rather than to the home page - the order they just paid for, typically (see PaymentBundle's account invitation). Held in the session and never carried through the provider, which would take a tampered value straight to the callback
        $redirect = $this->relativePath($request->query->get('redirect'));
        if (null === $redirect) {
            $request->getSession()->remove(self::SESSION_REDIRECT);
        } else {
            $request->getSession()->set(self::SESSION_REDIRECT, $redirect);
        }

        // Held in the session and checked on the way back: without it the callback would accept a code obtained by anyone able to make the visitor's browser follow a link
        $state = bin2hex(random_bytes(16));
        $request->getSession()->set(self::SESSION_STATE_PREFIX . $oauthProvider->getKey(), $state);

        return $this->redirect($this->oauthLoginClient->getAuthorizationUrl(
            $oauthProvider,
            $this->redirectUri($oauthProvider->getKey()),
            $state,
        ));
    }

    // Where the provider sends the visitor back, code in hand
    #[Route('/connect/{provider}/check', name: 'config_oauth_check', methods: ['GET'])]
    public function check(Request $request, string $provider, Security $security): Response
    {
        $oauthProvider = $this->providerRegistry->get($provider);

        if (null === $oauthProvider) {
            throw $this->createNotFoundException();
        }

        $session = $request->getSession();
        $expected = $session->remove(self::SESSION_STATE_PREFIX . $oauthProvider->getKey());
        $code = $request->query->get('code');
        $state = $request->query->get('state');

        // Consumed whatever happens, a state being good for exactly one round trip, compared in constant time
        if (!is_string($expected) || !is_string($state) || !hash_equals($expected, $state) || !is_string($code)) {
            return $this->refuse('flash.oauth_login_failed');
        }

        $token = $this->oauthLoginClient->exchangeCodeForToken(
            $oauthProvider,
            $code,
            $this->redirectUri($oauthProvider->getKey()),
        );

        $identity = null === $token ? null : $oauthProvider->fetchIdentity($token);

        if (null === $identity) {
            return $this->refuse('flash.oauth_login_failed');
        }

        $resolution = $this->oauthUserResolver->resolve($identity);

        // The account is to be created once the application's own questions are answered, the vouched address kept in the session for that page alone
        if (OAuthResolution::REASON_SIGN_UP_PENDING === $resolution->reason) {
            $session->set(self::SESSION_SIGN_UP_PREFIX . $oauthProvider->getKey(), ['email' => $identity->email, 'at' => time()]);

            return $this->redirectToRoute('config_oauth_sign_up', ['provider' => $oauthProvider->getKey()]);
        }

        return $this->logIn($request, $resolution, $oauthProvider, $security);
    }

    // What the "register" Form asks a first sign-in before its account exists (a date of birth...), the address being the one the provider just vouched for
    #[Route('/connect/{provider}/sign-up', name: 'config_oauth_sign_up', methods: ['GET', 'POST'])]
    public function signUp(Request $request, string $provider, Security $security): Response
    {
        $oauthProvider = $this->providerRegistry->get($provider);
        if (null === $oauthProvider) {
            throw $this->createNotFoundException();
        }

        $email = $this->pendingEmail($request, $oauthProvider->getKey());
        $fields = $this->oauthUserResolver->signUpFields();
        if (null === $email || [] === $fields) {
            return $this->refuse('flash.oauth_login_failed');
        }

        $form = $this->createForm(FormSubmissionType::class, null, ['fields' => $fields, 'protections' => false]);
        $form->handleRequest($request);
        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->render('@c975LConfig/security/oauth_sign_up.html.twig', [
                'form' => $form->createView(),
                'provider' => $oauthProvider->getName(),
                'email' => $email,
            ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
        }

        $request->getSession()->remove(self::SESSION_SIGN_UP_PREFIX . $oauthProvider->getKey());
        $resolution = $this->oauthUserResolver->signUp(new OAuthIdentity($email, true), (array) $form->getData());

        return null === $resolution->redirect ? $this->logIn($request, $resolution, $oauthProvider, $security) : $this->redirect($resolution->redirect);
    }

    // The address waiting for its sign-up, null when none or when it waited too long
    private function pendingEmail(Request $request, string $provider): ?string
    {
        $pending = $request->getSession()->get(self::SESSION_SIGN_UP_PREFIX . $provider);
        if (!\is_array($pending) || !\is_string($pending['email'] ?? null) || time() - (int) ($pending['at'] ?? 0) > self::SIGN_UP_TTL) {
            return null;
        }

        return $pending['email'];
    }

    // Signs the account of a resolution in, or says why there is none
    private function logIn(Request $request, OAuthResolution $resolution, OAuthLoginProviderInterface $oauthProvider, Security $security): Response
    {
        $session = $request->getSession();

        // Nothing went wrong technically in any of these, so each is said plainly: an address the provider wouldn't vouch for, a site that isn't taking new accounts, an account this site has disabled, or one waiting for an administrator
        if (null === $resolution->user) {
            return $this->refuse(match ($resolution->reason) {
                OAuthResolution::REASON_REGISTRATION_CLOSED => 'flash.oauth_registration_closed',
                OAuthResolution::REASON_ACCOUNT_DISABLED => 'flash.oauth_account_disabled',
                OAuthResolution::REASON_APPROVAL_PENDING => 'flash.oauth_approval_pending',
                default => 'flash.oauth_email_not_verified',
            });
        }

        if ($resolution->passwordReset) {
            $this->addFlash('warning', $this->translator->trans('flash.oauth_password_reset', [], 'config'));
        }

        $redirect = $session->remove(self::SESSION_REDIRECT);
        $response = $security->login($resolution->user, 'form_login');
        $request->getSession()->set(self::SESSION_OAUTH_LOGIN, $oauthProvider->getName());

        // Where they clicked from wins over the firewall's own target path, which is where a form login would have gone. Read back through the same check as on the way in: a session can be written to by anything else running in the same app
        if (is_string($redirect) && null !== $this->relativePath($redirect)) {
            return $this->redirect($redirect);
        }

        // Whatever the success handler decided, the home page standing in when it has nothing to say
        return $response ?? $this->redirect($this->afterLoginUrl());
    }

    // Apple posts its answer from its own site, which brings no session cookie along (SameSite=Lax): it's sent straight on to this same address as a GET, a top-level navigation that carries the cookie and the state to check. Nothing here may touch the session, which would start a new one over the visitor's own
    #[Route('/connect/{provider}/check', name: 'config_oauth_check_posted', methods: ['POST'])]
    public function checkPosted(Request $request, string $provider): Response
    {
        return $this->redirectToRoute('config_oauth_check', ['provider' => $provider] + array_filter([
            'code' => $request->request->get('code'),
            'state' => $request->request->get('state'),
            'error' => $request->request->get('error'),
        ], is_string(...)), Response::HTTP_SEE_OTHER);
    }

    // The url the provider was told to come back to, which travels twice: providers check the code is traded for the very uri it was issued for
    private function redirectUri(string $provider): string
    {
        return $this->generateUrl('config_oauth_check', ['provider' => $provider], UrlGeneratorInterface::ABSOLUTE_URL);
    }

    // A path on this site and nothing else, or null, what is off it dropped rather than corrected: "//example.com" and "https://example.com" are what a browser follows off-site, some read a backslash as a slash, and one drops a tab or a line break out of a url, "/\t/example.com" reaching it as "//example.com"
    private function relativePath(mixed $path): ?string
    {
        if (!is_string($path) || !str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return null;
        }

        return str_contains($path, '\\') || 1 === preg_match('/[\x00-\x1F\x7F]/', $path) ? null : $path;
    }

    private function refuse(string $message): Response
    {
        $this->addFlash('danger', $this->translator->trans($message, [], 'config'));

        return $this->redirect($this->loginUrl());
    }

    // app_login belongs to the application (the scaffold's SecurityController), so it's asked for rather than assumed: a site that renamed it lands on its home page instead of on an exception
    private function loginUrl(): string
    {
        try {
            return $this->generateUrl('app_login');
        } catch (RouteNotFoundException) {
            return $this->afterLoginUrl();
        }
    }

    private function afterLoginUrl(): string
    {
        return '/';
    }
}
