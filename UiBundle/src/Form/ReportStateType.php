<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form;

use c975L\UiBundle\Repository\ReportSettingRepository;
use c975L\UiBundle\Service\ReportPolicy;
use c975L\UiBundle\Service\ReportStateQueue;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatorInterface;

// The three states of one thing (see ReportStateField): shown from its ReportSetting row, and queued on submit to be written once the thing is stored and its key known (see ReportStateQueue)
class ReportStateType extends AbstractType
{
    public const string INHERIT = '';
    public const string ON = 'on';
    public const string OFF = 'off';

    public function __construct(
        private readonly ReportSettingRepository $settingRepository,
        private readonly ReportPolicy $reportPolicy,
        private readonly ReportStateQueue $queue,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // The row of the thing being edited, none for a thing not stored yet
        $builder->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event) use ($options): void {
            $key = self::keyOf($event->getForm()->getParent()?->getData(), $options['key_property']);
            $setting = null === $key ? null : $this->settingRepository->findOneByOwner($options['report_type'], $key);
            $event->setData(null === $setting ? self::INHERIT : ($setting->isEnabled() ? self::ON : self::OFF));
        });

        // Queued rather than written: a new thing has no id until it is stored
        $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event) use ($options): void {
            $entity = $event->getForm()->getParent()?->getData();
            if (\is_object($entity)) {
                $this->queue->add($entity, $options['report_type'], $options['key_property'], self::stateOf($event->getData()));
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired(['report_type', 'key_property']);
        $resolver->setAllowedTypes('report_type', 'string');
        $resolver->setAllowedTypes('key_property', 'string');
        $resolver->setDefaults([
            // The choices come translated, the label and the help staying the field's own translatable messages
            'choice_translation_domain' => false,
            'placeholder' => false,
            'choices' => fn (Options $options): array => $this->choices($options['report_type']),
        ]);
    }

    public function getParent(): string
    {
        return ChoiceType::class;
    }

    // The three choices, the first saying what the kind currently gives
    /** @return array<string, string> */
    private function choices(string $type): array
    {
        $inherited = $this->reportPolicy->isSiteEnabled() && $this->reportPolicy->isTypeEnabled($type);

        return [
            $this->translator->trans('label.report_state_inherit', ['%state%' => $this->translator->trans($inherited ? 'label.yes' : 'label.no', [], 'ui')], 'ui') => self::INHERIT,
            $this->translator->trans('label.report_state_on', [], 'ui') => self::ON,
            $this->translator->trans('label.report_state_off', [], 'ui') => self::OFF,
        ];
    }

    // The key the template passes to ui_report(), read by its getter, null for a thing not stored yet
    public static function keyOf(mixed $entity, string $keyProperty): ?string
    {
        if (!\is_object($entity)) {
            return null;
        }
        $getter = 'get' . ucfirst($keyProperty);
        $key = method_exists($entity, $getter) ? $entity->{$getter}() : null;

        return \is_scalar($key) && '' !== (string) $key ? (string) $key : null;
    }

    // The submitted choice as ReportService::setState() reads it
    private static function stateOf(mixed $choice): ?bool
    {
        return match ($choice) {
            self::ON => true,
            self::OFF => false,
            default => null,
        };
    }
}
