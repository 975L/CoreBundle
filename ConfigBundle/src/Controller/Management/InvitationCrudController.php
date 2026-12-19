<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Controller\Management;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Entity\Invitation;
use c975L\ConfigBundle\Management\EasyAdminActionHelper;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\InvitationSender;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

use function Symfony\Component\Translation\t;

// The invitations waiting for an answer: one made is mailed at once, sent again from its row, and deleting it cancels its link; one accepted leaves the list. Another bundle opens "new" with "target" and "reference" in the query string (see InvitationTargetInterface)
class InvitationCrudController extends AbstractCrudController
{
    private const string RESEND_CSRF_TOKEN = 'invitation_resend';

    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly InvitationSender $invitationSender,
        private readonly TranslatorInterface $translator,
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Invitation::class;
    }

    // An invitation tied to what the address names, one leading to nothing answering 404
    #[\Override]
    public function createEntity(string $entityFqcn): Invitation
    {
        $query = $this->container->get('request_stack')->getCurrentRequest()?->query;
        $invitation = $this->invitationSender->prepare($query?->get('target'), $query?->get('reference')) ?? throw $this->createNotFoundException();
        $user = $this->getUser();

        return $invitation->setInvitedBy($user instanceof UserInterface ? $user : null);
    }

    // Kept and mailed by the one service that draws its link
    #[\Override]
    public function persistEntity(EntityManagerInterface $entityManager, mixed $entityInstance): void
    {
        $this->send($entityInstance);
    }

    #[\Override]
    public function configureFields(string $pageName): iterable
    {
        yield EmailField::new('email')
            ->setLabel(t('label.invitation_email', [], 'config'));
        yield TextField::new('subject')
            ->setLabel(t('label.invitation_for', [], 'config'))
            ->setFormTypeOption('disabled', true);
        yield TextField::new('invitedBy')
            ->setLabel(t('label.invitation_invited_by', [], 'config'))
            ->formatValue(static fn (mixed $value): ?string => $value instanceof UserInterface ? $value->getUserIdentifier() : null)
            ->hideOnForm();
        yield DateTimeField::new('creation')
            ->setLabel(t('label.invitation_creation', [], 'config'))
            ->hideOnForm();
        yield DateTimeField::new('expiresAt')
            ->setLabel(t('label.invitation_expires_at', [], 'config'))
            ->hideOnForm();
    }

    #[\Override]
    public function configureActions(Actions $actions): Actions
    {
        $role = $this->configService->get('site-role-admin');
        $resendAction = Action::new('resend', t('action.invitation_resend', [], 'config'), 'fa fa-paper-plane')
            ->linkToUrl(fn (Invitation $invitation): string => $this->resendUrl($invitation))
            ->askConfirmation(t('confirm.invitation_resend', [], 'config'));

        return $actions
            // An address mistyped is another invitation
            ->disable(Action::EDIT, Action::DETAIL)
            ->remove(Crud::PAGE_NEW, Action::SAVE_AND_ADD_ANOTHER)
            ->update(Crud::PAGE_NEW, Action::SAVE_AND_RETURN, static fn (Action $action): Action => $action->setLabel(t('action.invitation_send', [], 'config')))
            ->add(Crud::PAGE_INDEX, $resendAction)
            ->update(Crud::PAGE_INDEX, 'resend', fn (Action $action) => EasyAdminActionHelper::toIconOnly(
                $action,
                $this->translator->trans('action.invitation_resend', [], 'config'),
            ))
            ->setPermission(Action::INDEX, $role)
            ->setPermission(Action::NEW, $role)
            ->setPermission(Action::DELETE, $role)
            ->setPermission('resend', $role)
        ;
    }

    #[\Override]
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular(t('label.invitation', [], 'config'))
            ->setEntityLabelInPlural(t('label.invitations', [], 'config'))
            ->showEntityActionsInlined()
            ->setEntityPermission($this->configService->get('site-role-admin'))
            ->setSearchFields(['email', 'subject'])
            ->setDefaultSort(['creation' => 'DESC'])
            ->setHelp(Crud::PAGE_INDEX, t('label.info_invitation', [], 'config'))
            ->setHelp(Crud::PAGE_NEW, t('label.info_invitation_new', [], 'config'))
        ;
    }

    // A new link mailed to the same address, the one sent before no longer working
    #[AdminRoute('/{entityId}/resend')]
    public function resend(AdminContext $context, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-admin'));

        if ($this->isCsrfTokenValid(self::RESEND_CSRF_TOKEN, $request->query->getString('token'))) {
            $this->send($context->getEntity()->getInstance());
        }

        return $this->redirect($this->indexUrl());
    }

    // Back to the list without what the address named, which the next invitation would otherwise be tied to
    #[\Override]
    protected function getRedirectResponseAfterSave(AdminContext $context, string $action): RedirectResponse
    {
        return $this->redirect($this->indexUrl());
    }

    // The email sent and its outcome told, EasyAdmin rendering a flash raw
    private function send(Invitation $invitation): void
    {
        $sent = $this->invitationSender->send($invitation);
        $this->addFlash($sent ? 'success' : 'danger', $this->translator->trans($sent ? 'flash.invitation_sent' : 'flash.invitation_not_sent', ['%email%' => htmlspecialchars($invitation->getEmail())], 'config'));
    }

    // The url of the row button, its csrf token in the query string as the action is a GET
    private function resendUrl(Invitation $invitation): string
    {
        return $this->adminUrlGenerator
            ->setController(self::class)
            ->setAction('resend')
            ->setEntityId($invitation->getId())
            ->set('token', $this->csrfTokenManager->getToken(self::RESEND_CSRF_TOKEN)->getValue())
            ->generateUrl();
    }

    // The list, whatever the screen it is reached from carried
    private function indexUrl(): string
    {
        return $this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::INDEX)
            ->unset('token')
            ->unset('target')
            ->unset('reference')
            ->generateUrl();
    }
}
