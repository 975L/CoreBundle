<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Controller;

use c975L\ConfigBundle\Controller\ChildController;
use c975L\ConfigBundle\Entity\Child;
use c975L\ConfigBundle\Repository\AppTokenRepository;
use c975L\ConfigBundle\Repository\ChildRepository;
use c975L\ConfigBundle\Security\ChildProfileLoader;
use c975L\ConfigBundle\Service\ChildCreatedMailer;
use c975L\ConfigBundle\Service\ChildProfileSuggester;
use c975L\ConfigBundle\Service\LocalizedRouteNegotiator;
use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\ConfigBundle\Tests\Controller\Management\ControllerContainerTestTrait;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Contracts\Translation\TranslatorInterface;

// The parent's screens of the profiles run on their own, the repository and the member signed in stubbed
class ChildControllerTest extends TestCase
{
    use ControllerContainerTestTrait;

    private Session $session;

    // The parent who created a profile deletes it
    public function testTheCreatorDeletesTheProfile(): void
    {
        $parent = new UserStub();
        $child = new Child()->setParent($parent);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('remove')->with($child);

        $response = $this->controller($parent, $child, $entityManager)->delete('item-1', $this->post());

        $this->assertSame('/account/children', $response->headers->get('Location'));
        $this->assertSame(['text.child_deleted'], $this->session->getFlashBag()->get('success'));
    }

    // Another parent only stops following it, the profile staying with the first
    public function testAnotherParentDetachesItself(): void
    {
        $other = new UserStub('other@example.com');
        $child = new Child()->setParent(new UserStub())->addCoParent($other);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('remove');

        $this->controller($other, $child, $entityManager)->delete('item-1', $this->post());

        $this->assertFalse($child->hasParent($other));
        $this->assertSame(['text.child_detached'], $this->session->getFlashBag()->get('success'));
    }

    // A bad token deletes nothing
    public function testABadTokenDeletesNothing(): void
    {
        $parent = new UserStub();
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('remove');

        $response = $this->controller($parent, new Child()->setParent($parent), $entityManager, csrfValid: false)->delete('item-1', $this->post());

        $this->assertSame(Response::HTTP_SEE_OTHER, $response->getStatusCode());
    }

    // A profile the member does not follow answers 404, never telling it exists
    // A new password signs the child out of the app too
    public function testANewPasswordSignsTheChildOutOfTheApp(): void
    {
        $child = new Child()->setPseudo('item-1');
        $password = $this->createStub(FormInterface::class);
        $password->method('getData')->willReturn('NewPassword1');
        $form = $this->createStub(FormInterface::class);
        $form->method('isSubmitted')->willReturn(true);
        $form->method('isValid')->willReturn(true);
        $form->method('get')->willReturn($password);
        $formFactory = $this->createStub(FormFactoryInterface::class);
        $formFactory->method('create')->willReturn($form);
        $appTokenRepository = $this->createMock(AppTokenRepository::class);
        $appTokenRepository->expects($this->once())->method('deleteOfChild')->with($child);

        $response = $this->controller(new UserStub(), $child, appTokenRepository: $appTokenRepository, formFactory: $formFactory)->password('item-1', $this->post());

        $this->assertSame(Response::HTTP_SEE_OTHER, $response->getStatusCode());
    }

    // A profile created mails its summary to the parent, the site told too
    public function testACreatedProfileIsMailedToTheParent(): void
    {
        $parent = new UserStub();
        $password = $this->createStub(FormInterface::class);
        $password->method('get')->willReturnSelf();
        $password->method('getData')->willReturn('Password12');
        $form = $this->createStub(FormInterface::class);
        $form->method('isSubmitted')->willReturn(true);
        $form->method('isValid')->willReturn(true);
        $form->method('get')->willReturn($password);
        $formFactory = $this->createStub(FormFactoryInterface::class);
        $formFactory->method('create')->willReturn($form);
        $mailer = $this->createMock(ChildCreatedMailer::class);
        $mailer->expects($this->once())->method('send')->with($this->isInstanceOf(Child::class), $parent);

        $response = $this->controller($parent, null, formFactory: $formFactory, childCreatedMailer: $mailer)->index($this->post(), $this->createStub(LocalizedRouteNegotiator::class), new SiteLocales(['fr'], 'fr'));

        $this->assertSame(Response::HTTP_SEE_OTHER, $response->getStatusCode());
    }

    public function testAnotherAccountsProfileIsNotFound(): void
    {
        $this->expectException(NotFoundHttpException::class);
        $this->controller(new UserStub(), null)->password('item-1', new Request());
    }

    // A child signed in holds no parent's right
    public function testAChildIsRefused(): void
    {
        $this->expectException(AccessDeniedException::class);
        $this->controller(new Child(), null)->suggest(new Request());
    }

    // A site without the children's profiles answers 404
    public function testDisabledAnswersNotFound(): void
    {
        $this->expectException(NotFoundHttpException::class);
        $this->controller(new UserStub(), null, enabled: false)->suggest(new Request());
    }

    // A pseudo and a password offered in the language of the page
    public function testSuggest(): void
    {
        $response = $this->controller(new UserStub(), null)->suggest(new Request());

        $this->assertSame(['pseudo' => 'otter-calm-12', 'password' => 'OtterCalm12'], json_decode((string) $response->getContent(), true));
    }

    private function post(): Request
    {
        $request = new Request(request: ['_token' => 'token']);
        $request->setMethod('POST');

        return $request;
    }

    // The controller for the account signed in, the repository finding the profile given among those it follows
    private function controller(UserStub | Child $user, ?Child $child, ?EntityManagerInterface $entityManager = null, bool $enabled = true, bool $csrfValid = true, ?AppTokenRepository $appTokenRepository = null, ?FormFactoryInterface $formFactory = null, ?ChildCreatedMailer $childCreatedMailer = null): ChildController
    {
        $loader = $this->createStub(ChildProfileLoader::class);
        $loader->method('isEnabled')->willReturn($enabled);
        $repository = $this->createStub(ChildRepository::class);
        $repository->method('findOneByParentAndPseudo')->willReturn($child);
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);
        $suggester = $this->createStub(ChildProfileSuggester::class);
        $suggester->method('pseudo')->willReturn('otter-calm-12');
        $suggester->method('password')->willReturn('OtterCalm12');
        $localizedUrl = $this->createStub(LocalizedUrlGenerator::class);
        $localizedUrl->method('path')->willReturn('/account/children');
        $tokenStorage = new TokenStorage();
        $tokenStorage->setToken(new UsernamePasswordToken($user, 'main', $user->getRoles()));
        [$requestStack, $this->session] = $this->createRequestStackWithSession();

        $controller = new ChildController($loader, $repository, $entityManager ?? $this->createStub(EntityManagerInterface::class), $this->createStub(UserPasswordHasherInterface::class), $translator, $suggester, $localizedUrl, $appTokenRepository ?? $this->createStub(AppTokenRepository::class), $childCreatedMailer ?? $this->createStub(ChildCreatedMailer::class));
        $controller->setContainer($this->createContainer([
            'security.token_storage' => $tokenStorage,
            'security.csrf.token_manager' => $this->createCsrfTokenManager($csrfValid),
            'request_stack' => $requestStack,
            'form.factory' => $formFactory ?? $this->createStub(FormFactoryInterface::class),
        ]));

        return $controller;
    }
}
