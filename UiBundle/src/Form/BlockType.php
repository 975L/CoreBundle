<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form;

use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Entity\Media;
use c975L\UiBundle\Entity\Translation;
use c975L\UiBundle\Form\Util\CollectionReconciler;
use c975L\UiBundle\Form\Util\MultiUploadMerger;
use c975L\UiBundle\Form\Util\SubmissionIntegrity;
use c975L\UiBundle\Registry\BlockRegistry;
use c975L\UiBundle\Service\BlockMoveRowAttrBuilder;
use c975L\UiBundle\Service\ContentTranslator;
use c975L\UiBundle\Service\MediaTranslator;
use c975L\UiBundle\Service\TranslationFormContext;
use c975L\UiBundle\Service\VideoPosterImporter;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Event\PostSetDataEvent;
use Symfony\Component\Form\Event\PostSubmitEvent;
use Symfony\Component\Form\Event\PreSetDataEvent;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Validator\Constraints\Count;

// Check Readme for usage instructions
class BlockType extends AbstractType
{
    // Max images, the crossfade CSS having :nth-child rules only up to here; shared with "grid" for a single validation
    public const int HERO_MEDIA_MAX = 9;

    // Unmapped marker outside the rows, telling "last slot removed" from a form that never carried the collection
    public const SLOTS_RENDERED = 'slotsRendered';

    // Own name for a media translation sub-form, never "medias", whose add/remove and upload handling must not apply
    private const string MEDIA_TRANSLATION_PREFIX = 'mediaTranslation_';

    // Repeated texts per block id before submit, read in PRE_SUBMIT so a moved item's translations follow it
    /** @var array<int, array<string, string|null>> */
    private array $sourceBeforeSubmit = [];

    // Proof the sub-forms were rendered, else null submissions would erase translations; nothing is staged without it
    private const string MEDIA_TRANSLATIONS_RENDERED = 'mediaTranslationsRendered';

    public function __construct(
        private readonly BlockRegistry $registry,
        private readonly UrlGeneratorInterface $router,
        private readonly ?RequestStack $requestStack = null,
        private readonly ?VideoPosterImporter $videoPosterImporter = null,
        private readonly ?ContentTranslator $contentTranslator = null,
        private readonly ?TranslationFormContext $translationFormContext = null,
        private readonly ?MediaTranslator $mediaTranslator = null,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Set once for the whole screen, as Donovan's toolbar theme sits too deep to receive the option
        if (null !== $options['translation_locale']) {
            $this->translationFormContext?->set($options['translation_locale']);
        }

        $this->addKindField($builder, $options['context']);

        $builder->add('position', HiddenType::class, [
            'attr' => ['class' => 'ui-sort-position'],
        ]);

        // Checkbox so unchecked maps to false, never shown as block-hide.js toggles it with the toolbar's eye button
        $builder->add('hidden', CheckboxType::class, [
            'required' => false,
            'label' => false,
            'attr' => ['class' => 'ui-block-hidden'],
            'row_attr' => ['class' => 'd-none'],
        ]);

        // Load the sub-form `data` dynamically according to the block kind
        $builder->addEventListener(FormEvents::PRE_SET_DATA, fn (PreSetDataEvent $event) => $this->onPreSetData($event, $options['context'], $options['translation_locale']));

        // Filters the language screen again after "data" is set, since collections rebuild entries and undo the first pass
        if (null !== $options['translation_locale']) {
            $builder->addEventListener(FormEvents::POST_SET_DATA, fn (PostSetDataEvent $event) => $this->keepTranslatableOnceGivenData($event));
        }

        // Re-add the sub-form `data` BEFORE Symfony maps submitted values (PRE_SUBMIT), so the correct FormType is in place when the mapping happens.
        $builder->addEventListener(FormEvents::PRE_SUBMIT, fn (FormEvent $event) => $this->onPreSubmit($event, $options['translation_locale']));

        // Import here, not in a Doctrine listener, so the file is set before Vich runs; rejected downloads are swept on terminate
        $builder->addEventListener(FormEvents::POST_SUBMIT, fn (PostSubmitEvent $event) => $this->onPostSubmit($event, $options['translation_locale']));
    }

