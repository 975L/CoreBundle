<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Controller\Management;

use App\Entity\User;
use c975L\ConfigBundle\Contract\InactivityAwareInterface;
use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Event\UserAnonymizedEvent;
use c975L\ConfigBundle\Management\EasyAdminActionHelper;
use c975L\ConfigBundle\Repository\AccountApprovalRepository;
use c975L\ConfigBundle\Security\Voter\UserManagementVoter;
use c975L\ConfigBundle\Service\AccountApprover;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\Export\ExportFormat;
use c975L\ConfigBundle\Service\Export\TableExporter;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\ActionGroup;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldInterface;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Provider\AdminContextProvider;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

use function Symfony\Component\Translation\t;

class UserCrudController extends AbstractCrudController
{
    private const string ANONYMIZE_CSRF_TOKEN = 'user_anonymize';

    private const string APPROVE_CSRF_TOKEN = 'user_approve';

    // The accounts waiting for an administrator, read once per request rather than once per row
    /** @var list<int>|null */
    private ?array $pendingUserIds = null;

    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly EntityManagerInterface $entityManager,
        private readonly TableExporter $tableExporter,
        private readonly Security $security,
        private readonly TranslatorInterface $translator,
        private readonly AdminContextProvider $adminContextProvider,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        private readonly AccountApprover $accountApprover,
        private readonly AccountApprovalRepository $accountApprovalRepository,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    // App User fields auto-discovered, password excluded, some readonly, and "roles" added since JSON is not discovered
    #[\Override]
    public function configureFields(string $pageName): iterable
    {
        foreach (parent::configureFields($pageName) as $field) {
            // A field may also be yielded as a bare property name, which carries none of the configuration read below
            if (!$field instanceof FieldInterface) {
                yield $field;

                continue;
            }

            $property = $field->getAsDto()->getProperty();

            if ('password' === $property) {
                continue;
            }

            if (in_array($property, ['creation', 'modification', 'isVerified', 'lastLogin', 'inactivityNoticeSentAt'], true)) {
                yield $field->setFormTypeOption('disabled', 'disabled');

                continue;
            }

            if ('isEnabled' === $property && $this->editsAnUnverifiedAccount()) {
                yield $field->setFormTypeOption('disabled', 'disabled');

                continue;
            }

            yield $field;
        }

        // ROLE_USER is excluded, it's already granted by default to every user (see User::getRoles()); not required, since having none selected simply means the user only has that default role
        $isFrozen = $this->editsASuperAdminWithoutBeingOne();
        $rolesField = ChoiceField::new('roles')
            ->setLabel(t('label.roles', [], 'config'))
            ->setChoices($this->roleChoices($isFrozen))
            ->allowMultipleChoices()
            ->renderExpanded(false)
            ->setRequired(false)
            // Marks the whole row for the guided project's highlight, TomSelect hiding the #User_roles select itself
            ->setFormTypeOption('row_attr', ['data-guided-user-roles' => '']);

        // A disabled field is ignored on submit and keeps its stored value, whatever gets posted
        if ($isFrozen) {
            $rolesField->setFormTypeOption('disabled', 'disabled');
        }

        yield $rolesField;
    }

    // Unconfirmed accounts are deleted, never disabled, as a new confirmation link would give the account back
    private function editsAnUnverifiedAccount(): bool
    {
        $edited = $this->adminContextProvider->getContext()?->getEntity()?->getInstance();

        return $edited instanceof User && !$edited->isVerified();
    }

    // Keeps frozen ROLE_SUPER_ADMIN in choices, else ChoiceType would drop it and a plain admin's save would demote
    private function editsASuperAdminWithoutBeingOne(): bool
    {
        if ($this->security->isGranted('ROLE_SUPER_ADMIN')) {
            return false;
        }

        return in_array('ROLE_SUPER_ADMIN', $this->editedRoles(), true);
    }

    // The roles the account being edited already holds, ROLE_USER excluded (User::getRoles() always adds it, and every user has it anyway). Empty on the "new" page, no role being stored yet
    private function editedRoles(): array
    {
        $edited = $this->adminContextProvider->getContext()?->getEntity()?->getInstance();
        if (!$edited instanceof User) {
            return [];
        }

        return array_values(array_filter(
            $edited->getRoles(),
            static fn (string $role): bool => 'ROLE_USER' !== $role,
        ));
    }

