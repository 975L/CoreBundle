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
use c975L\UiBundle\Controller\MediaController;
use c975L\UiBundle\Entity\Media;
use c975L\UiBundle\Form\ImageClassChoiceType;
use c975L\UiBundle\Form\MediaUsagesType;
use c975L\UiBundle\Listener\VichPdfThumbnailListener;
use c975L\UiBundle\Registry\MediaUsageRegistry;
use c975L\UiBundle\Repository\MediaRepository;
use c975L\UiBundle\Service\MediaDimensionsFiller;
use c975L\UiBundle\Twig\DocumentExtension;
use c975L\UiBundle\Validator\AllowedUploadExtension;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Collection\EntityCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Validator\Constraints\File as FileConstraint;
use Symfony\Contracts\Translation\TranslatorInterface;
use Vich\UploaderBundle\Form\Type\VichImageType;

use function Symfony\Component\Translation\t;

// Cross-bundle media library showing each usage; site role graphics stay read-only, managed by SiteGraphicCrudController
class MediaCrudController extends AbstractCrudController
{
    // Kept in line with php.ini's upload_max_filesize/post_max_size - MediaUploadType (the Block-attached upload form) has no such constraint of its own and simply relies on those same ini limits
    private const string MAX_FILE_SIZE = '100M';

    // Query parameter the gallery's own link toggles, to show back what is only used by an owner in the bin
    public const string BINNED_PARAM = 'binned';

