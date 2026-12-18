<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Management;

use c975L\ConfigBundle\Controller\Management\ConfigCrudController;
use c975L\ConfigBundle\Management\GuidedProjectProviderInterface;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\UiBundle\Contract\AiAssistantClientInterface;
use c975L\UiBundle\Controller\Management\AiAssistantController;
use c975L\UiBundle\Controller\Management\AiSearchAnswerCrudController;
use c975L\UiBundle\Controller\Management\EmailTemplateCrudController;
use c975L\UiBundle\Controller\Management\FontCrudController;
use c975L\UiBundle\Controller\Management\FormCrudController;
use c975L\UiBundle\Controller\Management\FormFieldTemplateCrudController;
use c975L\UiBundle\Controller\Management\LegalModelController;
use c975L\UiBundle\Controller\Management\MediaCrudController;
use c975L\UiBundle\Controller\Management\ReportCrudController;
use c975L\UiBundle\Controller\Management\ReportSettingCrudController;
use c975L\UiBundle\Controller\Management\ReviewCrudController;
use c975L\UiBundle\Controller\Management\SharedBlockCrudController;
use c975L\UiBundle\Controller\Management\SiteGraphicCrudController;
use c975L\UiBundle\Service\AiRephraseClient;
use c975L\UiBundle\Service\AiSiteSearchClient;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

// This bundle's guided projects, running the 3000 block GuidedProjectProviderInterface reserves them - the same docblock stating every other bundle's, so a range is read there rather than recopied here. They open on the media library first, the one screen of this bundle the sidebar keeps essential, then the three a site puts in place as it opens (its graphics, its legal documents, the key its rephrasing runs on), the occasional ones after, the site search's setup, the installable app and its Play Store twin, the theme colours, then the third-party services each plugged in (age verification, captcha, audience, map), and last the visitors' reports, where they may be written then what they said. Each carries the role its own screen is gated by, so a parcours is never offered to someone its very first step turns away. Only the opening step of each carries an url: from there the parcours walks the screen the user has been sent to, highlighting the button or the field they are meant to use next - one they click themselves, which brings the panel back on that very step (see ConfigBundle's assets/js/guided-project.js)
// No parcours teaches a block kind, however much one asks for beforehand (the "map" one wants its provider picked in Configuration first): a block is composed inside a page, and a page belongs to SiteBundle, which is where that parcours goes. What is walked here is this bundle's own screens.
class UiGuidedProjectProvider implements GuidedProjectProviderInterface
{
    public function __construct(
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
        private readonly ConfigServiceInterface $configService,
        // The legal documents screen is a plain controller carrying an #[AdminRoute], not a CRUD one, so its url comes from the router rather than from EasyAdmin's generator
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly SiteLocales $siteLocales,
        private readonly AiSiteSearchClient $aiSiteSearchClient,
        private readonly AiRephraseClient $aiRephraseClient,
        private readonly AiAssistantClientInterface $aiAssistantClient,
    ) {
    }

    public function getGuidedProjects(): array
    {
        $projects = [
            $this->mediaProject(),
            $this->siteGraphicProject(),
            $this->legalModelProject(),
            $this->aiAssistantProject(),
            $this->formProject(),
            $this->calculatorProject(),
            $this->formFieldTemplateProject(),
            $this->emailTemplateProject(),
            $this->fontProject(),
            // Offered whatever "ui-enable-reviews" says, like the screen it walks to (see MenuProvider): that switch governs the public side only
            $this->reviewProject(),
            $this->mediaAddProject(),
            $this->sharedBlockProject(),
        ];

        // Same gate as the screen it walks to (see MenuProvider): no question is recorded before the search is configured
        if ($this->aiSiteSearchClient->isEnabled()) {
            $projects[] = $this->aiSearchAnswersProject();
        }

        $projects[] = $this->contentExportProject();
        $projects[] = $this->aiSearchSetupProject();

        // Same gate as the panel it walks (see DonovanWidgetProvider): no panel is drawn before the assistant is configured
        if ($this->aiAssistantClient->isEnabled()) {
            $projects[] = $this->donovanAskProject();
        }

        $projects[] = $this->pwaSetupProject();
        $projects[] = $this->pwaPlayStoreProject();
        $projects[] = $this->themeColorsProject();
        $projects[] = $this->ageVerificationSetupProject();
        $projects[] = $this->captchaSetupProject();
        $projects[] = $this->analyticsSetupProject();
        $projects[] = $this->mapSetupProject();
        $projects[] = $this->reportSettingProject();
        $projects[] = $this->reportProject();

        return $projects;
    }

    // The site search is switched on by four settings and nothing else, then shows itself once the night has indexed the site - placing it inside a page being SiteBundle's parcours, the closing step only names it
    private function aiSearchSetupProject(): array
    {
        return [
            'slug' => 'ui-ai-search-setup',
            'label' => 'label.guided_project_ui_ai_search_setup',
            'description' => 'description.guided_project_ui_ai_search_setup',
            'translation_domain' => 'ui',
            // Appended after the others, at the step of 10 the interface states
            'order' => 3150,
            // The bar ConfigCrudController sets on its own index and edit
            'role' => $this->configService->get('site-role-admin'),
            'steps' => [
                [
                    'label' => 'label.guided_step_ui_ai_search_setup_open',
                    'description' => 'description.guided_step_ui_ai_search_setup_open',
                    'narration' => 'narration.guided_step_ui_ai_search_setup_open',
                    // Straight onto the "ai" group, sensitive entries shown: the api key is one, and hidden otherwise
                    'url' => $this->adminUrlGenerator
                        ->unsetAll()
                        ->setController(ConfigCrudController::class)
                        ->setAction(Action::INDEX)
                        ->set('group', 'ai')
                        ->set('showSensitive', 1)
                        ->generateUrl(),
                ],
                [
                    'label' => 'label.guided_step_ui_ai_search_setup_entry',
                    'description' => 'description.guided_step_ui_ai_search_setup_entry',
                    'narration' => 'narration.guided_step_ui_ai_search_setup_entry',
                    'highlight' => '.action-edit',
                ],
                [
                    'label' => 'label.guided_step_ui_ai_search_setup_value',
                    'description' => 'description.guided_step_ui_ai_search_setup_value',
                    'narration' => 'narration.guided_step_ui_ai_search_setup_value',
                    'highlight' => '[data-guided-config-value]',
                ],
                [
                    'label' => 'label.guided_step_ui_ai_search_setup_save',
                    'narration' => 'narration.guided_step_ui_ai_search_setup_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    // The index is built by c975l:ui:ai-search:index, scheduled nightly (see UiMaintenanceTaskProvider): nothing shows before it has run once
                    'label' => 'label.guided_step_ui_ai_search_setup_index',
                    'description' => 'description.guided_step_ui_ai_search_setup_index',
                    'narration' => 'narration.guided_step_ui_ai_search_setup_index',
                ],
                [
                    'label' => 'label.guided_step_ui_ai_search_setup_place',
                    'description' => 'description.guided_step_ui_ai_search_setup_place',
                    'narration' => 'narration.guided_step_ui_ai_search_setup_place',
                ],
            ],
        ];
    }

