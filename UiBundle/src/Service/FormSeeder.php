<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\UiBundle\Entity\EmailBlock;
use c975L\UiBundle\Entity\EmailTemplate;
use c975L\UiBundle\Entity\Form;
use c975L\UiBundle\Entity\FormField;
use c975L\UiBundle\Repository\EmailTemplateRepository;
use c975L\UiBundle\Repository\FormRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

// Seeds bundles' restricted Form and EmailTemplate rows without flushing, so a batch is one transaction
class FormSeeder
{
    // What this run has already queued, which the repository cannot see before the caller's flush: a batch naming the same form twice would otherwise write it twice and break on the unique index
    /** @var array<string, Form> */
    private array $queuedForms = [];

    /** @var array<string, EmailTemplate> */
    private array $queuedTemplates = [];

    // Newly created fields with translations to write after flush, having no ids yet
    /** @var list<array{0: FormField, 1: string, 2: array<string, string|null>}> */
    private array $queuedTranslations = [];

    // The link labels of the forms this run has just created, written after the same flush
    /** @var list<array{0: Form, 1: string, 2: array<int, string>}> */
    private array $queuedLinkTranslations = [];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly FormRepository $formRepository,
        private readonly EmailTemplateRepository $emailTemplateRepository,
        private readonly EmailTemplateFactory $emailTemplateFactory,
        private readonly FormTranslator $formTranslator,
        #[Autowire(param: 'kernel.default_locale')]
        private readonly string $defaultLocale,
        /** @var string[] */
        #[Autowire(param: 'kernel.enabled_locales')]
        private readonly array $enabledLocales = [],
    ) {
    }

    // Idempotently seeds or backfills a restricted Form, never overwriting admin-edited urls or links
    /**
     * @param array<string, array<string, array{0: string, 1: string, 2: ?string, 3?: bool}>> $coreFieldsByLocale locale => field name => [type, label, url, required (true when left out)], the locale actually used being kernel.default_locale (falling back on "en"): Form::$name is unique site-wide, so there is one "contact" Form, not one per locale
     * @param array<string, list<array{label: string, url: string}>>                          $linksByLocale      locale => the links shown under the submit button (see Form::getLinks()), same locale resolution as the fields above
     */
    public function ensureForm(string $name, array $coreFieldsByLocale, ?string $action = null, ?array $actionConfig = null, array $linksByLocale = []): void
    {
        $fields = $this->forLocale($coreFieldsByLocale);

        // Merged into the action config rather than passed around on its own, that being where a Form keeps them
        $links = $this->forLocale($linksByLocale);
        if ([] !== $links) {
            $actionConfig = array_merge($actionConfig ?? [], ['links' => $links]);
        }

        $existing = $this->formRepository->findOneBy(['name' => $name]) ?? $this->queuedForms[$name] ?? null;
        if (null !== $existing) {
            $this->backfillForm($existing, $fields, $action, $actionConfig);

            return;
        }

        $this->entityManager->persist($this->queuedForms[$name] = $this->buildForm($name, $fields, $action, $actionConfig));
        $this->queueTranslations($this->queuedForms[$name], $coreFieldsByLocale);
        $this->queueLinkTranslations($this->queuedForms[$name], $linksByLocale);
    }

    // Keeps the other languages' labels of a form's links just created, under the same rule as its fields' labels
    /** @param array<string, list<array{label: string, url: string}>> $linksByLocale */
    private function queueLinkTranslations(Form $form, array $linksByLocale): void
    {
        $links = $form->getLinks();

        foreach ($this->formTranslator->getTranslatableLocales() as $locale) {
            $labels = [];
            foreach ($linksByLocale[$locale] ?? [] as $index => $link) {
                if (isset($links[$index]) && $link['label'] !== $links[$index]['label']) {
                    $labels[$index] = $link['label'];
                }
            }

            if ([] !== $labels) {
                $this->queuedLinkTranslations[] = [$form, $locale, $labels];
            }
        }
    }

    // Stages translations only for a form just created, leaving admin-owned ones and unshipped languages alone
    /** @param array<string, array<string, array{0: string, 1: string, 2: ?string}>> $coreFieldsByLocale */
    private function queueTranslations(Form $form, array $coreFieldsByLocale): void
    {
        foreach ($this->formTranslator->getTranslatableLocales() as $locale) {
            $translated = $coreFieldsByLocale[$locale] ?? [];
            if ([] === $translated) {
                continue;
            }

            foreach ($form->getFields() as $field) {
                $label = $translated[(string) $field->getName()][1] ?? null;
                if (null !== $label && $label !== $field->getLabel()) {
                    $this->queuedTranslations[] = [$field, $locale, ['label' => $label]];
                }
            }
        }
    }

    // Writes what queueTranslations() kept, the fields now carrying the ids they were waiting for. Emptied on the way out, so a second flush writes nothing twice.
    public function writeQueuedTranslations(): void
    {
        $queued = $this->queuedTranslations;
        $this->queuedTranslations = [];

        foreach ($queued as [$field, $locale, $values]) {
            $this->formTranslator->store($field, $locale, $values);
        }

        $queuedLinks = $this->queuedLinkTranslations;
        $this->queuedLinkTranslations = [];

        foreach ($queuedLinks as [$form, $locale, $labels]) {
            $this->formTranslator->storeLinks($form, $locale, $labels);
        }
    }

    // kernel.default_locale's own wording, falling back on "en" for a locale the caller ships none for
    private function forLocale(array $byLocale): array
    {
        return $byLocale[$this->defaultLocale] ?? $byLocale['en'] ?? [];
    }

    // Seeds one restricted EmailTemplate per site language, adopting localeless ones, the site's own even when empty
    /**
     * @param array<string, array<int, array{0: string, 1: ?string, 2: ?string, 3: ?string, 4: ?string, 5: ?string}>> $blocksByLocale locale => list of [type, heading, level, content, label, url] tuples, unused positions left null
     *
     * @return int how many data blocks were backfilled into templates already in place - reported by the command, a
     *             block appearing in a site's e-mail being something its admin should read about rather than discover
     */
    public function ensureEmailTemplate(string $name, array $blocksByLocale): int
    {
        $backfilled = 0;

        foreach (array_unique([$this->defaultLocale, ...$this->enabledLocales]) as $locale) {
            $isDefault = $locale === $this->defaultLocale;
            $blocks = $this->blocksFor($blocksByLocale, $locale, $isDefault);
            if (!$isDefault && [] === $blocks) {
                continue;
            }

            $emailTemplate = $this->existingEmailTemplate($name, $locale, $isDefault);

            if ($emailTemplate instanceof EmailTemplate) {
                $backfilled += $this->backfillEmailTemplate($emailTemplate, $blocks);

                continue;
            }

            $this->entityManager->persist(
                $this->queuedTemplates[$name . '|' . $locale] = $this->emailTemplateFactory->build($name, $locale, $blocks),
            );
        }

        return $backfilled;
    }

    // The wording a locale is seeded with: its own, or - for the site's own language alone - the English the declaration is written in.
    /**
     * @param array<string, array<int, array{0: string, 1: ?string, 2: ?string, 3: ?string, 4: ?string, 5: ?string}>> $blocksByLocale
     *
     * @return array<int, array{0: string, 1: ?string, 2: ?string, 3: ?string, 4: ?string, 5: ?string}>
     */
    private function blocksFor(array $blocksByLocale, string $locale, bool $isDefault): array
    {
        return $blocksByLocale[$locale] ?? ($isDefault ? ($blocksByLocale['en'] ?? []) : []);
    }

    // The row this run would fill rather than create: one already in place, one it has queued itself, or - for the site's own language - one written before e-mails had a language
    private function existingEmailTemplate(string $name, string $locale, bool $isDefault): ?EmailTemplate
    {
        return $this->emailTemplateRepository->findOneBy(['name' => $name, 'locale' => $locale])
            ?? $this->queuedTemplates[$name . '|' . $locale] ?? ($isDefault ? $this->adoptLocaleless($name) : null);
    }

    // Gives a pre-language template the site's locale when none exists for it, saved by the caller's flush
    private function adoptLocaleless(string $name): ?EmailTemplate
    {
        $emailTemplate = $this->emailTemplateRepository->findOneBy(['name' => $name, 'locale' => '']);

        return $emailTemplate?->setLocale($this->defaultLocale);
    }

    // Appends newly declared data blocks once per template (tracked in $seededBlocks), so removed ones stay removed
    /** @param array<int, array{0: string, 1: ?string, 2: ?string, 3: ?string, 4: ?string, 5: ?string}> $blocks */
    private function backfillEmailTemplate(EmailTemplate $emailTemplate, array $blocks): int
    {
        $added = 0;
        $held = [];
        $position = -1;
        foreach ($emailTemplate->getBlocks() as $block) {
            $position = max($position, $block->getPosition() ?? 0);
            if ($block->isDataBlock() && null !== $block->getLabel()) {
                $held[] = $block->getLabel();
            }
        }

        $changed = false;
        foreach ($blocks as [$type, $heading, $level, $content, $label, $url]) {
            if (!in_array($type, EmailBlock::DATA_TYPES, true) || null === $label) {
                continue;
            }

            // Held right now, or offered once before and since removed: either way this template has had it
            if (in_array($label, $held, true) || $emailTemplate->hasBlockBeenSeeded($label)) {
                $emailTemplate->markBlockSeeded($label);
                $changed = true;

                continue;
            }

            $emailTemplate->addBlock(
                new EmailBlock()
                    ->setType($type)
                    ->setHeading($heading)
                    ->setLevel($level)
                    ->setContent($content)
                    ->setLabel($label)
                    ->setUrl($url)
                    ->setPosition(++$position)
            );
            $emailTemplate->markBlockSeeded($label);
            $changed = true;
            ++$added;
        }

        if ($changed) {
            $this->entityManager->persist($emailTemplate);
        }

        return $added;
    }

    // A Form seeded by an earlier version brought up to date in place - only ever on a still-restricted Form/field, so nothing an admin has taken over is touched
    private function backfillForm(Form $form, array $fields, ?string $action, ?array $actionConfig): void
    {
        if ($form->isRestricted()) {
            $this->backfillAction($form, $action, $actionConfig);
            $this->backfillLinks($form, $actionConfig);
        }

        $this->backfillFieldUrls($form, $fields);
    }

    // A renamed action takes its own config with it
    private function backfillAction(Form $form, ?string $action, ?array $actionConfig): void
    {
        if ($form->getAction() === $action) {
            return;
        }

        $form->setAction($action);

        // Action config is replaced on action change, except "links", which follow the never-overwrite rule
        $links = $form->getActionConfig()['links'] ?? null;
        $form->setActionConfig(null === $links ? $actionConfig : array_merge($actionConfig ?? [], ['links' => $links]));
        $this->entityManager->persist($form);
    }

    // Backfilled on its own, same rule as a field's "url": a Form seeded before it declared any link gets them, one whose links an admin has already edited (emptied or otherwise) keeps that version
    private function backfillLinks(Form $form, ?array $actionConfig): void
    {
        if (!isset($actionConfig['links']) || array_key_exists('links', $form->getActionConfig() ?? [])) {
            return;
        }

        $form->setLinks($actionConfig['links']);
        $this->entityManager->persist($form);
    }

    // A restricted field seeded before its bundle declared an address gets it, one that already carries one keeps it
    private function backfillFieldUrls(Form $form, array $fields): void
    {
        foreach ($form->getFields() as $field) {
            $url = $fields[$field->getName()][2] ?? null;
            if ($field->isRestricted() && null === $field->getUrl() && null !== $url) {
                $field->setUrl($url);
                $this->entityManager->persist($field);
            }
        }
    }

    // $fields entries are [type, label, url] tuples, in the order they're declared
    private function buildForm(string $name, array $fields, ?string $action, ?array $actionConfig): Form
    {
        $form = new Form()
            ->setName($name)
            ->setAction($action)
            ->setRestricted(true)
            ->setActionConfig($actionConfig);

        $position = 0;
        foreach ($fields as $fieldName => $field) {
            [$type, $label, $url] = $field;
            $form->addField(
                new FormField()
                    ->setName($fieldName)
                    ->setLabel($label)
                    ->setType($type)
                    ->setUrl($url)
                    // Required unless the declaration says otherwise, an address asked only for an answer being optional
                    ->setRequired($field[3] ?? true)
                    ->setPosition($position++)
                    ->setRestricted(true)
            );
        }

        return $form;
    }
}