    // Load the sub-form `data` dynamically according to the block kind
    private function onPreSetData(PreSetDataEvent $event, mixed $context, ?string $translationLocale = null): void
    {
        $block = $event->getData();

        CollectionReconciler::addIdField($event->getForm(), $block instanceof Block ? $block->getId() : null);

        // Read ahead for the whole tree, so the fields below - this block and, for a container, every one of its slots - are filled from one query rather than one apiece
        if (null !== $translationLocale && $block instanceof Block) {
            $this->contentTranslator?->preloadBlocks([$block], $translationLocale);
        }

        $kind = null === $block ? null : (is_object($block) ? $block->getKind() : ($block['kind'] ?? null));
        if ($kind && $this->registry->has($kind)) {
            $this->addKindSubForms($event->getForm(), $kind, $block instanceof Block ? $block : null, $context, $translationLocale);
        }

        // Added last so they render below kind fields; effect and dates are left off language screens as they aren't per language
        if (null === $translationLocale) {
            $this->addTrailingFields($event->getForm());
        }
    }

    // Everything a kind brings with it: its picker, its own fields, its medias and, for a container, its slots
    private function addKindSubForms(FormInterface $form, string $kind, ?Block $block, mixed $context, ?string $translationLocale): void
    {
        $this->addKindField($form, $context, $kind, null !== $translationLocale);
        $this->addDataSubForm($form, $kind, $block, $translationLocale);

        // Language screens don't render media rows, only their translatable texts and per-language pictures
        if (null === $translationLocale && $this->registry->hasMediaTypes($kind)) {
            $this->addMediaSubForm($form, $kind);
        } elseif (null !== $translationLocale && null !== $block) {
            $this->addMediaTranslationSubForms($form, $block, $translationLocale);
        }

        if ($this->registry->isContainer($kind)) {
            $this->addSlotsSubForm($form, $kind, $block, $translationLocale);
        }
    }

    // Re-adds the sub-form `data` before Symfony maps submitted values, so the correct FormType is in place when the mapping happens
    private function onPreSubmit(FormEvent $event, ?string $translationLocale = null): void
    {
        $submitted = $event->getData();
        $kind = $submitted['kind'] ?? null;
        if (!$kind || !$this->registry->has($kind)) {
            return;
        }

        // Narrowed once: a brand new collection entry has no block behind it yet, and every step below reads it the same way
        $data = $event->getForm()->getData();
        $block = $data instanceof Block ? $data : null;

        // Already cached by the render that put this form on screen, save for a block the submission itself brings in
        if (null !== $translationLocale && null !== $block) {
            $this->contentTranslator?->preloadBlocks([$block], $translationLocale);
        }

        $this->addDataSubForm($event->getForm(), $kind, $block, $translationLocale);

        // Drops keys the new kind doesn't declare, left in the DOM after switching, which caused "extra fields" errors
        $previousKind = $block?->getKind();
        $kindChanged = null !== $previousKind && $previousKind !== $kind;

        // Everything a language screen has no part in: its medias were left out of the render, and the snapshot below belongs to the screen the block is written on
        if (null === $translationLocale) {
            $this->applySubmittedWritingScreen($event, $kind, $block, $kindChanged);
        }

        $this->applySubmittedContainer($event, $kind, $kindChanged, $translationLocale);

        // Moves "animation" and dates below "data" again for new entries, and leaves them off language screens
        if (null === $translationLocale) {
            $event->getForm()->remove('animation')->remove('showFrom')->remove('showUntil');
            $this->addTrailingFields($event->getForm());
        }
    }

    // Submit handling for the writing screen only, else absent medias read as "all removed" and files are deleted at flush
    private function applySubmittedWritingScreen(FormEvent $event, string $kind, ?Block $block, bool $kindChanged): void
    {
        $this->applySubmittedMedias($event, $kind, $kindChanged);
        $this->keepSubmittedOrder($event);

        // Snapshot before anything is mapped, for the purge that runs once the new data is in (see followMovedCollectionTranslations)
        if (null !== $block && null !== $block->getId()) {
            $this->sourceBeforeSubmit[$block->getId()] = $this->collectionTexts($kind, $block->getData());
        }
    }

    // Renumbers collection rows in posted order, else CollectionType's index binding undoes a drag and drop
    private function keepSubmittedOrder(FormEvent $event): void
    {
        $submitted = $event->getData();
        if (!is_array($submitted['data'] ?? null)) {
            return;
        }

        foreach ($event->getForm()->get('data') as $name => $child) {
            if ($child->getConfig()->getType()->getInnerType() instanceof CollectionType && is_array($submitted['data'][$name] ?? null)) {
                $submitted['data'][$name] = array_values($submitted['data'][$name]);
            }
        }

        $event->setData($submitted);
    }

