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
use c975L\UiBundle\Entity\ReportSetting;
use c975L\UiBundle\Registry\ReportTargetRegistry;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Contracts\Translation\TranslatorInterface;

use function Symfony\Component\Translation\t;

// Where a whole kind of thing (an empty key) or one thing is opened to reports or closed to them, the site's own switch being "ui-enable-reports" - a kind or a thing with no row here takes the level above (see ReportPolicy)
class ReportSettingCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly ReportTargetRegistry $targetRegistry,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return ReportSetting::class;
    }

    #[\Override]
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular(t('label.report_setting', [], 'ui'))
            ->setEntityLabelInPlural(t('label.report_settings', [], 'ui'))
            ->setEntityPermission($this->configService->get('site-role-admin'))
            ->setHelp(Crud::PAGE_INDEX, t('label.info_report_settings', [], 'ui'))
            ->setDefaultSort(['ownerType' => 'ASC', 'ownerKey' => 'ASC'])
            ->showEntityActionsInlined()
        ;
    }

    #[\Override]
    public function configureActions(Actions $actions): Actions
    {
        $role = $this->configService->get('site-role-admin');

        return $actions
            ->setPermission(Action::INDEX, $role)
            ->setPermission(Action::NEW, $role)
            ->setPermission(Action::EDIT, $role)
            ->setPermission(Action::DELETE, $role)
            ->update(Crud::PAGE_INDEX, Action::EDIT, fn (Action $action) => EasyAdminActionHelper::toIconOnly($action, $this->translator->trans('action.edit', [], 'EasyAdminBundle')))
            ->update(Crud::PAGE_INDEX, Action::DELETE, fn (Action $action) => EasyAdminActionHelper::toIconOnly($action, $this->translator->trans('action.delete', [], 'EasyAdminBundle')))
        ;
    }

    #[\Override]
    public function configureFields(string $pageName): iterable
    {
        $choices = [];
        foreach ($this->targetRegistry->types() as $type => $label) {
            $choices[$label->trans($this->translator)] = $type;
        }

        yield ChoiceField::new('ownerType', t('label.report_setting_type', [], 'ui'))->setChoices($choices);
        yield TextField::new('ownerKey', t('label.report_setting_key', [], 'ui'))
            ->setHelp(t('label.report_setting_key_help', [], 'ui'))
            ->setRequired(false)
            ->formatValue(fn (mixed $value, ?ReportSetting $setting): string => $this->thingLabel($setting))
        ;
        yield BooleanField::new('enabled', t('label.report_setting_enabled', [], 'ui'))->renderAsSwitch(false);
    }

    // The thing a row is about, named as a visitor would name it, the whole kind when the key is empty
    private function thingLabel(?ReportSetting $setting): string
    {
        if (null === $setting || $setting->isWholeType()) {
            return $this->translator->trans('label.report_setting_whole_type', [], 'ui');
        }

        $target = $this->targetRegistry->resolve((string) $setting->getOwnerType(), $setting->getOwnerKey());

        return null === $target ? $setting->getOwnerKey() : $target->label . ' (' . $setting->getOwnerKey() . ')';
    }
}
