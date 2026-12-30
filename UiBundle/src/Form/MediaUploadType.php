<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form;

use c975L\UiBundle\Entity\Media;
use c975L\UiBundle\Service\MediaDimensionsFiller;
use c975L\UiBundle\Validator\AllowedUploadExtension;
use c975L\UiBundle\Validator\SafeUrl;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Event\PostSubmitEvent;
use Symfony\Component\Form\Event\PreSetDataEvent;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File as FileConstraint;
use Vich\UploaderBundle\Form\Type\VichFileType;
use Vich\UploaderBundle\Form\Type\VichImageType;

class MediaUploadType extends AbstractType
{
    // MIME aliases for validation, as Symfony guesses from bytes and a real .wav is "audio/x-wav", not "audio/wav"
    private const array MIME_ALIASES = [
        'audio/wav' => ['audio/x-wav', 'audio/wave', 'audio/vnd.wave'],
        'audio/ogg' => ['application/ogg'],
        'video/ogg' => ['application/ogg'],
    ];

    public function __construct(
        private readonly MediaDimensionsFiller $mediaDimensionsFiller,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $flags = $this->contextFlags($options);

        $this->addBaseFields($builder, $options, $flags);
        $this->addImageFields($builder, $flags);

        $builder->addEventListener(
            FormEvents::PRE_SET_DATA,
            function (PreSetDataEvent $event) use ($flags, $options): void {
                $media = $event->getData();

                // Unmapped id to match submitted entries to rows, "data" set in add() since setData() gets overwritten by the default mapper
                $event->getForm()->add('id', HiddenType::class, [
                    'mapped' => false,
                    'required' => false,
                    'data' => $media instanceof Media ? $media->getId() : null,
                ]);

                // Existing uploads use their real mimetype, else mixed Sliders lost image previews; new entries guess from the accept list
                $mimeType = $media instanceof Media ? $media->getMimeType() : null;
                $useImageType = null !== $mimeType
                    ? str_starts_with($mimeType, 'image/')
                    : ($flags['image'] && !$flags['video']);

                $event->getForm()->add('file', $useImageType ? VichImageType::class : VichFileType::class, [
                    'label' => $this->fileLabel($flags['videoBlock'], $flags['poster'], $mimeType),
                    'required' => false,
                    'allow_delete' => true,
                    'download_label' => false,
                    'delete_label_translation_domain' => 'messages',
                    'attr' => array_filter(['accept' => $options['accept']]),
                    'constraints' => self::fileConstraints($options['accept']),
                ]);
            }
        );
    }

    // What the context and the accepted types say the entry is, read once for the whole form @return array<string, bool>
    private function contextFlags(array $options): array
    {
        $acceptedTypes = null !== $options['accept'] ? explode(',', $options['accept']) : [];

        return [
            'image' => in_array('image/*', $acceptedTypes, true),
            // Matches an explicit list ("video/mp4,video/webm...", see the "video" block kind) as well as the "video/*" wildcard
            'video' => [] !== preg_grep('#^video/#', $acceptedTypes),
            'slider' => 'slider' === $options['context'],
            // A "video" block's medias are only the video and a cover, so no per-image metadata applies
            'videoBlock' => 'video' === $options['context'],
            // Likewise "video_iframe", whose only media is the poster, a kind of its own since no video file tells it apart
            'poster' => 'video_iframe' === $options['context'],
            'cards' => 'card' === $options['context'],
            'bannerTitle' => 'banner_title' === $options['context'],
            'portfolioGrid' => 'portfolio_grid' === $options['context'],
            'pdf' => in_array('application/pdf', $acceptedTypes, true),
        ];
    }

    // The file itself and what every entry carries beside it
    private function addBaseFields(FormBuilderInterface $builder, array $options, array $flags): void
    {
        // Placeholder replaced in PRE_SET_DATA once the mimetype is known, added first so "file" stays the first field
        $builder
            ->add('file', VichFileType::class, [
                'label' => $this->fileLabel($flags['videoBlock'], $flags['poster'], null),
                'required' => false,
                'allow_delete' => true,
                'download_label' => false,
                'delete_label_translation_domain' => 'messages',
                'attr' => array_filter(['accept' => $options['accept']]),
                'constraints' => self::fileConstraints($options['accept']),
            ])
            ->add('position', HiddenType::class, [
                'attr' => ['class' => 'ui-sort-position'],
            ]);

        // cssClasses applies to a Card's teaser image too (see templates/blocks/Card.html.twig), so it stays out of the "!$isCards" group below
        if ($flags['image'] && !$flags['videoBlock'] && !$flags['poster']) {
            $builder->add('cssClasses', ImageClassChoiceType::class);
        }

        // Readable PDF name that UiMediaNamer slugifies into the filename, unlike the display-only "label"
        if ($flags['pdf']) {
            $builder
                ->add('name', TextType::class, [
                    'label' => 'label.file_name',
                    'help' => 'label.file_name_help',
                    'required' => false,
                ])
                // Takes the file out of public/, served to signed-in visitors only (see MediaController) - ignored on anything but a PDF, see Media::isMembersOnly()
                ->add('membersOnly', CheckboxType::class, [
                    'label' => 'label.members_only',
                    'help' => 'label.members_only_help',
                    'required' => false,
                    'label_attr' => ['class' => 'checkbox-switch'],
                ]);
        }
    }

