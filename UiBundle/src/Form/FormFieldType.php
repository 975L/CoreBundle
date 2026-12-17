<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form;

use c975L\UiBundle\Entity\FormField;
use c975L\UiBundle\Form\Util\CollectionReconciler;
use c975L\UiBundle\Form\Util\FormTranslationBuilder;
use c975L\UiBundle\Validator\SafeUrl;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Event\PreSetDataEvent;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;

use function Symfony\Component\Translation\t;

// Entry type for the "fields" CollectionField of a Form (see ContactFormBundle's ContactFormCrudController for a concrete usage), sortable via the admin-wide ea-sortable.js (targets any ".field-collection-item" row with a "position" input, nothing block-specific needed here) - unlike UiBundle's BlockType, every field type (text/textarea/email/checkbox) shares the exact same shape, so there is no per-kind dynamic sub-form to load
class FormFieldType extends AbstractType
{
    public function __construct(
        private readonly FormTranslationBuilder $translationBuilder,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // A language screen offers what a language may change and nothing else: a field is typed, bounded and made required once, in the language the form was written in
        if (null !== $options['translation_locale']) {
            $this->translationBuilder->build($builder, $options['translation_locale'], [
                'label' => 'label.field_label',
                'placeholder' => 'label.field_placeholder',
                'defaultValue' => 'label.field_default',
            ]);

            return;
        }

        $builder
            // An emptied label arrives as '' rather than null, so NotBlank refuses it instead of the setter throwing
            ->add('label', TextType::class, [
                'label' => 'label.field_label',
                'empty_data' => '',
            ])
            ->add('placeholder', TextType::class, [
                'label' => 'label.field_placeholder',
                'required' => false,
            ])
            // The label's words in brackets become the link (e.g. a checkbox's "I accept the [terms of use]"), else a "(read)" one follows it - see FormSubmissionType
            ->add('url', TextType::class, [
                'label' => 'label.field_url',
                'help' => 'text.field_url_help',
                'required' => false,
                'constraints' => [new SafeUrl()],
            ])
            ->add('required', CheckboxType::class, [
                'label' => 'label.field_required',
                'required' => false,
            ])
            // The ones below only ever mean something to a number/range/choice/checkbox field, and are left blank on every other one rather than shown conditionally: a per-row dynamic sub-form for a handful of optional inputs would cost more than it saves
            ->add('minValue', NumberType::class, [
                'label' => 'label.field_min',
                'required' => false,
                'html5' => true,
                'scale' => 4,
            ])
            ->add('maxValue', NumberType::class, [
                'label' => 'label.field_max',
                'help' => 'label.field_max_help',
                'required' => false,
                'html5' => true,
                'scale' => 4,
            ])
            ->add('stepValue', NumberType::class, [
                'label' => 'label.field_step',
                'required' => false,
                'html5' => true,
                'scale' => 4,
            ])
            // Stored in cents, typed in the currency the visitor reads
            ->add('price', MoneyType::class, [
                'label' => 'label.field_price',
                'required' => false,
                'help' => 'label.field_price_help',
                'divisor' => 100,
                'input' => 'integer',
            ])
            ->add('defaultValue', TextType::class, [
                'label' => 'label.field_default',
                'required' => false,
                'help' => 'label.field_default_help',
            ])
            // One option per line, "Véhicule léger|1.15" - the value after the pipe is what a FormOutput expression sees, which is what makes a choice field usable in a calculation
            ->add('optionsText', TextareaType::class, [
                'label' => 'label.field_options',
                'required' => false,
                'help' => 'label.field_options_help',
                'attr' => ['rows' => 3],
            ])
            ->add('position', HiddenType::class, [
                'attr' => ['class' => 'ui-sort-position'],
            ])
            // Always disabled: never editable through this form, only ever set by a seeding command (see a future FormDefaultsImporter) - a disabled field is never bound from submitted data (real server-side enforcement, not just hidden by CSS), rendered so ea-sortable.js can still read its current value client-side to hide that row's delete button (see assets/js/ea-sortable.js)
            ->add('restricted', CheckboxType::class, [
                'label' => false,
                'required' => false,
                'disabled' => true,
                'attr' => ['class' => 'ui-field-restricted d-none'],
            ])
        ;

        // "type" is added here, not statically above, so its "disabled" option can depend on this row's own data - like "restricted" itself, a disabled field ignores whatever is submitted and keeps its current value, so a restricted field can never be reclassified even by a tampered request, only reordered/relabelled
        $builder->addEventListener(
            FormEvents::PRE_SET_DATA,
            function (PreSetDataEvent $event): void {
                $field = $event->getData();
                $restricted = $field instanceof FormField && $field->isRestricted();

                $event->getForm()->add('type', ChoiceType::class, [
                    'label' => 'label.field_type',
                    'choices' => self::typeChoices(),
                    'disabled' => $restricted,
                ]);

                CollectionReconciler::addIdField($event->getForm(), $field instanceof FormField ? $field->getId() : null);
            }
        );
    }

    // Shared with FormFieldTemplateCrudController's own "type" ChoiceField, so a template can only ever be set to one of the same real FormField::TYPE_* values - a single source of truth for the translated choice list instead of two copies drifting apart
    public static function typeChoices(): array
    {
        return [
            'label.field_type_text' => FormField::TYPE_TEXT,
            'label.field_type_textarea' => FormField::TYPE_TEXTAREA,
            'label.field_type_email' => FormField::TYPE_EMAIL,
            'label.field_type_checkbox' => FormField::TYPE_CHECKBOX,
            'label.field_type_password' => FormField::TYPE_PASSWORD,
            'label.field_type_password_repeated' => FormField::TYPE_PASSWORD_REPEATED,
            'label.field_type_url' => FormField::TYPE_URL,
            'label.field_type_tel' => FormField::TYPE_TEL,
            'label.field_type_number' => FormField::TYPE_NUMBER,
            'label.field_type_date' => FormField::TYPE_DATE,
            'label.field_type_range' => FormField::TYPE_RANGE,
            'label.field_type_choice' => FormField::TYPE_CHOICE,
            'label.field_type_image' => FormField::TYPE_IMAGE,
        ];
    }

    // Same mapping as typeChoices(), reshaped for EasyAdmin's ChoiceField::setTranslatableChoices() (used by FormFieldTemplateCrudController's own "type" field): plain string choice keys only translate correctly when rendered inside a form whose own "translation_domain" is already "ui" (true for this form type itself, see configureOptions() below, but not for an EasyAdmin-generated CRUD form) - a t() object carries its own domain regardless of the surrounding form/CRUD's default one
    public static function translatableTypeChoices(): array
    {
        return array_combine(
            array_values(self::typeChoices()),
            array_map(static fn (string $labelKey): object => t($labelKey, [], 'ui'), array_keys(self::typeChoices())),
        );
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => FormField::class,
            'label' => false,
            'translation_domain' => 'ui',
            // The language being written, when it is not the one the form was written in (see FormTranslationBuilder)
            'translation_locale' => null,
        ]);
        $resolver->setAllowedTypes('translation_locale', ['null', 'string']);
    }
}