    // The medias the new kind can receive, the ones it cannot being taken off the submission and off the form
    private function applySubmittedMedias(FormEvent $event, string $kind, bool $kindChanged): void
    {
        $submitted = $event->getData();

        if (!$this->registry->hasMediaTypes($kind)) {
            if ($kindChanged) {
                // Keeps previous medias on kind switch, removing keys and fields, else absent ones submit null and delete the rows
                unset($submitted['medias'], $submitted['mediaUpload']);
                $event->setData($submitted);
                $event->getForm()->remove('medias');
                $event->getForm()->remove('mediaUpload');
            }

            return;
        }

        $block = $event->getForm()->getData();
        if ($block instanceof Block) {
            $submitted = $this->reconcileSubmittedMedias($submitted, $block);
        }

        // Normalizes an absent "medias" to [] after removing the last one, else Symfony skips add/remove handling
        $submitted['medias'] ??= [];
        $submitted = $this->mergeMultiUpload($submitted, $kind);
        $this->addMediaSubForm($event->getForm(), $kind);

        // Each kind has its own media fields, so rows from the previous kind carry keys the new one never declares
        if ($kindChanged) {
            $submitted['medias'] = $this->dropForeignEntryKeys($submitted['medias'], $event->getForm()->get('medias'));
        }

        $event->setData($submitted);
    }

    // What the block still holds against what came back, the rows the editor deleted taken off both sides
    private function reconcileSubmittedMedias(array $submitted, Block $block): array
    {
        CollectionReconciler::pruneRemoved(
            $block->getMedias(),
            $submitted['medias'] ?? [],
            static fn (Media $media) => $block->removeMedia($media)
        );

        // Drops deleted media remnants without id or file, else bound as new null entries that fail validation as extra fields
        $submitted['medias'] = CollectionReconciler::dropOrphaned(
            $submitted['medias'] ?? [],
            $block->getMedias(),
            static fn (array $entry): bool => !empty($entry['file']['file'] ?? null)
        );

        return $submitted;
    }

    // The slots of a container, or what a kind switched away from one leaves behind
    private function applySubmittedContainer(FormEvent $event, string $kind, bool $kindChanged, ?string $translationLocale = null): void
    {
        if ($this->registry->isContainer($kind)) {
            $this->applySubmittedSlots($event, $kind, $translationLocale);

            return;
        }

        $submitted = $event->getData();
        if (!$kindChanged && !isset($submitted[self::SLOTS_RENDERED]) && !isset($submitted['slots'])) {
            return;
        }

        // Leaving a container, takes slots and marker off form and submission but keeps them on the block, like medias
        unset($submitted['slots']);
        $event->setData($submitted);
        $event->getForm()->remove('slots');

        // Added back for a kind switched away from a container, which still carries the marker: a key no field claims fails the whole form as an extra one
        if (isset($submitted[self::SLOTS_RENDERED])) {
            $this->addSlotsMarker($event->getForm());
        }
    }

    // Import here, not in a Doctrine listener, so the Vich file is set before Vich's prePersist/preUpdate runs
    private function onPostSubmit(PostSubmitEvent $event, ?string $translationLocale = null): void
    {
        $block = $event->getData();
        if (!$block instanceof Block) {
            return;
        }

        if (null !== $translationLocale) {
            $this->importTranslatedPoster($event->getForm(), $block, $translationLocale);
            $this->stageTranslations($event->getForm(), $block, $translationLocale);
            $this->stageMediaTranslations($event->getForm(), $block, $translationLocale);

            return;
        }

        $this->followMovedCollectionTranslations($block);

        $this->videoPosterImporter?->importIfRequested($block);
    }

    // Translations follow their source words, so moved items keep them and removed words lose them
    private function followMovedCollectionTranslations(Block $block): void
    {
        $id = $block->getId();
        $before = null === $id ? null : ($this->sourceBeforeSubmit[$id] ?? null);

        if (null === $id || null === $before || null === $this->contentTranslator) {
            return;
        }

        unset($this->sourceBeforeSubmit[$id]);

        $moves = ContentTranslator::movedFields($before, $this->collectionTexts((string) $block->getKind(), $block->getData()));

        // Read before anything is staged: two cards swapping places each take what the other held
        foreach ([] === $moves ? [] : $this->contentTranslator->getTranslatableLocales() as $locale) {
            $translations = $this->contentTranslator->values(Translation::OWNER_BLOCK, $id, $locale);

            $this->contentTranslator->stage(Translation::OWNER_BLOCK, $id, $locale, array_map(
                static fn (?string $from): ?string => null === $from ? null : ($translations[$from] ?? null),
                $moves
            ));
        }
    }