    // Per-image display metadata, only relevant when the uploaded file is an image
    private function addImageFields(FormBuilderInterface $builder, array $flags): void
    {
        // Image-only display metadata, none for a card teaser, field order matching MediaCrudController
        if ($flags['image'] && !$flags['cards'] && !$flags['videoBlock'] && !$flags['poster']) {
            $builder->add('alt', TextType::class, [
                'label' => 'label.alt_text',
                'required' => false,
            ]);

            // Caption, position and rights fields suit a standalone Image only, not slides, banner backgrounds or grid cards
            if (!$flags['slider'] && !$flags['bannerTitle']) {
                $builder->add('label', TextType::class, array_filter([
                    'label' => $flags['portfolioGrid'] ? 'label.title' : 'label.caption',
                    'help' => $flags['portfolioGrid'] ? null : 'label.caption_help',
                    'required' => false,
                ], static fn ($v) => null !== $v));

                if (!$flags['portfolioGrid']) {
                    $builder
                        ->add('width', TextType::class, [
                            'label' => 'label.width',
                            'help' => 'label.width_help',
                            'required' => false,
                        ])
                        ->add('height', TextType::class, [
                            'label' => 'label.height',
                            'help' => 'label.height_help',
                            'required' => false,
                        ])
                        ->add('above', CheckboxType::class, [
                            'label' => 'label.caption_above',
                            'required' => false,
                            // Bootstrap 5 toggle switch, the same label_attr class as EasyAdmin's BooleanField
                            'label_attr' => ['class' => 'checkbox-switch'],
                        ])
                        ->addEventListener(FormEvents::POST_SUBMIT, $this->refillDimensions(...));
                }
            }

            // A project card's own text and outbound link (see Media::$url/$description, reserved for this use case)
            if ($flags['portfolioGrid']) {
                $builder
                    ->add('description', TextareaType::class, [
                        'label' => 'label.description',
                        'required' => false,
                        // Opt-in marker read by the block form theme, which is what puts Donovan under a plain textarea
                        'attr' => ['data-ai-rephrase' => true],
                    ])
                    // TextType not UrlType, as <input type="url"> silently blocked the whole page form on relative links like "/demo/"
                    ->add('url', TextType::class, [
                        'label' => 'label.url',
                        'required' => false,
                        'constraints' => [new SafeUrl()],
                    ]);
            }

            if (!$flags['bannerTitle']) {
                $builder
                    ->add('credits', TextType::class, [
                        'label' => 'label.credits',
                        'help' => 'label.credits_help',
                        'required' => false,
                    ])
                    ->add('rightsReserved', CheckboxType::class, [
                        'label' => 'label.rights_reserved',
                        'required' => false,
                        'label_attr' => ['class' => 'checkbox-switch'],
                    ]);
            }
        }
    }

    // Enforces the kind's media types server-side on both upload paths, "accept" being a hint; public for BlockFileReceiver
    public static function fileConstraints(?string $accept): array
    {
        $declared = array_filter(array_map(trim(...), explode(',', (string) $accept)));
        if ([] === $declared) {
            return [new AllowedUploadExtension()];
        }

        $mimeTypes = $declared;
        foreach ($declared as $mimeType) {
            $mimeTypes = array_merge($mimeTypes, self::MIME_ALIASES[$mimeType] ?? []);
        }

        return [new FileConstraint(mimeTypes: array_values(array_unique($mimeTypes))), new AllowedUploadExtension()];
    }

    // Blank dimension inputs keep the size auto-detected on upload (MediaDimensionsFiller)
    private function refillDimensions(PostSubmitEvent $event): void
    {
        $media = $event->getData();

        if ($media instanceof Media) {
            $this->mediaDimensionsFiller->fillIfBlank($media);
        }
    }

    // Labels a "video" block's rows by mimetype to tell video from cover, a new row showing both so covers are discoverable
    private function fileLabel(bool $isVideoBlock, bool $isPoster, ?string $mimeType): string | bool
    {
        // A "video_iframe" has no video file of its own to be told apart from - the platform holds it - so its one row is named for what it is, whether it has been filled yet or not
        if ($isPoster) {
            return 'label.video_poster';
        }

        if (!$isVideoBlock) {
            return false;
        }

        if (null === $mimeType) {
            return 'label.video_file_or_poster';
        }

        return str_starts_with($mimeType, 'image/') ? 'label.video_poster' : 'label.video_file';
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Media::class,
            'accept' => null,
            'context' => null,
        ]);

        $resolver->setAllowedTypes('accept', ['null', 'string']);
        $resolver->setAllowedTypes('context', ['null', 'string']);
    }
}
