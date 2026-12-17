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
use c975L\ConfigBundle\Form\Type\ChildPasswordType;
use c975L\ConfigBundle\Form\Type\ChildType;
use c975L\ConfigBundle\Repository\AppTokenRepository;
use c975L\ConfigBundle\Repository\ChildRepository;
use c975L\ConfigBundle\Security\ChildProfileLoader;
use c975L\ConfigBundle\Service\ChildCreatedMailer;
use c975L\ConfigBundle\Service\ChildProfileSuggester;
use c975L\ConfigBundle\Service\LocalizedRouteNegotiator;
use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\ConfigBundle\Service\SiteLocales;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

// The profiles of a parent's children under 15, from their account: created with a pseudo and a password the parent chooses, which the child signs in with on their own, the password changed, the profile deleted with what the site keeps of it; the consent the law asks of a parent below that age is this very gesture
#[IsGranted('ROLE_USER')]
class ChildController extends AbstractController
{
    use ChildProfilesTrait;

    public function __construct(
        private readonly ChildProfileLoader $childProfileLoader,
        private readonly ChildRepository $childRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly TranslatorInterface $translator,
        private readonly ChildProfileSuggester $suggester,
        private readonly LocalizedUrlGenerator $localizedUrl,
        private readonly AppTokenRepository $appTokenRepository,
        private readonly ChildCreatedMailer $childCreatedMailer,
    ) {
    }

    // The profiles of the member, and the form creating one
    #[Route('/{_locale}/account/children', name: 'config_children_localized', requirements: ['_locale' => '%c975l_config.locales_pattern%'], methods: ['GET', 'POST'])]
    #[Route('/account/children', name: 'config_children', methods: ['GET', 'POST'])]
    public function index(Request $request, LocalizedRouteNegotiator $negotiator, SiteLocales $siteLocales): Response
    {
        $this->ensureChildProfiles($this->childProfileLoader);
        $askedLanguage = $request->isMethod('GET') ? $negotiator->redirectToAskedLanguage($request, $siteLocales->all(), 'config_children') : null;
        if (null !== $askedLanguage) {
            return $negotiator->vary($request, $askedLanguage);
        }

        // A pseudo offered in the language of the page, the parent free to change it; a submitted form keeps the one typed
        $parent = $this->parentAccount();
        $child = new Child();
        if (!$request->isMethod('POST')) {
            $child->setPseudo($this->suggester->pseudo($request->getLocale()));
        }
        $form = $this->createForm(ChildType::class, $child);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $child->setParent($parent)->setCreation(new \DateTimeImmutable());
            $this->setPassword($child, (string) $form->get('password')->get('password')->getData());
            $this->entityManager->persist($child);
            $this->entityManager->flush();
            $this->childCreatedMailer->send($child, $parent);

            return $this->back('text.child_created');
        }

        return $negotiator->vary($request, $this->render('@c975LConfig/account/children.html.twig', [
            'children' => $this->childRepository->findByParent($parent),
            'form' => $form,
        ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK)));
    }

    // Another pseudo and a password to offer, for the buttons of the forms drawing them again (the "ui-suggest" controller of UiBundle)
    #[Route('/{_locale}/account/children/suggestion', name: 'config_children_suggest_localized', requirements: ['_locale' => '%c975l_config.locales_pattern%'], methods: ['GET'])]
    #[Route('/account/children/suggestion', name: 'config_children_suggest', methods: ['GET'])]
    public function suggest(Request $request): JsonResponse
    {
        $this->ensureChildProfiles($this->childProfileLoader);
        $this->parentAccount();

        return $this->json([
            'pseudo' => $this->suggester->pseudo($request->getLocale()),
            'password' => $this->suggester->password($request->getLocale()),
        ]);
    }

    // A new password for a profile, the child signed out of their devices and of the app until they type it
    #[Route('/{_locale}/account/children/{pseudo}/password', name: 'config_child_password_localized', requirements: ['_locale' => '%c975l_config.locales_pattern%', 'pseudo' => Child::PSEUDO_PATTERN], methods: ['GET', 'POST'])]
    #[Route('/account/children/{pseudo}/password', name: 'config_child_password', requirements: ['pseudo' => Child::PSEUDO_PATTERN], methods: ['GET', 'POST'])]
    public function password(string $pseudo, Request $request): Response
    {
        $this->ensureChildProfiles($this->childProfileLoader);
        $child = $this->owned($pseudo);
        $form = $this->createForm(ChildPasswordType::class);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->setPassword($child, (string) $form->get('password')->getData());
            $this->entityManager->flush();
            $this->appTokenRepository->deleteOfChild($child);

            return $this->back('text.child_password_changed');
        }

        return $this->render('@c975LConfig/account/child_password.html.twig', [
            'child' => $child,
            'form' => $form,
        ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    // A profile deleted by the parent who created it, what the site keeps of it with it, or taken off the account of another parent following it, the profile staying with the first
    #[Route('/{_locale}/account/children/{pseudo}/delete', name: 'config_child_delete_localized', requirements: ['_locale' => '%c975l_config.locales_pattern%', 'pseudo' => Child::PSEUDO_PATTERN], methods: ['POST'])]
    #[Route('/account/children/{pseudo}/delete', name: 'config_child_delete', requirements: ['pseudo' => Child::PSEUDO_PATTERN], methods: ['POST'])]
    public function delete(string $pseudo, Request $request): Response
    {
        $this->ensureChildProfiles($this->childProfileLoader);
        $child = $this->owned($pseudo);
        if (!$this->isCsrfTokenValid('child-delete-' . $child->getId(), (string) $request->request->get('_token'))) {
            return $this->redirect($this->localizedUrl->path('config_children'), Response::HTTP_SEE_OTHER);
        }

        $parent = $this->parentAccount();
        $created = $child->getParent() === $parent;
        $created ? $this->entityManager->remove($child) : $child->removeCoParent($parent);
        $this->entityManager->flush();

        return $this->back($created ? 'text.child_deleted' : 'text.child_detached');
    }

    // The password of a profile, hashed
    private function setPassword(Child $child, string $password): void
    {
        $child->setCode($this->hasher->hashPassword($child, $password));
    }

    // A profile the member follows by its pseudo, a 404 for anybody else's so that their existence is never told
    private function owned(string $pseudo): Child
    {
        return $this->childRepository->findOneByParentAndPseudo($this->parentAccount(), $pseudo) ?? throw $this->createNotFoundException();
    }

    // Back to the profiles, saying what was done
    private function back(string $message): Response
    {
        $this->addFlash('success', $this->translator->trans($message, [], 'config'));

        return $this->redirect($this->localizedUrl->path('config_children'), Response::HTTP_SEE_OTHER);
    }
}
