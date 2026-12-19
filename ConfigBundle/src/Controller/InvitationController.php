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
use c975L\ConfigBundle\Entity\Invitation;
use c975L\ConfigBundle\Model\InvitationResolution;
use c975L\ConfigBundle\Repository\InvitationRepository;
use c975L\ConfigBundle\Service\InvitationAccepter;
use c975L\UiBundle\Form\FormSubmissionType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\RememberMeBadge;
use Symfony\Component\Security\Http\Util\TargetPathTrait;
use Symfony\Contracts\Translation\TranslatorInterface;

// Where the link of an invitation leads: opening it changes nothing, mail scanners following every link, and the button alone lets in
class InvitationController extends AbstractController
{
    use TargetPathTrait;

    public const string ROUTE = 'config_invitation';

    public const string CSRF_ID = 'config_invitation';

    public function __construct(
        private readonly InvitationAccepter $invitationAccepter,
        private readonly TranslatorInterface $translator,
        private readonly Security $security,
    ) {
    }

    // What the link offers whoever opens it, then the account opened or tied once the button is pressed
    #[Route('/{_locale}/invitation/{token}', name: self::ROUTE . '_localized', requirements: ['_locale' => '%c975l_config.locales_pattern%', 'token' => '[a-f0-9]{64}'], methods: ['GET', 'POST'])]
    #[Route('/invitation/{token}', name: self::ROUTE, requirements: ['token' => '[a-f0-9]{64}'], methods: ['GET', 'POST'])]
    public function invitation(string $token, Request $request, InvitationRepository $invitationRepository): Response
    {
        $invitation = $invitationRepository->findByToken($token);
        $user = $this->getUser();
        $state = $this->invitationAccepter->state($invitation, $user);

        if (null !== $invitation && InvitationAccepter::STATE_REGISTER === $state) {
            return $this->register($invitation, $request);
        }

        $pressed = $request->isMethod('POST') && $this->isCsrfTokenValid(self::CSRF_ID, (string) $request->request->get('_token'));
        if ($pressed && null !== $invitation && $user instanceof UserInterface && InvitationAccepter::STATE_ACCEPT === $state) {
            return $this->arrive($this->invitationAccepter->accept($invitation, $user), $request);
        }

        return $this->page($state, $invitation);
    }

    // The account opened with the password chosen, then signed in and kept so on this device
    private function register(Invitation $invitation, Request $request): Response
    {
        $form = $this->createForm(FormSubmissionType::class, null, ['fields' => $this->invitationAccepter->fields(), 'protections' => false]);
        $form->handleRequest($request);
        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->page(InvitationAccepter::STATE_REGISTER, $invitation, $form);
        }

        $resolution = $this->invitationAccepter->register($invitation, (array) $form->getData());
        if (null === $resolution->user) {
            return null === $resolution->redirect ? $this->page(InvitationAccepter::STATE_INVALID) : $this->redirect($resolution->redirect, Response::HTTP_SEE_OTHER);
        }

        // The page to arrive on goes through the session, as for any sign-in: what holds one on its way, such as the fingerprint offered, then knows it
        $firewall = $this->security->getFirewallConfig($request)?->getName() ?? 'main';
        $this->saveTargetPath($request->getSession(), $firewall, $resolution->redirect ?? $request->getBasePath() . '/');
        $response = $this->security->login($resolution->user, 'form_login', badges: [new RememberMeBadge()->enable()]);

        return $response ?? $this->arrive($resolution, $request);
    }

    // The account sent to the page it was invited for, or told that the link was used meanwhile
    private function arrive(InvitationResolution $resolution, Request $request): Response
    {
        if (null === $resolution->user) {
            return $this->page(InvitationAccepter::STATE_INVALID);
        }
        $this->addFlash('success', $this->translator->trans('text.invitation_accepted', [], 'config'));

        return $this->redirect($resolution->redirect ?? $request->getBasePath() . '/', Response::HTTP_SEE_OTHER);
    }

    // The page as the link stands, its address kept from the sites it links to as it lets in
    private function page(string $state, ?Invitation $invitation = null, ?FormInterface $form = null): Response
    {
        $status = match (true) {
            InvitationAccepter::STATE_INVALID === $state => Response::HTTP_NOT_FOUND,
            true === $form?->isSubmitted() => Response::HTTP_UNPROCESSABLE_ENTITY,
            default => Response::HTTP_OK,
        };

        return $this->render('@c975LConfig/security/invitation.html.twig', [
            'state' => $state,
            'email' => $invitation?->getEmail(),
            'form' => $form?->createView(),
        ], new Response(status: $status, headers: ['Referrer-Policy' => 'same-origin']));
    }
}
