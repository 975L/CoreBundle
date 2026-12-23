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
use c975L\ConfigBundle\Management\AbstractGuidedProjectProvider;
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
class UiGuidedProjectProvider extends AbstractGuidedProjectProvider
{
    protected const string TRANSLATION_DOMAIN = 'ui';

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
        // Appended after the others, at the step of 10 the interface states. The bar ConfigCrudController sets on its own index and edit
        return self::project('ui_ai_search_setup', 3150, $this->configService->get('site-role-admin'), [
            // Straight onto the "ai" group, sensitive entries shown: the api key is one, and hidden otherwise
            [
                'key' => 'open',
                'url' => $this->adminUrlGenerator
                    ->unsetAll()
                    ->setController(ConfigCrudController::class)
                    ->setAction(Action::INDEX)
                    ->set('group', 'ai')
                    ->set('showSensitive', 1)
                    ->generateUrl(),
            ],
            ['key' => 'entry', 'highlight' => '.action-edit'],
            ['key' => 'value', 'highlight' => '[data-guided-config-value]'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            // The index is built by c975l:ui:ai-search:index, scheduled nightly (see UiMaintenanceTaskProvider): nothing shows before it has run once
            ['key' => 'index'],
            ['key' => 'place'],
        ]);
    }

    // What visitors asked and the site found nothing for is the content it lacks - this screen is the only place it is written down
    private function aiSearchAnswersProject(): array
    {
        // The bar AiSearchAnswerCrudController sets on its own index and detail
        return self::project('ui_ai_search_answers', 3130, $this->configService->get('site-role-editor'), [
            ['key' => 'open', 'url' => $this->indexUrl(AiSearchAnswerCrudController::class)],
            // EasyAdmin's filters button, which names no action of its own: ".action-filters" is its wrapper's class, not an action
            ['key' => 'filter', 'highlight' => '[data-bs-target="#modal-filters"]'],
            ['key' => 'detail', 'highlight' => '.action-detail'],
            ['key' => 'done'],
        ]);
    }

