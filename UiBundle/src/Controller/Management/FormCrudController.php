<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Controller\Management;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\Export\ContentExporter;
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\UiBundle\Entity\Form;
use c975L\UiBundle\Entity\FormField;
use c975L\UiBundle\Entity\FormOutput;
use c975L\UiBundle\Form\FormFieldType;
use c975L\UiBundle\Form\FormLinksTranslationType;
use c975L\UiBundle\Form\FormLinkType;
use c975L\UiBundle\Form\FormOutputType;
use c975L\UiBundle\Form\Util\CollectionReconciler;
use c975L\UiBundle\Management\FormExportProvider;
use c975L\UiBundle\Management\FormImportProvider;
use c975L\UiBundle\Registry\FormActionRegistry;
use c975L\UiBundle\Repository\FormRepository;
use c975L\UiBundle\Service\ExpressionEvaluator;
use c975L\UiBundle\Service\FormFieldNamer;
use c975L\UiBundle\Service\FormTranslator;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldInterface;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\BatchActionDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Provider\AdminContextProvider;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

use function Symfony\Component\Translation\t;

// Generic admin screen for every Form; restricted seeded Forms keep their "name" locked and can't be deleted
class FormCrudController extends AbstractCrudController
{
    // Same query parameter the page screen uses, so the two language selectors read the same in the url bar
    public const string CONTENT_LOCALE_PARAM = 'contenu';

    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly FormFieldNamer $formFieldNamer,
        private readonly FormActionRegistry $actionRegistry,
        private readonly ExpressionEvaluator $expressionEvaluator,
        private readonly AdminContextProvider $adminContextProvider,
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
        private readonly TranslatorInterface $translator,
        private readonly FormRepository $formRepository,
        private readonly FormExportProvider $formExportProvider,
        private readonly ContentExporter $contentExporter,
        private readonly FormTranslator $formTranslator,
        private readonly SiteLocales $siteLocales,
        private readonly RequestStack $requestStack,
    ) {
    }

    // The non-writing language being edited, from the url's language selector, only ever a declared one
    private function contentLocale(): ?string
    {
        $asked = (string) $this->requestStack->getCurrentRequest()?->query->get(self::CONTENT_LOCALE_PARAM);

        return \in_array($asked, $this->formTranslator->getTranslatableLocales(), true) ? $asked : null;
    }

    public static function getEntityFqcn(): string
    {
        return Form::class;
    }

    #[\Override]
    public function persistEntity(EntityManagerInterface $entityManager, mixed $entityInstance): void
    {
        if ($entityInstance instanceof Form) {
            $this->formFieldNamer->nameFields($entityInstance);
        }

        parent::persistEntity($entityManager, $entityInstance);
    }

    #[\Override]
    public function updateEntity(EntityManagerInterface $entityManager, mixed $entityInstance): void
    {
        if ($entityInstance instanceof Form) {
            $this->formFieldNamer->nameFields($entityInstance);
        }

        parent::updateEntity($entityManager, $entityInstance);
    }

    // A seeded form is left in place with a warning here and not only hidden by displayIf(): EasyAdmin's delete and batch delete both end in this method, the rest of a batch still deleted
    #[\Override]
    public function deleteEntity(EntityManagerInterface $entityManager, mixed $entityInstance): void
    {
        if ($entityInstance instanceof Form && $entityInstance->isRestricted()) {
            $this->addFlash('warning', $this->translator->trans('flash.restricted_not_deleted', [], 'ui'));

            return;
        }

        parent::deleteEntity($entityManager, $entityInstance);
    }

    // Nothing to reconcile on a brand new Form, but its names still have to be derived before validation runs - see addNamingListener()
    #[\Override]
    public function createNewFormBuilder(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormBuilderInterface
    {
        $formBuilder = parent::createNewFormBuilder($entityDto, $formOptions, $context);
        $this->addNamingListener($formBuilder);

        return $formBuilder;
    }

    // Links' translations follow their words, read before mapping and carried after; language screens have no links to move
    private function addLinkTranslationListener(FormBuilderInterface $formBuilder): void
    {
        $before = null;

        $formBuilder->addEventListener(FormEvents::PRE_SUBMIT, static function (FormEvent $event) use (&$before): void {
            $form = $event->getForm()->getData();
            $before = $form instanceof Form && $event->getForm()->has('links') ? FormTranslator::linkLabels($form) : null;
        });

        $formBuilder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event) use (&$before): void {
            $form = $event->getData();
            if ($form instanceof Form && null !== $before) {
                $this->formTranslator->followMovedLinks($form, $before);
            }
        });
    }

    // Names fields and outputs before validation runs, else expressions are checked against stale names and renames break
    private function addNamingListener(FormBuilderInterface $formBuilder): void
    {
        $formBuilder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event): void {
            $form = $event->getData();
            if ($form instanceof Form) {
                $this->formFieldNamer->nameFields($form);
            }
        }, 10);
    }

    // Removing the last field submits no "fields" key, so it is normalized to [] or Symfony skips the removal
    #[\Override]
    public function createEditFormBuilder(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormBuilderInterface
    {
        $formBuilder = parent::createEditFormBuilder($entityDto, $formOptions, $context);

        $this->addNamingListener($formBuilder);
        $this->addLinkTranslationListener($formBuilder);

        $formBuilder->addEventListener(FormEvents::PRE_SUBMIT, function (FormEvent $event): void {
            $data = $event->getData();
            if (!is_array($data)) {
                return;
            }

            $form = $event->getForm()->getData();
            if ($form instanceof Form && $event->getForm()->has('fields')) {
                // A restricted field (see FormField::isRestricted()) is never removed, even from a tampered request: put back before ResizeFormListener (allow_delete) drops its row
                $data['fields'] = CollectionReconciler::restoreKept(
                    $event->getForm()->get('fields'),
                    $data['fields'] ?? [],
                    static fn (FormField $field): bool => $field->isRestricted()
                );
                $event->setData($data);

                CollectionReconciler::pruneRemoved(
                    $form->getFields(),
                    $data['fields'],
                    static function (FormField $field) use ($form): void {
                        if (!$field->isRestricted()) {
                            $form->removeField($field);
                        }
                    }
                );
            }

            if ($form instanceof Form) {
                // An output carries no "restricted" notion: every row an admin added, they can remove
                CollectionReconciler::pruneRemoved(
                    $form->getOutputs(),
                    $data['outputs'] ?? [],
                    static function (FormOutput $output) use ($form): void {
                        $form->removeOutput($output);
                    }
                );
            }

            // Same for "links", whose last row being removed would otherwise leave Form::setLinks() never called and the old links in place
            foreach (['fields', 'outputs', 'links'] as $collection) {
                if (!isset($data[$collection])) {
                    $data[$collection] = [];
                    $event->setData($data);
                }
            }
        });

        return $formBuilder;
    }

    // Exports checked Forms with fields and outputs as a zip for re-import, admin only like the screen
    #[AdminRoute]
    public function exportSelection(AdminContext $context, BatchActionDto $batchActionDto): Response
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-admin'));

        if (Form::class !== $batchActionDto->getEntityFqcn()) {
            throw new BadRequestHttpException();
        }

        if (!$this->isCsrfTokenValid('ea-batch-action-exportSelection-' . $batchActionDto->getEntityFqcn(), $batchActionDto->getCsrfToken())) {
            return $this->redirect($this->adminUrlGenerator->setController(self::class)->setAction(Action::INDEX)->generateUrl());
        }

        $data = $this->formExportProvider->serialize($this->formRepository->findBy(['id' => $batchActionDto->getEntityIds()]));

        return $this->contentExporter->export(FormImportProvider::KIND, $data['items'], $data['files']);
    }

    // The same form in the edited language, without add or delete, as removing a field would remove it from every language
    /** @return iterable<FieldInterface> */
    private function translationFields(): iterable
    {
        yield CollectionField::new('fields')
            ->setLabel(t('label.fields', [], 'ui'))
            ->setEntryType(FormFieldType::class)
            ->allowAdd(false)
            ->allowDelete(false)
            ->setFormTypeOption('by_reference', false)
            ->setFormTypeOption('entry_options.translation_locale', $this->contentLocale());

        yield CollectionField::new('outputs')
            ->setLabel(t('label.outputs', [], 'ui'))
            ->setEntryType(FormOutputType::class)
            ->allowAdd(false)
            ->allowDelete(false)
            ->setFormTypeOption('by_reference', false)
            ->setFormTypeOption('entry_options.translation_locale', $this->contentLocale());

        // The links under the submit button, by their labels alone: a link is added or removed on the composing screen, for every language at once
        $form = $this->adminContextProvider->getContext()?->getEntity()?->getInstance();
        if ($form instanceof Form && [] !== $form->getLinks()) {
            yield Field::new('linksTranslation')
                ->setLabel(t('label.form_links', [], 'ui'))
                ->setFormType(FormLinksTranslationType::class)
                ->setFormTypeOptions(['ui_form' => $form, 'translation_locale' => (string) $this->contentLocale()]);
        }
    }

    #[\Override]
    public function configureFields(string $pageName): iterable
    {
        $entity = $this->adminContextProvider->getContext()?->getEntity()?->getInstance();
        $isRestricted = $entity instanceof Form && $entity->isRestricted();

        // A language screen shows what a language can change and nothing else: the form is named, configured and enabled once, in the language it was written in
        if (Crud::PAGE_EDIT === $pageName && null !== $this->contentLocale()) {
            return $this->translationFields();
        }

        $actionKeys = $this->actionRegistry->getKeys();

        return [
            IdField::new('id')
                ->hideOnForm(),
            TextField::new('name')
                ->setLabel(t('label.name', [], 'ui'))
                ->setFormTypeOption('disabled', $isRestricted),
            ChoiceField::new('action')
                ->setLabel(t('label.action', [], 'ui'))
                ->setChoices(array_combine($actionKeys, $actionKeys))
                ->setFormTypeOption('required', false)
                ->setHelp(t('label.action_help', [], 'ui')),
            TextareaField::new('actionConfigJson')
                ->setLabel(t('label.action_config', [], 'ui'))
                ->setFormTypeOption('required', false)
                ->setHelp(t('label.action_config_help', [], 'ui'))
                // A typo in the JSON would otherwise save the form with its action settings reduced to the links
                ->setFormTypeOption('constraints', [new Assert\Json()])
                ->hideOnIndex(),
            BooleanField::new('enabled')
                ->setLabel(t('label.form_enabled', [], 'ui'))
                ->renderAsSwitch(true),
            BooleanField::new('restricted')
                ->setLabel(t('label.restricted', [], 'ui'))
                ->setFormTypeOption('disabled', true)
                ->hideOnIndex(),
            // Which column a calculator's visitor reads first, with the Form's other switches; inert without outputs
            BooleanField::new('outputsFirst')
                ->setLabel(t('label.form_outputs_first', [], 'ui'))
                ->setHelp(t('label.form_outputs_first_help', [], 'ui'))
                ->renderAsSwitch(true)
                ->hideOnIndex(),
            CollectionField::new('fields')
                ->setLabel(t('label.fields', [], 'ui'))
                ->setEntryType(FormFieldType::class)
                ->allowAdd()
                ->allowDelete()
                ->setFormTypeOption('by_reference', false)
                // Data for form-field-template.js to offer ready-made fields, set via "row_attr", placeholder translated server-side
                ->setFormTypeOption('row_attr', [
                    'data-form-field-template-catalog-url' => $this->adminUrlGenerator
                        ->unsetAll()
                        ->setController(FormFieldTemplateCrudController::class)
                        ->setAction('catalog')
                        ->generateUrl(),
                    'data-form-field-template-picker-placeholder' => $this->translator->trans('label.form_field_template_picker_placeholder', [], 'ui'),
                ])
                ->hideOnIndex(),
            // A Form with any of these is a calculator, needing no action unless also sent; declared after "fields" its expressions read
            CollectionField::new('outputs')
                ->setLabel(t('label.outputs', [], 'ui'))
                ->setEntryType(FormOutputType::class)
                ->allowAdd()
                ->allowDelete()
                ->setFormTypeOption('by_reference', false)
                // Shows current variable names, which are slugs from labels nobody can guess; unsaved fields are absent
                ->setHelp($this->outputsHelp($entity instanceof Form ? $entity : null))
                // Three row attributes read by the client: the guided project highlight and formula-variables.js's variables as json
                ->setFormTypeOption('row_attr', [
                    'data-form-outputs-collection' => 'true',
                    'data-form-outputs-variables' => json_encode($entity instanceof Form ? $this->expressionEvaluator->variableNames($entity) : [], \JSON_THROW_ON_ERROR),
                    'data-form-outputs-variables-hint' => $this->translator->trans('label.formula_variables_hint', [], 'ui'),
                ])
                ->hideOnIndex(),
            // Virtual property over Form::$actionConfig, declared after "actionConfigJson" so links are saved on top of the raw JSON
            CollectionField::new('links')
                ->setLabel(t('label.form_links', [], 'ui'))
                ->setEntryType(FormLinkType::class)
                ->allowAdd()
                ->allowDelete()
                ->setFormTypeOption('by_reference', false)
                ->setHelp(t('label.form_links_help', [], 'ui'))
                // What the "ui-form" guided project highlights, EasyAdmin putting no id on a collection's row
                ->setFormTypeOption('row_attr', ['data-form-links-collection' => 'true'])
                ->hideOnIndex(),
        ];
    }

    private function outputsHelp(?Form $form): TranslatableInterface
    {
        $variableNames = null === $form ? [] : $this->expressionEvaluator->variableNames($form);
        if ([] === $variableNames) {
            return t('label.outputs_help', [], 'ui');
        }

        return t('label.outputs_help_variables', ['%variables%' => implode(', ', $variableNames)], 'ui');
    }

    #[\Override]
    public function configureActions(Actions $actions): Actions
    {
        $role = $this->configService->get('site-role-admin');

        // Toolbar button to the field template catalog, used on the "fields" collection above
        $formFieldTemplatesAction = Action::new('formFieldTemplates', t('label.form_field_templates', [], 'ui'), 'fas fa-list-check')
            ->linkToUrl($this->adminUrlGenerator->unsetAll()->setController(FormFieldTemplateCrudController::class)->generateUrl())
            ->createAsGlobalAction();

        // Lets the admin back out of a create/edit without saving - mirrors EasyAdmin's own built-in actions (linkToCrudAction targeting INDEX, same as Action::INDEX itself)
        $cancelAction = Action::new('cancel', $this->translator->trans('action.cancel', [], 'EasyAdminBundle'), 'fa fa-times')
            ->linkToCrudAction(Action::INDEX);

        // Exports the selection like PageCrudController, since no deployment carries a calculator's formulas
        $exportAction = Action::new('exportSelection', t('action.export_selection', [], 'ui'), 'fa fa-file-export')
            ->createAsBatchAction()
            ->linkToCrudAction('exportSelection');

        return $actions
            ->add(Crud::PAGE_INDEX, $formFieldTemplatesAction)
            ->add(Crud::PAGE_INDEX, $exportAction)
            ->setPermission('exportSelection', $role)
            ->add(Crud::PAGE_NEW, $cancelAction)
            ->add(Crud::PAGE_EDIT, $cancelAction)
            ->update(Crud::PAGE_INDEX, Action::EDIT, fn (Action $action) => $action->setLabel(false)->setIcon('fas fa-pencil'))
            ->update(Crud::PAGE_INDEX, Action::DELETE, fn (Action $action) => $action
                ->setLabel(false)
                ->setIcon('fas fa-trash')
                ->displayIf(static fn (Form $form): bool => !$form->isRestricted()))
            ->setPermission(Action::INDEX, $role)
            ->setPermission(Action::NEW, $role)
            ->setPermission(Action::EDIT, $role)
            ->setPermission(Action::DELETE, $role)
            ->setPermission('formFieldTemplates', $role)
            // Detail adds no information beyond what edit already shows
            ->disable(Action::DETAIL)
        ;
    }

    // What the language selector at the top of the edit screen needs: the languages offered, the one being written, and where each of them opens the very same form
    #[\Override]
    public function configureResponseParameters(KeyValueStore $responseParameters): KeyValueStore
    {
        if (Crud::PAGE_EDIT !== $responseParameters->get('pageName')) {
            return parent::configureResponseParameters($responseParameters);
        }

        $entity = $responseParameters->get('entity')?->getInstance();
        if (!$entity instanceof Form || null === $entity->getId()) {
            return parent::configureResponseParameters($responseParameters);
        }

        $locales = $this->formTranslator->getTranslatableLocales();

        $urls = [];
        foreach ([null, ...$locales] as $locale) {
            $urls[$locale ?? ''] = $this->adminUrlGenerator
                ->setController(self::class)
                ->setAction(Action::EDIT)
                ->setEntityId($entity->getId())
                ->set(self::CONTENT_LOCALE_PARAM, $locale)
                ->generateUrl();
        }

        $responseParameters->set('form_content_locales', $locales);
        $responseParameters->set('form_content_locale', $this->contentLocale());
        $responseParameters->set('form_default_locale', $this->siteLocales->getDefaultLocale());
        $responseParameters->set('form_content_urls', $urls);

        return parent::configureResponseParameters($responseParameters);
    }

    #[\Override]
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->showEntityActionsInlined()
            ->setEntityPermission($this->configService->get('site-role-admin'))
            ->overrideTemplate('crud/index', '@c975LUi/management/form_crud_index.html.twig')
            ->overrideTemplate('crud/edit', '@c975LUi/management/form_crud_edit.html.twig')
            ->overrideTemplate('crud/new', '@c975LUi/management/form_crud_new.html.twig')
        ;
    }
}