    // The repeated texts of a block's data, flat: "cards.0.title" => the words it holds
    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, string|null>
     */
    private function collectionTexts(string $kind, array $data): array
    {
        $texts = [];

        foreach ($this->registry->getTranslatableCollections($kind) as $collection => $keys) {
            foreach (is_array($data[$collection] ?? null) ? $data[$collection] : [] as $index => $entry) {
                foreach (is_array($entry) ? $keys : [] as $key) {
                    $texts[$collection . '.' . $index . '.' . $key] = is_string($entry[$key] ?? null) ? $entry[$key] : null;
                }
            }
        }

        return $texts;
    }

    // Hands new translations to ContentTranslator until flush; a still-bracketed source becomes null, not "[Bonjour]"
    private function stageTranslations(FormInterface $form, Block $block, string $locale): void
    {
        $id = $block->getId();
        if (null === $id || null === $this->contentTranslator || !$form->has('data')) {
            return;
        }

        $submitted = $form->get('data')->getData();
        if (!is_array($submitted)) {
            return;
        }

        $kind = (string) $block->getKind();
        $original = $block->getData();
        $values = [];
        foreach ($this->registry->getTranslatable($kind) as $field) {
            if (!array_key_exists($field, $submitted)) {
                continue;
            }

            $value = $submitted[$field];
            $values[$field] = ContentTranslator::untouched($value, $original[$field] ?? null) ? null : $value;
        }

        $values += $this->stagedCollectionValues($kind, $original, $submitted);

        if ([] !== $values) {
            $this->contentTranslator->stage(Translation::OWNER_BLOCK, $id, $locale, $values);
        }
    }

    // Flattens repeated translations only for entries still in the source, else unmapped additions leave orphan rows
    /**
     * @param array<string, mixed> $original
     * @param array<string, mixed> $submitted
     *
     * @return array<string, string|null>
     */
    private function stagedCollectionValues(string $kind, array $original, array $submitted): array
    {
        $values = [];

        foreach ($this->registry->getTranslatableCollections($kind) as $collection => $keys) {
            foreach (is_array($original[$collection] ?? null) ? $original[$collection] : [] as $index => $entry) {
                foreach (is_array($entry) ? $keys : [] as $key) {
                    if (!array_key_exists($key, $submitted[$collection][$index] ?? [])) {
                        continue;
                    }

                    $value = $submitted[$collection][$index][$key];
                    $values[$collection . '.' . $index . '.' . $key] = ContentTranslator::untouched($value, $entry[$key] ?? null) ? null : $value;
                }
            }
        }

        return $values;
    }

    // One sub-form per media, named by id, as nothing is added or removed here and reading back is a simple lookup
    private function addMediaTranslationSubForms(FormInterface $form, Block $block, string $locale): void
    {
        if (null === $this->mediaTranslator) {
            return;
        }

        // Read ahead, so a grid of a dozen cards costs the one query its block already ran rather than one per card (see ContentTranslator::preload, which dedupes against what is already loaded)
        $this->mediaTranslator->preload($block->getMedias(), $locale);

        $rendered = false;

        foreach ($block->getMedias() as $media) {
            $id = $media->getId();
            if (null === $id) {
                continue;
            }

            $values = $this->mediaTranslator->promptValues($media, $locale);

            // Nothing written in any of the three and no picture nor video to replace: a PDF without a title - there is nothing to offer a language
            $takesFile = [] !== MediaTranslator::fileMimeTypes($media);
            if (!$takesFile && [] === array_filter($values, static fn (?string $value): bool => null !== $value)) {
                continue;
            }

            $form->add(self::MEDIA_TRANSLATION_PREFIX . $id, MediaTranslationType::class, [
                // Named by what it says rather than by its id: an editor reads the cards of a grid, not their primary keys
                'label' => $media->getUntranslated('label') ?: $media->getFilename(),
                // A caption is an editor's own words, not a key: a "%" in one would otherwise pass for a parameter
                'translation_domain' => false,
                'mapped' => false,
                'required' => false,
                'data' => $values,
                'media' => $media,
                'translated_file' => $takesFile ? $this->mediaTranslator->translatedFile($media, $locale) : null,
                // Named so a guided step has something to point at: the screen where a card's own texts are written (see the page translation project)
                'attr' => ['data-media-translation' => true],
            ]);

            $rendered = true;
        }

        if ($rendered) {
            $form->add(self::MEDIA_TRANSLATIONS_RENDERED, HiddenType::class, ['mapped' => false, 'data' => '1']);
        }
    }