    // Extra roles from "user-roles-available", ROLE_SUPER_ADMIN offered only to a holder to prevent self-grant
    private function roleChoices(bool $keepSuperAdmin): array
    {
        $roles = array_values(array_filter(
            (array) $this->configService->get('user-roles-available'),
            static fn (string $role): bool => 'ROLE_SUPER_ADMIN' !== $role,
        ));

        // Keeps a user's unlisted roles in choices so saving does not silently remove them
        foreach ($this->editedRoles() as $role) {
            if ('ROLE_SUPER_ADMIN' !== $role && !in_array($role, $roles, true)) {
                $roles[] = $role;
            }
        }

        if ($keepSuperAdmin || $this->security->isGranted('ROLE_SUPER_ADMIN')) {
            array_unshift($roles, 'ROLE_SUPER_ADMIN');
        }

        return array_combine($roles, $roles);
    }

    #[\Override]
    public function configureActions(Actions $actions): Actions
    {
        $exportGroup = ActionGroup::new('export', t('label.export', [], 'config'), 'fa fa-download')
            ->createAsGlobalActionGroup()
            ->addAction(Action::new('exportSql', 'SQL')->linkToCrudAction('exportSql'))
            ->addAction(Action::new('exportCsv', 'CSV')->linkToCrudAction('exportCsv'))
            ->addAction(Action::new('exportJson', 'JSON')->linkToCrudAction('exportJson'))
        ;

        // Lets the admin back out of an edit without saving - mirrors EasyAdmin's own built-in actions (linkToCrudAction targeting INDEX, same as Action::INDEX itself)
        $cancelAction = Action::new('cancel', $this->translator->trans('action.cancel', [], 'EasyAdminBundle'), 'fa fa-times')
            ->linkToCrudAction(Action::INDEX);

        // Erases an account by hand as users-cleanup would, built as a url so the csrf token travels
        $anonymizeAction = Action::new('anonymize', t('action.anonymize', [], 'config'), 'fa fa-user-slash')
            ->linkToUrl(fn (object $user): string => $this->actionUrl('anonymize', self::ANONYMIZE_CSRF_TOKEN, $user))
            ->displayIf(fn (object $user): bool => $this->isAnonymizable($user))
            ->askConfirmation(t('confirm.anonymize', [], 'config'))
            ->asDangerAction();

        // Lets in an account waiting for approval as the button of the administrator's email does, for an email lost or a link expired
        $approveAction = Action::new('approve', t('action.approve', [], 'config'), 'fa fa-user-check')
            ->linkToUrl(fn (object $user): string => $this->actionUrl('approve', self::APPROVE_CSRF_TOKEN, $user))
            ->displayIf(fn (object $user): bool => $this->awaitsApproval($user))
            ->askConfirmation(t('confirm.approve', [], 'config'));

        return $actions
            ->disable(Action::NEW)
            ->disable(Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $exportGroup)
            ->add(Crud::PAGE_INDEX, $approveAction)
            ->add(Crud::PAGE_EDIT, $approveAction)
            ->add(Crud::PAGE_INDEX, $anonymizeAction)
            ->add(Crud::PAGE_EDIT, $anonymizeAction)
            ->add(Crud::PAGE_EDIT, $cancelAction)
            ->update(Crud::PAGE_INDEX, 'approve', fn (Action $action) => EasyAdminActionHelper::toIconOnly(
                $action,
                $this->translator->trans('action.approve', [], 'config'),
            ))
            ->update(Crud::PAGE_INDEX, 'anonymize', fn (Action $action) => EasyAdminActionHelper::toIconOnly(
                $action,
                $this->translator->trans('action.anonymize', [], 'config'),
            ))
            ->setPermission(Action::INDEX, $this->configService->get('site-role-admin'))
            ->setPermission(Action::EDIT, $this->configService->get('site-role-admin'))
            ->setPermission(Action::DELETE, $this->configService->get('site-role-admin'))
            ->setPermission('anonymize', $this->configService->get('site-role-admin'))
            ->setPermission('approve', $this->configService->get('site-role-admin'))
            ->setPermission('exportSql', 'ROLE_SUPER_ADMIN')
            ->setPermission('exportCsv', 'ROLE_SUPER_ADMIN')
            ->setPermission('exportJson', 'ROLE_SUPER_ADMIN')
        ;
    }

