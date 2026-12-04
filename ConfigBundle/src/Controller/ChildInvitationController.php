<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Controller;

use c975L\ConfigBundle\Entity\Child;
use c975L\ConfigBundle\Repository\ChildInvitationRepository;
use c975L\ConfigBundle\Repository\ChildRepository;
use c975L\ConfigBundle\Security\ChildProfileLoader;
use c975L\ConfigBundle\Service\ChildInvitationService;
use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// A child followed by two parents: one invites the other from the profile, the other accepts from the link mailed to them, signed in with the address it was sent to
#[IsGranted('ROLE_USER')]
class ChildInvitationController extends AbstractController
{
    use ChildProfilesTrait;

    public function __construct(
        private readonly ChildProfileLoader $childProfileLoader,
        private readonly ChildInvitationService $invitationService,
        private readonly TranslatorInterface $translator,
        private readonly LocalizedUrlGenerator $localizedUrl,
    ) {
    }

    // The invitation sent to the address typed, refused for a malformed one or the parent's own, and past the invitations of a day
    #[Route('/{_locale}/account/children/{pseudo}/invite', name: 'config_child_invite_localized', requirements: ['_locale' => '%c975l_config.locales_pattern%', 'pseudo' => Child::PSEUDO_PATTERN], methods: ['POST'])]
    #[Route('/account/children/{pseudo}/invite', name: 'config_child_invite', requirements: ['pseudo' => Child::PSEUDO_PATTERN], methods: ['POST'])]
    public function invite(
        string $pseudo,
        Request $request,
        ChildRepository $childRepository,
        ValidatorInterface $validator,
        #[Autowire(service: 'limiter.c975l_child_invitation')]
        RateLimiterFactoryInterface $childInvitationLimiter,
    ): Response {
        $this->ensureChildProfiles($this->childProfileLoader);
        $parent = $this->parentAccount();
        $child = $childRepository->findOneByParentAndPseudo($parent, $pseudo) ?? throw $this->createNotFoundException();
        $email = trim((string) $request->request->get('email'));
        if (!$this->isCsrfTokenValid('child-invite-' . $child->getId(), (string) $request->request->get('_token'))) {
            return $this->redirect($this->localizedUrl->path('config_children'), Response::HTTP_SEE_OTHER);
        }

        $message = match (true) {
            0 < \count($validator->validate($email, [new Assert\NotBlank(), new Assert\Email(), new Assert\Length(max: 180)])), 0 === strcasecmp($email, $parent->getUserIdentifier()) => ['danger', 'text.child_invite_invalid'],
            !$childInvitationLimiter->create('user-' . $parent->getId())->consume()->isAccepted() => ['danger', 'text.child_invite_limit'],
            default => ['success', 'text.child_invited'],
        };
        if ('success' === $message[0]) {
            $this->invitationService->invite($child, $email, $parent);
        }
        $this->addFlash($message[0], $this->translator->trans($message[1], ['%email%' => $email], 'config'));

        return $this->redirect($this->localizedUrl->path('config_children'), Response::HTTP_SEE_OTHER);
    }

    // The link of an invitation: what it offers, then the profile attached to the account once confirmed, a link no longer valid, sent to another address or opened by a parent of the profile already saying so
    #[Route('/{_locale}/account/children/invitation/{token}', name: 'config_child_invitation_localized', requirements: ['_locale' => '%c975l_config.locales_pattern%', 'token' => '[a-f0-9]{64}'], methods: ['GET', 'POST'])]
    #[Route('/account/children/invitation/{token}', name: 'config_child_invitation', requirements: ['token' => '[a-f0-9]{64}'], methods: ['GET', 'POST'])]
    public function invitation(string $token, Request $request, ChildInvitationRepository $invitationRepository): Response
    {
        $this->ensureChildProfiles($this->childProfileLoader);
        $user = $this->parentAccount();
        $invitation = $invitationRepository->findByToken($token);
        $state = $this->invitationService->state($invitation, $user);

        if (null !== $invitation && ChildInvitationService::STATE_VALID === $state && $request->isMethod('POST') && $this->isCsrfTokenValid('child-invitation', (string) $request->request->get('_token'))) {
            $this->invitationService->accept($invitation, $user);
            $this->addFlash('success', $this->translator->trans('text.child_invitation_accepted', ['%pseudo%' => $invitation->getChild()?->getPseudo()], 'config'));

            return $this->redirect($this->localizedUrl->path('config_children'), Response::HTTP_SEE_OTHER);
        }

        return $this->render('@c975LConfig/account/child_invitation.html.twig', [
            'state' => $state,
            'child' => $invitation?->getChild(),
        ], new Response(status: ChildInvitationService::STATE_VALID === $state ? Response::HTTP_OK : Response::HTTP_NOT_FOUND));
    }
}