    // The library also takes an image of its own, one no page has uploaded yet - where the gallery the "ui-media" project reads gets filled from
    private function mediaAddProject(): array
    {
        // Appended after the review one rather than slipped beside "ui-media", the ones above keeping their orders. The bar MediaCrudController sets on Action::NEW, the same as on the rest of the library
        return self::project('ui_media_add', 3110, $this->configService->get('site-role-editor'), [
            ['key' => 'open', 'url' => $this->indexUrl(MediaCrudController::class)],
            // The gallery replaces the table alone (see media_index.html.twig), EasyAdmin's page actions staying above it
            ['key' => 'new', 'description' => null, 'highlight' => '.action-new'],
            ['key' => 'file', 'highlight' => '#Media_file_file'],
            ['key' => 'alt', 'highlight' => '#Media_alt'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // A section repeated on several pages written once: creating it is this screen's whole job, placing it on a page being SiteBundle's
    private function sharedBlockProject(): array
    {
        // Right after the media one, at the step of 10 the interface states
        return self::project('ui_shared_block', 3120, $this->configService->get('site-role-editor'), [
            ['key' => 'open', 'url' => $this->indexUrl(SharedBlockCrudController::class)],
            ['key' => 'new', 'description' => null, 'highlight' => '.action-new'],
            ['key' => 'name', 'highlight' => '#SharedBlock_name'],
            // The shared block's own collection, a container's slots carrying the same sorting group (see SiteGuidedProjectProvider)
            ['key' => 'blocks', 'highlight' => '[data-ui-sort-group="block"]:not([data-ui-move-target])'],
            // The creation form offers no "save and continue" (see the calculator project)
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // Where visitors may report a problem, by kind of thing or thing by thing - the site's switch living in the settings
    private function reportSettingProject(): array
    {
        return self::project('ui_report_setting', 3240, $this->configService->get('site-role-admin'), [
            // Its keys predate the project's own naming, hence given whole
            [
                'key' => 'settings',
                'label' => 'label.guided_step_ui_report_settings',
                'description' => 'description.guided_step_ui_report_settings',
                'narration' => 'narration.guided_step_ui_report_settings',
                'url' => $this->indexUrl(ReportSettingCrudController::class),
            ],
            ['key' => 'new', 'highlight' => '.action-new'],
        ]);
    }

    // What visitors reported, read where it was taken in
    private function reportProject(): array
    {
        return self::project('ui_report', 3250, $this->configService->get('site-role-editor'), [
            ['key' => 'list', 'url' => $this->indexUrl(ReportCrudController::class)],
            ['key' => 'detail', 'highlight' => '.action-detail'],
        ]);
    }

    // The one screen where a review becomes readable, or does not - a site collecting reviews nobody publishes shows none, and nothing says why
    private function reviewProject(): array
    {
        // Right after the font project, at the step of 10 the interface states
        return self::project('ui_review', 3100, $this->configService->get('site-role-editor'), [
            ['key' => 'open', 'url' => $this->indexUrl(ReviewCrudController::class)],
            ['key' => 'pick', 'highlight' => '.action-edit'],
            ['key' => 'reply', 'highlight' => '#Review_replyComment'],
            // The status field is still there and still editable on a local review, for a decision the two buttons below don't cover
            ['key' => 'status', 'highlight' => '#Review_status'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            // The two custom actions ReviewCrudController builds the screen around, taken last on the review's row: both of them redirect to the list, so nothing of the edit page would be left to highlight after them - EasyAdmin names their buttons after the actions themselves, same as ".action-bulkImport"
            ['key' => 'decide', 'highlight' => '.action-publishReview'],
            // The list's switch, which also covers the imported reviews the two buttons above never offer to decide
            ['key' => 'display', 'highlight' => 'tr[data-id] td[data-column="displayed"]'],
            ['key' => 'done'],
        ]);
    }

    // Every image the site holds ends up here whatever screen uploaded it, which is what makes this the one place to fix what a picture says about itself
    private function mediaProject(): array
    {
        return self::project('ui_media', 3010, $this->configService->get('site-role-editor'), [
            ['key' => 'open', 'url' => $this->indexUrl(MediaCrudController::class)],
            // The index is a thumbnail gallery, not an EasyAdmin table (see media_index.html.twig), so there is no ".action-edit" to point at - the thumbnail is itself the link to the form. A site-wide graphic opens SiteGraphicCrudController's own form instead, which holds neither of the two fields the next steps point at, so its thumbnail is left out
            ['key' => 'pick', 'highlight' => '.management-media-grid__item:not(.management-media-grid__item--site-graphic)'],
            ['key' => 'alt', 'highlight' => '#Media_alt'],
            ['key' => 'credits', 'highlight' => '#Media_credits'],
            // Drawn on every media's form, honoured on a PDF alone (see Media::isMembersOnly()) - the step says so rather than let an image's editor tick it for nothing
            ['key' => 'members_only', 'highlight' => '#Media_membersOnly'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // The handful of images a site is recognised by, which nothing else puts in place - a favicon missing is noticed by every visitor and by no error log
    private function siteGraphicProject(): array
    {
        // Its own screen is the editor's (see SiteGraphicCrudController), the graphics being content like any other
        return self::project('ui_site_graphic', 3020, $this->configService->get('site-role-editor'), [
            ['key' => 'open', 'url' => $this->indexUrl(SiteGraphicCrudController::class)],
            // The index renders one button per graphic still missing, each opening the upload form with its role pre-picked through SiteGraphicCrudController::ROLE_PARAMETER - a plainer ".action-new" would point at the generic form the screen precisely spares the user (see site_graphic_crud_index.html.twig)
            ['key' => 'pick', 'highlight' => 'a[href*="' . SiteGraphicCrudController::ROLE_PARAMETER . '"]'],
            ['key' => 'file', 'highlight' => '#Media_file_file'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // The legal documents a site owes its visitors are shipped as models it only ever adjusts, and nothing says so - an editor rewriting one from scratch loses the updates the bundle keeps making to it
    private function legalModelProject(): array
    {
        // The gate both actions of LegalModelController set on themselves
        return self::project('ui_legal_model', 3030, $this->configService->get('site-role-editor'), [
            ['key' => 'open', 'url' => $this->urlGenerator->generate(LegalModelController::INDEX_ROUTE)],
            // The row's own "customize" link, which the index renders only for a model this bundle still ships - the screen 404s on any other (see legal_model_index.html.twig)
            ['key' => 'customize', 'highlight' => '[data-legal-model-customize]'],
            // Each section of the document is a card of the same collection markup the block forms use (see legal_model_customize.html.twig)
            ['key' => 'unit', 'highlight' => '.field-collection-item'],
            ['key' => 'reset', 'highlight' => '[data-action="legal-model#reset"]'],
            ['key' => 'extra', 'highlight' => '[data-action="legal-model#add"]'],
            // A plain Symfony form on its own screen, not an EasyAdmin CRUD page: there is no "saveAndReturn" action to name here, so the button carries an attribute of its own rather than being the page's first submit
            ['key' => 'apply', 'highlight' => '[data-legal-model-submit]'],
            ['key' => 'done'],
        ]);
    }

    // Rephrasing is offered under every text field of the back office, and nobody presses a button they have never seen work once - so the parcours walks the free-standing textarea this screen holds for exactly that
    private function aiAssistantProject(): array
    {
        $steps = [
            ['key' => 'open', 'url' => $this->urlGenerator->generate(AiAssistantController::INDEX_ROUTE)],
        ];

        // The screen draws either the list of what is still missing or the textarea, never both (see _ai_assistant_base.html.twig), so a site yet to be set up walks the list and is asked to come back, and the textarea's steps once nothing is missing
        if (!$this->aiRephraseClient->isEnabled()) {
            $steps[] = ['key' => 'setup', 'highlight' => '[data-ai-rephrase-setup]'];
            $steps[] = ['key' => 'setup_done'];
        } else {
            // The screen's own textarea, tied to no content of the site: a text can be tried out here before the button is ever pressed on a real page
            $steps[] = ['key' => 'text', 'highlight' => '#ai-rephrase-freeform'];

            // The rephrase/translate select is only drawn when the site has a language to translate into (see form/_ai_rephrase.html.twig)
            if ([] !== $this->siteLocales->translatable()) {
                $steps[] = ['key' => 'action', 'highlight' => '.ai-rephrase__action'];
            }

            array_push(
                $steps,
                ['key' => 'style', 'highlight' => '.ai-rephrase__style'],
                ['key' => 'length', 'highlight' => '.ai-rephrase__length'],
                ['key' => 'run', 'highlight' => '.ai-rephrase__button'],
                ['key' => 'done'],
            );
        }

        // The bar index() sets on itself, and the one rephrase() answers to - the question/answer half of the screen asks for ROLE_SUPER_ADMIN and simply does not render below it, which is why no step points into it
        return self::project('ui_ai_assistant', 3040, $this->configService->get('site-role-admin'), $steps);
    }

    // A form is built here field by field, then dropped into a page through a block of its own
    private function formProject(): array
    {
        $steps = [
            ['key' => 'open', 'url' => $this->indexUrl(FormCrudController::class)],
            ['key' => 'new', 'description' => null, 'highlight' => '.action-new'],
            ['key' => 'name', 'highlight' => '#Form_name'],
            ['key' => 'action', 'highlight' => '#Form_action'],
            ['key' => 'action_config', 'highlight' => '#Form_actionConfigJson'],
            ['key' => 'fields', 'highlight' => '[data-form-field-template-catalog-url]'],
            // EasyAdmin puts no id on a collection's row, hence the attribute FormCrudController sets on it
            ['key' => 'links', 'highlight' => '[data-form-links-collection]'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
        ];

        // The language tabs sit on the edit screen, drawn on a site declaring several languages alone (see form_crud_edit.html.twig), and saving a new form returned to the index - so the parcours sends the admin back into it first, as the calculator's does for its formulas
        if ($this->siteLocales->isMultilingual()) {
            $steps[] = ['key' => 'reopen', 'highlight' => '.action-edit'];
            $steps[] = ['key' => 'translate', 'highlight' => '[data-content-locales]'];
        }

        $steps[] = ['key' => 'place'];

        // FormCrudController is admin-only, an action key being what a form does once submitted - an editor offered this parcours would get a 403 on its very first step
        return self::project('ui_form', 3050, $this->configService->get('site-role-admin'), $steps);
    }

    // The same screen as the project above, walked for what turns a form into a calculator - kept apart rather than tacked onto it: a contact form has no formula to write, and the two orders that matter here (save the fields before naming their variables, place an output under the ones it reads) are the whole of what an admin gets wrong on their own
    private function calculatorProject(): array
    {
        // Right after the form it extends, and before the field catalog both of them pick from. The screen's own gate, the same FormCrudController sets
        return self::project('ui_calculator', 3060, $this->configService->get('site-role-admin'), [
            ['key' => 'open', 'url' => $this->indexUrl(FormCrudController::class)],
            ['key' => 'new', 'description' => null, 'highlight' => '.action-new'],
            // The parcours went straight from the "create" button to the fields, and the form it teaches to build cannot be saved without a name - a red field the reader met with no step explaining it
            ['key' => 'name', 'highlight' => '#Form_name'],
            ['key' => 'action', 'highlight' => '#Form_action'],
            ['key' => 'fields', 'highlight' => '[data-form-field-template-catalog-url]'],
            // Not ".action-saveAndContinue": EasyAdmin only offers that one on an edit page, and this parcours walks an admin creating their first calculator
            ['key' => 'save_fields', 'highlight' => '.action-saveAndReturn'],
            // Saving returned to the index, and every step below points at the edit page again - so the parcours has to send the admin back into it rather than highlight nothing
            ['key' => 'reopen', 'highlight' => '.action-edit'],
            ['key' => 'outputs', 'highlight' => '[data-form-outputs-collection]'],
            ['key' => 'hidden'],
            ['key' => 'highlighted'],
            ['key' => 'outputs_first', 'highlight' => '#Form_outputsFirst'],
            ['key' => 'place'],
        ]);
    }

    // A field set up once is dropped into any form in one click, always worded the same way - the catalog the "fields" collection of the previous project picks from, which no sidebar entry ever names
    private function formFieldTemplateProject(): array
    {
        // Slotted between the forms and the e-mail templates, the two screens whose own toolbar opens this catalog, rather than appended after the sequence it belongs in the middle of. The gate FormFieldTemplateCrudController sets on every one of its actions, its own catalog() included
        return self::project('ui_form_field_template', 3070, $this->configService->get('site-role-admin'), [
            // No sidebar entry opens this screen: it is reached by the "formFieldTemplates" toolbar button of FormCrudController and EmailTemplateCrudController alike, which is exactly why it deserves a parcours of its own
            ['key' => 'open', 'url' => $this->indexUrl(FormFieldTemplateCrudController::class)],
            ['key' => 'new', 'description' => null, 'highlight' => '.action-new'],
            ['key' => 'name', 'highlight' => '#FormFieldTemplate_name'],
            ['key' => 'label', 'highlight' => '#FormFieldTemplate_fieldLabel'],
            ['key' => 'type', 'highlight' => '#FormFieldTemplate_type'],
            ['key' => 'required', 'highlight' => '#FormFieldTemplate_required'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // The mails a site sends are the part of it nobody ever looks at, until a visitor receives one
    private function emailTemplateProject(): array
    {
        // Same gate as FormCrudController, and for the same reason: what an e-mail template holds is sent to real people
        return self::project('ui_email_template', 3080, $this->configService->get('site-role-admin'), [
            ['key' => 'open', 'url' => $this->indexUrl(EmailTemplateCrudController::class)],
            ['key' => 'edit', 'description' => null, 'highlight' => '.action-edit'],
            ['key' => 'blocks', 'highlight' => '[data-ea-collection-field]'],
            // An expanded multiple ChoiceField, so Symfony puts the field's own id on the box wrapping the checkboxes rather than on an input. attachmentField() drops it entirely when no bundle offers anything to attach - this one always ships LegalDocumentAttachmentProvider, so the box is there wherever this parcours is
            ['key' => 'attachments', 'highlight' => '#EmailTemplate_attachments'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            // Back on the index, the action each row carries once its template holds a block
            ['key' => 'preview', 'highlight' => '.action-preview'],
            ['key' => 'check'],
        ]);
    }

    // A whole font family lands in one upload rather than one row typed per weight - the part of the screen nobody finds on their own
    private function fontProject(): array
    {
        // The screen this walks is the editor's; only its "exportSelection" is stricter, and no step here uses it (see FontCrudController)
        return self::project('ui_font', 3090, $this->configService->get('site-role-editor'), [
            ['key' => 'open', 'url' => $this->indexUrl(FontCrudController::class)],
            // A custom action, so EasyAdmin names its button after it just the same (see ActionFactory) - the toolbar button FontCrudController adds for FontBulkImportController
            ['key' => 'bulk', 'highlight' => '.action-bulkImport'],
            ['key' => 'files', 'highlight' => 'input[type="file"][multiple]'],
            // The bulk import screen is a plain form of its own, not an EasyAdmin CRUD page: no ".action-" button to name here (see font_bulk_import.html.twig)
            ['key' => 'import', 'highlight' => 'form[enctype="multipart/form-data"] button[type="submit"]'],
            ['key' => 'fix', 'highlight' => '.action-edit'],
            ['key' => 'done'],
        ]);
    }

    // A calculator is built and checked on one environment and read on another, and its formulas are the one kind of content no deployment carries - the other end of ConfigBundle's "config-content-import"
    private function contentExportProject(): array
    {
        // Same role the "exportSelection" batch action is given, see FormCrudController::configureActions()
        return self::project('ui_content_export', 3140, $this->configService->get('site-role-admin'), [
            ['key' => 'open', 'url' => $this->indexUrl(FormCrudController::class)],
            // EasyAdmin's own "check them all" box, in the index header - the batch actions stay hidden until at least one row is checked, so this step comes before the export button below
            ['key' => 'select', 'highlight' => '#form-batch-checkbox-all'],
            ['key' => 'run', 'highlight' => '.action-exportSelection'],
            // The zip is re-uploaded from ConfigBundle's own import screen, a stricter one this parcours does not walk into - the step names it rather than sending the user there, along with the other contents that leave the same way (FontCrudController's own exportSelection, the graphics SiteGraphicExportProvider hands to the dashboard's sync export)
            ['key' => 'import'],
        ]);
    }

    // The question box rides over every admin page as a panel, so nothing in the menu says it is there - the parcours opens it once, and names what its sources do: a link opens a page, a parcours starts right here
    private function donovanAskProject(): array
    {
        // The bar DonovanWidgetProvider sets on the panel
        return self::project('ui_donovan_ask', 3160, 'ROLE_SUPER_ADMIN', [
            ['key' => 'open', 'url' => $this->urlGenerator->generate('management')],
            ['key' => 'toggle', 'highlight' => '[data-ai-assistant-panel-open]'],
            // Scoped to the panel: the assistant's own page draws the same box
            ['key' => 'question', 'highlight' => '[data-ai-assistant-panel] [data-ai-assistant-target="input"]'],
            ['key' => 'sources'],
        ]);
    }

    // One setting makes the site installable, but Chrome offers no install before the 512px icon is there too - the closing step only names it, its own screen being the site graphics parcours
    private function pwaSetupProject(): array
    {
        // "ui-pwa-enabled" is restricted: ConfigCrudController keeps it out of the list below this role
        return self::project('ui_pwa_setup', 3170, 'ROLE_SUPER_ADMIN', [
            [
                'key' => 'open',
                'url' => $this->adminUrlGenerator
                    ->unsetAll()
                    ->setController(ConfigCrudController::class)
                    ->setAction(Action::INDEX)
                    ->set('group', 'ui')
                    ->generateUrl(),
            ],
            ['key' => 'entry', 'highlight' => '.action-edit'],
            ['key' => 'value', 'highlight' => '[data-guided-config-value]'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'icon'],
        ]);
    }

    // The Android app wrapping the installable site is tied to it by two settings published in /.well-known/assetlinks.json - the second one and the screenshots only named, the screen walked being the first one's
    private function pwaPlayStoreProject(): array
    {
        // Same as the installable app's: both entries are restricted, kept out of the list below this role
        return self::project('ui_pwa_play_store', 3180, 'ROLE_SUPER_ADMIN', [
            [
                'key' => 'open',
                'url' => $this->adminUrlGenerator
                    ->unsetAll()
                    ->setController(ConfigCrudController::class)
                    ->setAction(Action::INDEX)
                    ->set('group', 'security')
                    ->generateUrl(),
            ],
            ['key' => 'entry', 'highlight' => '.action-edit'],
            ['key' => 'value', 'highlight' => '[data-guided-config-value]'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'fingerprint'],
            ['key' => 'screenshots'],
        ]);
    }

    // The brand colour paints every button, band, heading and link, and a dark page needs a lighter one - a light primary being darkened for its ink on its own (see ThemeVariablesCssListener::primaryInkLines())
    private function themeColorsProject(): array
    {
        // The bar ConfigCrudController sets on its own index and edit
        return self::project('ui_theme_colors', 3190, $this->configService->get('site-role-admin'), [
            [
                'key' => 'open',
                'url' => $this->adminUrlGenerator
                    ->unsetAll()
                    ->setController(ConfigCrudController::class)
                    ->setAction(Action::INDEX)
                    ->set('group', 'theme')
                    ->generateUrl(),
            ],
            ['key' => 'entry', 'highlight' => '.action-edit'],
            ['key' => 'value', 'highlight' => '[data-guided-config-value]'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'dark'],
        ]);
    }

    // "age-verification-provider" picks the service and its own entries plug it in (go.cam's three keys, for the one shipped), putting every content declared 18+ behind the age verification - but the site's own headers have to let the service's frame in first: the closing step only names them, the app owning its policy
    private function ageVerificationSetupProject(): array
    {
        // The "age-verification-*" entries are restricted: ConfigCrudController keeps them out of the list below this role
        return self::project('ui_age_verification_setup', 3200, 'ROLE_SUPER_ADMIN', [
            // Straight onto the "legal" group, sensitive entries shown: a provider's keys are, and hidden otherwise
            [
                'key' => 'open',
                'url' => $this->adminUrlGenerator
                    ->unsetAll()
                    ->setController(ConfigCrudController::class)
                    ->setAction(Action::INDEX)
                    ->set('group', 'legal')
                    ->set('showSensitive', 1)
                    ->generateUrl(),
            ],
            ['key' => 'entry', 'highlight' => '.action-edit'],
            ['key' => 'value', 'highlight' => '[data-guided-config-value]'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'headers'],
        ]);
    }

    // "captcha-provider" picks the anti-bot service every public form is scored by and its own entries plug it in (reCAPTCHA's two keys, for the one shipped) - a strict policy having to let its script and frame in, which the closing step only names
    private function captchaSetupProject(): array
    {
        // The "captcha-*" entries are restricted: ConfigCrudController keeps them out of the list below this role
        return self::project('ui_captcha_setup', 3210, 'ROLE_SUPER_ADMIN', [
            // Straight onto the "security" group, sensitive entries shown: a provider's keys are, and hidden otherwise
            [
                'key' => 'open',
                'url' => $this->adminUrlGenerator
                    ->unsetAll()
                    ->setController(ConfigCrudController::class)
                    ->setAction(Action::INDEX)
                    ->set('group', 'security')
                    ->set('showSensitive', 1)
                    ->generateUrl(),
            ],
            ['key' => 'entry', 'highlight' => '.action-edit'],
            ['key' => 'value', 'highlight' => '[data-guided-config-value]'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'headers'],
        ]);
    }

    // "analytics-provider" picks the audience measurement and its own entries plug it in (Matomo's address and site id, for the one shipped), the cookies policy model then naming it, which the closing step says
    private function analyticsSetupProject(): array
    {
        // The "analytics-*" entries are restricted: ConfigCrudController keeps them out of the list below this role
        return self::project('ui_analytics_setup', 3220, 'ROLE_SUPER_ADMIN', [
            // Straight onto the "analytics" group, none of its entries being sensitive
            [
                'key' => 'open',
                'url' => $this->adminUrlGenerator
                    ->unsetAll()
                    ->setController(ConfigCrudController::class)
                    ->setAction(Action::INDEX)
                    ->set('group', 'analytics')
                    ->generateUrl(),
            ],
            ['key' => 'entry', 'highlight' => '.action-edit'],
            ['key' => 'value', 'highlight' => '[data-guided-config-value]'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'policy'],
        ]);
    }

    // "ui-map-provider" picks who draws every map and contact block, Leaflet and OpenFreeMap needing nothing more and Google its key - the site's policy having to name the provider's hosts, which the closing step only names
    private function mapSetupProject(): array
    {
        // The bar ConfigCrudController sets on its own index and edit, the "ui-map-*" entries being unrestricted
        return self::project('ui_map_setup', 3230, $this->configService->get('site-role-admin'), [
            // Straight onto the "ui" group, sensitive entries shown: Google's key is, and hidden otherwise
            [
                'key' => 'open',
                'url' => $this->adminUrlGenerator
                    ->unsetAll()
                    ->setController(ConfigCrudController::class)
                    ->setAction(Action::INDEX)
                    ->set('group', 'ui')
                    ->set('showSensitive', 1)
                    ->generateUrl(),
            ],
            ['key' => 'entry', 'highlight' => '.action-edit'],
            ['key' => 'value', 'highlight' => '[data-guided-config-value]'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'headers'],
        ]);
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