    #[\Override]
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->showEntityActionsInlined()
            // Per-row voter that also keeps lesser admins away from a super admin account
            ->setEntityPermission(UserManagementVoter::MANAGE)
            ->overrideTemplate('crud/index', '@c975LConfig/management/user_crud_index.html.twig')
            ->overrideTemplate('crud/edit', '@c975LConfig/management/user_crud_edit.html.twig')
        ;
    }

    // Anonymizes like AccountDeleteController, listeners running before flush, rechecking the voter
    #[AdminRoute('/{entityId}/anonymize')]
    public function anonymize(AdminContext $context, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-admin'));

        $user = $context->getEntity()->getInstance();
        $this->denyAccessUnlessGranted(UserManagementVoter::MANAGE, $user);

        if (!$this->isCsrfTokenValid(self::ANONYMIZE_CSRF_TOKEN, $request->query->getString('token')) || !$this->isAnonymizable($user)) {
            return $this->redirect($this->indexUrl());
        }

        $email = $user->getEmail();
        $user->anonymize();
        $this->eventDispatcher->dispatch(new UserAnonymizedEvent($user, $email));
        $this->entityManager->flush();

        $this->addFlash('success', $this->translator->trans('flash.user_anonymized', [], 'config'));

        return $this->redirect($this->indexUrl());
    }

    // Lets the account in through AccountApprover, its holder told and UserApprovedEvent dispatched as from the email. The entity permission only hides the row button, the voter is asked again here
    #[AdminRoute('/{entityId}/approve')]
    public function approve(AdminContext $context, Request $request): Response
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-admin'));

        $user = $context->getEntity()->getInstance();
        $this->denyAccessUnlessGranted(UserManagementVoter::MANAGE, $user);

        if ($this->isCsrfTokenValid(self::APPROVE_CSRF_TOKEN, $request->query->getString('token')) && $this->awaitsApproval($user) && $this->accountApprover->approve($user)) {
            $this->addFlash('success', $this->translator->trans('flash.account_approved', ['%email%' => htmlspecialchars($user->getUserIdentifier())], 'config'));
        }

        return $this->redirect($this->indexUrl());
    }

    // Delete and batch delete let anonymization listeners detach owned data before foreign keys block or orphan it
    public function deleteEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if ($entityInstance instanceof InactivityAwareInterface) {
            $this->eventDispatcher->dispatch(new UserAnonymizedEvent($entityInstance, $entityInstance->getEmail()));
        }

        parent::deleteEntity($entityManager, $entityInstance);
    }

    // Offered only for anonymizable accounts, never the owner's nor the acting admin's own
    private function isAnonymizable(mixed $user): bool
    {
        return $user instanceof InactivityAwareInterface
            && !str_ends_with((string) $user->getEmail(), '@' . InactivityAwareInterface::ANONYMIZED_DOMAIN)
            && !in_array('ROLE_SUPER_ADMIN', $user->getRoles(), true)
            && $user->getUserIdentifier() !== $this->security->getUser()?->getUserIdentifier();
    }

    // Offered on an account still waiting for an administrator, on a site approving registrations one by one
    private function awaitsApproval(mixed $user): bool
    {
        $this->pendingUserIds ??= $this->accountApprovalRepository->findPendingUserIds();

        return $user instanceof UserInterface && \in_array($user->getId(), $this->pendingUserIds, true);
    }

    // The url of a row button, its csrf token in the query string - the action is a GET, which an <img> on a third-party page would otherwise fire on a logged-in admin
    private function actionUrl(string $action, string $tokenId, object $user): string
    {
        return $this->adminUrlGenerator
            ->setController(self::class)
            ->setAction($action)
            ->setEntityId($user->getId())
            ->set('token', $this->csrfTokenManager->getToken($tokenId)->getValue())
            ->generateUrl();
    }

    // The users listing the action comes back to, whether it ran or was refused
    private function indexUrl(): string
    {
        return $this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::INDEX)
            ->unset('token')
            ->generateUrl();
    }

    #[AdminRoute]
    public function exportSql(AdminContext $context): Response
    {
        $this->denyAccessUnlessGranted('ROLE_SUPER_ADMIN');

        return $this->tableExporter->export(ExportFormat::Sql, $this->getUserTableName(), $this->fetchExportRows());
    }

    #[AdminRoute]
    public function exportCsv(AdminContext $context): Response
    {
        $this->denyAccessUnlessGranted('ROLE_SUPER_ADMIN');

        return $this->tableExporter->export(ExportFormat::Csv, $this->getUserTableName(), $this->fetchExportRows());
    }

    #[AdminRoute]
    public function exportJson(AdminContext $context): Response
    {
        $this->denyAccessUnlessGranted('ROLE_SUPER_ADMIN');

        return $this->tableExporter->export(ExportFormat::Json, $this->getUserTableName(), $this->fetchExportRows());
    }

    // The hashed password is never exported, exposing it brings no legitimate use and only adds risk
    private function fetchExportRows(): array
    {
        $rows = $this->entityManager->getConnection()
            ->fetchAllAssociative("SELECT * FROM `{$this->getUserTableName()}`");

        return array_map(static fn (array $row): array => array_diff_key($row, ['password' => null]), $rows);
    }

    private function getUserTableName(): string
    {
        return $this->entityManager->getClassMetadata(User::class)->getTableName();
    }
}
