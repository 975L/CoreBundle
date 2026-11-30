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
use c975L\ConfigBundle\Service\AccountApprover;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\IsSignatureValid;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Contracts\Translation\TranslatorInterface;

// The button of the email telling an administrator that someone asks for an account: signed, so that its address cannot be made up, and behind the administrators' role, so that an email passed on lets nobody else in. It opens a page naming the account, whose button posts, a GET writing nothing
class AccountApprovalController extends AbstractController
{
    public const string CSRF_TOKEN = 'account_approve';

    public function __construct(
        private readonly AccountApprover $accountApprover,
        private readonly ConfigServiceInterface $configService,
        private readonly EntityManagerInterface $entityManager,
        private readonly TranslatorInterface $translator,
    ) {
    }

    // APPROVE - an administrator not signed in is sent to the login form, then brought back here
    #[IsSignatureValid]
    #[Route(
        path: '/account/approve/{id}',
        name: AccountApprover::ROUTE,
        requirements: ['id' => Requirement::DIGITS],
        methods: ['GET', 'POST']
    )]
    public function approve(Request $request, int $id): Response
    {
        $this->denyAccessUnlessGranted((string) $this->configService->get('site-role-admin'));
        $user = $this->entityManager->getRepository(UserInterface::class)->find($id);
        if (!$user instanceof UserInterface) {
            throw $this->createNotFoundException();
        }

        $approval = $this->accountApprover->approval($user);
        if (null !== $approval && $approval->isPending() && !($request->isMethod('POST') && $this->isCsrfTokenValid(self::CSRF_TOKEN, $request->request->getString('_token')))) {
            return $this->render('@c975LConfig/account/approve.html.twig', ['email' => $user->getUserIdentifier(), 'name' => $approval->getName()]);
        }

        $approved = $this->accountApprover->approve($user);
        $this->addFlash($approved ? 'success' : 'info', $this->translator->trans($approved ? 'flash.account_approved' : 'flash.account_already_approved', ['%email%' => htmlspecialchars($user->getUserIdentifier())], 'config'));

        return $this->redirectToRoute('management');
    }
}