    // A language given another video has that video's still put over its poster there, unless this very submission uploads one by hand (see VideoPosterImporter::importTranslated)
    private function importTranslatedPoster(FormInterface $form, Block $block, string $locale): void
    {
        $id = $block->getId();
        $submitted = $form->has('data') ? $form->get('data')->getData() : null;
        if (null === $id || null === $this->contentTranslator || null === $this->videoPosterImporter || !is_array($submitted) || !array_key_exists('src', $submitted) || $this->hasTranslatedFile($form, $block)) {
            return;
        }

        $after = ContentTranslator::untouched($submitted['src'], $block->getData()['src'] ?? null) ? null : $submitted['src'];
        $before = $this->contentTranslator->values(Translation::OWNER_BLOCK, $id, $locale)['src'] ?? null;
        $this->videoPosterImporter->importTranslated($block, $locale, $before, $after);
    }

    // Whether this submission uploads a file of its own for one of the block's medias in that language
    private function hasTranslatedFile(FormInterface $form, Block $block): bool
    {
        foreach ($block->getMedias() as $media) {
            $name = self::MEDIA_TRANSLATION_PREFIX . $media->getId();
            $submitted = $form->has($name) ? $form->get($name)->getData() : null;
            if (is_array($submitted) && ($submitted['file'] ?? null) instanceof File) {
                return true;
            }
        }

        return false;
    }

    // Hands each media's submitted texts over to be stored on the flush that saves the block, the same way its own data is (see stageTranslations)
    private function stageMediaTranslations(FormInterface $form, Block $block, string $locale): void
    {
        // Nothing rendered, nothing written: a submission that never carried the marker never carried the texts either, and staging what it did not say would take them away (see MEDIA_TRANSLATIONS_RENDERED)
        if (null === $this->mediaTranslator || !$form->has(self::MEDIA_TRANSLATIONS_RENDERED) || null === $form->get(self::MEDIA_TRANSLATIONS_RENDERED)->getData()) {
            return;
        }

        foreach ($block->getMedias() as $media) {
            $name = self::MEDIA_TRANSLATION_PREFIX . $media->getId();
            if (!$form->has($name)) {
                continue;
            }

            $submitted = $form->get($name)->getData();
            if (is_array($submitted)) {
                $this->mediaTranslator->stageSubmitted($media, $locale, $submitted);
            }
        }
    }

    // What a language has to say, or the source text between brackets when it has said nothing yet - which is both the thing to translate and the mark of a field nobody has
    private function translationValues(Block $block, string $kind, string $locale): array
    {
        $original = $block->getData();
        $stored = $this->contentTranslator?->values(Translation::OWNER_BLOCK, (int) $block->getId(), $locale) ?? [];

        foreach ($this->registry->getTranslatable($kind) as $field) {
            $original[$field] = $this->promptValue($stored[$field] ?? null, $original[$field] ?? null);
        }

        return $this->promptCollections($kind, $original, $stored);
    }

    // The same, entry by entry: a card's title opens on what that language says of that card, or on its own words between brackets
    /**
     * @param array<string, mixed>       $original
     * @param array<string, string|null> $stored
     *
     * @return array<string, mixed>
     */
    private function promptCollections(string $kind, array $original, array $stored): array
    {
        foreach ($this->registry->getTranslatableCollections($kind) as $collection => $keys) {
            if (!is_array($original[$collection] ?? null)) {
                continue;
            }

            foreach ($original[$collection] as $index => $entry) {
                foreach (is_array($entry) ? $keys : [] as $key) {
                    $original[$collection][$index][$key] = $this->promptValue($stored[$collection . '.' . $index . '.' . $key] ?? null, $entry[$key] ?? null);
                }
            }
        }

        return $original;
    }

    // What that language already says, or the source text between brackets where it says nothing yet
    private function promptValue(mixed $translated, mixed $source): ?string
    {
        return is_string($translated) && '' !== $translated ? $translated : ContentTranslator::prompt($source);
    }

    // Absent "slots" means removed or never carried (truncated, switched kind); only the marker or slots prove removal
    private function applySubmittedSlots(FormEvent $event, string $kind, ?string $translationLocale = null): void
    {
        $submitted = $event->getData();
        $form = $event->getForm();
        $block = $form->getData();

        $rendered = isset($submitted[self::SLOTS_RENDERED]) || isset($submitted['slots']);
        $complete = $rendered && !$this->isTruncatedSubmission();

        // Takes an uncarried collection off the form, else Symfony submits null and orphanRemoval deletes every row
        if (!$complete) {
            $form->remove('slots');
            unset($submitted['slots']);
            $event->setData($submitted);
            $this->addSlotsMarker($form);

            return;
        }

        // No slot can be added or removed from a language screen, as that would apply to every language
        if (null === $translationLocale && $block instanceof Block) {
            CollectionReconciler::pruneRemoved(
                $block->getSlots(),
                $submitted['slots'] ?? [],
                static fn (Block $slot) => $block->removeSlot($slot)
            );
        }

        // Removing the very last slot leaves nothing submitted at all under "slots", which has to be normalized to [] here or Symfony skips add/remove handling for the field
        if (!isset($submitted['slots'])) {
            $submitted['slots'] = [];
            $event->setData($submitted);
        }

        $this->addSlotsSubForm($form, $kind, $block instanceof Block ? $block : null, $translationLocale);
    }

