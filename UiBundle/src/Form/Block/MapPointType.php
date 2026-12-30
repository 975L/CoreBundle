<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form\Block;

use c975L\UiBundle\Service\MapGeocoderInterface;
use c975L\UiBundle\Validator\SafeUrl;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

// A map point is located either by address, geocoded here, or by coordinates for places no address names
class MapPointType extends AbstractType
{
    public const string MODE_ADDRESS = 'address';
    public const string MODE_COORDINATES = 'coordinates';

    public function __construct(private readonly MapGeocoderInterface $geocoder)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('label', TextType::class, [
                'label' => 'label.map_point_label',
            ])
            ->add('mode', ChoiceType::class, [
                'label' => 'label.map_point_mode',
                'choices' => [
                    'label.map_point_mode_address' => self::MODE_ADDRESS,
                    'label.map_point_mode_coordinates' => self::MODE_COORDINATES,
                ],
            ])
            ->add('address', TextType::class, [
                'label' => 'label.map_point_address',
                'help' => 'label.map_point_address_help',
                'required' => false,
            ])
            ->add('latitude', TextType::class, [
                'label' => 'label.map_point_latitude',
                'required' => false,
            ])
            ->add('longitude', TextType::class, [
                'label' => 'label.map_point_longitude',
                'required' => false,
            ])
            ->add('text', TextareaType::class, [
                'label' => 'label.map_point_text',
                'help' => 'label.map_point_text_help',
                'required' => false,
                // Opt-in marker read by the block form theme, which is what puts Donovan under a plain textarea
                'attr' => ['data-ai-rephrase' => true],
            ])
            ->add('url', TextType::class, [
                'label' => 'label.url',
                'required' => false,
                'constraints' => [new SafeUrl()],
            ]);

        // SUBMIT, not POST_SUBMIT, so geocoded data can still be written back and is what the constraint validates
        $builder->addEventListener(FormEvents::SUBMIT, $this->resolveCoordinates(...));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            'translation_domain' => 'ui',
            'constraints' => [new Callback($this->validate(...))],
        ]);
    }

    // Fills the coordinates from the address, when that is how the editor chose to place the point and the address is one this form has not already resolved
    private function resolveCoordinates(FormEvent $event): void
    {
        $data = $event->getData();

        if ($this->needsGeocoding($data)) {
            $address = trim((string) ($data['address'] ?? ''));
            $coordinates = $this->geocoder->geocode($address);

            // Left empty on a failure rather than keeping the coordinates of the previous address, which would pin the marker on a place the editor no longer named - the constraint below is what tells them about it
            $data['latitude'] = $coordinates['latitude'] ?? '';
            $data['longitude'] = $coordinates['longitude'] ?? '';
            $data['geocodedAddress'] = null === $coordinates ? null : $address;
        }

        $event->setData($data);
    }

    // "geocodedAddress" avoids resending an unchanged address to Nominatim, as its usage policy asks
    private function needsGeocoding(array $data): bool
    {
        $address = trim((string) ($data['address'] ?? ''));

        if (self::MODE_ADDRESS !== ($data['mode'] ?? self::MODE_ADDRESS) || '' === $address) {
            return false;
        }

        return $address !== ($data['geocodedAddress'] ?? null) || !$this->hasCoordinates($data);
    }

    // Refuses a point with no location, using bracketed paths like "[address]" since block data is an array
    private function validate(mixed $data, ExecutionContextInterface $context): void
    {
        if (!is_array($data)) {
            return;
        }

        $isAddress = self::MODE_ADDRESS === ($data['mode'] ?? self::MODE_ADDRESS);

        if ($isAddress && '' === trim((string) ($data['address'] ?? ''))) {
            $context->buildViolation('text.map_point_address_required')->atPath('[address]')->addViolation();

            return;
        }

        if ($isAddress && !$this->hasCoordinates($data)) {
            $context->buildViolation('text.map_point_address_not_found')->atPath('[address]')->addViolation();

            return;
        }

        if (!$isAddress && !$this->hasCoordinates($data)) {
            $context->buildViolation('text.map_point_coordinates_required')->atPath('[latitude]')->addViolation();
        }
    }

    private function hasCoordinates(array $data): bool
    {
        return is_numeric($data['latitude'] ?? null) && is_numeric($data['longitude'] ?? null);
    }
}
