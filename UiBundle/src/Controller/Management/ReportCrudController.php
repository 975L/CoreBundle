<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Controller\Management;

use c975L\ConfigBundle\Management\EasyAdminActionHelper;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Entity\Report;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Contracts\Translation\TranslatorInterface;

use function Symfony\Component\Translation\t;

// The problems visitors reported, read and deleted here, their treatment living in the site's inbox or in whatever ticketing reads them (see ReportFeedController). Nothing of a report is editable: its words are its author's
class ReportCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Report::class;
    }

    #[\Override]
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular(t('label.report', [], 'ui'))
            ->setEntityLabelInPlural(t('label.reports', [], 'ui'))
            ->setEntityPermission($this->configService->get('site-role-editor'))
            ->setHelp(Crud::PAGE_INDEX, t('label.info_reports', [], 'ui'))
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setSearchFields(['label', 'where', 'message', 'email'])
            ->showEntityActionsInlined()
        ;
    }

    #[\Override]
    public function configureActions(Actions $actions): Actions
    {
        $role = $this->configService->get('site-role-editor');

        // The page the report is about, which the report itself only names
        $onSite = Action::new('viewOnSite', t('label.report_view_on_site', [], 'ui'), 'fa fa-up-right-from-square')
            ->linkToUrl(static fn (Report $report): string => $report->getUrl())
            ->setHtmlAttributes(['target' => '_blank', 'rel' => 'noopener'])
        ;

        return $actions
            ->setPermission(Action::INDEX, $role)
            ->setPermission(Action::DETAIL, $role)
            ->setPermission(Action::DELETE, $role)
            // Creating or editing a report would be writing in a visitor's name
            ->disable(Action::NEW, Action::EDIT)
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $onSite)
            ->add(Crud::PAGE_DETAIL, $onSite)
            ->update(Crud::PAGE_INDEX, Action::DETAIL, fn (Action $action) => EasyAdminActionHelper::toIconOnly($action, $this->translator->trans('action.detail', [], 'EasyAdminBundle')))
            ->update(Crud::PAGE_INDEX, Action::DELETE, fn (Action $action) => EasyAdminActionHelper::toIconOnly($action, $this->translator->trans('action.delete', [], 'EasyAdminBundle')))
            ->update(Crud::PAGE_INDEX, 'viewOnSite', fn (Action $action) => EasyAdminActionHelper::toIconOnly($action, $this->translator->trans('label.report_view_on_site', [], 'ui')))
        ;
    }

    #[\Override]
    public function configureFields(string $pageName): iterable
    {
        yield DateTimeField::new('createdAt', t('label.report_created_at', [], 'ui'));
        yield TextField::new('label', t('label.report_label', [], 'ui'));
        yield TextField::new('where', t('label.report_where', [], 'ui'));
        yield TextareaField::new('message', t('label.report_message', [], 'ui'))->setMaxLength(Crud::PAGE_INDEX === $pageName ? 120 : Report::MAX_MESSAGE_LENGTH);
        yield EmailField::new('email', t('label.report_email', [], 'ui'));
        yield TextField::new('url', t('label.report_url', [], 'ui'))->onlyOnDetail();
        yield TextField::new('locale', t('label.report_locale', [], 'ui'))->onlyOnDetail();
    }
}