    // Drops undeclared keys from rows, read off the collection's prototype so no field list needs syncing
    private function dropForeignEntryKeys(array $entries, FormInterface $collection): array
    {
        $prototype = $collection->getConfig()->getAttribute('prototype', null);
        if (!$prototype instanceof FormInterface) {
            return $entries;
        }

        $allowed = [];
        foreach ($prototype as $name => $child) {
            $allowed[$name] = true;
        }

        foreach ($entries as $index => $entry) {
            if (is_array($entry)) {
                $entries[$index] = array_intersect_key($entry, $allowed);
            }
        }

        return $entries;
    }

    // The kind picker, added from buildForm() and rebuilt from PRE_SET_DATA when the block already holds a kind
    private function addKindField(FormBuilderInterface | FormInterface $form, ?string $context, ?string $legacyKind = null, bool $locked = false): void
    {
        // Locks the kind on language screens as its only choice, not disabled, since PRE_SUBMIT needs it submitted
        if ($locked && null !== $legacyKind) {
            $form->add('kind', ChoiceType::class, [
                'label' => 'label.block_kind',
                'choices' => [$this->registry->getLabel($legacyKind) => $legacyKind],
                'choice_translation_domain' => false,
                'attr' => ['readonly' => true],
                'row_attr' => ['data-kind-row' => ''],
            ]);

            return;
        }

        $choices = $this->registry->groupedByCategory($context);

        // A kind its context no longer lists is put back for this one form, else ChoiceType would reject it on submit and lock the editor out
        $isLegacy = null !== $legacyKind && !$this->registry->isAllowedInContext($legacyKind, $context);
        if ($isLegacy) {
            $choices[$this->registry->getCategory($legacyKind)][$this->registry->getLabel($legacyKind)] = $legacyKind;
        }

        $form->add('kind', ChoiceType::class, [
            'label' => 'label.block_kind',
            // Words the unavailable-kind error for its place, as "add a Column" means nothing in a menu
            'help' => $isLegacy ? self::legacyKindHelp($context, 'label.block_kind_legacy_slot_help', 'label.block_kind_legacy_context_help') : null,
            // Both legacy-kind messages are warnings, not neutral field hints - the markup carrying that is in the translation, so each locale keeps a single string to review
            'help_html' => true,
            'choices' => $choices,
            'choice_translation_domain' => false,
            // Label and description on each <option> for block-picker.js, as a bare <select> label runs them together
            'choice_attr' => fn (string $kind): array => [
                'data-label' => $this->registry->getLabel($kind),
                'data-description' => $this->registry->getDescription($kind),
            ],
            'placeholder' => 'label.choose_block_kind',
            'attr' => [
                'data-controller' => 'block',
                'data-block-kind-url-value' => $this->router->generate('ui_block_data_form'),
                'data-action' => 'change->block#loadData',
            ],
            'row_attr' => ['data-kind-row' => ''],
        ]);
    }

    // The settings every kind shares, under its own fields: its entrance effect, then the dates it is shown between. The dates in the site's time, read from a "datetime-local" input
    private function addTrailingFields(FormInterface $form): void
    {
        $form->add('animation', AnimationChoiceType::class, [
            'row_attr' => ['data-animation-row' => ''],
        ]);

        foreach (['showFrom' => 'label.block_show_from', 'showUntil' => 'label.block_show_until'] as $name => $label) {
            $form->add($name, DateTimeType::class, [
                'label' => $label,
                'help' => $label . '_help',
                'required' => false,
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'row_attr' => ['data-block-schedule-row' => ''],
            ]);
        }
    }

