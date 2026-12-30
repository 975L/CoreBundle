<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Controller\Management;

use c975L\ConfigBundle\Entity\UrlMetadata;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Field\OgImageField;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Contracts\Translation\TranslatorInterface;

use function Symfony\Component\Translation\t;

// Where the listings of a site are given their title and their summary - the pages no entity carries, which had nowhere to say anything (see UrlMetadata)
class UrlMetadataCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return UrlMetadata::class;
    }

    #[\Override]
    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')
                ->onlyOnIndex(),

            // Never editable: the path identifies the url this row describes, and the rows are created from what the bundles declare. Changing it by hand would move a description onto another url, or onto none
            TextField::new('path')
                ->setLabel(t('label.url_metadata_path', [], 'config'))
                ->setHelp(t('label.url_metadata_path_help', [], 'config'))
                ->setFormTypeOption('disabled', true),

            TextField::new('title')
                ->setLabel(t('label.url_metadata_title', [], 'config'))
                ->setHelp(t('label.url_metadata_title_help', [], 'config'))
                ->setRequired(false),

            // Same field and texts as a Page summary, the label the content quality check names when it is missing
            TextareaField::new('summarySocialNetwork')
                ->setLabel(t('label.summary_social_network', [], 'config'))
                ->setHelp(t('label.url_metadata_summary_help', [], 'config'))
                ->setRequired(false)
                // Opt-in marker read by the block form theme, which is what puts Donovan under a plain textarea
                ->setFormTypeOption('attr', ['data-ai-rephrase' => true]),

            // OgImageField with its upload widget and write-screen rule, as for Page share images
            OgImageField::new('ogImage')
                ->setLabel(t('label.url_metadata_og_image', [], 'config'))
                ->setHelp(t('label.url_metadata_og_image_help', [], 'config')),
        ];
    }

    #[\Override]
    public function configureActions(Actions $actions): Actions
    {
        // Lets the admin back out of an edit without saving - mirrors EasyAdmin's own built-in actions, same as RedirectCrudController does
        $cancelAction = Action::new('cancel', $this->translator->trans('action.cancel', [], 'EasyAdminBundle'), 'fa fa-times')
            ->linkToCrudAction(Action::INDEX);

        return $actions
            ->add(Crud::PAGE_EDIT, $cancelAction)
            ->setPermission(Action::INDEX, $this->configService->get('site-role-editor'))
            ->setPermission(Action::EDIT, $this->configService->get('site-role-editor'))
            ->setPermission(Action::DELETE, $this->configService->get('site-role-admin'))
            // Detail adds no information beyond what edit already shows
            ->disable(Action::DETAIL)
            // Rows only come from url providers and c975l:url-metadata:sync, a mistyped path being silently useless
            ->disable(Action::NEW)
        ;
    }

    #[\Override]
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->showEntityActionsInlined()
            ->setEntityPermission($this->configService->get('site-role-editor'))
            ->setDefaultSort(['path' => 'ASC'])
            ->overrideTemplate('crud/index', '@c975LConfig/management/url_metadata_crud_index.html.twig')
            ->overrideTemplate('crud/edit', '@c975LConfig/management/url_metadata_crud_edit.html.twig')
        ;
    }

    #[\Override]
    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('path')
            ->add('title')
        ;
    }
}
