<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Field;

use c975L\UiBundle\Form\ReportStateType;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldInterface;
use EasyCorp\Bundle\EasyAdminBundle\Field\FieldTrait;
use Symfony\Contracts\Translation\TranslatableInterface;

use function Symfony\Component\Translation\t;

// Whether visitors may report a problem on the thing being edited - as its kind says, on, or off - dropped in the edit screen of a bundle offering that kind (see ReportTargetProviderInterface): ReportStateField::new('book') where the template draws ui_report('book', book.id). Stored as a ReportSetting, never on the thing itself
final class ReportStateField implements FieldInterface
{
    use FieldTrait;

    // The property the field stands for, read and written by ReportStateType rather than on the entity
    public const string PROPERTY = 'reportState';

    // Keyed by the entity's id, as ui_report('book', book.id) is; see keyedBy() for a slug
    /**
     * @param string $type the kind the bundle's provider names
     */
    public static function new(string $type, TranslatableInterface | string | bool | null $label = null): self
    {
        return new self()
            ->setProperty(self::PROPERTY)
            ->setLabel($label ?? t('label.report_state', [], 'ui'))
            ->setFormType(ReportStateType::class)
            ->setFormTypeOptions([
                'mapped' => false,
                'required' => false,
                'report_type' => $type,
                'key_property' => 'id',
            ])
            ->setHelp(t('label.report_state_help', [], 'ui'))
            ->setDefaultColumns('col-md-6 col-xxl-5')
            // Nothing of the entity to show: the screens listing the levels are Report settings
            ->onlyOnForms()
        ;
    }

    // The property of the entity the template passes as the key to ui_report(), "slug" for ui_report('tutorial', tutorial.slug)
    public function keyedBy(string $keyProperty): self
    {
        return $this->setFormTypeOption('key_property', $keyProperty);
    }
}