    private function addDataSubForm(FormInterface $form, string $kind, ?Block $block = null, ?string $translationLocale = null): void
    {
        $options = [
            'label' => false,
            'row_attr' => ['class' => 'block-data-form'],
            // One block prefix for all kind FormTypes so layout is themed once, also covering EasyAdmin's own rendering
            'block_prefix' => 'ui_block_data',
        ];

        $translating = null !== $translationLocale && $block instanceof Block && null !== $block->getId();

        // Unmapped on purpose: what an editor writes in another language belongs to the translation table, and mapped back it would overwrite the text the site itself was written in
        if ($translating) {
            $options['mapped'] = false;
            $options['data'] = $this->translationValues($block, $kind, (string) $translationLocale);
        }

        $form->add('data', $this->registry->getFormClass($kind), $options);

        if ($translating) {
            $this->keepTranslatableFields($form->get('data'), $kind);
        }
    }

    // Late half of keepTranslatableFields, as "data" is rebuilt and fields like Collection's "limit" come back
    private function keepTranslatableOnceGivenData(PostSetDataEvent $event): void
    {
        $block = $event->getData();
        $form = $event->getForm();

        if (!$block instanceof Block || !$form->has('data')) {
            return;
        }

        $this->pruneUntranslatable($form->get('data'), (string) $block->getKind());
    }

    // Language screens offer only translatable things, as colors, links or images have one value for the site
    private function keepTranslatableFields(FormInterface $data, string $kind): void
    {
        $collections = $this->registry->getTranslatableCollections($kind);

        // Locked before that read, while the collections still hold no entry: their size is what a language screen must not change, and rebuilding one afterwards would throw away the entries just built
        foreach (array_keys($collections) as $collection) {
            if ($data->has($collection)) {
                $this->lockCollectionSize($data, $collection);
            }
        }

        // Reads data once to build collection entries now, else unpruned fields later come back as extra fields
        if ([] !== $collections) {
            $data->getData();
        }

        $this->pruneUntranslatable($data, $kind);
    }

    // Takes off "data" every field a language cannot change, and off each entry of a translatable collection whatever is not prose
    private function pruneUntranslatable(FormInterface $data, string $kind): void
    {
        $translatable = $this->registry->getTranslatable($kind);
        $collections = $this->registry->getTranslatableCollections($kind);

        // Named first, then removed: taking children off the form being walked skips every other one
        foreach (array_keys($data->all()) as $name) {
            if (isset($collections[$name])) {
                $this->keepTranslatableEntries($data->get($name), $collections[$name]);

                continue;
            }

            if (!in_array($name, $translatable, true)) {
                $data->remove($name);
            }
        }
    }

    // Language screens can't add or delete cards, which would affect every language; form rebuilt as options are read-only
    private function lockCollectionSize(FormInterface $data, string $name): void
    {
        $collection = $data->get($name);
        $config = $collection->getConfig();

        $data->add($name, $config->getType()->getInnerType()::class, [
            ...$config->getOptions(),
            'allow_add' => false,
            'allow_delete' => false,
            'prototype' => false,
        ]);
    }

    // Same pruning inside repeated collections, keeping only each entry's translatable text
    /** @param list<string> $keys */
    private function keepTranslatableEntries(FormInterface $collection, array $keys): void
    {
        foreach ($collection as $entry) {
            foreach (array_keys($entry->all()) as $name) {
                if (!in_array($name, $keys, true)) {
                    $entry->remove($name);
                }
            }
        }
    }

    private function addMediaSubForm(FormInterface $form, string $kind): void
    {
        $accept = implode(',', $this->registry->getMediaTypes($kind));

        $constraints = 'hero' === $kind
            ? [new Count(max: self::HERO_MEDIA_MAX, maxMessage: 'text.hero_media_max')]
            : [];

        $form->add('medias', CollectionType::class, [
            'label' => 'label.media',
            'help' => $this->registry->getMediaHelp($kind),
            'entry_type' => MediaUploadType::class,
            'entry_options' => ['accept' => $accept, 'context' => $kind],
            'allow_add' => true,
            'allow_delete' => true,
            'by_reference' => false,
            'prototype' => true,
            'constraints' => $constraints,
        ]);

        // Unmapped: consumed directly from the submitted data by mergeMultiUpload() below (spliced into "medias" as brand new entries), never bound onto the entity itself
        if ($this->registry->allowsMultiUpload($kind)) {
            $form->add('mediaUpload', FileType::class, [
                'label' => 'label.media_multi_upload',
                'help' => 'label.media_multi_upload_help',
                'mapped' => false,
                'required' => false,
                'multiple' => true,
                'attr' => array_filter(['accept' => $accept]),
            ]);
        }
    }