    // How many rows the gallery is leaving out, read by index() once createIndexQueryBuilder() has counted them - there is no second query for it, and no link offered when there is nothing to show back
    private int $binnedOnlyCount = 0;

    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly MediaDimensionsFiller $mediaDimensionsFiller,
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
        private readonly ConfigServiceInterface $configService,
        private readonly Security $security,
        private readonly MediaUsageRegistry $mediaUsageRegistry,
        private readonly MediaRepository $mediaRepository,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
        private readonly DocumentExtension $documentExtension,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Media::class;
    }

    // Role read from config like other CRUDs, since editing content needs it; deletion is bounded by usages (see delete())
    private function roleNeeded(): string
    {
        return (string) $this->configService->get('site-role-editor');
    }

    // Gives the gallery the edit url of role-carrying rows, read-only here, so thumbnails open SiteGraphicCrudController
    #[\Override]
    public function index(AdminContext $context): KeyValueStore | Response
    {
        $responseParameters = parent::index($context);

        if ($responseParameters instanceof KeyValueStore) {
            $responseParameters->set('site_graphic_urls', $this->siteGraphicUrls($responseParameters->get('entities')));
            $responseParameters->set('binned_only_count', $this->binnedOnlyCount);
            $responseParameters->set('binned_only_shown', $this->showsBinnedOnly());
        }

        return $responseParameters;
    }

    // A media still attached to a block, page or site graphic can't be deleted, using the same usages the edit form lists
    #[\Override]
    public function delete(AdminContext $context): KeyValueStore | Response
    {
        $media = $context->getEntity()->getInstance();

        if ($media instanceof Media && $this->isUsed($media)) {
            $this->addFlash('danger', $this->translator->trans('flash.media_used_not_deleted', [], 'ui'));

            return $this->redirect($this->adminUrlGenerator
                ->unsetAll()
                ->setController($context->getCrud()->getControllerFqcn())
                ->setAction(Action::INDEX)
                ->generateUrl());
        }

        return parent::delete($context);
    }

    // The same guard, server side: delete() above only explains it, and whatever ends here (a tampered request, another caller) is refused
    #[\Override]
    public function deleteEntity(EntityManagerInterface $entityManager, mixed $entityInstance): void
    {
        if ($entityInstance instanceof Media && $this->isUsed($entityInstance)) {
            throw $this->createAccessDeniedException();
        }

        parent::deleteEntity($entityManager, $entityInstance);
    }

    #[\Override]
    public function persistEntity(EntityManagerInterface $entityManager, mixed $entityInstance): void
    {
        if ($entityInstance instanceof Media) {
            $this->mediaDimensionsFiller->fillIfBlank($entityInstance);
        }

        parent::persistEntity($entityManager, $entityInstance);
    }

    // Same protection as MediaUploadType's POST_SUBMIT, else blank width/height inputs would erase the auto-detected size
    #[\Override]
    public function updateEntity(EntityManagerInterface $entityManager, mixed $entityInstance): void
    {
        if ($entityInstance instanceof Media) {
            $this->mediaDimensionsFiller->fillIfBlank($entityInstance);
        }

        parent::updateEntity($entityManager, $entityInstance);
    }

    // Hides medias only drawn by binned pages; nothing is deleted, restoring brings them back and a gallery link shows them
    #[\Override]
    public function createIndexQueryBuilder(SearchDto $searchDto, EntityDto $entityDto, FieldCollection $fields, FilterCollection $filters): QueryBuilder
    {
        $queryBuilder = parent::createIndexQueryBuilder($searchDto, $entityDto, $fields, $filters);

        $binnedOnly = $this->mediaUsageRegistry->getBinnedOnlyMediaIds($this->mediaRepository->findAttachedToBlock());
        $this->binnedOnlyCount = \count($binnedOnly);

        if ([] === $binnedOnly || $this->showsBinnedOnly()) {
            return $queryBuilder;
        }

        return $queryBuilder
            ->andWhere(sprintf('%s.id NOT IN (:binnedOnly)', $queryBuilder->getRootAliases()[0]))
            ->setParameter('binnedOnly', $binnedOnly)
        ;
    }

    // Whether the admin asked to see them back, from the gallery's own link
    private function showsBinnedOnly(): bool
    {
        return (bool) $this->getContext()?->getRequest()->query->getBoolean(self::BINNED_PARAM);
    }

    #[\Override]
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular(t('label.media', [], 'ui'))
            ->setEntityLabelInPlural(t('label.media_library', [], 'ui'))
            ->setEntityPermission($this->roleNeeded())
            ->setDefaultSort(['id' => 'DESC'])
            ->overrideTemplate('crud/index', '@c975LUi/management/media_index.html.twig')
            ->overrideTemplate('crud/edit', '@c975LUi/management/media_crud_edit.html.twig')
            ->overrideTemplate('crud/new', '@c975LUi/management/media_crud_new.html.twig')
        ;
    }

    #[\Override]
    public function configureActions(Actions $actions): Actions
    {
        // Lets the admin back out of a create/edit without saving - mirrors EasyAdmin's own built-in actions (linkToCrudAction targeting INDEX, same as Action::INDEX itself)
        $cancelAction = Action::new('cancel', t('action.cancel', domain: 'EasyAdminBundle'), 'fa fa-times')
            ->linkToCrudAction(Action::INDEX);

        return $actions
            ->add(Crud::PAGE_NEW, $cancelAction)
            ->add(Crud::PAGE_EDIT, $cancelAction)
            ->setPermission(Action::INDEX, $this->roleNeeded())
            ->setPermission(Action::EDIT, $this->roleNeeded())
            ->setPermission(Action::DELETE, $this->roleNeeded())
            // Site-wide graphics (role set) are only editable from SiteGraphicCrudController
            ->update(Crud::PAGE_INDEX, Action::EDIT, fn (Action $action) => EasyAdminActionHelper::toIconOnly(
                $action->displayIf(static fn (Media $media): bool => null === $media->getRole()),
                $this->translator->trans('action.edit', [], 'EasyAdminBundle'),
            ))
            ->update(Crud::PAGE_INDEX, Action::DELETE, fn (Action $action) => EasyAdminActionHelper::toIconOnly(
                $action->displayIf(static fn (Media $media): bool => null === $media->getRole()),
                $this->translator->trans('action.delete', [], 'EasyAdminBundle'),
            ))
            // Same role as the rest of the library: an editor adds an image straight from here, which the "ui-media-add" guided project walks
            ->setPermission(Action::NEW, $this->roleNeeded())
            // Detail is disabled, adding nothing over edit and not showing the file; thumbnails open a form instead
            ->disable(Action::DETAIL)
            // EasyAdmin's batch delete calls deleteEntity() straight away, which would refuse the whole batch on the first media still in use: one media at a time, with delete()'s explanation
            ->disable(Action::BATCH_DELETE)
        ;
    }

    #[\Override]
    public function configureFields(string $pageName): iterable
    {
        return [
            // Forms only, since the index is a thumbnail gallery; setFormType() is required, or New/Edit render the raw "id" as editable
            Field::new('id')
                ->setLabel(t('label.used_in', [], 'ui'))
                ->setFormType(MediaUsagesType::class)
                ->setRequired(false)
                ->onlyOnForms(),

            Field::new('file')
                ->setLabel(t('label.file', [], 'ui'))
                ->setFormType(VichImageType::class)
                ->setFormTypeOptions([
                    'required' => false,
                    'allow_delete' => true,
                    // A document reserved to members is no longer under public/: the link goes through the route a member opens it from
                    'download_uri' => fn (Media $media, ?string $uri): ?string => $media->isMembersOnly()
                        ? $this->generateUrl(MediaController::ROUTE, ['id' => $media->getId()])
                        : $uri,
                    'asset_helper' => true,
                    // Uses the .webp thumbnail as image_uri for PDFs, which would otherwise render a dead <img>
                    'image_uri' => function (Media $media, ?string $originalUri): ?string {
                        if (null === $originalUri || 'application/pdf' !== $media->getMimeType()) {
                            return $originalUri;
                        }

                        // A document reserved to members keeps its thumbnail next to it outside public/, reached through the route serving it to a signed-in visitor - the same answer the block gets
                        if ($media->isMembersOnly()) {
                            return $this->documentExtension->getThumbnailUrl($media);
                        }

                        $webpPath = VichPdfThumbnailListener::toWebpPath($originalUri);

                        return is_file($this->projectDir . '/public/' . $webpPath) ? $webpPath : $originalUri;
                    },
                    // Without this the "delete file" label resolves in a domain lacking the key, as fixed in MediaUploadType
                    'delete_label_translation_domain' => 'messages',
                    'constraints' => [
                        new FileConstraint(maxSize: self::MAX_FILE_SIZE),
                        new AllowedUploadExtension(),
                    ],
                ])
                ->onlyOnForms(),

            TextField::new('alt')
                ->setLabel(t('label.alt_text', [], 'ui'))
                ->hideOnIndex(),

            // Slugified into the stored filename instead of "block-{kind}-{id}", applied on the next upload only; differs from "label"
            TextField::new('name')
                ->setLabel(t('label.file_name', [], 'ui'))
                ->setHelp(t('label.file_name_help', [], 'ui'))
                ->hideOnIndex(),

            TextField::new('label')
                ->setLabel(t('label.caption', [], 'ui'))
                ->hideOnIndex(),

            // Same fields as the caption/positioning group in MediaUploadType (the Block form), kept in parity so editing a Media from the library isn't missing anything a Block's own inline media form offers
            TextField::new('width')
                ->setLabel(t('label.width', [], 'ui'))
                ->setHelp(t('label.width_help', [], 'ui'))
                ->hideOnIndex(),

            TextField::new('height')
                ->setLabel(t('label.height', [], 'ui'))
                ->setHelp(t('label.height_help', [], 'ui'))
                ->hideOnIndex(),

            BooleanField::new('above')
                ->setLabel(t('label.caption_above', [], 'ui'))
                ->hideOnIndex(),

            // Native ChoiceField, since TextField rejects arrays and Field becomes ArrayField colliding with ImageClassChoiceType
            ChoiceField::new('cssClasses')
                ->setLabel(t('label.css_classes', [], 'ui'))
                ->setTranslatableChoices(array_combine(
                    array_values(ImageClassChoiceType::CHOICES),
                    array_map(static fn (string $labelKey) => t($labelKey, [], 'ui'), array_keys(ImageClassChoiceType::CHOICES))
                ))
                ->allowMultipleChoices()
                ->onlyOnForms(),

            TextField::new('credits')
                ->setLabel(t('label.credits', [], 'ui'))
                ->hideOnIndex(),

            BooleanField::new('rightsReserved')
                ->setLabel(t('label.rights_reserved', [], 'ui'))
                ->hideOnIndex(),

            // Same switch as MediaUploadType's - Media::isMembersOnly() ignores it on anything but a PDF
            BooleanField::new('membersOnly')
                ->setLabel(t('label.members_only', [], 'ui'))
                ->setHelp(t('label.members_only_help', [], 'ui'))
                ->hideOnIndex(),
        ];
    }

    // Whether at least one provider still points at this media - a site-wide graphic role included, those rows being read-only here anyway
    private function isUsed(Media $media): bool
    {
        return [] !== ($this->mediaUsageRegistry->getUsages([$media])[$media->getId()] ?? []);
    }

    // Edit urls in SiteGraphicCrudController for role-carrying media, keyed by id; block medias keep their Edit action
    private function siteGraphicUrls(EntityCollection $entities): array
    {
        $urls = [];

        // Same permission as SiteGraphicCrudController, without which the thumbnail has no url instead of leading to a 403
        if (!$this->security->isGranted((string) $this->configService->get('site-role-editor'))) {
            return $urls;
        }

        foreach ($entities as $entity) {
            $media = $entity->getInstance();

            if ($media instanceof Media && null !== $media->getRole()) {
                $urls[$media->getId()] = $this->adminUrlGenerator
                    ->unsetAll()
                    ->setController(SiteGraphicCrudController::class)
                    ->setAction(Action::EDIT)
                    ->setEntityId($media->getId())
                    ->generateUrl();
            }
        }

        return $urls;
    }
}
