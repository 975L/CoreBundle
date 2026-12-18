<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Controller;

use c975L\ConfigBundle\Security\ChildLoginState;
use c975L\ConfigBundle\Security\ChildProfileLoader;
use c975L\ConfigBundle\Security\SignUpTargetPath;
use c975L\ConfigBundle\Service\LocalizedRouteNegotiator;
use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\UiBundle\Twig\FormUrlExtension;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\CompoundLimiter;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\InvalidCsrfTokenException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\RememberMeBadge;

// The children's door: a child signs in alone with the pseudo and the password of the profile a parent created, kept signed in on their device; a parent arriving here creates their account and lands on the profiles. No custom authenticator, as for "Sign in with Google": the password is checked here, the attempts counted per pseudo and address (c975l_child_login) and per pseudo alone (c975l_child_login_pseudo), then the child signed in through Security::login(), which runs the firewall's own user checker, remember-me and success handler
class ChildLoginController extends AbstractController
{
    use ChildProfilesTrait;

    public const string CSRF_ID = 'config_child_login';

    // Posted by the form when it stands on the members' sign-in page (see the Security/Login component), where a refusal goes back to
    public const string FROM_LOGIN = '_from_login';

    // The minutes a child waits once too many passwords were wrong, the window of c975l_child_login
    private const int WAIT_MINUTES = 15;

    public function __construct(
        private readonly ChildProfileLoader $childProfileLoader,
        private readonly LocalizedRouteNegotiator $negotiator,
        private readonly LocalizedUrlGenerator $localizedUrl,
        private readonly SiteLocales $siteLocales,
        private readonly Security $security,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly EntityManagerInterface $entityManager,
        #[Autowire(service: 'limiter.c975l_child_login')]
        private readonly RateLimiterFactoryInterface $childLoginLimiter,
        #[Autowire(service: 'limiter.c975l_child_login_pseudo')]
        private readonly RateLimiterFactoryInterface $childPseudoLimiter,
        private readonly SignUpTargetPath $signUpTargetPath,
        private readonly ChildLoginState $childLoginState,
    ) {
    }

    // The form, then the child signed in once their pseudo and password are right
    #[Route('/{_locale}/kid-sign-in', name: 'config_child_login_localized', requirements: ['_locale' => '%c975l_config.locales_pattern%'], methods: ['GET', 'POST'])]
    #[Route('/kid-sign-in', name: 'config_child_login', methods: ['GET', 'POST'])]
    public function login(Request $request): Response
    {
        $this->ensureChildProfiles($this->childProfileLoader);
        if ($request->isMethod('POST')) {
            return $this->signIn($request);
        }

        $askedLanguage = $this->negotiator->redirectToAskedLanguage($request, $this->siteLocales->all(), 'config_child_login');

        return $this->negotiator->vary($request, $askedLanguage ?? $this->render('@c975LConfig/security/child_login.html.twig', [
            'state' => $this->childLoginState->take(),
        ]));
    }

    // The parent's way in from the children's door: the profiles kept as the page after sign-in (see SignUpTargetPath), then the same sign-up form as every member, a member already signed in going straight to them
    #[Route('/{_locale}/account/children/sign-up', name: 'config_child_sign_up_localized', requirements: ['_locale' => '%c975l_config.locales_pattern%'], methods: ['GET'])]
    #[Route('/account/children/sign-up', name: 'config_child_sign_up', methods: ['GET'])]
    public function signUp(Request $request, FormUrlExtension $formUrl): Response
    {
        $this->ensureChildProfiles($this->childProfileLoader);
        $children = $this->localizedUrl->path('config_children');
        if ($this->isGranted('ROLE_USER')) {
            return $this->redirect($children, Response::HTTP_SEE_OTHER);
        }

        $this->signUpTargetPath->keep($request, $children);

        return $this->redirect($formUrl->getFormUrl('register'), Response::HTTP_SEE_OTHER);
    }

    // The pseudo and the password checked, each attempt counted as the login_throttling of a firewall counts them, per pseudo and address then per pseudo alone, and the counts cleared once right, then the child signed in and sent where the firewall sends a member
    private function signIn(Request $request): Response
    {
        $pseudo = mb_strtolower(trim((string) $request->request->get('pseudo')));
        $limiter = new CompoundLimiter([
            $this->childLoginLimiter->create($pseudo . '-' . $request->getClientIp()),
            $this->childPseudoLimiter->create($pseudo),
        ]);
        $child = $this->childProfileLoader->byPseudo($pseudo);

        $error = match (true) {
            !$this->isCsrfTokenValid(self::CSRF_ID, (string) $request->request->get('_csrf_token')) => new InvalidCsrfTokenException('Invalid CSRF token.'),
            !$limiter->consume()->isAccepted() => new TooManyLoginAttemptsAuthenticationException(self::WAIT_MINUTES),
            null === $child || !$this->hasher->isPasswordValid($child, (string) $request->request->get('password')) => new BadCredentialsException('Invalid credentials.'),
            default => null,
        };
        if (null !== $error) {
            return $this->refuse($request, $pseudo, $error);
        }

        $limiter->reset();
        $child->setLastLogin(new \DateTimeImmutable());
        $this->entityManager->flush();

        return $this->security->login($child, 'form_login', badges: [new RememberMeBadge()->enable()]) ?? $this->redirect($request->getBasePath() . '/');
    }

    // Back to the page the form was sent from, with the pseudo typed and why it was refused, the page asked for before signing in kept along
    private function refuse(Request $request, string $pseudo, AuthenticationException $error): Response
    {
        $this->childLoginState->keep($request->getSession(), $pseudo, $error);
        $target = (string) $request->request->get('_target_path');
        $parameters = '' === $target ? [] : ['_target_path' => $target];

        return $this->redirect($request->request->has(self::FROM_LOGIN)
            ? $this->generateUrl('app_login', $parameters)
            : $this->localizedUrl->path('config_child_login', $parameters), Response::HTTP_SEE_OTHER);
    }
}