    // Nested Block rows, recursively through this same type; $container is passed in rather than read via getData(), which throws "A cycle was detected" inside PRE_SET_DATA
    private function addSlotsSubForm(FormInterface $form, string $kind, ?Block $container, ?string $translationLocale = null): void
    {
        // Only set once persisted: a slot can't be dragged into a container with no id to relocate against
        $containerId = $container?->getId();
        $slotContext = $this->registry->getSlotContext($kind);

        // Surfaced on the container's own row too, so the editor needn't expand every slot to find it
        $legacySlots = $this->legacySlotLabels($container, $slotContext);

        $form->add('slots', CollectionType::class, [
            'label' => 'section_cards' === $kind ? 'label.slots_cards' : 'label.slots',
            'help' => [] === $legacySlots ? null : self::legacyKindHelp($slotContext, 'label.slots_legacy_kinds_help', 'label.slots_legacy_context_help'),
            'help_html' => true,
            'help_translation_parameters' => ['%blocks%' => implode(', ', $legacySlots)],
            'entry_type' => self::class,
            // The language travels down with them: a slot rendered without it would edit itself mapped, and what an editor writes in another language would land on the text the site was written in
            'entry_options' => ['context' => $slotContext, 'translation_locale' => $translationLocale],
            // A language screen translates what is there; the page is composed once, in the language it was written in
            'allow_add' => null === $translationLocale,
            'allow_delete' => null === $translationLocale,
            'by_reference' => false,
            'prototype' => true,
            'row_attr' => null !== $containerId ? [
                'data-ui-sort-group' => BlockMoveRowAttrBuilder::GROUP,
                'data-ui-move-target' => $containerId,
            ] : [],
        ]);

        $this->addSlotsMarker($form);
    }

    // Rendered with the collection and read on submit (SLOTS_RENDERED), unmapped, "data" set in add() so it isn't overwritten
    private function addSlotsMarker(FormInterface $form): void
    {
        $form->add(self::SLOTS_RENDERED, HiddenType::class, [
            'mapped' => false,
            'required' => false,
            'data' => '1',
        ]);
    }

    // Whether PHP cut this request body short - see SubmissionIntegrity. No request (a form built outside a request cycle, as the tests do) reads as complete: there is no truncated body to guard against
    private function isTruncatedSubmission(): bool
    {
        $request = $this->requestStack?->getCurrentRequest();

        return null !== $request && SubmissionIntegrity::isTruncated($request->request->all());
    }

    // Which of the two warnings a context gets: the columns one names the move that fixes it, and only holds where columns are what the slots are
    private static function legacyKindHelp(?string $context, string $columnsKey, string $genericKey): string
    {
        return BlockRegistry::FLEX_COLUMNS_SLOT_CONTEXT === $context ? $columnsKey : $genericKey;
    }

    // Worded exactly as the accordion headers, so the warning names blocks the editor can actually find
    private function legacySlotLabels(?Block $container, ?string $context): array
    {
        $labels = [];
        foreach ($container?->getSlots() ?? [] as $slot) {
            $kind = $slot->getKind();
            if (null !== $kind && $this->registry->has($kind) && !$this->registry->isAllowedInContext($kind, $context)) {
                // Escaped here rather than by Twig: the help text is rendered as HTML (help_html), and a block's own title, which its __toString() appends, is editor-provided content
                $labels[] = htmlspecialchars((string) $slot, ENT_QUOTES, 'UTF-8');
            }
        }

        return $labels;
    }

    // Consumes the "mediaUpload" multi-file input (if any), splicing its files into "medias" - see MultiUploadMerger for the actual entry-building logic
    private function mergeMultiUpload(array $submitted, string $kind): array
    {
        $files = $submitted['mediaUpload'] ?? null;
        unset($submitted['mediaUpload']);
        if (!$this->registry->allowsMultiUpload($kind) || empty($files) || !is_array($files)) {
            return $submitted;
        }

        // Only a PDF entry has a "name" field (see MediaUploadType::addBaseFields()), any other would reject it as an extra field
        $withName = \in_array('application/pdf', $this->registry->getMediaTypes($kind), true);
        $submitted['medias'] = MultiUploadMerger::merge($submitted['medias'] ?? [], $files, $withName);

        return $submitted;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Block::class,
            'label' => false,
            'translation_domain' => 'ui',
            // Limits "kind" choices to a context such as 'page' or 'menu' (BlockRegistry::groupedByCategory()), null meaning all
            'context' => null,
            // Non-default language being written: same fields, saved to the translation table (ContentTranslator), null for the block
            'translation_locale' => null,
        ]);
        $resolver->setAllowedTypes('context', ['null', 'string']);
        $resolver->setAllowedTypes('translation_locale', ['null', 'string']);
    }
}
