<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Controller;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Repository\PasskeyRepository;
use c975L\ConfigBundle\Security\PasskeyOffer;
use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\ConfigBundle\Service\PasskeyManager;
use c975L\ConfigBundle\Service\PasskeyNotifier;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccountStatusException;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

// Signing in with a fingerprint or a face, and the devices it is done from (see PasskeyManager). No custom authenticator, as for "Sign in with Google": the key proves the account, then Security::login() runs the firewall's own user checker. Everything answers 404 while "login-passkeys" is off
class PasskeyController extends AbstractController
{
    public const string CSRF_ID = 'config_passkey';

    public function __construct(
        private readonly PasskeyManager $passkeyManager,
        private readonly TranslatorInterface $translator,
    ) {
    }

    // The challenge a device signs to sign in
    #[Route('/passkey/login/options', name: 'config_passkey_login_options', methods: ['POST'])]
    public function loginOptions(Request $request): Response
    {
        $this->ensureLoginCall($request);

        return self::options($this->passkeyManager->requestOptions($request));
    }

    // The signed challenge: the account of its key signed in, and the page to go to answered
    #[Route('/passkey/login', name: 'config_passkey_login', methods: ['POST'])]
    public function login(Request $request, Security $security): Response
    {
        $this->ensureLoginCall($request);

        $passkey = $this->passkeyManager->authenticate($request, $request->getContent());
        $user = $passkey?->getUser();
        if (null === $passkey || null === $user) {
            return $this->refuse('text.passkey_unknown');
        }

        try {
            $response = $security->login($user, 'form_login');
        } catch (AccountStatusException $exception) {
            return new JsonResponse(['error' => $this->translator->trans($exception->getMessageKey(), $exception->getMessageData(), 'security')], Response::HTTP_FORBIDDEN);
        }

        // The account's password may be known to nobody: said as the provider's own sign-in says it, so the member's page asks for none
        if (null !== $passkey->getProvider()) {
            $request->getSession()->set(OAuthLoginController::SESSION_OAUTH_LOGIN, $passkey->getProvider());
        }

        return new JsonResponse(['redirect' => $response?->headers->get('Location') ?? $request->getBasePath() . '/']);
    }

    // What a member's device makes its key with. A remembered session reads the account, it adds no way into it
    #[IsGranted('ROLE_USER')]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    #[Route('/account/passkeys/options', name: 'config_passkey_add_options', methods: ['POST'])]
    public function addOptions(Request $request): Response
    {
        $this->ensureCall($request);

        return self::options($this->passkeyManager->creationOptions($request, $this->member()));
    }

    // The device added and the member told by email, then sent on to the page they were going to when it was offered after signing in
    #[IsGranted('ROLE_USER')]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    #[Route('/account/passkeys', name: 'config_passkey_add', methods: ['POST'])]
    public function add(Request $request, PasskeyNotifier $notifier, PasskeyOffer $offer, LocalizedUrlGenerator $localizedUrl): Response
    {
        $this->ensureCall($request);

        $member = $this->member();
        $provider = $request->getSession()->get(OAuthLoginController::SESSION_OAUTH_LOGIN);
        if (null === $this->passkeyManager->register($request, $member, $request->getContent(), \is_string($provider) ? $provider : null)) {
            return $this->refuse('text.passkey_failed');
        }

        $notifier->notifyAdded($member);
        $this->addFlash('success', $this->translator->trans('text.passkey_added', [], 'config'));

        return new JsonResponse(['redirect' => $offer->finish($request->getSession()) ?? $localizedUrl->path('config_account')]);
    }

    // A device forgotten from the member's page
    #[IsGranted('ROLE_USER')]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    #[Route('/account/passkeys/{id}/delete', name: 'config_passkey_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(int $id, Request $request, PasskeyRepository $passkeyRepository, LocalizedUrlGenerator $localizedUrl): Response
    {
        $this->ensureEnabled();

        $passkey = $passkeyRepository->findOneByUserAndId($this->member(), $id) ?? throw $this->createNotFoundException();
        if ($this->isCsrfTokenValid(self::CSRF_ID, (string) $request->request->get('_token'))) {
            $this->passkeyManager->remove($passkey);
            $this->addFlash('success', $this->translator->trans('text.passkey_removed', [], 'config'));
        }

        return $this->redirect($localizedUrl->path('config_account'), Response::HTTP_SEE_OTHER);
    }

    // Offered once on a device after signing in with a password: "yes" goes through add(), "later" is posted here and not asked again on it
    #[IsGranted('ROLE_USER')]
    #[Route('/passkey/offer', name: PasskeyOffer::ROUTE, methods: ['GET', 'POST'])]
    public function offer(Request $request, PasskeyOffer $offer): Response
    {
        $this->ensureEnabled();

        if (!$request->isMethod('POST') || !$this->isCsrfTokenValid(self::CSRF_ID, (string) $request->request->get('_token'))) {
            return $this->render('@c975LConfig/security/passkey_offer.html.twig');
        }

        $response = $this->redirect($offer->finish($request->getSession()) ?? $request->getBasePath() . '/', Response::HTTP_SEE_OTHER);
        $response->headers->setCookie($offer->cookie($request));

        return $response;
    }

    // A visitor's call carries no token, which would start a session on every sign-in page shown: JSON is what another site's form cannot send, and the key signs for this origin only
    private function ensureLoginCall(Request $request): void
    {
        $this->ensureEnabled();

        if ('json' !== $request->getContentTypeFormat()) {
            throw $this->createAccessDeniedException();
        }
    }

    // A member's call from the site's own script only, another site being unable to read the token it carries
    private function ensureCall(Request $request): void
    {
        $this->ensureEnabled();

        if (!$this->isCsrfTokenValid(self::CSRF_ID, (string) $request->headers->get('X-CSRF-Token'))) {
            throw $this->createAccessDeniedException();
        }
    }

    // 404 while the site does not offer it, its table perhaps not even there
    private function ensureEnabled(): void
    {
        if (!$this->passkeyManager->isEnabled()) {
            throw $this->createNotFoundException();
        }
    }

    // The member signed in, a child's profile holding no key
    private function member(): UserInterface
    {
        $user = $this->getUser();

        return $user instanceof UserInterface ? $user : throw $this->createAccessDeniedException();
    }

    // A refusal the script shows as it is, in the visitor's language
    private function refuse(string $message): JsonResponse
    {
        return new JsonResponse(['error' => $this->translator->trans($message, [], 'config')], Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    // A challenge is one visitor's alone, kept by nothing on the way
    private static function options(string $json): JsonResponse
    {
        return new JsonResponse($json, Response::HTTP_OK, ['Cache-Control' => 'no-store'], true);
    }
}