    // What visitors asked and the site found nothing for is the content it lacks - this screen is the only place it is written down
    private function aiSearchAnswersProject(): array
    {
        return [
            'slug' => 'ui-ai-search-answers',
            'label' => 'label.guided_project_ui_ai_search_answers',
            'description' => 'description.guided_project_ui_ai_search_answers',
            'translation_domain' => 'ui',
            'order' => 3130,
            // The bar AiSearchAnswerCrudController sets on its own index and detail
            'role' => $this->configService->get('site-role-editor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_ui_ai_search_answers_open',
                    'description' => 'description.guided_step_ui_ai_search_answers_open',
                    'narration' => 'narration.guided_step_ui_ai_search_answers_open',
                    'url' => $this->indexUrl(AiSearchAnswerCrudController::class),
                ],
                [
                    // EasyAdmin's filters button, which names no action of its own: ".action-filters" is its wrapper's class, not an action
                    'label' => 'label.guided_step_ui_ai_search_answers_filter',
                    'description' => 'description.guided_step_ui_ai_search_answers_filter',
                    'narration' => 'narration.guided_step_ui_ai_search_answers_filter',
                    'highlight' => '[data-bs-target="#modal-filters"]',
                ],
                [
                    'label' => 'label.guided_step_ui_ai_search_answers_detail',
                    'description' => 'description.guided_step_ui_ai_search_answers_detail',
                    'narration' => 'narration.guided_step_ui_ai_search_answers_detail',
                    'highlight' => '.action-detail',
                ],
                [
                    'label' => 'label.guided_step_ui_ai_search_answers_done',
                    'description' => 'description.guided_step_ui_ai_search_answers_done',
                    'narration' => 'narration.guided_step_ui_ai_search_answers_done',
                ],
            ],
        ];
    }

    // The library also takes an image of its own, one no page has uploaded yet - where the gallery the "ui-media" project reads gets filled from
    private function mediaAddProject(): array
    {
        return [
            'slug' => 'ui-media-add',
            'label' => 'label.guided_project_ui_media_add',
            'description' => 'description.guided_project_ui_media_add',
            'translation_domain' => 'ui',
            // Appended after the review one rather than slipped beside "ui-media", the ones above keeping their orders
            'order' => 3110,
            // The bar MediaCrudController sets on Action::NEW, the same as on the rest of the library
            'role' => $this->configService->get('site-role-editor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_ui_media_add_open',
                    'description' => 'description.guided_step_ui_media_add_open',
                    'narration' => 'narration.guided_step_ui_media_add_open',
                    'url' => $this->indexUrl(MediaCrudController::class),
                ],
                [
                    // The gallery replaces the table alone (see media_index.html.twig), EasyAdmin's page actions staying above it
                    'label' => 'label.guided_step_ui_media_add_new',
                    'narration' => 'narration.guided_step_ui_media_add_new',
                    'highlight' => '.action-new',
                ],
                [
                    'label' => 'label.guided_step_ui_media_add_file',
                    'description' => 'description.guided_step_ui_media_add_file',
                    'narration' => 'narration.guided_step_ui_media_add_file',
                    'highlight' => '#Media_file_file',
                ],
                [
                    'label' => 'label.guided_step_ui_media_add_alt',
                    'description' => 'description.guided_step_ui_media_add_alt',
                    'narration' => 'narration.guided_step_ui_media_add_alt',
                    'highlight' => '#Media_alt',
                ],
                [
                    'label' => 'label.guided_step_ui_media_add_save',
                    'narration' => 'narration.guided_step_ui_media_add_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_ui_media_add_done',
                    'description' => 'description.guided_step_ui_media_add_done',
                    'narration' => 'narration.guided_step_ui_media_add_done',
                ],
            ],
        ];
    }

    // A section repeated on several pages written once: creating it is this screen's whole job, placing it on a page being SiteBundle's
    private function sharedBlockProject(): array
    {
        return [
            'slug' => 'ui-shared-block',
            'label' => 'label.guided_project_ui_shared_block',
            'description' => 'description.guided_project_ui_shared_block',
            'translation_domain' => 'ui',
            // Right after the media one, at the step of 10 the interface states
            'order' => 3120,
            'role' => $this->configService->get('site-role-editor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_ui_shared_block_open',
                    'description' => 'description.guided_step_ui_shared_block_open',
                    'narration' => 'narration.guided_step_ui_shared_block_open',
                    'url' => $this->indexUrl(SharedBlockCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_ui_shared_block_new',
                    'narration' => 'narration.guided_step_ui_shared_block_new',
                    'highlight' => '.action-new',
                ],
                [
                    'label' => 'label.guided_step_ui_shared_block_name',
                    'description' => 'description.guided_step_ui_shared_block_name',
                    'narration' => 'narration.guided_step_ui_shared_block_name',
                    'highlight' => '#SharedBlock_name',
                ],
                [
                    'label' => 'label.guided_step_ui_shared_block_blocks',
                    'description' => 'description.guided_step_ui_shared_block_blocks',
                    'narration' => 'narration.guided_step_ui_shared_block_blocks',
                    // The shared block's own collection, a container's slots carrying the same sorting group (see SiteGuidedProjectProvider)
                    'highlight' => '[data-ui-sort-group="block"]:not([data-ui-move-target])',
                ],
                [
                    'label' => 'label.guided_step_ui_shared_block_save',
                    'narration' => 'narration.guided_step_ui_shared_block_save',
                    // The creation form offers no "save and continue" (see the calculator project)
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_ui_shared_block_done',
                    'description' => 'description.guided_step_ui_shared_block_done',
                    'narration' => 'narration.guided_step_ui_shared_block_done',
                ],
            ],
        ];
    }

    // Where visitors may report a problem, by kind of thing or thing by thing - the site's switch living in the settings
    private function reportSettingProject(): array
    {
        return [
            'slug' => 'ui-report-setting',
            'label' => 'label.guided_project_ui_report_setting',
            'description' => 'description.guided_project_ui_report_setting',
            'translation_domain' => 'ui',
            'order' => 3240,
            'role' => $this->configService->get('site-role-admin'),
            'steps' => [
                [
                    'label' => 'label.guided_step_ui_report_settings',
                    'description' => 'description.guided_step_ui_report_settings',
                    'narration' => 'narration.guided_step_ui_report_settings',
                    'url' => $this->indexUrl(ReportSettingCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_ui_report_setting_new',
                    'description' => 'description.guided_step_ui_report_setting_new',
                    'narration' => 'narration.guided_step_ui_report_setting_new',
                    'highlight' => '.action-new',
                ],
            ],
        ];
    }

    // What visitors reported, read where it was taken in
    private function reportProject(): array
    {
        return [
            'slug' => 'ui-report',
            'label' => 'label.guided_project_ui_report',
            'description' => 'description.guided_project_ui_report',
            'translation_domain' => 'ui',
            'order' => 3250,
            'role' => $this->configService->get('site-role-editor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_ui_report_list',
                    'description' => 'description.guided_step_ui_report_list',
                    'narration' => 'narration.guided_step_ui_report_list',
                    'url' => $this->indexUrl(ReportCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_ui_report_detail',
                    'description' => 'description.guided_step_ui_report_detail',
                    'narration' => 'narration.guided_step_ui_report_detail',
                    'highlight' => '.action-detail',
                ],
            ],
        ];
    }

    // The one screen where a review becomes readable, or does not - a site collecting reviews nobody publishes shows none, and nothing says why
    private function reviewProject(): array
    {
        return [
            'slug' => 'ui-review',
            'label' => 'label.guided_project_ui_review',
            'description' => 'description.guided_project_ui_review',
            'translation_domain' => 'ui',
            // Right after the font project, at the step of 10 the interface states
            'order' => 3100,
            'role' => $this->configService->get('site-role-editor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_ui_review_open',
                    'description' => 'description.guided_step_ui_review_open',
                    'narration' => 'narration.guided_step_ui_review_open',
                    'url' => $this->indexUrl(ReviewCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_ui_review_pick',
                    'description' => 'description.guided_step_ui_review_pick',
                    'narration' => 'narration.guided_step_ui_review_pick',
                    'highlight' => '.action-edit',
                ],
                [
                    'label' => 'label.guided_step_ui_review_reply',
                    'description' => 'description.guided_step_ui_review_reply',
                    'narration' => 'narration.guided_step_ui_review_reply',
                    'highlight' => '#Review_replyComment',
                ],
                [
                    // The status field is still there and still editable on a local review, for a decision the two buttons below don't cover
                    'label' => 'label.guided_step_ui_review_status',
                    'description' => 'description.guided_step_ui_review_status',
                    'narration' => 'narration.guided_step_ui_review_status',
                    'highlight' => '#Review_status',
                ],
                [
                    'label' => 'label.guided_step_ui_review_save',
                    'narration' => 'narration.guided_step_ui_review_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    // The two custom actions ReviewCrudController builds the screen around, taken last on the review's row: both of them redirect to the list, so nothing of the edit page would be left to highlight after them - EasyAdmin names their buttons after the actions themselves, same as ".action-bulkImport"
                    'label' => 'label.guided_step_ui_review_decide',
                    'description' => 'description.guided_step_ui_review_decide',
                    'narration' => 'narration.guided_step_ui_review_decide',
                    'highlight' => '.action-publishReview',
                ],
                [
                    // The list's switch, which also covers the imported reviews the two buttons above never offer to decide
                    'label' => 'label.guided_step_ui_review_display',
                    'description' => 'description.guided_step_ui_review_display',
                    'narration' => 'narration.guided_step_ui_review_display',
                    'highlight' => 'tr[data-id] td[data-column="displayed"]',
                ],
                [
                    'label' => 'label.guided_step_ui_review_done',
                    'description' => 'description.guided_step_ui_review_done',
                    'narration' => 'narration.guided_step_ui_review_done',
                ],
            ],
        ];
    }

    // Every image the site holds ends up here whatever screen uploaded it, which is what makes this the one place to fix what a picture says about itself
    private function mediaProject(): array
    {
        return [
            'slug' => 'ui-media',
            'label' => 'label.guided_project_ui_media',
            'description' => 'description.guided_project_ui_media',
            'translation_domain' => 'ui',
            'order' => 3010,
            'role' => $this->configService->get('site-role-editor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_ui_media_open',
                    'description' => 'description.guided_step_ui_media_open',
                    'narration' => 'narration.guided_step_ui_media_open',
                    'url' => $this->indexUrl(MediaCrudController::class),
                ],
                [
                    // The index is a thumbnail gallery, not an EasyAdmin table (see media_index.html.twig), so there is no ".action-edit" to point at - the thumbnail is itself the link to the form. A site-wide graphic opens SiteGraphicCrudController's own form instead, which holds neither of the two fields the next steps point at, so its thumbnail is left out
                    'label' => 'label.guided_step_ui_media_pick',
                    'description' => 'description.guided_step_ui_media_pick',
                    'narration' => 'narration.guided_step_ui_media_pick',
                    'highlight' => '.management-media-grid__item:not(.management-media-grid__item--site-graphic)',
                ],
                [
                    'label' => 'label.guided_step_ui_media_alt',
                    'description' => 'description.guided_step_ui_media_alt',
                    'narration' => 'narration.guided_step_ui_media_alt',
                    'highlight' => '#Media_alt',
                ],
                [
                    'label' => 'label.guided_step_ui_media_credits',
                    'description' => 'description.guided_step_ui_media_credits',
                    'narration' => 'narration.guided_step_ui_media_credits',
                    'highlight' => '#Media_credits',
                ],
                [
                    // Drawn on every media's form, honoured on a PDF alone (see Media::isMembersOnly()) - the step says so rather than let an image's editor tick it for nothing
                    'label' => 'label.guided_step_ui_media_members_only',
                    'description' => 'description.guided_step_ui_media_members_only',
                    'narration' => 'narration.guided_step_ui_media_members_only',
                    'highlight' => '#Media_membersOnly',
                ],
                [
                    'label' => 'label.guided_step_ui_media_save',
                    'narration' => 'narration.guided_step_ui_media_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_ui_media_done',
                    'description' => 'description.guided_step_ui_media_done',
                    'narration' => 'narration.guided_step_ui_media_done',
                ],
            ],
        ];
    }

    // The handful of images a site is recognised by, which nothing else puts in place - a favicon missing is noticed by every visitor and by no error log
    private function siteGraphicProject(): array
    {
        return [
            'slug' => 'ui-site-graphic',
            'label' => 'label.guided_project_ui_site_graphic',
            'description' => 'description.guided_project_ui_site_graphic',
            'translation_domain' => 'ui',
            'order' => 3020,
            // Its own screen is the editor's (see SiteGraphicCrudController), the graphics being content like any other
            'role' => $this->configService->get('site-role-editor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_ui_site_graphic_open',
                    'description' => 'description.guided_step_ui_site_graphic_open',
                    'narration' => 'narration.guided_step_ui_site_graphic_open',
                    'url' => $this->indexUrl(SiteGraphicCrudController::class),
                ],
                [
                    // The index renders one button per graphic still missing, each opening the upload form with its role pre-picked through SiteGraphicCrudController::ROLE_PARAMETER - a plainer ".action-new" would point at the generic form the screen precisely spares the user (see site_graphic_crud_index.html.twig)
                    'label' => 'label.guided_step_ui_site_graphic_pick',
                    'description' => 'description.guided_step_ui_site_graphic_pick',
                    'narration' => 'narration.guided_step_ui_site_graphic_pick',
                    'highlight' => 'a[href*="' . SiteGraphicCrudController::ROLE_PARAMETER . '"]',
                ],
                [
                    'label' => 'label.guided_step_ui_site_graphic_file',
                    'description' => 'description.guided_step_ui_site_graphic_file',
                    'narration' => 'narration.guided_step_ui_site_graphic_file',
                    'highlight' => '#Media_file_file',
                ],
                [
                    'label' => 'label.guided_step_ui_site_graphic_save',
                    'narration' => 'narration.guided_step_ui_site_graphic_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_ui_site_graphic_done',
                    'description' => 'description.guided_step_ui_site_graphic_done',
                    'narration' => 'narration.guided_step_ui_site_graphic_done',
                ],
            ],
        ];
    }

    // The legal documents a site owes its visitors are shipped as models it only ever adjusts, and nothing says so - an editor rewriting one from scratch loses the updates the bundle keeps making to it
    private function legalModelProject(): array
    {
        return [
            'slug' => 'ui-legal-model',
            'label' => 'label.guided_project_ui_legal_model',
            'description' => 'description.guided_project_ui_legal_model',
            'translation_domain' => 'ui',
            'order' => 3030,
            // The gate both actions of LegalModelController set on themselves
            'role' => $this->configService->get('site-role-editor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_ui_legal_model_open',
                    'description' => 'description.guided_step_ui_legal_model_open',
                    'narration' => 'narration.guided_step_ui_legal_model_open',
                    'url' => $this->urlGenerator->generate(LegalModelController::INDEX_ROUTE),
                ],
                [
                    // The row's own "customize" link, which the index renders only for a model this bundle still ships - the screen 404s on any other (see legal_model_index.html.twig)
                    'label' => 'label.guided_step_ui_legal_model_customize',
                    'description' => 'description.guided_step_ui_legal_model_customize',
                    'narration' => 'narration.guided_step_ui_legal_model_customize',
                    'highlight' => '[data-legal-model-customize]',
                ],
                [
                    // Each section of the document is a card of the same collection markup the block forms use (see legal_model_customize.html.twig)
                    'label' => 'label.guided_step_ui_legal_model_unit',
                    'description' => 'description.guided_step_ui_legal_model_unit',
                    'narration' => 'narration.guided_step_ui_legal_model_unit',
                    'highlight' => '.field-collection-item',
                ],
                [
                    'label' => 'label.guided_step_ui_legal_model_reset',
                    'description' => 'description.guided_step_ui_legal_model_reset',
                    'narration' => 'narration.guided_step_ui_legal_model_reset',
                    'highlight' => '[data-action="legal-model#reset"]',
                ],
                [
                    'label' => 'label.guided_step_ui_legal_model_extra',
                    'description' => 'description.guided_step_ui_legal_model_extra',
                    'narration' => 'narration.guided_step_ui_legal_model_extra',
                    'highlight' => '[data-action="legal-model#add"]',
                ],
                [
                    // A plain Symfony form on its own screen, not an EasyAdmin CRUD page: there is no "saveAndReturn" action to name here, so the button carries an attribute of its own rather than being the page's first submit
                    'label' => 'label.guided_step_ui_legal_model_apply',
                    'description' => 'description.guided_step_ui_legal_model_apply',
                    'narration' => 'narration.guided_step_ui_legal_model_apply',
                    'highlight' => '[data-legal-model-submit]',
                ],
                [
                    'label' => 'label.guided_step_ui_legal_model_done',
                    'description' => 'description.guided_step_ui_legal_model_done',
                    'narration' => 'narration.guided_step_ui_legal_model_done',
                ],
            ],
        ];
    }

    // Rephrasing is offered under every text field of the back office, and nobody presses a button they have never seen work once - so the parcours walks the free-standing textarea this screen holds for exactly that
    private function aiAssistantProject(): array
    {
        $steps = [
            [
                'label' => 'label.guided_step_ui_ai_assistant_open',
                'description' => 'description.guided_step_ui_ai_assistant_open',
                'narration' => 'narration.guided_step_ui_ai_assistant_open',
                'url' => $this->urlGenerator->generate(AiAssistantController::INDEX_ROUTE),
            ],
        ];

        // The screen draws either the list of what is still missing or the textarea, never both (see _ai_assistant_base.html.twig), so a site yet to be set up walks the list and is asked to come back, and the textarea's steps once nothing is missing
        if (!$this->aiRephraseClient->isEnabled()) {
            $steps[] = [
                'label' => 'label.guided_step_ui_ai_assistant_setup',
                'description' => 'description.guided_step_ui_ai_assistant_setup',
                'narration' => 'narration.guided_step_ui_ai_assistant_setup',
                'highlight' => '[data-ai-rephrase-setup]',
            ];
            $steps[] = [
                'label' => 'label.guided_step_ui_ai_assistant_setup_done',
                'description' => 'description.guided_step_ui_ai_assistant_setup_done',
                'narration' => 'narration.guided_step_ui_ai_assistant_setup_done',
            ];
        } else {
            // The screen's own textarea, tied to no content of the site: a text can be tried out here before the button is ever pressed on a real page
            $steps[] = [
                'label' => 'label.guided_step_ui_ai_assistant_text',
                'description' => 'description.guided_step_ui_ai_assistant_text',
                'narration' => 'narration.guided_step_ui_ai_assistant_text',
                'highlight' => '#ai-rephrase-freeform',
            ];

            // The rephrase/translate select is only drawn when the site has a language to translate into (see form/_ai_rephrase.html.twig)
            if ([] !== $this->siteLocales->translatable()) {
                $steps[] = [
                    'label' => 'label.guided_step_ui_ai_assistant_action',
                    'description' => 'description.guided_step_ui_ai_assistant_action',
                    'narration' => 'narration.guided_step_ui_ai_assistant_action',
                    'highlight' => '.ai-rephrase__action',
                ];
            }

            array_push(
                $steps,
                [
                    'label' => 'label.guided_step_ui_ai_assistant_style',
                    'description' => 'description.guided_step_ui_ai_assistant_style',
                    'narration' => 'narration.guided_step_ui_ai_assistant_style',
                    'highlight' => '.ai-rephrase__style',
                ],
                [
                    'label' => 'label.guided_step_ui_ai_assistant_length',
                    'description' => 'description.guided_step_ui_ai_assistant_length',
                    'narration' => 'narration.guided_step_ui_ai_assistant_length',
                    'highlight' => '.ai-rephrase__length',
                ],
                [
                    'label' => 'label.guided_step_ui_ai_assistant_run',
                    'description' => 'description.guided_step_ui_ai_assistant_run',
                    'narration' => 'narration.guided_step_ui_ai_assistant_run',
                    'highlight' => '.ai-rephrase__button',
                ],
                [
                    'label' => 'label.guided_step_ui_ai_assistant_done',
                    'description' => 'description.guided_step_ui_ai_assistant_done',
                    'narration' => 'narration.guided_step_ui_ai_assistant_done',
                ],
            );
        }

        return [
            'slug' => 'ui-ai-assistant',
            'label' => 'label.guided_project_ui_ai_assistant',
            'description' => 'description.guided_project_ui_ai_assistant',
            'translation_domain' => 'ui',
            'order' => 3040,
            // The bar index() sets on itself, and the one rephrase() answers to - the question/answer half of the screen asks for ROLE_SUPER_ADMIN and simply does not render below it, which is why no step points into it
            'role' => $this->configService->get('site-role-admin'),
            'steps' => $steps,
        ];
    }

    // A form is built here field by field, then dropped into a page through a block of its own
    private function formProject(): array
    {
        $steps = [
            [
                'label' => 'label.guided_step_ui_form_open',
                'description' => 'description.guided_step_ui_form_open',
                'narration' => 'narration.guided_step_ui_form_open',
                'url' => $this->indexUrl(FormCrudController::class),
            ],
            [
                'label' => 'label.guided_step_ui_form_new',
                'narration' => 'narration.guided_step_ui_form_new',
                'highlight' => '.action-new',
            ],
            [
                'label' => 'label.guided_step_ui_form_name',
                'description' => 'description.guided_step_ui_form_name',
                'narration' => 'narration.guided_step_ui_form_name',
                'highlight' => '#Form_name',
            ],
            [
                'label' => 'label.guided_step_ui_form_action',
                'description' => 'description.guided_step_ui_form_action',
                'narration' => 'narration.guided_step_ui_form_action',
                'highlight' => '#Form_action',
            ],
            [
                'label' => 'label.guided_step_ui_form_action_config',
                'description' => 'description.guided_step_ui_form_action_config',
                'narration' => 'narration.guided_step_ui_form_action_config',
                'highlight' => '#Form_actionConfigJson',
            ],
            [
                'label' => 'label.guided_step_ui_form_fields',
                'description' => 'description.guided_step_ui_form_fields',
                'narration' => 'narration.guided_step_ui_form_fields',
                'highlight' => '[data-form-field-template-catalog-url]',
            ],
            [
                'label' => 'label.guided_step_ui_form_links',
                'description' => 'description.guided_step_ui_form_links',
                'narration' => 'narration.guided_step_ui_form_links',
                // EasyAdmin puts no id on a collection's row, hence the attribute FormCrudController sets on it
                'highlight' => '[data-form-links-collection]',
            ],
            [
                'label' => 'label.guided_step_ui_form_save',
                'narration' => 'narration.guided_step_ui_form_save',
                'highlight' => '.action-saveAndReturn',
            ],
        ];

        // The language tabs sit on the edit screen, drawn on a site declaring several languages alone (see form_crud_edit.html.twig), and saving a new form returned to the index - so the parcours sends the admin back into it first, as the calculator's does for its formulas
        if ($this->siteLocales->isMultilingual()) {
            $steps[] = [
                'label' => 'label.guided_step_ui_form_reopen',
                'description' => 'description.guided_step_ui_form_reopen',
                'narration' => 'narration.guided_step_ui_form_reopen',
                'highlight' => '.action-edit',
            ];
            $steps[] = [
                'label' => 'label.guided_step_ui_form_translate',
                'description' => 'description.guided_step_ui_form_translate',
                'narration' => 'narration.guided_step_ui_form_translate',
                'highlight' => '[data-content-locales]',
            ];
        }

        $steps[] = [
            'label' => 'label.guided_step_ui_form_place',
            'description' => 'description.guided_step_ui_form_place',
            'narration' => 'narration.guided_step_ui_form_place',
        ];

        return [
            'slug' => 'ui-form',
            'label' => 'label.guided_project_ui_form',
            'description' => 'description.guided_project_ui_form',
            'translation_domain' => 'ui',
            'order' => 3050,
            // FormCrudController is admin-only, an action key being what a form does once submitted - an editor offered this parcours would get a 403 on its very first step
            'role' => $this->configService->get('site-role-admin'),
            'steps' => $steps,
        ];
    }

    // The same screen as the project above, walked for what turns a form into a calculator - kept apart rather than tacked onto it: a contact form has no formula to write, and the two orders that matter here (save the fields before naming their variables, place an output under the ones it reads) are the whole of what an admin gets wrong on their own
    private function calculatorProject(): array
    {
        return [
            'slug' => 'ui-calculator',
            'label' => 'label.guided_project_ui_calculator',
            'description' => 'description.guided_project_ui_calculator',
            'translation_domain' => 'ui',
            // Right after the form it extends, and before the field catalog both of them pick from
            'order' => 3060,
            // The screen's own gate, the same FormCrudController sets
            'role' => $this->configService->get('site-role-admin'),
            'steps' => [
                [
                    'label' => 'label.guided_step_ui_calculator_open',
                    'description' => 'description.guided_step_ui_calculator_open',
                    'narration' => 'narration.guided_step_ui_calculator_open',
                    'url' => $this->indexUrl(FormCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_ui_calculator_new',
                    'narration' => 'narration.guided_step_ui_calculator_new',
                    'highlight' => '.action-new',
                ],
                [
                    // The parcours went straight from the "create" button to the fields, and the form it teaches to build cannot be saved without a name - a red field the reader met with no step explaining it
                    'label' => 'label.guided_step_ui_calculator_name',
                    'description' => 'description.guided_step_ui_calculator_name',
                    'narration' => 'narration.guided_step_ui_calculator_name',
                    'highlight' => '#Form_name',
                ],
                [
                    'label' => 'label.guided_step_ui_calculator_action',
                    'description' => 'description.guided_step_ui_calculator_action',
                    'narration' => 'narration.guided_step_ui_calculator_action',
                    'highlight' => '#Form_action',
                ],
                [
                    'label' => 'label.guided_step_ui_calculator_fields',
                    'description' => 'description.guided_step_ui_calculator_fields',
                    'narration' => 'narration.guided_step_ui_calculator_fields',
                    'highlight' => '[data-form-field-template-catalog-url]',
                ],
                [
                    'label' => 'label.guided_step_ui_calculator_save_fields',
                    'description' => 'description.guided_step_ui_calculator_save_fields',
                    'narration' => 'narration.guided_step_ui_calculator_save_fields',
                    // Not ".action-saveAndContinue": EasyAdmin only offers that one on an edit page, and this parcours walks an admin creating their first calculator
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    // Saving returned to the index, and every step below points at the edit page again - so the parcours has to send the admin back into it rather than highlight nothing
                    'label' => 'label.guided_step_ui_calculator_reopen',
                    'description' => 'description.guided_step_ui_calculator_reopen',
                    'narration' => 'narration.guided_step_ui_calculator_reopen',
                    'highlight' => '.action-edit',
                ],
                [
                    'label' => 'label.guided_step_ui_calculator_outputs',
                    'description' => 'description.guided_step_ui_calculator_outputs',
                    'narration' => 'narration.guided_step_ui_calculator_outputs',
                    'highlight' => '[data-form-outputs-collection]',
                ],
                [
                    'label' => 'label.guided_step_ui_calculator_hidden',
                    'description' => 'description.guided_step_ui_calculator_hidden',
                    'narration' => 'narration.guided_step_ui_calculator_hidden',
                ],
                [
                    'label' => 'label.guided_step_ui_calculator_highlighted',
                    'description' => 'description.guided_step_ui_calculator_highlighted',
                    'narration' => 'narration.guided_step_ui_calculator_highlighted',
                ],
                [
                    'label' => 'label.guided_step_ui_calculator_outputs_first',
                    'description' => 'description.guided_step_ui_calculator_outputs_first',
                    'narration' => 'narration.guided_step_ui_calculator_outputs_first',
                    'highlight' => '#Form_outputsFirst',
                ],
                [
                    'label' => 'label.guided_step_ui_calculator_place',
                    'description' => 'description.guided_step_ui_calculator_place',
                    'narration' => 'narration.guided_step_ui_calculator_place',
                ],
            ],
        ];
    }

    // A field set up once is dropped into any form in one click, always worded the same way - the catalog the "fields" collection of the previous project picks from, which no sidebar entry ever names
    private function formFieldTemplateProject(): array
    {
        return [
            'slug' => 'ui-form-field-template',
            'label' => 'label.guided_project_ui_form_field_template',
            'description' => 'description.guided_project_ui_form_field_template',
            'translation_domain' => 'ui',
            // Slotted between the forms and the e-mail templates, the two screens whose own toolbar opens this catalog, rather than appended after the sequence it belongs in the middle of
            'order' => 3070,
            // The gate FormFieldTemplateCrudController sets on every one of its actions, its own catalog() included
            'role' => $this->configService->get('site-role-admin'),
            'steps' => [
                [
                    // No sidebar entry opens this screen: it is reached by the "formFieldTemplates" toolbar button of FormCrudController and EmailTemplateCrudController alike, which is exactly why it deserves a parcours of its own
                    'label' => 'label.guided_step_ui_form_field_template_open',
                    'description' => 'description.guided_step_ui_form_field_template_open',
                    'narration' => 'narration.guided_step_ui_form_field_template_open',
                    'url' => $this->indexUrl(FormFieldTemplateCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_ui_form_field_template_new',
                    'narration' => 'narration.guided_step_ui_form_field_template_new',
                    'highlight' => '.action-new',
                ],
                [
                    'label' => 'label.guided_step_ui_form_field_template_name',
                    'description' => 'description.guided_step_ui_form_field_template_name',
                    'narration' => 'narration.guided_step_ui_form_field_template_name',
                    'highlight' => '#FormFieldTemplate_name',
                ],
                [
                    'label' => 'label.guided_step_ui_form_field_template_label',
                    'description' => 'description.guided_step_ui_form_field_template_label',
                    'narration' => 'narration.guided_step_ui_form_field_template_label',
                    'highlight' => '#FormFieldTemplate_fieldLabel',
                ],
                [
                    'label' => 'label.guided_step_ui_form_field_template_type',
                    'description' => 'description.guided_step_ui_form_field_template_type',
                    'narration' => 'narration.guided_step_ui_form_field_template_type',
                    'highlight' => '#FormFieldTemplate_type',
                ],
                [
                    'label' => 'label.guided_step_ui_form_field_template_required',
                    'description' => 'description.guided_step_ui_form_field_template_required',
                    'narration' => 'narration.guided_step_ui_form_field_template_required',
                    'highlight' => '#FormFieldTemplate_required',
                ],
                [
                    'label' => 'label.guided_step_ui_form_field_template_save',
                    'narration' => 'narration.guided_step_ui_form_field_template_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_ui_form_field_template_done',
                    'description' => 'description.guided_step_ui_form_field_template_done',
                    'narration' => 'narration.guided_step_ui_form_field_template_done',
                ],
            ],
        ];
    }

    // The mails a site sends are the part of it nobody ever looks at, until a visitor receives one
    private function emailTemplateProject(): array
    {
        return [
            'slug' => 'ui-email-template',
            'label' => 'label.guided_project_ui_email_template',
            'description' => 'description.guided_project_ui_email_template',
            'translation_domain' => 'ui',
            'order' => 3080,
            // Same gate as FormCrudController, and for the same reason: what an e-mail template holds is sent to real people
            'role' => $this->configService->get('site-role-admin'),
            'steps' => [
                [
                    'label' => 'label.guided_step_ui_email_template_open',
                    'description' => 'description.guided_step_ui_email_template_open',
                    'narration' => 'narration.guided_step_ui_email_template_open',
                    'url' => $this->indexUrl(EmailTemplateCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_ui_email_template_edit',
                    'narration' => 'narration.guided_step_ui_email_template_edit',
                    'highlight' => '.action-edit',
                ],
                [
                    'label' => 'label.guided_step_ui_email_template_blocks',
                    'description' => 'description.guided_step_ui_email_template_blocks',
                    'narration' => 'narration.guided_step_ui_email_template_blocks',
                    'highlight' => '[data-ea-collection-field]',
                ],
                [
                    // An expanded multiple ChoiceField, so Symfony puts the field's own id on the box wrapping the checkboxes rather than on an input. attachmentField() drops it entirely when no bundle offers anything to attach - this one always ships LegalDocumentAttachmentProvider, so the box is there wherever this parcours is
                    'label' => 'label.guided_step_ui_email_template_attachments',
                    'description' => 'description.guided_step_ui_email_template_attachments',
                    'narration' => 'narration.guided_step_ui_email_template_attachments',
                    'highlight' => '#EmailTemplate_attachments',
                ],
                [
                    'label' => 'label.guided_step_ui_email_template_save',
                    'narration' => 'narration.guided_step_ui_email_template_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    // Back on the index, the action each row carries once its template holds a block
                    'label' => 'label.guided_step_ui_email_template_preview',
                    'description' => 'description.guided_step_ui_email_template_preview',
                    'narration' => 'narration.guided_step_ui_email_template_preview',
                    'highlight' => '.action-preview',
                ],
                [
                    'label' => 'label.guided_step_ui_email_template_check',
                    'description' => 'description.guided_step_ui_email_template_check',
                    'narration' => 'narration.guided_step_ui_email_template_check',
                ],
            ],
        ];
    }

    // A whole font family lands in one upload rather than one row typed per weight - the part of the screen nobody finds on their own
    private function fontProject(): array
    {
        return [
            'slug' => 'ui-font',
            'label' => 'label.guided_project_ui_font',
            'description' => 'description.guided_project_ui_font',
            'translation_domain' => 'ui',
            'order' => 3090,
            // The screen this walks is the editor's; only its "exportSelection" is stricter, and no step here uses it (see FontCrudController)
            'role' => $this->configService->get('site-role-editor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_ui_font_open',
                    'description' => 'description.guided_step_ui_font_open',
                    'narration' => 'narration.guided_step_ui_font_open',
                    'url' => $this->indexUrl(FontCrudController::class),
                ],
                [
                    // A custom action, so EasyAdmin names its button after it just the same (see ActionFactory) - the toolbar button FontCrudController adds for FontBulkImportController
                    'label' => 'label.guided_step_ui_font_bulk',
                    'description' => 'description.guided_step_ui_font_bulk',
                    'narration' => 'narration.guided_step_ui_font_bulk',
                    'highlight' => '.action-bulkImport',
                ],
                [
                    'label' => 'label.guided_step_ui_font_files',
                    'description' => 'description.guided_step_ui_font_files',
                    'narration' => 'narration.guided_step_ui_font_files',
                    'highlight' => 'input[type="file"][multiple]',
                ],
                [
                    // The bulk import screen is a plain form of its own, not an EasyAdmin CRUD page: no ".action-" button to name here (see font_bulk_import.html.twig)
                    'label' => 'label.guided_step_ui_font_import',
                    'description' => 'description.guided_step_ui_font_import',
                    'narration' => 'narration.guided_step_ui_font_import',
                    'highlight' => 'form[enctype="multipart/form-data"] button[type="submit"]',
                ],
                [
                    'label' => 'label.guided_step_ui_font_fix',
                    'description' => 'description.guided_step_ui_font_fix',
                    'narration' => 'narration.guided_step_ui_font_fix',
                    'highlight' => '.action-edit',
                ],
                [
                    'label' => 'label.guided_step_ui_font_done',
                    'description' => 'description.guided_step_ui_font_done',
                    'narration' => 'narration.guided_step_ui_font_done',
                ],
            ],
        ];
    }

    // A calculator is built and checked on one environment and read on another, and its formulas are the one kind of content no deployment carries - the other end of ConfigBundle's "config-content-import"
    private function contentExportProject(): array
    {
        return [
            'slug' => 'ui-content-export',
            'label' => 'label.guided_project_ui_content_export',
            'description' => 'description.guided_project_ui_content_export',
            'translation_domain' => 'ui',
            'order' => 3140,
            // Same role the "exportSelection" batch action is given, see FormCrudController::configureActions()
            'role' => $this->configService->get('site-role-admin'),
            'steps' => [
                [
                    'label' => 'label.guided_step_ui_content_export_open',
                    'description' => 'description.guided_step_ui_content_export_open',
                    'narration' => 'narration.guided_step_ui_content_export_open',
                    'url' => $this->indexUrl(FormCrudController::class),
                ],
                [
                    // EasyAdmin's own "check them all" box, in the index header - the batch actions stay hidden until at least one row is checked, so this step comes before the export button below
                    'label' => 'label.guided_step_ui_content_export_select',
                    'description' => 'description.guided_step_ui_content_export_select',
                    'narration' => 'narration.guided_step_ui_content_export_select',
                    'highlight' => '#form-batch-checkbox-all',
                ],
                [
                    'label' => 'label.guided_step_ui_content_export_run',
                    'description' => 'description.guided_step_ui_content_export_run',
                    'narration' => 'narration.guided_step_ui_content_export_run',
                    'highlight' => '.action-exportSelection',
                ],
                [
                    // The zip is re-uploaded from ConfigBundle's own import screen, a stricter one this parcours does not walk into - the step names it rather than sending the user there, along with the other contents that leave the same way (FontCrudController's own exportSelection, the graphics SiteGraphicExportProvider hands to the dashboard's sync export)
                    'label' => 'label.guided_step_ui_content_export_import',
                    'description' => 'description.guided_step_ui_content_export_import',
                    'narration' => 'narration.guided_step_ui_content_export_import',
                ],
            ],
        ];
    }

    // The question box rides over every admin page as a panel, so nothing in the menu says it is there - the parcours opens it once, and names what its sources do: a link opens a page, a parcours starts right here
    private function donovanAskProject(): array
    {
        return [
            'slug' => 'ui-donovan-ask',
            'label' => 'label.guided_project_ui_donovan_ask',
            'description' => 'description.guided_project_ui_donovan_ask',
            'translation_domain' => 'ui',
            'order' => 3160,
            // The bar DonovanWidgetProvider sets on the panel
            'role' => 'ROLE_SUPER_ADMIN',
            'steps' => [
                [
                    'label' => 'label.guided_step_ui_donovan_ask_open',
                    'description' => 'description.guided_step_ui_donovan_ask_open',
                    'narration' => 'narration.guided_step_ui_donovan_ask_open',
                    'url' => $this->urlGenerator->generate('management'),
                ],
                [
                    'label' => 'label.guided_step_ui_donovan_ask_toggle',
                    'description' => 'description.guided_step_ui_donovan_ask_toggle',
                    'narration' => 'narration.guided_step_ui_donovan_ask_toggle',
                    'highlight' => '[data-ai-assistant-panel-open]',
                ],
                [
                    // Scoped to the panel: the assistant's own page draws the same box
                    'label' => 'label.guided_step_ui_donovan_ask_question',
                    'description' => 'description.guided_step_ui_donovan_ask_question',
                    'narration' => 'narration.guided_step_ui_donovan_ask_question',
                    'highlight' => '[data-ai-assistant-panel] [data-ai-assistant-target="input"]',
                ],
                [
                    'label' => 'label.guided_step_ui_donovan_ask_sources',
                    'description' => 'description.guided_step_ui_donovan_ask_sources',
                    'narration' => 'narration.guided_step_ui_donovan_ask_sources',
                ],
            ],
        ];
    }

    // One setting makes the site installable, but Chrome offers no install before the 512px icon is there too - the closing step only names it, its own screen being the site graphics parcours
    private function pwaSetupProject(): array
    {
        return [
            'slug' => 'ui-pwa-setup',
            'label' => 'label.guided_project_ui_pwa_setup',
            'description' => 'description.guided_project_ui_pwa_setup',
            'translation_domain' => 'ui',
            'order' => 3170,
            // "ui-pwa-enabled" is restricted: ConfigCrudController keeps it out of the list below this role
            'role' => 'ROLE_SUPER_ADMIN',
            'steps' => [
                [
                    'label' => 'label.guided_step_ui_pwa_setup_open',
                    'description' => 'description.guided_step_ui_pwa_setup_open',
                    'narration' => 'narration.guided_step_ui_pwa_setup_open',
                    'url' => $this->adminUrlGenerator
                        ->unsetAll()
                        ->setController(ConfigCrudController::class)
                        ->setAction(Action::INDEX)
                        ->set('group', 'ui')
                        ->generateUrl(),
                ],
                [
                    'label' => 'label.guided_step_ui_pwa_setup_entry',
                    'description' => 'description.guided_step_ui_pwa_setup_entry',
                    'narration' => 'narration.guided_step_ui_pwa_setup_entry',
                    'highlight' => '.action-edit',
                ],
                [
                    'label' => 'label.guided_step_ui_pwa_setup_value',
                    'description' => 'description.guided_step_ui_pwa_setup_value',
                    'narration' => 'narration.guided_step_ui_pwa_setup_value',
                    'highlight' => '[data-guided-config-value]',
                ],
                [
                    'label' => 'label.guided_step_ui_pwa_setup_save',
                    'narration' => 'narration.guided_step_ui_pwa_setup_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_ui_pwa_setup_icon',
                    'description' => 'description.guided_step_ui_pwa_setup_icon',
                    'narration' => 'narration.guided_step_ui_pwa_setup_icon',
                ],
            ],
        ];
    }

    // The Android app wrapping the installable site is tied to it by two settings published in /.well-known/assetlinks.json - the second one and the screenshots only named, the screen walked being the first one's
    private function pwaPlayStoreProject(): array
    {
        return [
            'slug' => 'ui-pwa-play-store',
            'label' => 'label.guided_project_ui_pwa_play_store',
            'description' => 'description.guided_project_ui_pwa_play_store',
            'translation_domain' => 'ui',
            'order' => 3180,
            // Same as the installable app's: both entries are restricted, kept out of the list below this role
            'role' => 'ROLE_SUPER_ADMIN',
            'steps' => [
                [
                    'label' => 'label.guided_step_ui_pwa_play_store_open',
                    'description' => 'description.guided_step_ui_pwa_play_store_open',
                    'narration' => 'narration.guided_step_ui_pwa_play_store_open',
                    'url' => $this->adminUrlGenerator
                        ->unsetAll()
                        ->setController(ConfigCrudController::class)
                        ->setAction(Action::INDEX)
                        ->set('group', 'security')
                        ->generateUrl(),
                ],
                [
                    'label' => 'label.guided_step_ui_pwa_play_store_entry',
                    'description' => 'description.guided_step_ui_pwa_play_store_entry',
                    'narration' => 'narration.guided_step_ui_pwa_play_store_entry',
                    'highlight' => '.action-edit',
                ],
                [
                    'label' => 'label.guided_step_ui_pwa_play_store_value',
                    'description' => 'description.guided_step_ui_pwa_play_store_value',
                    'narration' => 'narration.guided_step_ui_pwa_play_store_value',
                    'highlight' => '[data-guided-config-value]',
                ],
                [
                    'label' => 'label.guided_step_ui_pwa_play_store_save',
                    'narration' => 'narration.guided_step_ui_pwa_play_store_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_ui_pwa_play_store_fingerprint',
                    'description' => 'description.guided_step_ui_pwa_play_store_fingerprint',
                    'narration' => 'narration.guided_step_ui_pwa_play_store_fingerprint',
                ],
                [
                    'label' => 'label.guided_step_ui_pwa_play_store_screenshots',
                    'description' => 'description.guided_step_ui_pwa_play_store_screenshots',
                    'narration' => 'narration.guided_step_ui_pwa_play_store_screenshots',
                ],
            ],
        ];
    }

    // The brand colour paints every button, band, heading and link, and a dark page needs a lighter one - a light primary being darkened for its ink on its own (see ThemeVariablesCssListener::primaryInkLines())
    private function themeColorsProject(): array
    {
        return [
            'slug' => 'ui-theme-colors',
            'label' => 'label.guided_project_ui_theme_colors',
            'description' => 'description.guided_project_ui_theme_colors',
            'translation_domain' => 'ui',
            'order' => 3190,
            // The bar ConfigCrudController sets on its own index and edit
            'role' => $this->configService->get('site-role-admin'),
            'steps' => [
                [
                    'label' => 'label.guided_step_ui_theme_colors_open',
                    'description' => 'description.guided_step_ui_theme_colors_open',
                    'narration' => 'narration.guided_step_ui_theme_colors_open',
                    'url' => $this->adminUrlGenerator
                        ->unsetAll()
                        ->setController(ConfigCrudController::class)
                        ->setAction(Action::INDEX)
                        ->set('group', 'theme')
                        ->generateUrl(),
                ],
                [
                    'label' => 'label.guided_step_ui_theme_colors_entry',
                    'description' => 'description.guided_step_ui_theme_colors_entry',
                    'narration' => 'narration.guided_step_ui_theme_colors_entry',
                    'highlight' => '.action-edit',
                ],
                [
                    'label' => 'label.guided_step_ui_theme_colors_value',
                    'description' => 'description.guided_step_ui_theme_colors_value',
                    'narration' => 'narration.guided_step_ui_theme_colors_value',
                    'highlight' => '[data-guided-config-value]',
                ],
                [
                    'label' => 'label.guided_step_ui_theme_colors_save',
                    'narration' => 'narration.guided_step_ui_theme_colors_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_ui_theme_colors_dark',
                    'description' => 'description.guided_step_ui_theme_colors_dark',
                    'narration' => 'narration.guided_step_ui_theme_colors_dark',
                ],
            ],
        ];
    }

    // "age-verification-provider" picks the service and its own entries plug it in (go.cam's three keys, for the one shipped), putting every content declared 18+ behind the age verification - but the site's own headers have to let the service's frame in first: the closing step only names them, the app owning its policy
    private function ageVerificationSetupProject(): array
    {
        return [
            'slug' => 'ui-age-verification-setup',
            'label' => 'label.guided_project_ui_age_verification_setup',
            'description' => 'description.guided_project_ui_age_verification_setup',
            'translation_domain' => 'ui',
            'order' => 3200,
            // The "age-verification-*" entries are restricted: ConfigCrudController keeps them out of the list below this role
            'role' => 'ROLE_SUPER_ADMIN',
            'steps' => [
                [
                    'label' => 'label.guided_step_ui_age_verification_setup_open',
                    'description' => 'description.guided_step_ui_age_verification_setup_open',
                    'narration' => 'narration.guided_step_ui_age_verification_setup_open',
                    // Straight onto the "legal" group, sensitive entries shown: a provider's keys are, and hidden otherwise
                    'url' => $this->adminUrlGenerator
                        ->unsetAll()
                        ->setController(ConfigCrudController::class)
                        ->setAction(Action::INDEX)
                        ->set('group', 'legal')
                        ->set('showSensitive', 1)
                        ->generateUrl(),
                ],
                [
                    'label' => 'label.guided_step_ui_age_verification_setup_entry',
                    'description' => 'description.guided_step_ui_age_verification_setup_entry',
                    'narration' => 'narration.guided_step_ui_age_verification_setup_entry',
                    'highlight' => '.action-edit',
                ],
                [
                    'label' => 'label.guided_step_ui_age_verification_setup_value',
                    'description' => 'description.guided_step_ui_age_verification_setup_value',
                    'narration' => 'narration.guided_step_ui_age_verification_setup_value',
                    'highlight' => '[data-guided-config-value]',
                ],
                [
                    'label' => 'label.guided_step_ui_age_verification_setup_save',
                    'narration' => 'narration.guided_step_ui_age_verification_setup_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_ui_age_verification_setup_headers',
                    'description' => 'description.guided_step_ui_age_verification_setup_headers',
                    'narration' => 'narration.guided_step_ui_age_verification_setup_headers',
                ],
            ],
        ];
    }

    // "captcha-provider" picks the anti-bot service every public form is scored by and its own entries plug it in (reCAPTCHA's two keys, for the one shipped) - a strict policy having to let its script and frame in, which the closing step only names
    private function captchaSetupProject(): array
    {
        return [
            'slug' => 'ui-captcha-setup',
            'label' => 'label.guided_project_ui_captcha_setup',
            'description' => 'description.guided_project_ui_captcha_setup',
            'translation_domain' => 'ui',
            'order' => 3210,
            // The "captcha-*" entries are restricted: ConfigCrudController keeps them out of the list below this role
            'role' => 'ROLE_SUPER_ADMIN',
            'steps' => [
                [
                    'label' => 'label.guided_step_ui_captcha_setup_open',
                    'description' => 'description.guided_step_ui_captcha_setup_open',
                    'narration' => 'narration.guided_step_ui_captcha_setup_open',
                    // Straight onto the "security" group, sensitive entries shown: a provider's keys are, and hidden otherwise
                    'url' => $this->adminUrlGenerator
                        ->unsetAll()
                        ->setController(ConfigCrudController::class)
                        ->setAction(Action::INDEX)
                        ->set('group', 'security')
                        ->set('showSensitive', 1)
                        ->generateUrl(),
                ],
                [
                    'label' => 'label.guided_step_ui_captcha_setup_entry',
                    'description' => 'description.guided_step_ui_captcha_setup_entry',
                    'narration' => 'narration.guided_step_ui_captcha_setup_entry',
                    'highlight' => '.action-edit',
                ],
                [
                    'label' => 'label.guided_step_ui_captcha_setup_value',
                    'description' => 'description.guided_step_ui_captcha_setup_value',
                    'narration' => 'narration.guided_step_ui_captcha_setup_value',
                    'highlight' => '[data-guided-config-value]',
                ],
                [
                    'label' => 'label.guided_step_ui_captcha_setup_save',
                    'narration' => 'narration.guided_step_ui_captcha_setup_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_ui_captcha_setup_headers',
                    'description' => 'description.guided_step_ui_captcha_setup_headers',
                    'narration' => 'narration.guided_step_ui_captcha_setup_headers',
                ],
            ],
        ];
    }

    // "analytics-provider" picks the audience measurement and its own entries plug it in (Matomo's address and site id, for the one shipped), the cookies policy model then naming it, which the closing step says
    private function analyticsSetupProject(): array
    {
        return [
            'slug' => 'ui-analytics-setup',
            'label' => 'label.guided_project_ui_analytics_setup',
            'description' => 'description.guided_project_ui_analytics_setup',
            'translation_domain' => 'ui',
            'order' => 3220,
            // The "analytics-*" entries are restricted: ConfigCrudController keeps them out of the list below this role
            'role' => 'ROLE_SUPER_ADMIN',
            'steps' => [
                [
                    'label' => 'label.guided_step_ui_analytics_setup_open',
                    'description' => 'description.guided_step_ui_analytics_setup_open',
                    'narration' => 'narration.guided_step_ui_analytics_setup_open',
                    // Straight onto the "analytics" group, none of its entries being sensitive
                    'url' => $this->adminUrlGenerator
                        ->unsetAll()
                        ->setController(ConfigCrudController::class)
                        ->setAction(Action::INDEX)
                        ->set('group', 'analytics')
                        ->generateUrl(),
                ],
                [
                    'label' => 'label.guided_step_ui_analytics_setup_entry',
                    'description' => 'description.guided_step_ui_analytics_setup_entry',
                    'narration' => 'narration.guided_step_ui_analytics_setup_entry',
                    'highlight' => '.action-edit',
                ],
                [
                    'label' => 'label.guided_step_ui_analytics_setup_value',
                    'description' => 'description.guided_step_ui_analytics_setup_value',
                    'narration' => 'narration.guided_step_ui_analytics_setup_value',
                    'highlight' => '[data-guided-config-value]',
                ],
                [
                    'label' => 'label.guided_step_ui_analytics_setup_save',
                    'narration' => 'narration.guided_step_ui_analytics_setup_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_ui_analytics_setup_policy',
                    'description' => 'description.guided_step_ui_analytics_setup_policy',
                    'narration' => 'narration.guided_step_ui_analytics_setup_policy',
                ],
            ],
        ];
    }

    // "ui-map-provider" picks who draws every map and contact block, Leaflet needing nothing more and Google its key - the site's policy having to name the provider's hosts, which the closing step only names
    private function mapSetupProject(): array
    {
        return [
            'slug' => 'ui-map-setup',
            'label' => 'label.guided_project_ui_map_setup',
            'description' => 'description.guided_project_ui_map_setup',
            'translation_domain' => 'ui',
            'order' => 3230,
            // The bar ConfigCrudController sets on its own index and edit, the "ui-map-*" entries being unrestricted
            'role' => $this->configService->get('site-role-admin'),
            'steps' => [
                [
                    'label' => 'label.guided_step_ui_map_setup_open',
                    'description' => 'description.guided_step_ui_map_setup_open',
                    'narration' => 'narration.guided_step_ui_map_setup_open',
                    // Straight onto the "ui" group, sensitive entries shown: Google's key is, and hidden otherwise
                    'url' => $this->adminUrlGenerator
                        ->unsetAll()
                        ->setController(ConfigCrudController::class)
                        ->setAction(Action::INDEX)
                        ->set('group', 'ui')
                        ->set('showSensitive', 1)
                        ->generateUrl(),
                ],
                [
                    'label' => 'label.guided_step_ui_map_setup_entry',
                    'description' => 'description.guided_step_ui_map_setup_entry',
                    'narration' => 'narration.guided_step_ui_map_setup_entry',
                    'highlight' => '.action-edit',
                ],
                [
                    'label' => 'label.guided_step_ui_map_setup_value',
                    'description' => 'description.guided_step_ui_map_setup_value',
                    'narration' => 'narration.guided_step_ui_map_setup_value',
                    'highlight' => '[data-guided-config-value]',
                ],
                [
                    'label' => 'label.guided_step_ui_map_setup_save',
                    'narration' => 'narration.guided_step_ui_map_setup_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_ui_map_setup_headers',
                    'description' => 'description.guided_step_ui_map_setup_headers',
                    'narration' => 'narration.guided_step_ui_map_setup_headers',
                ],
            ],
        ];
    }

    private function indexUrl(string $controllerFqcn): string
    {
        return $this->adminUrlGenerator
            ->unsetAll()
            ->setController($controllerFqcn)
            ->setAction(Action::INDEX)
            ->generateUrl();
    }
}
