# ChangeLog

## v1.133.0

Menus of the navbar opened by a right, brought by the bundles

- AccountMenuProviderInterface: a bundle or the site adds a menu to the navbar of the signed-in visitors a role or a voter opens it to (02/01/2027)
- `account_menus()`: these menus read by a navbar, none for a guest (02/01/2027)

## v1.132.5

Tangerine accent for cards, flip cards and portfolio cards

- BlockAccentChoiceType: tangerine, a fourteenth hue read from `--block-accent-tangerine` (02/01/2027)

## v1.132.4

Sepia accent for cards, flip cards and portfolio cards

- BlockAccentChoiceType: sepia, a thirteenth hue read from `--block-accent-sepia` (02/01/2027)

## v1.132.3

Status report answered in time on a site with a long history

- Health check: ids of the latest results read first, MariaDB scanning the whole history when they stood in a subquery (02/01/2027)
- Health check: these ids cached until a check is recorded or purged (02/01/2027)
- HealthCheckResultRepository: `findLatestIdPerUrlAndKind()` takes an optional list of urls (02/01/2027)

## v1.132.2

Health check reports and Site section without reading every row

- Health check: the Site section read by batch, as the Pages table (01/01/2027)
- Status report, diagnosis report and alert mail: only the rows they list read, the counts made in SQL (01/01/2027)
- Alert mail: an error whose row is gone is mailed again when it comes back (01/01/2027)
- HealthCheckResultRepository: `countLatestPerKindAndStatus()` and `findLatestOfStatuses()`, an offset and a limit on `findLatestOfKinds()` (01/01/2027)

## v1.132.1

Health check page opened without reading every row

- Health check: the Pages table opens on the warnings and errors, the other rows loaded when their status is chosen (01/01/2027)
- HealthCheckResultRepository: `summarizeLatestPerKind()`, `findLatestOfKinds()` and `findLatestBatchExceptKinds()` (01/01/2027)

## v1.132.0

Twelve more languages, English for a visitor the site does not speak to

- Interface in Greek, Romanian, Czech, Slovak, Hungarian, Bulgarian, Croatian, Slovenian, Estonian, Latvian, Lithuanian and Icelandic, the spoken narrations staying in English, French and Spanish (01/01/2027)
- Legal models: shipped in the same languages (01/01/2027)
- User, report and review forms: seeded in the same languages (01/01/2027)
- French and English screens: buttons and screens quoted under their real names (01/01/2027)
- Legal notice: linked legal pages named in the reader's language (01/01/2027)
- Privacy policy in French: a password told hashed, no longer encrypted (01/01/2027)
- Terms: link to the consumer mediators in https (01/01/2027)
- LocaleListener: a browser asking for a language the site does not offer answered in English, no longer in the default language; a visitor announcing none, as crawlers do, still gets the default one (01/01/2027)
- LocalizedRouteNegotiator: Norwegian browsers (`nb`, `nn`) redirected to the `no` url (01/01/2027)
- SiteLocales: `preferred()`, the language a request is answered in (01/01/2027)

## v1.131.7

CI actions up to date

- CI actions bumped: setup-php 2.41.0, codeql-action v4.39.7 (01/01/2027)

## v1.131.6

Health check: latest results read in one query

- Health check: latest result of each url and kind read by a subquery, not by a list of ids growing with the site (31/12/2026)

## v1.131.5

Health check: memory no longer exhausted on a large site

- Health check: external link schedule reading the latest result of each url and kind only, not their whole history (31/12/2026)

## v1.131.4

Fonts: file replaced every time

- Fonts: second replacement of a file no longer ignored, its size kept after the upload (31/12/2026)

## v1.131.3

Fonts: ordinary TTF files accepted

- Fonts: `.ttf` read as `font/sfnt` or as a SIMH tape accepted on the font screen and by `ui_font_add` and `ui_font_edit` (31/12/2026)

## v1.131.2

Legal pages: French version named as the reference

- Legal models shown in a translation: notice saying that the French version prevails, on a site offering French (31/12/2026)
- Legal models, French version: outdated or wrong articles of law corrected in the copyright page, the terms and the privacy policy (31/12/2026)
- Legal models, eleven translations: same corrections, and wordings that said the opposite or named another party put right (31/12/2026)
- Legal models, privacy policy and terms: revision date moved to the day of these corrections (31/12/2026)
- Setting `site-dpo`: labelled "Data controller" as in the privacy policy, its slug and value unchanged (31/12/2026)
- MCP: `ui_font_list`, `ui_font_add`, `ui_font_edit` and `ui_font_delete`, a font file sent in base64 under the editor's role (31/12/2026)
- Fonts: variable font saved from its own screen, its weight 0 no longer refused (31/12/2026)

## v1.131.1

Passkey offered again after a failed try

- Passkey offered again after the password when signing in with it just failed, even if refused before or added on another device (31/12/2026)
- Passkey button, offer page and account section named "Fingerprint, face or passkey", their help mentioning password managers (31/12/2026)
- Passkeys of the account page: link to sign in again on a remembered session, instead of buttons that failed (31/12/2026)
- Scaffolded sign-in page: form shown to a remembered session, a customized copy to update by hand (see UPGRADE) (31/12/2026)

## v1.131.0

Danish and Polish

- Interface in Danish and Polish, the spoken narrations staying in English, French and Spanish (31/12/2026)
- Legal models: shipped in Danish and Polish (31/12/2026)
- User, report and review forms: seeded in Danish and Polish (31/12/2026)
- Offsite backup: exit code given when `rclone` stops without a message (31/12/2026)
- `c975l:scaffold:install`: catalogues delivered only in the languages the site offers, the others taken back when untouched (31/12/2026)
- `c975l:dev-profile:run`: `EXPLAIN` queries run by the profiler tools no longer counted as the page's (31/12/2026)
- Emails: a visitor's address no longer given the site's name when replying to them (31/12/2026)
- Sign-in procedures: `YOUR-SITE` in the example addresses of the languages that showed the French `VOTRE-SITE` (31/12/2026)

## v1.130.0

Seven more languages, Norwegian browsers recognised

- Interface in Italian, German, Portuguese, Dutch, Swedish, Norwegian and Finnish, the spoken narrations staying in English, French and Spanish (31/12/2026)
- Legal models: shipped in the same ten languages (31/12/2026)
- `LocaleListener`: a browser asking for `nb` or `nn` given `no` (31/12/2026)
- Comparison table: yes and no recognised in the language of the page (31/12/2026)
- User, report and review forms: seeded in the ten languages (31/12/2026)
- Procedures: site graphics and error image quoted under their real names (31/12/2026)
- French: formal address throughout, privacy policy and terms corrected (31/12/2026)
- French: wording of the unsupported audio and video message corrected (31/12/2026)

## v1.129.15

Translations read again by a running worker

- `ContentTranslator`: reset between two messages, a worker no longer serving the texts it read before they were changed (31/12/2026)
- `LegalDocument`: reset the same way, the legal documents attached to an e-mail following their latest version (31/12/2026)

## v1.129.14

Seeded e-mails follow the languages of the site

- `CatalogueLocalesInterface`: languages of the site a translation domain is shipped in (30/12/2026)
- Account e-mails: seeded in those languages, no longer always in French, English and Spanish (30/12/2026)
- `CatalogueLocalesInterface`: regional language read from its parent, English added when the default one is not shipped (31/12/2026)

## v1.129.13

Stricter checks on links, ratings, child sign-in and app tokens

- `c975l:config:user-create`: password typed hidden, twice (30/12/2026)
- `c975l:config:set`: value left out asked hidden (30/12/2026)
- Backups and table exports: database credential holding a line break refused, and reported (30/12/2026)
- Blocks: links of a translation checked even when the source has none (30/12/2026)
- CSV exports: formulas typed in a form told as text (30/12/2026)
- Backups and table exports: readable by the account of the site alone (30/12/2026)
- Ratings: refused on a content that is not public (30/12/2026)
- Child accounts: recovery e-mail sent to the address on record (30/12/2026)
- OAuth sign-in: an address only looking like the one on record refused (30/12/2026)
- App tokens: those unused for a year deleted (30/12/2026)
- `TokenDefaultsTest`: `--frame-background`, read by SiteBundle, declared so (30/12/2026)
- License header on every source file (30/12/2026)
- Comments: shortened, one line each, in English (30/12/2026)

## v1.129.12

Reset password scaffold typed for reset-password-bundle 1.28

- Scaffold `ResetPasswordRequestRepository`: the `$context` argument of `symfonycasts/reset-password-bundle` 1.28 typed, PHPStan refusing it on a site otherwise (29/12/2026)

## v1.129.11

Unknown MCP tools, prompts and resources logged as warnings

- `McpLogger`: a tool, prompt or resource an agent made up logged as a warning, no longer alerting the site (29/12/2026)

## v1.129.10

Sign-in attempts counted on the account found, whatever the accents

- `MemberAuthenticator`, `ChildAuthenticator`: attempts counted on the account found, an accented spelling no longer opening a fresh count (29/12/2026)
- `CountedAccountTrait`: an unknown account counted without the accents typed, answering as a known one (29/12/2026)
- `symfony/string` required (29/12/2026)

## v1.129.9

A video with a file of its own in each language

- Language screen: a video of a block given its own file, of the type of the original, like an image (28/12/2026)
- `MediaTranslator::fileMimeTypes()`: what a media's file in a language may be, none for a PDF (28/12/2026)
- `ui_block_file_translate`: an image or a video of a block given its file in a language, or its original back, by an agent (28/12/2026)
- `ui_block_files`: the file each language shows given under `translations` (28/12/2026)
- SVG given to a language, by the screen, an agent or an import, sanitized like any uploaded one (28/12/2026)

## v1.129.8

Answers of the Claude models that think read again

- Anthropic provider: answer read in the text blocks, a model that thinks putting its thinking first (28/12/2026)
- Anthropic provider: `low` effort asked of the Claude 5 models, whose thinking counts against the ceiling of the answer (28/12/2026)
- `c975l:ui:donovan-qa:create`: same reading in the generated `DonovanQaLlmClient`, an application that already generated its own applying it by hand (28/12/2026)
- Class names written with `::class` as the latest Rector asks, `AccountDeleteControllerTest` of the scaffold included (28/12/2026)

## v1.129.7

CI no longer failing on an outage of Codacy

- CI: upload of the coverage to Codacy no longer blocking (26/12/2026)

## v1.129.6

Dialog opened again after coming back to its page

- Dialog left open by a link closed before Turbo caches the page (26/12/2026)
- `fields_table` block of the emails: labels linked to the addresses of the new `field_urls` variable (26/12/2026)

## v1.129.5

Password rule shown before the form is sent

- New `PasswordPolicyHelpExtension`, the password rule shown under every field carrying `PasswordPolicy`: registration, reset and account page (25/12/2026)

## v1.129.4

Agent tokens open to every account of the back office

- The agent tokens screen, its menu entry, its guided project and the `config_tokens` and `config_token_revoke` MCP tools ask `BackOfficeAccessVoter::ACCESS` instead of `site-role-contributor` (25/12/2026)
- `config_activity_log_record` no longer refuses an administrator without `ROLE_CONTRIBUTOR` (25/12/2026)

## v1.129.3

Address of its own for the security reports

- New setting `site-security-email`, given by `security.txt` and the `france/data-security` legal model, `site-contact-email` standing in while it is empty (25/12/2026)
- New MCP tool `config_activity_log_record`, a note in the activity log signed by the token's account (25/12/2026)

## v1.129.2

Activity log free of the logins of the agents

- `ActivityLogListener` leaves out the fields a login writes, `lastLogin` and `inactivityNoticeSentAt` (25/12/2026)
- `QrCodeGenerator` no longer cuts the tails of the letters of a large label (25/12/2026)

## v1.129.1

Cache cleared on an empty configuration cache

- `cache:clear` no longer fails in `DoctrineMetadataCacheWarmer` when the configuration cache is empty, `TimezoneListener` leaving it alone as it does `cache:warmup` (25/12/2026)

## v1.129.0

Security contact, independent grade and data security page

- `/.well-known/security.txt` (RFC 9116) written from `site-contact-email` by `SecurityTxtController`, 404 without it (25/12/2026)
- New monthly `observatory` health check: grade of Mozilla's HTTP Observatory, an error when it drops, a warning when the service is out (25/12/2026)
- New legal model `france/data-security` (fr, en, es), stating only the measures the last health checks saw in place, with the grade and date of the last scan (25/12/2026)
- New Twig function `security_measure()` and its `SecurityMeasures` service (25/12/2026)
- New placeholders `observatory-grade`, `observatory-date` and `observatory-report` in the legal models (25/12/2026)
- Privacy policy linked to the data security page once public, legal notice listing it (25/12/2026)
- New `LegalDocument::publicUrl()`, and optional `membersOnly` key in the locations of `BlockLocationProviderInterface` (25/12/2026)

## v1.128.1

Contact address of the 975L Community

- Contact address of the 975L Community author given in `composer.json` (25/12/2026)

## v1.128.0

Invitations written in the words of what they lead to

- New `InvitationEmailTargetInterface`: a target gives its invitations their own subject, template and variables, returned as an `InvitationEmail`; the others keep the `invitation` template (24/12/2026)

## v1.127.0

Two reminders before an unused account is anonymized

- `c975l:config:users-cleanup` warns twice, `user-inactivity-first-notice-days` (new, 90) then `user-inactivity-notice-days` (30) before the anonymization (23/12/2026)
- New `UserInactivityEvent`, dispatched before a notice and before the anonymization: a listener keeps the account, or names in the email what is erased with it (23/12/2026)
- A child's login, on the site or in the app, restarts the inactivity clock of the parent's account (23/12/2026)
- `InactiveUserFinder::findUnusedSince()` replaces `findToNotify()` and `findToAnonymize()` (23/12/2026)
- Privacy policy model: deleted data said to stay about 60 days in the backups, no longer archived for one year (23/12/2026)

## v1.126.4

Section titles on the whole width of their section

- `.section-head` no longer stops at 640px, `--section-head-max-width` still narrows it (23/12/2026)
- README and `c975l-media` skill name `Image:Zoom`'s `highresExists`, for a high resolution served by a route (23/12/2026)

## v1.126.3

Errors of the mobile app's API always in JSON

- Errors under `/app/api/` are answered in JSON whatever the `Accept` header, instead of a 500 when a signed-in member's call did not ask for it (`AppErrorFormatListener`) (23/12/2026)
- `app-link-paths` names the addresses an iPhone opens in the site's app, published as the `applinks` of `apple-app-site-association` (23/12/2026)
- `Image:Zoom` takes `highresExists` for a high resolution served by a route, opened instead of the thumbnail (23/12/2026)

## v1.126.2

Site name of the PDF footers leading to the site

- `PdfGeneratorInterface`: what follows `{logo}` in the `footer` leads to `site-url`, the whole line with WeasyPrint (23/12/2026)
- `DompdfGenerator` takes `ConfigServiceInterface` (23/12/2026)
- OpenFreeMap's places follow a language changed without a page reload (23/12/2026)

## v1.126.1

OpenFreeMap names places in the page's language

- OpenFreeMap's places are named in the page's language (23/12/2026)

## v1.126.0

OpenFreeMap as a third map provider

- `ui-map-provider`: `openfreemap` draws the maps with OpenFreeMap's vector tiles, no key nor cookie, and with Leaflet where it cannot; the default stays `leaflet` (23/12/2026)
- MapLibre 6.23.1 served by the bundle (23/12/2026)
- `c975l_ui.map.connect_origins` also holds `https://tiles.openfreemap.org`, for the `connect-src` of a site choosing it (23/12/2026)
- Privacy policy model: paragraph on OpenFreeMap (23/12/2026)
- Leaflet map: the pin stands upright on its tip (23/12/2026)

## v1.125.0

Site logo in the footer of the PDFs

- `PdfGeneratorInterface`: `{logo}` in the `footer` option draws the site's logo, SVG or raster, in both engines, and is removed on a site without one (23/12/2026)
- `PdfFooterLogo`: the logo's file, proportions and pixels, for a bundle writing its own PDFs (23/12/2026)
- Content quality check: a link answering 401 (a members' area) counts as valid (23/12/2026)

## v1.124.1

Section buttons keep their label colour on a visited link

- `.section-btn--primary`, `--ghost` and `--dark`: hovering a visited link no longer paints the label in the link colour (22/12/2026)

## v1.124.0

Block display dates and MCP tools for a block's files

- `Block::$showFrom` and `Block::$showUntil`: any block shown only from and until a date, in the site's time, on the block form, by `ui_block_add` and `ui_block_edit`, in `ui_blocks`, in exports and copies (22/12/2026) [DB-Migration]
- Cache: an entry holding a block with a date to come expires at the closest one, out-of-window blocks included (22/12/2026)
- `block_shown` Twig test and `Block::isShownAt()` replace `not block.hidden` wherever blocks are filtered (22/12/2026)

- `ui_block_files`, `ui_block_file_add`, `ui_block_file_replace`, `ui_block_file_delete`: a block's files read and sent in base64 under the role of the owner's screen, held to the kind's accepted types and to 10 MB (22/12/2026)
- `ui_block_add`: a kind needing a file takes its first one as `file` and `filename` (22/12/2026)
- `MediaUploadType::fileConstraints()` public, shared by the upload form and `Mcp\BlockFileReceiver` (22/12/2026)
- MCP server rule: only the files of the media library itself stay a human's (22/12/2026)
- Essential actions: an optional `role` key leaves the action out, count included, for a user lacking it (22/12/2026)

## v1.123.12

Back-office pages on EasyAdmin 5.12 components

- `easycorp/easyadmin-bundle` required at `^5.12` (22/12/2026)
- Dashboard, guided projects, what's new, config prune, health check, content import, config groups, failed messages, font bulk import, legal models, legal model customization and AI assistant pages: title and description rendered by `<twig:ea:PageHeader>`, the health check actions in its `actions` block (22/12/2026)
- Health check progress: `<twig:ea:Spinner>` replaces the Bootstrap spinner (22/12/2026)
- Donovan trigger: the `Ctrl K` shortcut rendered by `<twig:ea:Kbd>`, shown from 48rem up (22/12/2026)

## v1.123.11

Site graphic alerts shown only to the editor role

- `SiteGraphicAlertProvider`: each missing graphic alert carries the `site-role-editor` role, a user without it no longer sees a link to an upload form that answers 403 (22/12/2026)

## v1.123.10

Footer option for the generated PDFs

- PDF `footer` option: a line centred at the bottom of every page, `{page}` and `{pages}` giving the page number and count, under Dompdf and WeasyPrint alike (21/12/2026)
- Scaffold `RegisterFormAction`, `FunctionalTestCase` and `DeployWorkflowTest`: stacked comments merged into one line (21/12/2026)

## v1.123.9

Dashboard counting each entity by its own entity manager

- Unused features of the dashboard counted by the entity manager mapping each entity, a site keeping some in a database of its own included (21/12/2026)

## v1.123.8

Stable releases only when installing the bundle's own dependencies

- `minimum-stability: dev` and `prefer-stable` removed from `composer.json`, every dependency resolving to a stable release (21/12/2026)
- The scaffolded `ManagementSmokeTest` walks the dashboard links given as absolute urls too, which it skipped until now (21/12/2026)

## v1.123.7

Images of a block with its zoom ticked stored at 1600 px

- Medias of a block whose `zoom` is ticked resized to 1600 px wide instead of 800, readable once opened over the page, every other block keeping 800 (21/12/2026)

## v1.123.6

Video iframe uploadDate stated as a date and time with its offset

- `video_iframe` VideoObject `uploadDate` written as ISO 8601 with its offset, the stored day kept, Search Console flagging a bare day (21/12/2026)

## v1.123.5

Listing pages past the first named by their number in title and description

- `<title>`, `og:title`, `description` and `og:description` ending with "– page N" on `?p=N` past 1, so search engines stop folding them into page 1 as duplicates, the h1 unchanged (21/12/2026)

## v1.123.4

Play button of an external video back in the middle of its poster

- `.video-iframe-placeholder` staying a flex box inside its figure, its play button and consent prompt centred, the triangle centred in its button (19/12/2026)

## v1.123.3

Standalone media title weight locked by the stylesheet test

- `MediaFigureMeasureTest` checking that standalone `video`, `video_iframe` and `audio` titles read `--section-title-weight` (19/12/2026)

## v1.123.2

Banner, call to action and media titles in the section title weight

- `cta_band`, `expertise_banner` and standalone `video`, `video_iframe` and `audio` titles reading `--section-title-weight`, 500 by default as before (19/12/2026)

## v1.123.1

Block forms built on the shared base accepted by the code rules

- `CodeRulesTestCase` no longer reporting the default value of a field in a form inheriting `"data_class" => null`, such as a block form extending `AbstractBlockType` (19/12/2026)

## v1.123.0

Invitation of someone by email

- Invitations sent by email from the back office, the link opening a confirmed account in one page, with resend and cancel (19/12/2026)
- `InvitationTargetInterface` for a bundle to tie the invited account to something of its own (19/12/2026)
- MCP tools `config_invitations`, `config_invitation_send`, `config_invitation_resend` and `config_invitation_cancel` (19/12/2026)
- Removed the MakerBundle sample queries left commented out in the scaffolded `UserRepository` (19/12/2026)
- Email address over 180 characters refused by the scaffolded `User` and `RegisterFormAction` (19/12/2026)
- Sign-in page starting no session for an anonymous visitor any more, with passkeys or children's profiles on (19/12/2026)
- [BC-Break] 29 compiler passes replaced by `ProviderPass`, taking the interface and its registry (19/12/2026)
- [BC-Break] First provider of a form action key winning in `FormActionRegistry`, so the application's goes before a bundle's (19/12/2026)
- `ResetPasswordRequestFormAction` shipped by ConfigBundle and withdrawn from the scaffold (19/12/2026)
- `AbstractGuidedProjectProvider` deriving a project's keys from its name and its steps (19/12/2026)
- `AbstractRowTranslator` and `TranslatedRowInterface` for the translated entities of a bundle (19/12/2026)
- `AbstractBlockType` holding the options every block form shares (19/12/2026)
- `c975l:ui:block:create` generating a form type extending `AbstractBlockType` (19/12/2026)
- `CreationTrait`, `ModificationTrait` and `UserTrait` for entities (19/12/2026)
- `NarrationCatalogueTestCase` checking a bundle's narrations against its catalogues (19/12/2026)

## v1.122.3

Android app declared in one place

- `/.well-known/assetlinks.json` answering again for a mobile app, a second route of the installable web app taking its place (18/12/2026)
- `ui-pwa-android-package` and `ui-pwa-android-fingerprint` renamed `app-android-package` and `app-android-fingerprints`, their values kept (18/12/2026)

## v1.122.2

Health check trend chart cached

- Health check trend chart cached until a check is recorded or purged (18/12/2026)

## v1.122.1

Sign-in by fingerprint in the privacy policy

- Privacy policy describing what is kept of a device signing in by fingerprint or face, where `login-passkeys` is on (18/12/2026)
- Sign-in by fingerprint on a device never added telling where to turn it on, instead of nothing (18/12/2026)
- Consent button of a video or a map working when an ad blocker keeps the cookie banner's script away (18/12/2026)

## v1.122.0

Native sign-in of the site's mobile app

- `/app/api/login` telling the app the ways the site offers, then password, child's pseudo, Google, Apple and passkey signing in without the browser (18/12/2026)
- Google's and Apple's id_token checked against their published keys and a nonce of the site (18/12/2026)
- Passkeys added from the app, right after a sign-in only (18/12/2026)
- `/.well-known/apple-app-site-association` and `/.well-known/assetlinks.json` written from the settings (18/12/2026)
- Settings `app-ios-bundle-id`, `app-android-package`, `app-android-fingerprints`, `login-google-ios-client-id` and the `connecter-application-mobile` procedure (18/12/2026)
- `/connect/{provider}?redirect=` followed when already signed in (18/12/2026)
- Health check trend chart reading its last days only, `idx_health_check_date_url_kind` index added (18/12/2026)
- Slider's outgoing slide handled by its own method (18/12/2026)
- Sign-in page's cookie lifetime written as a product of units (18/12/2026)

## v1.121.0

Simpler sign-in page, passkeys, child's pseudo recovery

- `<twig:c975LConfig:Security:Login>` drawing the whole sign-in page, two buttons by age showing the right form (18/12/2026)
- Passkeys behind `login-passkeys`, off by default: sign-in, offer after a password, devices on the account page (18/12/2026)
- `web-auth/webauthn-lib` required, `site_passkey` table added (18/12/2026)
- Passkeys deleted on a password change and on an anonymized account, exported with the member's data (18/12/2026)
- `/kid-sign-in/help` mailing a child's pseudo to their parent, `child_recovery` template (18/12/2026)
- Child's sign-in refused kept apart from the members' error, sent back to the page it was typed on (18/12/2026)
- Licence header aligned on every class (18/12/2026)

## v1.120.3

Idle worker reconnection, dev profile without the profiler's own queries

- `ConfigService::loadAll()` reading a second time on a connection closed by the server (18/12/2026)
- `c975l:dev-profile:run` leaving server and schema introspection out of the page's queries and n+1 (18/12/2026)

## v1.120.2

Page health check panel reading its latest rows only

- `HealthCheckResultRepository::findLatestByUrl()` bounded in SQL instead of hydrating a page's whole history (18/12/2026)

## v1.120.1

One sign-up form, whether a parent comes from the children's door or not

- `config_child_sign_up` no longer adding the three steps above the sign-up form (18/12/2026)

## v1.120.0

Summary mailed to the parent on a child's profile, site notified

- Summary mailed to the parent on a child's profile created, `child_created` template (17/12/2026)
- Site notified of a child's profile created, as of a new account (17/12/2026)

## v1.119.0

External video given its own link and poster in each language

- `video_iframe` translating its `src`, a language playing a video of its own (17/12/2026)
- `VideoPosterImporter::importTranslated()` importing that video's still as the poster's file in its language, from the language screen and `ui_block_translate` (17/12/2026)
- A link offered as it is on a language screen rather than between brackets, `ContentTranslator::isLink()` (17/12/2026)
- `c975l:translate:content` leaving links out (17/12/2026)
- `ui_block_translate` refusing a link that is no web one for a word whose source is a link (17/12/2026)

## v1.118.1

Child sign-up told in three steps, landing on the profiles after confirmation

- Three steps told to a parent arriving from the children's door (17/12/2026)
- `SignUpTargetPath` carrying the page a visitor was heading to through the signed confirmation link (17/12/2026)
- Sign-in landing on the children's profiles after confirming the address, even from another device (17/12/2026)
- Children's door wording mentioning the confirmation email (17/12/2026)

## v1.118.0

Form field prices held in cents, fewer queries, app connected by a child

- [BC-Break] `FormField::$price` held in cents in an int, `getPrice()`/`setPrice()` taking cents (17/12/2026)
- `FormField::getPriceAmount()` reading the price in euros for the formulas and the labels (17/12/2026)
- Price typed in euros through a `MoneyType` in the form field editor (17/12/2026)
- `Migrations\Version20261217100000` converting the stored euros to cents, registered on every site by `c975LUiBundle` (17/12/2026)
- Form export carrying `priceCents`, an older archive's `price` in euros still imported (17/12/2026)
- `money_float` rule in `CodeRulesTestCase`, refusing money held in a float (17/12/2026)
- `bulk_query` rule leaving out the data migrations (17/12/2026)
- `idx_health_check_kind_date` index on `site_health_check_result`, for the health history read by kind and date (17/12/2026)
- Sensitive textarea setting edited in a multi-line field (17/12/2026)
- Every back-office list sorted by id by default, so a page of results no longer shifts from one to the next (17/12/2026)
- Email template index reading each template's blocks with it (17/12/2026)
- `BlockOwnerEditPreloadListener` reading the whole block tree of an owner opened for editing in a few queries (17/12/2026)
- Blocks of an owner read ahead for an editor too, served live (17/12/2026)
- Site graphics alerts reading every uploaded graphic in one query (17/12/2026)
- AI search answers screen no longer failing on the sources of an answer (17/12/2026)
- Mobile app connected by a child signed in on the children's door, its token held by their profile (17/12/2026)
- `/app/api/me` saying whether the app is connected to a child's profile (17/12/2026)
- Child's app token closed with their parent's account or the children's profiles (17/12/2026)
- Child's app tokens revoked when a parent changes their password (17/12/2026)

## v1.117.1

Block added by an agent no longer missing its kind's fields

- `ui_block_add` and `ui_block_edit` store every field of the kind, the ones not given left empty, so its template no longer fails on an absent variable (16/12/2026)

## v1.117.0

Search dialog handed to a page's own route

- `Model\AiSearchScope`: a page hands the Ctrl/Cmd+K dialog its own route, placeholder and suggestions (15/12/2026)
- `ai_search_scope()` Twig function, the dialog and the magnifier drawn for a scoped page even while the site search is off (15/12/2026)

## v1.116.5

Health check no longer reporting a throttled site as broken

- A 429 from the hosting's front proxy is a warning without verdict in `deployment`, `security-headers`, `security-misconfig`, `map-csp` and `seo-files`, `sitemap-robots` keeping its previous rows (14/12/2026)
- `HealthCheck::rejectThrottled()` called by the clients probing the site (14/12/2026)

## v1.116.4

PDF no longer refused when WeasyPrint is slow to answer

- `WeasyPrintGenerator::isAvailable()` takes a binary timing out on `--version` as available instead of throwing (14/12/2026)

## v1.116.3

vanilla-cookieconsent 3.3.1

- `vanilla-cookieconsent` updated to 3.3.1 (14/12/2026)

## v1.116.2

Link to the review form no longer followed by search engines

- `rel="nofollow"` on the "leave a review" link, its page being noindex (14/12/2026)

## v1.116.1

Texts read aloud in their own language

- Read aloud controller following the closest `lang` of a text, `speak()` taking a language (13/12/2026)

## v1.116.0

Media library offered to be picked by other bundles

- `MediaPickableMediaProvider` offers the media library's public pictures and videos, neither SVG nor rights reserved, through `PickableMediaProviderInterface`, a social post taking them as a gallery's (12/12/2026)

## v1.115.1

Email refused for its Reply-To on a RBL dropped with a warning

- `RejectedRecipientMessageHandler` also dropping an email whose Reply-To, a visitor's address on a form, is refused for its reputation, unless it is the site's own sender (12/12/2026)
- `easycorp/easyadmin-bundle` ^5.11 required (12/12/2026)

## v1.115.0

SVG rendered as PNG for other bundles

- `SvgRasterizer::rasterize()` public, answering the PNG of an SVG at the width asked without touching the file (09/12/2026)

## v1.114.1

Theme colours kept after a composer update

- `BuildDirRestoreListener` writing the build directory again after `assets:install`, which removed it (07/12/2026)

## v1.114.0

Mobile app updates backed up

- `public/app-updates` declared for the backup by ConfigBundle, mirrored (07/12/2026)
- `BackupPath` `uploads` argument keeping a folder filled by a deployment script off the intrusion check (07/12/2026)

## v1.113.0

Throwaway sender domains refused, AI crawler list updated nightly

- `FormBotProtection::isSuspicious()` silently dropping a submission whose address is of a denied domain or one of its subdomains, the password reset request exempted (07/12/2026)
- `form-sender-denylist` config holding the site's own denied domains, `my.id` seeded (07/12/2026)
- `form-sender-denylist-source` config naming the community list of throwaway domains, `none` keeping the site's own list alone (07/12/2026)
- `c975l:ui:sender-denylist:update` command downloading that list into `var/SenderDenylist.txt`, scheduled nightly (07/12/2026)
- `c975l:seo:crawlers:update` scheduled nightly before `c975l:seo:files:create`, an unreachable source only warning (07/12/2026)

## v1.112.2

Report link set at the bottom right of what it is about

- "Report a problem" link aligned to the end of its line, the opened form keeping the whole width (05/12/2026)

## v1.112.1

Report setting field no longer breaking the edit screen it sits on

- `ReportStateType` leaving only its choices untranslated, `ReportStateField`'s translatable label no longer failing the EasyAdmin form (05/12/2026)

## v1.112.0

Sections added by providers drawn on pages holding no list of their own

- Added `ui_page_sections(page, subject, after)` Twig function drawing the sections providers add at the slots a page names (05/12/2026)
- Rector and PHPStan no longer pinned, the CI installing Rector in its latest release again (05/12/2026)
- Same-page anchor replacing the address instead of pushing an entry, Turbo no longer restoring the next page under it on back (05/12/2026)

## v1.111.0

Visitors report a problem on a page, a book or a film step

- `Contract\ReportTargetProviderInterface`, a bundle offering its kinds of things to visitors' reports, each open or closed by default (04/12/2026)
- `ui_report()` Twig function, a discreet "report a problem" fold under a thing or one of its steps, its form fetched on opening (04/12/2026)
- `ui_report_new` route serving the seeded `report` form, editable at the back office, with honeypot, captcha and `ui_report` rate limiter, the report sent to the site by e-mail (04/12/2026)
- `FormSubmissionLabeller`, a submission read as label and value, shared by `SendEmailFormAction` and the reports (04/12/2026)
- `FormSeeder` takes an optional field, and the form block no longer offers a form with neither action nor outputs (04/12/2026)
- `ui-enable-reports` setting and `ReportSettingCrudController`, reports opened or closed by kind of thing and thing by thing (04/12/2026)
- `review` form seeded and editable at the back office, read by `ReviewType` with the captcha, fields added by the administrator going to the site's notification (04/12/2026)
- `ReportStateField`, a thing's own report level on its back-office edit screen (04/12/2026)
- `ReportCrudController`, the reports received read and deleted, purged after a year by `c975l:ui:report:purge` (04/12/2026)
- `/status/reports` route, the reports handed to a console behind the site's status key (04/12/2026)
- `ui_report_list`, `ui_report_settings` and `ui_report_setting_edit` MCP tools (04/12/2026)
- `Security\StatusKeyGuard`, the status key check shared by the status report and the reports (04/12/2026)
- `VideoIframeType` completing an address typed without its scheme with `https://` (04/12/2026)
- `Contract\PageSectionProviderInterface` and `PageSectionRegistry`, a section of one's own added to another bundle's display page, thing by thing (04/12/2026)
- Rector 2.9.3 and PHPStan 2.4.0 pinned in require-dev (04/12/2026)

## v1.110.1

Rector and PHPStan pinned, mind map colour in the scaffolded theme

- `--mind-map-color` offered in the scaffolded `themes/ui.css` (04/12/2026)
- Rector and PHPStan pinned in require-dev to the versions checked on every c975L bundle, Rector no longer installed by the CI (04/12/2026)
- `QUALITY_TOOLS` in `bin/ci.sh`, the CI replayed with other versions of the pinned tools (04/12/2026)

## v1.110.0

Children's profiles, read aloud, mind map, file drawer, MCP tools

- `ui-read-aloud` controller and `@c975l/ui-bundle/speech.js`, a text read aloud with the voice of the browser (04/12/2026)
- `mind_map` block kind, ideas in a star around a centre laid out by `MindMapLayout`, opened full screen to zoom by the `ui-mind-map-zoom` controller (04/12/2026)
- `file_drawer` block kind, a file to rename jumping to its place among the others sorted by name, played by the `ui-file-drawer` controller (04/12/2026)
- `ui_legal_models`, `ui_legal_model_get` and `ui_legal_model_customize` MCP tools: a legal document customized section by section as on its screen (04/12/2026)
- Section of the site's own placed ahead of a legal model's, kept when the customization screen is saved again (04/12/2026)
- `ui_shared_block_create` MCP tool: an empty shared block under the slug a template places it by (04/12/2026)
- `ui_block_translation` and `ui_block_translate` MCP tools: the words of a block read and written in another language of the site (04/12/2026)
- MCP endpoint reading requests up to 80 MB instead of the SDK's 4 MB, a file sent in base64 included (04/12/2026)
- OpenSSF Scorecard run weekly, its badge in the README (04/12/2026)
- `c975l:config:backup:offsite` reopens the database connection after the transfer (04/12/2026)
- Children's profiles under 15, created by a parent with a pseudo and a password, behind the `child-profiles` setting (04/12/2026)
- Children's sign-in page (`/kid-sign-in`), throttled, the child kept signed in through the site's own user provider (04/12/2026)
- Another parent invited to follow a child's profile through the editable `child_invitation` email (04/12/2026)
- `ChildHandedOverEvent` dispatched when a profile goes to another parent as its creator's account leaves (04/12/2026)
- `config_account_children` MCP tool: an administrator reads the children's profiles of an account (04/12/2026)
- Children's profiles page offered as a menu target while the setting is on (04/12/2026)
- `ui-suggest` controller filling fields from a JSON suggestion (04/12/2026)
- Children's profiles styled by UiBundle's stylesheet (04/12/2026)
- `LocalizedUrlGenerator::path()` takes a reference type (04/12/2026)

## v1.109.3

CI actions bumped, Dependabot grouped in one pull request

- CI actions bumped: checkout v7.0.1, setup-php 2.40.0, setup-python v7.1.0 (04/12/2026)
- Dependabot groups the action updates in one monthly pull request (04/12/2026)

## v1.109.2

Progress track following dark mode

- Progress bar track drawn from the text and page colours, a quiet groove in dark mode instead of a bright bar (03/12/2026)
- Added `SECURITY.md`, vulnerabilities reported privately through GitHub (03/12/2026)
- CI actions pinned by SHA, kept up to date by Dependabot (03/12/2026)
- Text of a `cta_band` in the full ink of the band, no longer softened under the WCAG AA contrast (03/12/2026)
- `c975l:config:check-importmap` warns about a stylesheet autoimported by `assets/controllers.json`, which the CSP refuses and which stops every Stimulus controller (03/12/2026)

## v1.109.1

Section title gap as a token, form page in a section

- Room under a section's title read from `--section-title-gap` (48px), tightened to 16px on a page of `blocks--tight`, both offered in the scaffolded `ui.css` (01/12/2026)
- Standalone form page (`/form/{slug}`) drawn in a section, no longer touching the navbar (01/12/2026)

## v1.109.0

MCP tools for accounts, tokens, log, configuration and AI answers

- Added `config_accounts`, `config_account_approve`, `config_tokens`, `config_token_revoke` and `config_activity_log` (`Mcp\AccountTools`), the accounts read and approved only (30/11/2026)
- Added `config_entries` and `config_entry_edit` (`Mcp\ConfigEntryTools`), secrets and the entries deciding who may do what never written by an agent (30/11/2026)
- Added `ui_ai_answers`, `ui_ai_answer_delete` (`Mcp\AiAnswerTools`), `ui_field_templates`, `ui_field_template_save` and `ui_field_template_delete` (`Mcp\FieldTemplateTools`) (30/11/2026)
- Fixed a page number sent as an array (`?p[0]=1`) throwing in `Paginator::getPage()` and the canonical url, which reuses it (01/12/2026)

## v1.108.0

Registrations approved one by one, block 13000 for GenealogyBundle

- `site-registration-approval`: an account stays closed once its address is confirmed, until an administrator approves it from the button of an email naming it, on a page whose button posts (30/11/2026)
- A first sign-in through Google or Apple waits for the approval too, `OAuthResolution::REASON_APPROVAL_PENDING` (30/11/2026)
- `UserCreatedEvent` dispatched at the approval of an account waiting for it (30/11/2026)
- « Approve » row action of the Users screen and `config-user-approve` guided project (30/11/2026)
- `AccountApprover`, `AccountApproval` (`site_account_approval`), `UserApprovedEvent` and the `account_approval_request` and `account_approved` email templates (30/11/2026)
- Scaffold: `RegisterFormAction` reads the optional `firstname` and `lastname` fields, `UserChecker` tells an account waiting for approval so (30/11/2026)
- The `config-registration` guided project tells of `site-registration-approval` (30/11/2026)
- `GuidedProjectProviderInterface` names the 13000 block of GenealogyBundle (30/11/2026)
- `pointer-sort.js` refuses the text selection while a gesture is armed, a mouse drag no longer highlighting the page (30/11/2026)
- Added `ui_block_kinds`, `ui_blocks`, `ui_block_add`, `ui_block_edit`, `ui_block_move`, `ui_block_visibility` and `ui_block_delete`, the blocks of every owner composed by an agent through each kind's form (`Mcp\BlockTools`) (30/11/2026)
- Added `BlockOwnerScreenInterface`, the role and block context an owner's screen asks, read by `BlockOwnerRegistry::roleKey()` and `context()`, an administrator's when a resolver does not tell (30/11/2026)

## v1.107.0

Long press drag on touch screens, rate limit told to MCP agents

- `pointer-sort.js` takes a `hold` option, a finger held still `HOLD_DELAY` ms lifting the item while a quicker move scrolls the page, and a `mouse: false` one (30/11/2026)
- `pointer-sort.js` scrolls the nearest scrolling box of the dragged item near its edges, a dialog included, the page otherwise (30/11/2026)
- Browser tests for the `hold` and `mouse` options of `pointer-sort.js` (30/11/2026)

- `/api/mcp` answers with `X-RateLimit-Limit`, `X-RateLimit-Remaining` and `X-RateLimit-Reset` (30/11/2026)
- Requires `symfony/rate-limiter` ^8.2 (30/11/2026)
- Added `RateLimiterGuard::callerKey()`, the key `RateLimitListener` now counts a caller on (30/11/2026)

## v1.106.0

MCP tools for shared blocks, reviews, e-mails and forms

- Added `Mcp\SharedBlockTools`, `Mcp\ReviewTools`, `Mcp\EmailTemplateTools` and `Mcp\FormTools`, joined by `UiMcpProvider` under the `ui` key (30/11/2026)
- Added `ReviewService::decide()`, the moderation shared by the review screen and the agents (30/11/2026)
- Added `ReviewRepository::findForAgents()` (30/11/2026)
- `config_redirect_create` refuses an empty old path (30/11/2026)
- Readme and skills describe `McpGuard` and the `config` tools of `ConfigMcpProvider` (30/11/2026)
- Tests for the `config` tools, `McpGuardTest` starting from a value its constraint lets through (30/11/2026)

## v1.105.0

Symfony 8.2 required, account deletion asks the password

- Requires `symfony/event-dispatcher` and `symfony/scheduler` ^8.2 (30/11/2026)
- A failed message is retried through a `ScopedEventDispatcher`, the shared dispatcher left untouched (30/11/2026)
- `scheduler.use_messenger_routing` prepended to `false`, scheduled tasks kept in the scheduler worker (30/11/2026)
- Tests read `AttributeRouteControllerLoader` from the Routing component (30/11/2026)
- Account deletion asks the current password of a session opened with it, `AccountDeleteType`'s `ask_password` (30/11/2026)
- Added `Test\SessionStartRecorder`, a listener of the test container recording whether a request started its session (30/11/2026)
- The scaffold's `AnonymousSessionTest` and `AccountDeleteControllerTest` add no listener to the event dispatcher, compiled since Symfony 8.2 (30/11/2026)
- `ConfigTest` mocks the concrete violation builder, `setParameter()` being a `@method` of its interface since Symfony 8.2 (30/11/2026)
- `HeadlessChromeTest` launches again until the launch times out, a loaded machine letting one through at 0 ms (30/11/2026)

## v1.104.1

Space under a form field's help

- A field's help text kept off the next field's label (27/11/2026)

## v1.104.0

Ask a first Google or Apple sign-in the fields of the sign-up

- Added `OAuthSignUpInterface`, a "register" action naming the fields a first sign-in through a provider answers before its account is created (27/11/2026)
- Added `config_oauth_sign_up`, the page asking them, the vouched address kept in the session for fifteen minutes (27/11/2026)
- `OAuthUserResolver::signUp()` and `signUpFields()`, an application turning the sign-up down by a url, nothing created (27/11/2026)
- Readme example of `fetchIdentity()` taking the token endpoint's answer (27/11/2026)

## v1.103.0

Release day of a catalog product

- `CatalogProduct::$availableAt`: the day a catalog's product comes out, handed to the shop (26/11/2026)

## v1.102.0

Flip card faces of one's own through front and back blocks

- `FlipCard` component takes `front` and `back` blocks replacing a face's title and body, the default faces unchanged (26/11/2026)
- `FlipCard` component `flip` prop declaring a back given as a block alone (26/11/2026)

## v1.101.0

Excerpt reply reader shared, band button optional, videos framed

- Added `AiExcerptReply`, reading a model's answer to numbered excerpts, its links taken from them alone, shared by the site search and other bundles (26/11/2026)
- `cta_band` button optional, rendered only with both a label and a target (26/11/2026)
- `AiExcerptReply::parse()` reads a plain reply's `[n]` marks and closing sources line as the excerpts it names, taking them off the answer (26/11/2026)
- Back-office Donovan button shows a robot (26/11/2026)
- Video players framed by `--video-border` and capped at `--video-max-width`, centred, the consent placeholder alike, a width typed in the back office kept (26/11/2026)
- `ai-assistant.js` shows its waiting and error lines through `hidden` rather than Bootstrap's `d-none`, and opens its sources in the tab `data-ai-assistant-link-target-value` names, `_blank` by default (26/11/2026)
- `@c975l/ui-bundle/ai-assistant.js` declared in the admin importmap, for another bundle's shell to draw Donovan's panel with it (26/11/2026)

## v1.100.0

Legal identity and form links translated on multilingual sites

- `site-owner`, `site-producer`, `site-hosting-provider` and `site-consumer-mediator` added to `ConfigTranslator::TRANSLATABLE` (25/11/2026)
- Legal models read those settings in the language of the document drawn, through `LegalModelPlaceholders::inLocale()` (25/11/2026)
- A translated setting empties the cached legal renders (25/11/2026)
- Labels of a form's links translated under the owner `ui_form`, read by `FormTranslator::getLinks()` and `ui_form_links()` (25/11/2026)
- Added `FormLinksTranslationType`, the link labels on a form's language screen (25/11/2026)
- `FormSeeder` writes the other languages' link labels of a form it creates (25/11/2026)
- Link labels handed to `c975l:translate:content` and purged with their form (25/11/2026)
- A link's translations follow it when it is moved, rewritten or removed on the composing screen (25/11/2026)
- Added `ContentTranslator::movedFields()`, taken out of `BlockType` (25/11/2026)

## v1.99.1

Agent and app tokens of a disabled account refused on every site

- An agent token opens nothing for a disabled account whose User does not implement `InactivityAwareInterface` (24/11/2026)
- An app token opens nothing for a disabled account whose User does not implement `InactivityAwareInterface` (24/11/2026)
- Added `EnabledAccountTrait`, the enabled check both token managers share (24/11/2026)

## v1.99.0

Keep me signed in box on the login form

- Scaffolded login form carries a "Keep me signed in" box (23/11/2026)
- Login held for its email code sets the remember-me cookie asked once the code is typed (23/11/2026)

## v1.98.4

Markdown lint allows only the elements the README uses

- `.markdownlint.json` no longer allows the `details` and `summary` elements (23/11/2026)

## v1.98.3

README banner centred, showcase film shown

- The contents of the README shown as a plain list again under its reference (23/11/2026)
- README banner centred, the showcase film's poster under the links, opening its YouTube video (23/11/2026)
- README support tip under its "Why" section (23/11/2026)
- `.markdownlint.json` allows the `p` and `img` elements the centred banner uses (23/11/2026)

## v1.98.2

Markdown lint accepts the folded README reference

- `.markdownlint.json` allows the `details` and `summary` elements the README folds its reference in (23/11/2026)

## v1.98.1

README opened on a short overview for humans

- README opened on a short overview for humans, the reference folded below it (23/11/2026)

## v1.98.0

Media library on MCP, agent tokens after a full login, MCP rate limit

- An agent token made only by an account signed in with its password in the session (23/11/2026)
- `/api/mcp` limited to 120 requests per account and per minute by `c975l_mcp`, 429 past it (23/11/2026)
- A tool flagged `destroys` kept from a reading token even without `writes` (23/11/2026)
- The agent token guided project warns that a remembered login asks for the password again (23/11/2026)
- `UiMcpProvider` brings the media library to `/api/mcp` under the `ui` key, for `site-role-editor` (23/11/2026)
- `ui_media_list` lists the medias by search words, `limit` and `withoutAlt`, with url, type, size, dimensions and usages (23/11/2026)
- `ui_media_get` reads a media, its name, credits and switches included, never its uploader (23/11/2026)
- `ui_media_edit` writes a media's alt text and caption under the entity's constraints, a site graphic refused (23/11/2026)
- `MediaRepository::findForAgents()` added (23/11/2026)
- `JsCase` replays once a scenario whose message Chrome left unanswered in time, its late answer no longer read by the next one (23/11/2026)

## v1.97.1

Missing configuration table only noticed on a first install

- The back office's title shows the favicon only once it exists, a new site no longer showing a broken image (21/11/2026)
- A configuration table not built yet only noticed, no longer logged as an error on a first install (21/11/2026)

## v1.97.0

Security hardening: tokens, SVG uploads, flashes and rate limits

- An agent token of a disabled account opens nothing on `/api/mcp`, a banned account losing its agents with its login (21/11/2026)
- An app token of a disabled account, or left unused for a year, opens nothing (21/11/2026)
- `app-connect-schemes` ignores `http`, `https`, `javascript`, `data`, `file`, `vbscript` and `blob` (21/11/2026)
- `/app/connect` answers `X-Frame-Options: DENY` and `frame-ancestors 'none'` (21/11/2026)
- Every uploaded SVG stripped of its scripts, event handlers and remote references by `SvgSanitizeListener`, one that does not parse refused (21/11/2026)
- An unreadable SVG refused at the upload field with `label.upload_svg_unreadable` (21/11/2026)
- `c975l:ui:media-sanitize-svg` cleans the SVGs stored under `public/medias` before the listener, an unreadable one listed and kept (21/11/2026)
- `enshrined/svg-sanitize` required (21/11/2026)
- The agent tokens screen titled with its own label, « AgentToken » no longer shown (21/11/2026)
- Dynamic values of the back-office flashes escaped in the failed messages, shortcuts and content import screens (21/11/2026)
- Flashes escaped on the public layout (21/11/2026)
- The acknowledgement a form sends to a typed address limited to three a day per address (`ui_form_acknowledgement`) (21/11/2026)
- A request without client address shares one `no-ip` rate limit bucket instead of going unlimited (21/11/2026)
- The OAuth login state compared with `hash_equals()` (21/11/2026)
- An empty `site-role-*` setting takes the role of the level above, `ROLE_SUPER_ADMIN` for `site-role-admin` (21/11/2026)

## v1.96.1

php-http/discovery plugin allowed

- `php-http/discovery` plugin allowed in `allow-plugins`, so `composer qa` no longer stops on its prompt (21/11/2026)

## v1.96.0

MCP endpoint for AI agents, its tools brought by the bundles

- `/api/mcp`: an AI agent acts on the site with the rights of its agent token's account, closed until `mcp-enabled` is checked (21/11/2026)
- `McpToolProviderInterface`: a bundle hands its tools to the endpoint, a reading token given only the reading ones (21/11/2026)
- Agent tokens screen: each account makes its own, read only or writing, for every bundle or those chosen, until a day; the token shows once, deleted it is revoked, a password changed revokes them all (21/11/2026)
- An agent's writes through the endpoint written to the activity log under its account (21/11/2026)
- `config-agent-token` guided project: making an agent token, down to copying it (21/11/2026)

## v1.95.1

Vich uploader helper aliased by UiBundle

- `UploaderHelperInterface` aliased by UiBundle, so a site without SiteBundle compiles its container (21/11/2026)

## v1.95.0

Rate limiter exemptions declared by the bundles

- `RateLimitExemptionInterface`: a bundle keeps its own signed-in pages or machine API out of the front rate limiter (20/11/2026)

## v1.94.1

Form copy box labelled as the acknowledgement it sends

- `label.receive_copy`: "Receive an acknowledgement of receipt" instead of "Receive a copy" (20/11/2026)
- `actionConfig` help naming `offerReceiveCopy` instead of `receiveCopy` (20/11/2026)

## v1.94.0

Email refused for its recipient on a RBL dropped with a warning

- `RejectedRecipientMessageHandler`: an email whose recipient the SMTP server refuses for good for its reputation (5.7.1 naming the address along with a spam keyword, such as a RBL) is dropped with a warning instead of being retried then logged as CRITICAL (19/11/2026)
- `MessengerFailedMessageService::isMinor()` public and static, shared with `RejectedRecipientMessageHandler` (19/11/2026)
- `SslCertificateClientTest`: TLS test server on a port the system picks, no longer refused when the suite runs in parallel (19/11/2026)

## v1.93.0

Menu item opening its section

- `MenuProviderInterface`: a menu item set `'first' => true` opens its section, ahead of the alphabetical order (17/11/2026)
- Date query parameters immutable, Doctrine DBAL deprecating the mutable date types (17/11/2026)
- Scaffold `User`: immutable date columns, setters still accepting any `\DateTimeInterface` (17/11/2026)
- `CaptchaBehaviourTest` waits for what each scenario expects instead of a fixed delay, no longer failing under load (17/11/2026)

## v1.92.0

Row actions of every list icon-only by default

- `IconOnlyRowActionsExtension`: EasyAdmin's Edit, Delete and Detail row actions icon-only on every inline list, an app's CRUD included (17/11/2026)
- `DashboardController`: row actions inline by default (17/11/2026)
- `EasyAdminActionHelper::iconOnlyDefaults()`: an action already icon-only keeps its own title (17/11/2026)
- Removed the `iconOnlyDefaults()` calls of the bundle's CRUD controllers, now made by `IconOnlyRowActionsExtension` (17/11/2026)

## v1.91.3

Guided project block 12000 reserved for PilotBundle

- `GuidedProjectProviderInterface`: block 12000 reserved for PilotBundle (17/11/2026)

## v1.91.2

Dashboard header buttons wrap on a phone

- The dashboard header buttons wrap onto several lines instead of overflowing on a narrow screen (17/11/2026)

## v1.91.1

JS test server never taken for a parallel copy's

- `JsCase::serve()` passes over a port another server answers on and keeps a port only while its own server runs, so the parallel copies of `bin/ci.sh` no longer fetch each other's fixtures (17/11/2026)
- Added the protected `JsCase::port()`, the port tried next (17/11/2026)

## v1.91.0

Broken links list turns down forged referers and files

- Added `NotFoundFilter`, the broken-link filter `NotFoundSubscriber` and `c975l:config:not-found-cleanup` share (17/11/2026)
- `NotFoundSubscriber::PROBE_PATH_PATTERN` moved to `NotFoundFilter`, `graphql` and `.alfa` added (17/11/2026)
- Broken links: a referer naming the requested url with doubled or trailing slashes, or in another case, is turned down (17/11/2026)
- Broken links: scripts, styles, fonts, data, sitemaps and archives are no longer recorded, images still are (17/11/2026)
- Broken links: a referer that is a `robots.txt` or a sitemap is turned down (17/11/2026)
- `c975l:config:not-found-cleanup` deletes the rows the filter now turns down, whatever the retention (17/11/2026)
- Failed messages labels say denylist rather than blacklist (17/11/2026)
- `Config`, `HealthCheckResult` and `NotFound` dates mapped as `datetime_immutable`, setters still taking any `DateTimeInterface` (17/11/2026)
- `HealthCheckResultRepositoryTest` builds its schema through the schema editor API (17/11/2026)

## v1.90.6

CI replay runs the other PHP versions in parallel

- `bin/ci.sh`: tests on the other PHP versions run in parallel with `composer qa` at a lower priority, each in its own copy, its log shown only on failure (12/11/2026)
- `bin/ci.sh`: identical in every bundle, the versions printed are those of the binaries `composer qa` runs (12/11/2026)

## v1.90.5

CSP origin parameters set before nelmio_security loads

- `c975l_ui.video.embed_origins` and `c975l_ui.map.*_origins`: set while prepending, so a site declaring `NelmioSecurityBundle` before this bundle can name them (12/11/2026)
- Scaffold `User::isEqualTo()`: roles compared as sorted lists, lines kept under 120 characters (12/11/2026)
- Scaffold `UserTest`: a granted role, roles in another order and a foreign user covered (12/11/2026)

## v1.90.4

map-csp health check worded for every map provider

- `label.map_csp_refused`: the sentence no longer names Google, a refused OpenStreetMap tile host being reported too (12/11/2026)

## v1.90.3

HeadlessChrome launches Chrome without a fatal error after a failed start

- `HeadlessChrome::launch()`: Chrome started as `BrowserFactory` does, its shutdown kill registered only once the browser exists (12/11/2026)
- `JsCase`, `LayoutAuditor`, `LeafletContractTest`: the browser launched through `HeadlessChrome`, a retried launch no longer exiting in 255 (12/11/2026)
- `JsCase::browserOptions()`: the launch options, protected (12/11/2026)

## v1.90.2

AVIF refused on the way in, config cache emptied before block tags

- `JsonLdBuilder::plainText()`: a line break or a block tag becomes a space, two lines no longer glued together (12/11/2026)
- `AllowedUploadExtension`: `avif` off the list, and `REFUSED_MIME_TYPES` refusing an avif by its bytes whatever its name (12/11/2026)
- `AllowedUploadExtensionValidator::hasRefusedType()`, asked by `BlockDataImporter` and `SiteGraphicImportProvider`, which leave an avif out (12/11/2026)
- `MediaTranslationType`: a language's file limited to `MediaTranslator::FILE_MIME_TYPES` and checked by `AllowedUploadExtension` (12/11/2026)
- `MediaTranslator::isTranslatedFilePath()`: avif refused, still known with `stored: true` so an existing file leaves the disk (12/11/2026)
- `BlockFixtureMediaAttacher`: an avif placeholder no longer tagged `image/avif` (12/11/2026)
- `ConfigCacheListener`: the config cache emptied on postFlush of a `Config`, ahead of the other bundles' tag invalidations (12/11/2026)
- `MapBehaviourTest`: a failed map load waited for rather than timed, the test no longer flaky under load (12/11/2026)

## v1.90.1

Backup tests independent of the machine's rclone and MySQL client

- `BackupOffsiteCommandTest`: a stand-in rclone in the project's `bin/`, the CI having none (12/11/2026)
- `MySqlOptionsFileTest`: the password read back with `--show` from MySQL's `my_print_defaults`, which masks it (12/11/2026)

## v1.90.0

Third-party services as connectors, chosen in the configuration

### UiBundle

- `AgeVerificationProviderInterface`: an age verification service as a connector, chosen in `age-verification-provider` (11/11/2026)
- `GoCamProvider`: go.cam's protocol moved out of `AgeVerifier`, its driver in `assets/js/age-gate-gocam.js` (11/11/2026)
- `age-verification-partner-id`, `age-verification-cipher-key` and `age-verification-hmac-key` renamed `age-verification-gocam-*`, `c975l:config:load-all` renaming the rows (11/11/2026) [BC-Break]
- `AgeVerifier::getProvider()` and `age_verification_provider()` Twig function (11/11/2026)
- `AgeGate`: the sentence in an info alert, naming the service in use, which passes on neither picture nor identity (11/11/2026)
- `age-gate` controller: generic, the provider's driver loaded by slug; the button clickable at once, busy until the service is ready (11/11/2026)
- `ui-age-verification-setup` guided project: the service chosen first, then its own entries (11/11/2026)
- `ui-captcha-setup`, `ui-analytics-setup` and `ui-map-setup` guided projects: the service chosen first, then its own entries (12/11/2026)
- README "Adding an age verification provider", `c975l-ui-assets` skill (11/11/2026)
- `CaptchaProviderInterface`: the forms' anti-bot service as a connector, chosen in `captcha-provider` (11/11/2026)
- `RecaptchaProvider`: reCAPTCHA v3 moved out of `CaptchaVerifier`, its driver in `assets/js/captcha-recaptcha.js` (11/11/2026)
- `recaptcha3-site-key`, `recaptcha3-secret-key` and `recaptcha3-score-threshold` renamed `captcha-recaptcha-*`, `c975l:config:load-all` renaming the rows (11/11/2026) [BC-Break]
- `CaptchaVerifier::getProvider()` and `captcha_provider()` Twig function (11/11/2026)
- `captcha` controller: generic, the provider's driver loaded by slug (11/11/2026)
- Privacy policy model: each captcha provider's paragraph in `models/france/providers/`, a generic one naming any other (11/11/2026)
- README "Adding a captcha provider", `c975l-forms-emails` skill (11/11/2026)
- `AnalyticsProviderInterface`: audience measurement as a connector, chosen in `analytics-provider` (11/11/2026)
- `MatomoProvider` and `AnalyticsTracker`, `MatomoExtension` replaced by `AnalyticsExtension` (11/11/2026) [BC-Break]
- `site-matomo-url` and `site-matomo-id` renamed `analytics-matomo-*`, `c975l:config:load-all` renaming the rows (11/11/2026) [BC-Break]
- `<twig:c975LUi:Analytics:Tracker>` replaces `Analytics:Matomo`, `<twig:c975LUi:Analytics:Order>` hands a paid order to the provider in use (11/11/2026) [BC-Break]
- `analytics` and `analytics-order` controllers, Matomo's driver in `assets/js/analytics-matomo.js`, `matomo` controller removed (11/11/2026)
- Cookies policy model: each audience provider's section in `models/france/providers/`, shown only when one is in use (11/11/2026)
- Layout: the preconnect follows the audience provider in use (11/11/2026)
- `AiProviderInterface`: the LLM API as a connector, `AnthropicProvider`, `OpenAiProvider` and `EuriaProvider` moved out of `AbstractAiProviderClient` (11/11/2026)
- `AbstractAiProviderClient::setProviders()` receives the tagged providers, its constructor unchanged (11/11/2026)
- `MapProviderInterface`: the map service as a connector, `LeafletProvider` and `GoogleMapsProvider` replacing the `MapProvider` enum (11/11/2026) [BC-Break]
- `MapProviderResolver`, `MapLinkBuilder` replacing `GoogleMapsLinkBuilder`, `map_place_url()` replacing `google_maps_url()` (11/11/2026) [BC-Break]
- `ui-map` controller: generic, the provider's driver in `assets/js/map-leaflet.js` or `map-google.js` (11/11/2026)
- The links to a place, under a map and on a contact block, open the map service the site draws with (11/11/2026)
- `MapCspHealthCheckProvider` checks every origin the provider in use declares, OpenStreetMap's tiles included (11/11/2026)
- `assets/js/consent.js`: the consent banner as a connector, vanilla-cookieconsent by default, another banner through `window.c975lConsentAdapter` (11/11/2026)
- `ui-map` and `videoIframe` controllers ask `consent.js` rather than `window.CookieConsent` (11/11/2026)
- `HolderAnonymizedListener` erases the favorites and plays of an account deleted or anonymized (11/11/2026)
- `FavoriteRepository::deleteByHolder()`, `PlayRepository::deleteByHolder()` and `FavoriteService::holderOf()` (11/11/2026)
- `PlayService::raise()` adds at most 200 plays per handover (11/11/2026)
- `ui_app_library` takes a handover in for an account only, a device's token alone writing nothing (11/11/2026)
- `FormCrudController`: a restricted field a tampered submission leaves out is put back before the collection drops it (11/11/2026)
- `FormCrudController`, `EmailTemplateCrudController`, `FormFieldTemplateCrudController`: a restricted row left in place by `deleteEntity()` with `flash.restricted_not_deleted`, the rest of a batch delete still deleted (11/11/2026)
- `CollectionReconciler::restoreKept()` (11/11/2026)
- `FormCrudController`: an invalid action config JSON refused instead of saved as the links alone (11/11/2026)
- Back-office flashes escape an SVG's font names, an uploaded font's file name and a shared block's page labels (11/11/2026)
- `MediaFileRemoveListener`: a PDF's `.webp` thumbnail removed with the document, on a delete as on a replacing upload (11/11/2026)
- `MediaCrudController`: a media in use refused in `deleteEntity()`, batch delete disabled (11/11/2026)
- `ReviewRepository::deleteForOwner()` empties the reviews cache tag when rows went (11/11/2026)
- `BlockCacheInvalidationListener`, `SharedBlockCacheInvalidationListener`: tags invalidated in `postFlush`, once each, after the commit (11/11/2026)
- `PostFlushTagInvalidationTrait` (11/11/2026)
- `FavoriteService::toggle()`: 404 for a thing no provider resolves, taking one back out still allowed (11/11/2026)
- `MediaFileRemoveListener`, `MediaMembersOnlyListener`: pending files dropped on `onClear` and on reset between worker messages (11/11/2026)
- `FormFieldType`, `FormOutputType`: an emptied label is refused by NotBlank instead of a 500 (11/11/2026)
- `FormSubmissionType`: a number field's default is checked in the visitor's language, a translated "1,5" no longer breaking the page (11/11/2026)
- `Media`, `FormField`, `EmailBlock`: every edited string column carries a `Length` equal to its width (11/11/2026)
- `ProgressBarType`: "show the percentage" no longer switched back on at every save, the percentage bounded to 0-100 (11/11/2026)
- `SharedBlockPickerType`: two shared blocks of the same name are both selectable (11/11/2026)
- `CollectionType`: the limit is at least 1 (11/11/2026)
- `FormSubmissionType`: the min and max of a number or range field are enforced by the server (11/11/2026)
- `FormBotProtection`: the honeypot kept for the whole session (11/11/2026)
- `FormBotProtection::isUntimed()`: a POST no display armed (a second tab, an expired session) shown back filled with `text.form_resend` by `FormController` and `ReviewController`, never run (12/11/2026)
- `FormBotProtection::isSuspicious()`: a POST with no form displayed and no session cookie dropped as a bot, one holding a session left to `isUntimed()` (12/11/2026)
- `FormController::submit()` and `ReviewController::new()` arm the bot timer right before rendering, a form corrected after a validation error no longer dropped as a bot (11/11/2026)
- `LegalPlaceholderCacheListener`: the cached legal models dropped when a captcha, analytics, age verification, map or sign-in entry changes (11/11/2026)
- Legal notice model: only the public legal pages listed, whoever renders the cached block first (11/11/2026)
- `MapCacheTagProvider` and `MapSettingsCacheListener`: cached map and contact blocks invalidated when a `ui-map-` entry changes (11/11/2026)
- Map diagnostic out of the cached block: `ui_map_diagnostic()` and `components/Map/_diagnostic.html.twig` in the layout, written by `map.js`; `ui_map_settings()` no longer answers `diagnostic` (11/11/2026)
- `LegalDocument`: the attached legal PDF read off the oldest visible block of a published page, a block nested in a container included, never a hidden one or one in the trash (11/11/2026)
- `LegalDocument`: the legal PDF written aside then renamed, never attached half-written (11/11/2026)
- `SendEmailFormAction`: a typed address asking for a copy only gets a fixed acknowledgement, never the visitor's text (11/11/2026)
- `text.form_copy_notice` replaced by `label.form_acknowledgement_subject` and `text.form_acknowledgement` (11/11/2026)
- `OpenAiProvider`, `EuriaProvider`: the token ceiling sent as `max_completion_tokens` to OpenAI and `max_tokens` to Euria, the AI search's cost cap enforced with every provider (11/11/2026)
- `AiProviderInterface::complete()` may answer `truncated`, an answer cut by its ceiling recorded as a failure (12/11/2026)
- `AiRephraseClient`: rephrase and translation ask for an 8192-token ceiling (11/11/2026)
- `OpenAiProvider`: a reasoning model asked for its lowest `reasoning_effort` (`minimal` for gpt-5, `none` for gpt-5.1 and later, `low` for the o series), the answer kept within the ceiling (12/11/2026)
- `SendEmailFormAction`: a date field reads as a long date, a form holding one sends again (11/11/2026)
- `ReviewCacheInvalidationListener`: `ui-enable-reviews` switched on or off empties the cached reviews (11/11/2026)
- `Paginator::paginate()`: a huge `?p=` is an empty page rather than a 500 (11/11/2026)
- `consent.js`: a page with no banner still asks before loading a map or a video, the agreement kept for the visit (11/11/2026)
- Terms of sales model: physical items shipped to the destinations offered at checkout, no longer mainland France only (11/11/2026)
- Privacy policy model: go.cam and OpenStreetMap paragraphs, reCAPTCHA described as loaded once a form is being filled in (11/11/2026)
- Terms of sales and terms of use models: a consumer keeps the court of their own domicile (R.631-3) (11/11/2026)
- Matomo driver: each Turbo visit counted with its own url, title and referrer, `matomo.js` injected once (11/11/2026)
- Service worker: the offline page is never evicted from the cache (11/11/2026)
- Password toggle: a named button reached by the keyboard, its pressed state following what it shows (11/11/2026)
- Readmore: the fold opens from the keyboard, its focus drawn on the link (11/11/2026)
- Upload progress: a 413 or an unreadable answer is told as a failure, the screen no longer reloaded (11/11/2026)
- Slider: live region, current dot and play/pause labels in the page's language, autoplay announcing nothing (11/11/2026)
- `BlockDataExporter`: a members-only document read from `private/` and exported with its `membersOnly` flag, restored by `BlockDataImporter` (11/11/2026)
- Sync import: every manifest path (`file`, `thumbnail`, `translatedFiles`) resolved by `ArchivePath::resolve()` in `BlockDataImporter`, `FontImportProvider` and `SiteGraphicImportProvider`, the archive's copy no longer removed (11/11/2026)
- `Font::FILE_EXTENSIONS`: the font files a row may hold, an imported font with another extension ignored (11/11/2026)
- `UiBackupPathProvider`: members-only documents under `private/medias/site` backed up (11/11/2026)
- `StylesheetRegistryPass`: an abstract `.abstract.instanceof.` definition no longer tagged, a provider's class read off its parent (11/11/2026)
- `AbstractProviderPass::resolveClass()` public static (11/11/2026)
- `c975l:ui:app-screenshots` leaves its source folder as it is, the command safe to rerun (11/11/2026)
- `ReviewRuntime` and `CollectionRuntime`: the reviews section and random lists tagged `blocks_all`, emptied by the blocks cache tile (11/11/2026)
- `map-csp` health check: no directive and no `default-src` refuses nothing, a scheme source such as `https:` covers the hosts over it (11/11/2026)
- `EmailSendRequest::$headers`: extra headers (e.g. `List-Unsubscribe`) set by `EmailService` on the message, not on its copy (11/11/2026)
- `CodeRulesTest`: the audit's rules over the bundle, each exception named in `allowed()` (12/11/2026)
- `Assert\Length(max)` on every string column of the entities (12/11/2026)
- `Font::$weight`, `FormField::$stepValue`, `FormField::$price` and `Rating::$value` bounded (12/11/2026)
- `RatingRepository::deleteForOwners()` invalidates the ratings cache of the owners deleted (12/11/2026)
- Slider: no `|raw` on its captured media blocks (12/11/2026)
- `consent.js`: a map or a video accepted keeps the categories the visitor had already accepted (12/11/2026)
- `age-gate` controller: a provider with no driver, a driver that fails to load or a service silent for 15 seconds tells the visitor instead of leaving the button busy (12/11/2026)
- `age-verification-gocam-partner-id` carries the feature flag, an unconfigured age verification listed among the unused features again (12/11/2026)
- `MapSettingsCacheListener` uses `PostFlushTagInvalidationTrait`, `AbstractAiProviderClient` uses `ConfigChosenProviderTrait` (12/11/2026)

### ConfigBundle

- `LoginCode`: wrong codes counted per account by the `c975l_login_code` limiter, 20 per 24 hours across password logins (11/11/2026)
- `LoginCodeSubscriber` at priority -48, so a posted `_remember_me` never sets the cookie of a held login (11/11/2026)
- Config edit: an unreadable secret opens empty with a help asking for it again, instead of a 500 (11/11/2026)
- Config list values and the back-office title escaped (11/11/2026)
- Account deletion refused to the owner from its own roles, a role preview no longer bringing it back (11/11/2026)
- AI crawler names kept to letters, digits and `._-`, a single space or slash between segments, from the community list and from the setting (11/11/2026)
- `HealthCheckReportBuilder`: a backup's raw errors and warnings counted below `ROLE_SUPER_ADMIN` (11/11/2026)
- `StatusReportBuilder`: `acknowledged` count and `acknowledgedAt` per issue, no raw backup errors, `lastRunAt` without the backup rows (11/11/2026)
- `SeoFilesHealthCheckProvider`: the sitemaps read off `sitemap-index.xml`, a missing index an error only when urls are declared (11/11/2026)
- `AiCrawlersHealthCheckProvider`: exhaustive, an unreachable list a warning on the source's url (11/11/2026)
- `IntrusionHealthCheckProvider`: a gain of privileged accounts warned about until acknowledged, a warning written by the previous version included (11/11/2026)
- `HealthCheckResultRepository::countLatestUnacknowledgedPerStatus()`, the dashboard alert counted in SQL (11/11/2026)
- `ConfigImportProvider` invalidates the config cache after the import (11/11/2026)
- `RedirectChainHealthCheckProvider`: exhaustive, throwing without a site url (11/11/2026)
- `DeploymentHealthCheckProvider`: the site name matched on the decoded 404 page (11/11/2026)
- `c975l:config:export-tables`: the `_` of the prefix escaped, the dev to prod replay no longer documented as its use (11/11/2026)
- Scaffold: `User` implements `EquatableInterface`, a disabled account losing its open sessions (11/11/2026)
- `c975l:config:backup:digest` and `c975l:config:backup:offsite` fail when not configured (11/11/2026)
- Scaffold: `MaintenanceSchedule` replays only the last missed run of each task (11/11/2026)
- `HealthCheckResult`: url, label and edit url cut to their 255 characters (11/11/2026)
- `MySqlOptionsFile`: the backup and export credentials quoted in their options file (11/11/2026)
- `c975l:config:set` applies the entity's own validation (11/11/2026)
- `ArchivePath::resolve()`: a file path from an import manifest kept inside its extracted folder (11/11/2026)
- `ArchiveFileRegistrar::register()`: optional `$directory`, `public` by default (11/11/2026)
- `CodeRulesTestCase`: the audit's rules as a shared test, extended once per bundle, named exceptions in `allowed()` (12/11/2026)
- `CodeRulesTest`: the audit's rules over the bundle, each exception named in `allowed()` (12/11/2026)
- `Assert\Length(max)` on every string column of the entities (12/11/2026)

## v1.89.0

Adult-only content behind a go.cam age verification

### UiBundle

- `AgeVerifier`: go.cam's iframe protocol, requests sealed and results checked for signature, session nonce, age and success (11/11/2026)
- `ui_age_verification_confirm` route marks the visitor verified and leaves a signed `ui_age_verified` cookie for 30 days (11/11/2026)
- `<twig:c975LUi:AgeGate>` component and `age-gate` Stimulus controller, the content rendered only once verified, one go.cam frame per page (11/11/2026)
- `age_gate_closed()` and `age_verification_url()` Twig functions (11/11/2026)
- `age-verification-partner-id`, `age-verification-cipher-key` and `age-verification-hmac-key` config keys (11/11/2026)
- `ui-age-verification-setup` guided project: the three go.cam keys, then the headers the site opens (11/11/2026)
- `README.md`, `c975l-ui-assets` skill: the age verification and the headers a site opens for go.cam (11/11/2026)

## v1.88.2

A page holding a Collection block saves again in another language

### UiBundle

- Language screen: fields a kind adds back when given its data (Collection's `limit`) pruned again, no longer refused as extra fields (10/11/2026)
- `CookieConsentContractTest`: waits for `cc:onConsent` and `cc:onChange` instead of a fixed 100 ms (10/11/2026)

## v1.88.1

Login throttling documented over 15 minutes

### ConfigBundle

- `README.md`, `c975l-users` skill: `login_throttling` example counts attempts over 15 minutes (10/11/2026)

## v1.88.0

A native app's opening pictures among the site graphics

### UiBundle

- `app-opening` site graphic role, a pool of pictures stored 1600px wide (10/11/2026)
- Site graphics help text names every repeatable role (10/11/2026)
- `README.md`, `c975l-media` skill: the `app-opening` role (10/11/2026)

## v1.87.2

Updated vanilla-cookieconsent to 3.3.0

### UiBundle

- vanilla-cookieconsent updated from 3.2.1 to 3.3.0 (06/11/2026)

## v1.87.1

A Chrome that times out on its way up is launched once more

- `Testing\JsCase` launches Chrome again when its startup times out (06/11/2026)

## v1.87.0

One EasyAdmin theme for every back office, in the site's primary colour

- ConfigBundle: `DashboardController` sets one EasyAdmin theme in the site's `theme-color-primary`, teal when EasyAdmin refuses it (05/11/2026)
- ConfigBundle: the back office's dark mode takes `theme-color-primary-dark-mode` when it is filled (05/11/2026)
- ConfigBundle: the sensitive entries toggle of a config list is drawn as the one of the groups page (05/11/2026)
- Requires `easycorp/easyadmin-bundle` ^5.9 (05/11/2026)
- UiBundle: a field ready for a dragged block is tinted with the theme's primary colour (05/11/2026)
- ConfigBundle, UiBundle: EasyAdmin buttons and badges take their colour in `color`, `variant` keeping only their style (05/11/2026)
- ConfigBundle README, `c975l-management` skill: the back office's look, its colour in stylesheets and EasyAdmin's prose (05/11/2026)
- UiBundle: `theme-color-primary`'s description and README name the back office (05/11/2026)
- UiBundle: `LeafletContractTest` waits 20s for Chrome instead of 5s (05/11/2026)

## v1.86.7

A session Chrome no longer knows no longer fails a browser test

- `Testing\JsCase` replays a scenario on Chrome's `-32001` as on a destroyed target (05/11/2026)
- `UiBundle/README.md`, `c975l-js-testing` skill: that behaviour (05/11/2026)
- `UiBundle/README.md` no longer counts the browser scenarios (05/11/2026)
- ConfigBundle: `ConfigAlertProvider` no longer converts a sensitive list to text (05/11/2026)
- ConfigBundle: `ConfigAlertProvider` reports a sensitive list that could not be decrypted (05/11/2026)

## v1.86.6

Sign-in with Apple or Google no longer stops on the offline page

- ConfigBundle: `OAuthLogin` buttons carry `data-turbo="false"` (05/11/2026)
- UiBundle: service worker hands a Turbo visit failing online back to Turbo instead of the offline page (05/11/2026)
- `ConfigBundle/README.md`, `UiBundle/README.md`, `c975l-users` skill: both behaviours (05/11/2026)

## v1.86.5

Composer states why a PHP version failed to resolve

- `bin/ci.sh`: Composer states why a PHP version failed to resolve (03/11/2026)

## v1.86.4

CI tests PHP 8.5 and 8.6, bin/ci.sh replays them locally

- CI runs the tests on PHP 8.5 and 8.6 besides the quality job on 8.4 (03/11/2026)
- `bin/ci.sh` runs the tests on each other PHP version installed locally (03/11/2026)
- `README.md`: the PHP versions `bin/ci.sh` replays (03/11/2026)
- PHPStan analyses for PHP 8.4 whichever version runs it (03/11/2026)

## v1.86.3

Added the contract of a social content chosen by its planned date

- Added `Contract\DatedSocialContentSourceInterface`, a source handing the content of a post's planned date (02/11/2026)
- `UiBundle/README.md`: the dated source (02/11/2026)

## v1.86.2

ConfigService: configs read as database rows, never stale entities

- Added `ConfigRepository::findAllValues()` (02/11/2026)
- `ConfigService`: an invalidated cache reads what the database holds, not the entities already managed (02/11/2026)

## v1.86.1

Corrected stale references to the former packages

- `UiBundle/README.md` and `ConfigBundle/README.md` name ConfigBundle, UiBundle or `c975l/core-bundle` (02/11/2026)
- `bin/ci.sh` and `README.md`: vendor stays at its `composer.lock`, no symlink (02/11/2026)
- `README.md`: `bin/ci.sh` takes the latest Lizard, not a pinned one (02/11/2026)

## v1.86.0

Added the activity log: who did what and when in the back office

### ConfigBundle

- Added `ActivityLog` entity (`site_activity_log`) and `ActivityLogListener`, one row per entity saved by a signed-in account under `/management` (02/11/2026)
- Added `ActivityLogCrudController`, read-only and for the admin role, under *Advanced* (02/11/2026)
- Added `ActivityLogIgnored` attribute, on `HealthCheckResult` (02/11/2026)
- Added `ActivityLogUnnamed` attribute, keeping an entity's name out of the log (02/11/2026)
- Added `c975l:config:activity-log-cleanup`, its weekly `MaintenanceTask` and `site-activity-log-retention-days` (02/11/2026)
- Added `c975l:config:activity-log-record`, noting in the log what no flush went through, such as SQL run on a server (02/11/2026)
- Added `AbstractRetentionCleanupCommand`, which `NotFoundCleanupCommand` now extends (02/11/2026)
- Added `config-activity-log` guided project (02/11/2026)

### UiBundle

- `AiUsage` and `AiSearchChunk` carry `ActivityLogIgnored` (02/11/2026)
- `Review` carries `ActivityLogUnnamed` (02/11/2026)

## v1.85.0

Security fixes from the audit of 01/11/2026

### ConfigBundle

- `OAuthLoginController`: a `redirect_to` holding a control character is refused (01/11/2026)
- `RedirectSubscriber`: leading slashes and backslashes of a target computed from a "*" row collapse (01/11/2026)
- `PasswordResetter`: a password change, a reset and the "other devices" sign-out delete the account's app tokens (01/11/2026)
- `Redirect::$toUrl` carries `SafeUrl`, and `Config::validateUrlValue()` applies it to any setting named `url-*` or `*-url` (01/11/2026)

### UiBundle

- `UiMediaNamer`: the extension stored under `public/` comes from an allowlist, or else the file's bytes, or else becomes `.bin` (01/11/2026)
- Added `AllowedUploadExtension` constraint and validator, on `VichImageOptions`, `MediaCrudController` and `MediaUploadType` (01/11/2026)
- Added `symfony/html-sanitizer` and the `c975l.rich` and `c975l.legal` sanitizers (01/11/2026)
- Editor-fed `|raw` replaced with `|sanitize_html('c975l.rich')` in the components and blocks, and the Hero's title sanitized ahead of `|trix_inline` (01/11/2026)
- `legal/pdf.html.twig` goes through `c975l.legal`, so a rewritten section can no longer join a server file to a WeasyPrint PDF (01/11/2026)
- The `legal_*` Twig functions go through `c975l.rich`, which keeps `data-legal-id` (01/11/2026)
- `BlockFormController`: `ui_block_data_form` asks for the editor role (01/11/2026)
- `DownloadController`: the route's dots are escaped, dotfiles and php-like files are refused on both routes (01/11/2026)
- `SendEmailFormAction`: "receive a copy" keeps its attachments for the signed-in account's own address alone, any other getting the message under `text.form_copy_notice` (01/11/2026)
- `EmailSendRequest::$preface`: a sentence `EmailService` escapes and writes ahead of an html or template body (01/11/2026)
- `ReviewService`: verified only for the signed-in account's own address, an unverified review's score weighing under its own key (01/11/2026)
- `ReviewController`: the address of a signed-in visitor prefilled, through `CurrentAccountAddress::address()` (01/11/2026)
- Added `c975l:ui:review-ratings-rekey` (`--dry-run`), to run once per site, moving published unverified scores to their per-review key (01/11/2026)
- `ReviewService::syncRating()` runs the same move for the review it is handed (01/11/2026)
- Added `RatingService::hasVote()` (01/11/2026)
- Added `SafeUrl` constraint and validator, refusing any scheme but http, https, mailto, tel however spelled (01/11/2026)
- `SafeUrl` on `LinkTargetType`, `CollectionItemType`, `MapPointType`, `MediaUploadType`, `FormFieldType`, `FormLinkType` and `EmailBlockType`; `Assert\Url` limited to http and https on `VideoIframeType::src`, which had none, and `ContactDetailsType` (01/11/2026)
- `AppLibraryController`: an app's plays stay out of the public total, held under `PlayService::APP_TOTAL_PREFIX` (01/11/2026)
- Added `CurrentAccountAddress` (01/11/2026)
- `components/Form/_submit.html.twig`: the privacy url is escaped ahead of its `|raw` sentence (01/11/2026)
- `label.review_form_moderation_notice` says a verified review is written from a signed-in account (01/11/2026)
- Added `text.form_copy_notice` to the three `ui` catalogs, `label.upload_extension_not_allowed` and `label.url_scheme_not_allowed` to the three `validators` catalogs (01/11/2026)

## v1.84.0

One batch removal for every recycle bin

### ConfigBundle

- Added `TrashBatchDeleteTrait`: a recycle bin's batch "Delete" checks the admin role before the first row (31/10/2026)
- `TrashBatchDeleteTrait`: one flash for the whole selection, counting the rows removed for good (31/10/2026)
- `c975l-management` and `c975l-blocks` skills: `TrashBatchDeleteTrait` documented (31/10/2026)
- Added `flash.trash_removed_for_good` to the three `config` catalogs (31/10/2026)

## v1.83.0

Batch delete worded for screens holding a recycle bin

### ConfigBundle

- `EasyAdminActionHelper::trashBatchDelete()`: EasyAdmin's batch "Delete" reads "Move to the recycle bin" on a list and "Delete permanently" in its bin (31/10/2026)
- `EasyAdminActionHelper::trashBatchDelete()`: the recycle bin move in warning, the permanent deletion staying danger (31/10/2026)
- EasyAdmin's batch modal only says "cannot be undone" for a danger action (31/10/2026)
- Added `action.move_to_trash` and `action.delete_permanently` to the three `config` catalogs (31/10/2026)

## v1.82.2

Fixed guided projects' admin urls once the route cache is gone

### ConfigBundle

- `GuidedProjectBuilder`: EasyAdmin dashboard route map rebuilt when missing from the cache (31/10/2026)

## v1.82.1

Updated vanilla-cookieconsent to 3.2.1

### UiBundle

- vanilla-cookieconsent updated from 3.1.0 to 3.2.1 (30/10/2026)
- Cookie banner exposed as `role="region"` instead of `role="dialog"` (30/10/2026)
- `CookieConsentContractTest` and `CookieConsentBehaviourTest` find the banner by its `.cm` class (30/10/2026)

## v1.82

Changed urls submitted to IndexNow on each sitemaps run

### ConfigBundle

- Added `IndexNowNotifier`, submitting the urls new, changed or gone since the last accepted run (30/10/2026)
- Added `IndexNowClient`, the IndexNow endpoint call (30/10/2026)
- Added `seo-indexnow` setting, on by default, fr/en/es (30/10/2026)
- `SitemapWriter`: `getDeclaredUrls()`, the urls and lastmod as the providers declared them (30/10/2026)
- `c975l:sitemaps:create`: changed urls submitted to IndexNow, a refusal being a warning (30/10/2026)
- "Create sitemaps" shortcut: changed urls submitted to IndexNow, with a flash message (30/10/2026)
- `ScaffoldInstaller`: `public/indexnow-key.txt` added to the `.gitignore` rules (30/10/2026)
- README: IndexNow section under the sitemaps (30/10/2026)
- Skill `c975l-operations`: IndexNow and the `seo-indexnow` setting (30/10/2026)

## v1.81.3

One copier for the demo datasets' pictures

### UiBundle

- Added `DemoFixtureMediaCopier`, the placeholder copy every demo dataset hands VichUploader (30/10/2026)
- `DemoFixtureMediaCopier`: leftover copies swept at the end of the request or command (30/10/2026)
- `UiDemoFixtureProvider`: the font copied through `DemoFixtureMediaCopier` (30/10/2026)
- README: `DemoFixtureMediaCopier` among the things worth knowing before writing a demo provider (30/10/2026)
- Skill `c975l-media`: `DemoFixtureMediaCopier` for a demo dataset's placeholders (30/10/2026)

## v1.81.2

The consumer mediator named in the terms of sale

### ConfigBundle

- Added `site-consumer-mediator` setting, legal group, fr/en/es (30/10/2026)

### UiBundle

- Terms of sale model (fr, en, es): the disputes clause names the site's consumer mediator, the ministry's list kept until one is set (30/10/2026)
- `LegalModelPlaceholders`: `site-consumer-mediator`, rich text read line by line (30/10/2026)
- README: the consumer mediator among the legal variables (30/10/2026)
- Skill `c975l-blocks`: the consumer mediator in the legal models (30/10/2026)

## v1.81.1

Terms of sale: digital items delivered on an account, and the in-app purchases section

### UiBundle

- Terms of sale model: digital items delivered for download or on the user's account (30/10/2026)
- Terms of sale model: includes PaymentBundle's in-app purchases section when it ships one (30/10/2026)
- README: satellite sections of the terms of sale (30/10/2026)

### ConfigBundle

- Guided projects: CardBundle order block 11000 (30/10/2026)

## v1.81

Domain verification meta tags read from a setting

### UiBundle

- Added `ui-domain-verifications` setting and `domain_verifications()` Twig function (30/10/2026)
- Layout: one verification meta tag per configured pair (30/10/2026)
- README, skill: domain verifications (30/10/2026)

## v1.80.2

Slider freeflow row freed from the reading measure

### UiBundle

- Slider freeflow: row no longer capped by the reading measure (30/10/2026)

## v1.80.1

Slider controls shared as a partial

### UiBundle

- Slider: controls and dots moved to `components/Slider/_controls.html.twig`, for carousels drawing their own items (29/10/2026)
- README, skill: Slider controls partial (29/10/2026)

## v1.80

Reviews shown or hidden from a switch on the moderation list

### UiBundle

- Added `Review::isDisplayed()`/`setDisplayed()`, a virtual property over the status (29/10/2026)
- Reviews list: "Displayed" switch, imported reviews included (29/10/2026)
- Slider freeflow: start-aligned slides brought to the left edge (29/10/2026)
- Slider freeflow: "next" starts over once the last slides are in view (29/10/2026)
- Guided project "ui-review": step on the "Displayed" switch (29/10/2026)
- README, skill: "Displayed" switch, slider row, SocialBundle's `google_reviews` block (29/10/2026)

## v1.79.8

Redirect listener priority exposed as a constant

### ConfigBundle

- Added `RedirectSubscriber::PRIORITY` for listeners that must run before it (29/10/2026)

## v1.79.7

Flip card turn mark movable from a token

### UiBundle

- Added the `--flip-card-hint-inset` token placing the flip card's turn mark (28/10/2026)

## v1.79.6

Event subscribers registered through `#[AsEventListener]`

### ConfigBundle

- The `EventSubscriber/` classes declare their events with `#[AsEventListener]` instead of `EventSubscriberInterface` (28/10/2026)

### UiBundle

- `VideoPosterImporter` declares its `kernel.terminate` listener with `#[AsEventListener]` (28/10/2026)

## v1.79.5

A new picture takes back the languages' own files

### UiBundle

- A media given a new picture drops the file each language had of its own (28/10/2026)
- A media's intrinsic dimensions are unknown while a language shows its own file (28/10/2026)
- Added `MediaTranslator::stageSubmitted()` staging a language screen's media field at once (28/10/2026)
- Added the `og_image` option to `MediaTranslationType`, accepting only JPEG, PNG or WebP under 2 MB (28/10/2026)

## v1.79.4

Search shortcut hint hidden on touch screens

### UiBundle

- The AI search trigger hides its keyboard shortcut on devices without hover (27/10/2026)

## v1.79.3

Call-to-action band links keep their color on hover

### UiBundle

- A link in a `cta-band` text keeps the button color on hover (26/10/2026)

## v1.79.2

Image zoom available in the back office

### UiBundle

- Registered the `imageZoom` controller in `controllers-admin.js` (25/10/2026)
- Added the image zoom styles to `management.css` (25/10/2026)

## v1.79.1

Lizard takes its latest release in the CI

### The package

- The CI and `bin/ci.sh` install the latest lizard instead of 1.17.31 (25/10/2026)

## v1.79

Social contents carry the language they are written in

### UiBundle

- Added the optional `locale` to `SocialContent` (25/10/2026)
- A browser scenario given up on no longer hands its late answer to the next one, the page being reopened on timeout (25/10/2026)
- Added the `timeout` option to `JsCase::observe()` (25/10/2026)

## v1.78.2

Browser scenarios time out with the harness's own message

### UiBundle

- `JsCase` no longer lets chrome-php await the scenario it evaluates (25/10/2026)
- Added `JsCaseTimeoutTest` (25/10/2026)

## v1.78.1

Backup steps extracted from the backup command's execute

### ConfigBundle

- Extracted the backup steps of `c975l:config:backup` into `backupAll()` (25/10/2026)

## v1.78

Backup of the extra databases a site relies on

### ConfigBundle

- Added the `site-backup-extra-databases` config entry (25/10/2026)
- `c975l:config:backup` dumps each extra database into its own archive (25/10/2026)
- `c975l:config:backup` refuses an invalid database name before querying it (25/10/2026)

## v1.77.1

Apple sign-in button as a `.btn-apple` variant

### ConfigBundle

- `OAuthLogin` gives Apple's button `.btn-apple` instead of `.btn-secondary` (25/10/2026)

### UiBundle

- Replaced `.oauth-login-apple` with the `.btn-apple` button variant (25/10/2026)
- Spaced the stacked OAuth login buttons (25/10/2026)

## v1.77.0

One picture grid size, derivatives removed with their image

### UiBundle

- Added `--card-grid-min` and `--card-grid-gap` tokens, the shared track and gap of picture grids (23/10/2026)
- `MediaFileRemoveListener` removes a multi-size image's `-highres`/`-thumb` siblings on delete and replacing upload (23/10/2026)
- `getThumbnailSize()` returning `0` cuts no thumbnail (23/10/2026)
- `c975l:ui:media-optimize` resizes a multi-size image, leaving its derivatives alone (23/10/2026)

## v1.76.2

Larger slider arrows

### UiBundle

- Slider arrows drawn at 40px instead of 24px, an easier target (23/10/2026)

## v1.76.1

Counted plays of a thing whose length cannot be read

### UiBundle

- `PlayTicket` counts a thing of unreadable length on the ticket alone instead of never (23/10/2026)

## v1.76.0

Plays counted on a ticket the server times

### ConfigBundle

- Fixed the app connect button doing nothing when reached from the login form through Turbo (23/10/2026)
- Documented the app connect page's Turbo reload in the `c975l-users` skill (23/10/2026)

### UiBundle

- Added `ui_play_start`, handing out a play ticket as the media starts (23/10/2026)
- Added `Service\PlayTicket`, signed and timed by the server (23/10/2026)
- `ui_play` counts only on that ticket, once, when enough time went by (23/10/2026) [BC-Break]
- Added the `ui-play-ratio` config, 70% by default (23/10/2026)
- Added `PlayDurationProviderInterface`, how long a kind of thing plays (23/10/2026)
- `ui-play-count` takes a `start-url` value and counts at `ui-play-ratio` instead of 95% (23/10/2026)
- `ui-play-count` dispatches `ui-play-count:counted` with its ticket (23/10/2026)

## v1.75.0

Sign in with Apple

### ConfigBundle

- Added `AppleOAuthLoginProvider`, "Continue with Apple" once its four `login-apple-*` configs are filled (23/10/2026)
- Added the `connecter-apple` procedure (23/10/2026)
- Changed `OAuthLoginProviderInterface`: `getClientId()`/`getClientSecret()` replace the slug getters, `getAuthorizationParameters()` added, `fetchIdentity(array $token)` (23/10/2026) [BC-Break]
- Added `OAuthCredentialTrait`, a provider reading its credential from a config slug (23/10/2026)
- Renamed `OAuthLoginClient::exchangeCodeForAccessToken()` to `exchangeCodeForToken()`, returning the whole answer (23/10/2026) [BC-Break]
- Accepted a posted answer at `/connect/{provider}/check`, sent on as a GET (23/10/2026)
- Documented the OAuth providers in the `c975l-users` skill (23/10/2026)

### UiBundle

- Added `.oauth-login-apple`, Apple's black button (23/10/2026)

## v1.74.0

Sorted plain-array collections, and let bundles leave rows unbadged

### UiBundle

- Added `SocialStatusCrudTrait::socialStatusRowShown()`, leaving a row unasked and unbadged (23/10/2026)
- Added `Form\Util\PositionSorter`, storing a sortable plain-array collection (a Block's JSON data) in its dragged order (23/10/2026)
- Added the `ui.collection.reordered` event, dispatched by `ea-sortable.js` on a drop, a removal and an added row (23/10/2026)
- Renumbered a sortable field at a removal, and at an added row tying with another (23/10/2026)

## v1.73.0

One social status column for every bundle's list

### UiBundle

- Added `Controller\Management\Trait\SocialStatusCrudTrait`, the "Réseaux sociaux" column a CRUD controller gets by naming its source type and translation domain, moved up from BookBundle (23/10/2026)
- Read the column's date in the site's time zone (23/10/2026)
- Gave the column a `<type>-social` class for a guided project (23/10/2026)

## v1.72.9

Declared the pages' videos in the sitemaps

### ConfigBundle

- Added an optional `videos` key to `SitemapProviderInterface` urls, written as `<video:video>` (23/10/2026)
- Dropped the videos missing a field Google requires from the sitemap (23/10/2026)

## v1.72.8

Kept Turbo off the app connect form

### ConfigBundle

- Posted the `/app/connect` agreement form without Turbo, whose `fetch()` blocked the redirection to the app (22/10/2026)

## v1.72.7

Let the app connect page redirect to the app under a strict CSP

### ConfigBundle

- Added `AppConnectCspSubscriber` adding the app schemes to `form-action` on `/app/connect` (22/10/2026)
- Added `CspFormAction` to widen a response's `form-action` (22/10/2026)

## v1.72.6

Listed the LocalizedUrlGenerator fix missing from v1.72.5

### ConfigBundle

- Listed the `LocalizedUrlGenerator::path()` fix shipped untold in v1.72.5 (21/10/2026)
- Fixed `EasyAdminActionHelper::iconOnlyDefaults()` breaking a `reorder()` made after it (21/10/2026)

## v1.72.5

Skipped a removed action in iconOnlyDefaults()

### ConfigBundle

- Made `EasyAdminActionHelper::iconOnlyDefaults()` skip an action the app took off the index (21/10/2026)
- Made `LocalizedUrlGenerator::path()` read the language a bare url with a localised twin negotiated (21/10/2026)

## v1.72.4

Let LocalizedUrlGenerator::path() take the language being read

### ConfigBundle

- Added a `$locale` argument to `LocalizedUrlGenerator::path()` for a bare url answering in a negotiated language (21/10/2026)

## v1.72.3

Gave the icon-only actions an accessible name

### ConfigBundle

- Added an `aria-label` to the actions made icon-only by `EasyAdminActionHelper::toIconOnly()` (21/10/2026)

## v1.72.2

Fixed a slider's width and shared the icon-only row actions

### ConfigBundle

- Added `EasyAdminActionHelper::iconOnlyDefaults()` to make EasyAdmin's index Edit and Delete icon-only (21/10/2026)
- Used it in the Config, NotFound, Redirect, UrlMetadata and User CRUD controllers (21/10/2026)

### UiBundle

- Fixed the "width-*" class picked on a slider block, which the reading measure overrode (21/10/2026)
- Used `iconOnlyDefaults()` in the AiSearchAnswer, Font, SharedBlock and SiteGraphic CRUD controllers (21/10/2026)

## v1.72.1

Made the remaining row actions icon-only

### ConfigBundle

- Made the config index's "translate" action icon-only (21/10/2026)
- Made the not-found index's "create redirect" action icon-only (21/10/2026)

### UiBundle

- Made the AI search answers index's "detail" action icon-only (21/10/2026)

## v1.72.0

Legal models customized per language

### UiBundle

- Kept the rewritten and the added sections of a legal model per language, hiding and order staying common to all of them; a delta stored before is read as the language it was written in (21/10/2026)
- Said on the customization screen that its texts are those of the back-office's language (21/10/2026)

## v1.71.0

Added an event when an account becomes usable

### ConfigBundle

- Added `UserCreatedEvent`, dispatched once an account becomes usable (21/10/2026)
- Set the OAuth buttons apart from the form behind an "or" separator (21/10/2026)
- Updated the readme and the `c975l-users` skill (21/10/2026)

### UiBundle

- Added the styles of the OAuth "or" separator (21/10/2026)
- The copyright model credits Font Awesome Free (CC BY 4.0) for the icons (21/10/2026)

## v1.70.2

Added a language to the catalog's products

### UiBundle

- `CatalogProduct` takes an optional `language` (21/10/2026)
- Updated the readme (21/10/2026)

## v1.70.1

Added a GTIN to the catalog's product items

### UiBundle

- `CatalogProductItem` takes an optional `gtin` (21/10/2026)
- Updated the readme (21/10/2026)

## v1.70.0

Added a zoom option to the slider

### UiBundle

- Added `zoom="true"` to `Slider`, rendering each image through `Image:Zoom` (15/10/2026)
- Kept a single slide's caption outside the zoom's link (15/10/2026)
- Ignored swipes and autoplay ticks while the zoom's dialog is open (15/10/2026)
- `Image:Zoom` falls back on `src` when the `-highres.webp` is missing on disk (15/10/2026)
- Added `linkClass` to `Image:Zoom` (15/10/2026)
- `imageZoom` ignores the click following a swipe or a long press (15/10/2026)
- `imageZoom` rebuilds the image after its fallback fails too (15/10/2026)
- Updated the readme and the media skill (15/10/2026)
- Added `SliderZoomTest` and `ImageZoomHighresTest` (15/10/2026)

## v1.69.1

Added a shared cancel action for the Management CRUD controllers

### ConfigBundle

- Added `EasyAdminActionHelper::cancel()`, linking back to the index (15/10/2026)
- Updated the management skill (15/10/2026)

## v1.69

Added an image field to the form builder

### UiBundle

- Added `FormField::TYPE_IMAGE`, taking up to `maxValue` photos (14/10/2026)
- `SendEmailFormAction` names the photos in its table and attaches them (14/10/2026)
- Added the `label.field_type_image` and `label.field_max_help` translations (14/10/2026)
- Updated the readme and the skill (15/10/2026)

## v1.68

Added a public page explaining how to delete one's account

### ConfigBundle

- Added `/account/deletion`, open to anyone, the address Google Play asks for (14/10/2026)
- Split what deleting erases and keeps into `_delete_effects.html.twig`, shared with the form (14/10/2026)
- Added the `label.account_deletion` and `text.account_deletion_*` translations (14/10/2026)
- Added `AccountDeletionControllerTest` (14/10/2026)
- Updated the readme (14/10/2026)

## v1.67.3

Followed the recording before any video in the play count

### UiBundle

- `ui-play-count` follows the `<audio>` before any `<video>` (14/10/2026)
- Updated the readme and the skill (14/10/2026)

## v1.67.2

Drew the back office with EasyAdmin 5.7 Twig components

- Requires `easycorp/easyadmin-bundle` ^5.7 (14/10/2026)

### ConfigBundle

- Back-office screens drawn with EasyAdmin Twig components (14/10/2026)
- Custom actions no longer add the `btn` classes EasyAdmin already sets (14/10/2026)
- Updated the skill (14/10/2026)

### UiBundle

- Back-office screens drawn with EasyAdmin Twig components (14/10/2026)
- Custom actions no longer add the `btn` classes EasyAdmin already sets (14/10/2026)
- `ea()` in place of the removed `ea` global in the media library (14/10/2026)
- The title stands in for a missing `VideoObject` description (14/10/2026)
- Updated the readme and the skills (14/10/2026)

## v1.67.1

Let a provider call send images along with the prompt

### UiBundle

- `AbstractAiProviderClient::send()` takes images as base64 data URIs (14/10/2026)
- Raised the provider timeout to 60 seconds when images are sent (14/10/2026)
- Added `AbstractAiProviderClientImageTest` (14/10/2026)
- Updated the readme and the skill (14/10/2026)

## v1.67

Counted every play in a total, and withdrew the app updates

### ConfigBundle

- Removed `AppUpdateController` and its `/app/updates` route (14/10/2026) [BC-Break]
- Removed `AppUpdateControllerTest` (14/10/2026)
- Updated the readme and the skill (14/10/2026)

### UiBundle

- Added the `PlayTotal` entity, every play counted by anyone (14/10/2026) [Needs db update]
- Added `PlayService::totals()` (14/10/2026)
- Added `PlayController`: `ui_play` counts the site's own plays (14/10/2026)
- Added the `ui-play-count` Stimulus controller (14/10/2026)
- `ui_app_play` counts a play with no account nor token in the total alone (14/10/2026)
- Added `PlayControllerTest`, `PlayTotalRepositoryTest` and `PlayCountControllerTest` (14/10/2026)
- Added tests to `AppLibraryControllerTest` and `PlayServiceTest` (14/10/2026)
- Updated the readme and the skill (14/10/2026)

## v1.66

Served the site's mobile app updates from the site itself

### ConfigBundle

- Added `AppUpdateController`: `/app/updates` serves the app's updates over the Expo Updates protocol (14/10/2026)
- Added `AppUpdateControllerTest` (14/10/2026)

### UiBundle

- `ui_app_library` takes in the favorites and plays an app held before it was connected (14/10/2026)
- Added `PlayService::raise()`, raising play counts without adding to them (14/10/2026)
- Added tests to `AppLibraryControllerTest` and `PlayServiceTest` (14/10/2026)
- Updated the readmes and the skills (14/10/2026)

## v1.65

Connected the site's mobile app to member accounts

### ConfigBundle

- Added `AppConnectController`: `/app/connect` hands the site's app a one-time code, traded at `/app/api/token` for a token (13/10/2026)
- Added `AppTokenManager`, the `AppToken` entity and `AppTokenHandler` for the app's stateless firewall (13/10/2026) [Needs db update]
- Added the `app-connect-schemes` config entry, every app route answering 404 while it is empty (13/10/2026)
- `AppTokenSubscriber` deletes an anonymized account's app tokens (13/10/2026)
- The account export carries the plays (13/10/2026)
- Added `AppConnectControllerTest`, `AppTokenManagerTest`, `AppTokenHandlerTest` and `AppTokenSubscriberTest` (13/10/2026)

### UiBundle

- Added `AppLibraryController`: the app's favorites and plays under `/app/api/` (13/10/2026)
- Added the `Play` entity and `PlayService`, one row per thing played to its end (13/10/2026) [Needs db update]
- Made `FavoriteService::TOKEN_PATTERN` public (13/10/2026)
- Added `AppLibraryControllerTest`, `PlayServiceTest` and `PlayRepositoryTest` (13/10/2026)
- Updated the readmes and the skills (13/10/2026)

## v1.64

Added the app_install block presenting the site's app

### UiBundle

- Added the `app_install` block: install button, Play Store link and app screenshots (13/10/2026)
- Added the `pwa_play_store_url()` and `pwa_screenshots()` Twig functions (13/10/2026)
- A plain-text email's HTML twin turns a lone address line into a button and other addresses into links (13/10/2026)
- Added optional `sourceType`/`sourceId` to `PickableMedia` (13/10/2026)
- Added `AppInstallTypeTest`, `PwaExtensionTest` and `EmailTextLinksTest` (13/10/2026)
- Updated the readme and the skills (13/10/2026)

## v1.63.5

Section titles shrunk on phones so a long word fits

### UiBundle

- A section title shrinks below 429px wide so a long single word fits (12/10/2026)

## v1.63.4

Timezone listener left out of cache:warmup

### ConfigBundle

- `TimezoneListener` no longer reads the configuration on `cache:warmup` (12/10/2026)
- Added the console cases to `TimezoneListenerTest` (12/10/2026)
- Updated the readme (12/10/2026)

## v1.63.3

Accent portfolio cards banded down to their bottom edge

### UiBundle

- An accent `portfolio_grid` card's band stretches to the card's bottom when the row makes it taller (09/10/2026)
- Thickened an accent `portfolio_grid` card's outline to 5px (09/10/2026)

## v1.63.2

Portfolio cards marked with an accent hue

### UiBundle

- A `portfolio_grid` card whose media carries `accent-<hue>` is outlined and banded in that hue (09/10/2026)
- Added the accent cases to `PortfolioLinkTargetTest` (09/10/2026)
- Updated the readme (09/10/2026)

## v1.63.1

Scaffold repositories' docblocks collapsed to one line

### ConfigBundle

- Collapsed the scaffold `UserRepository` and `ResetPasswordRequestRepository` `@extends` docblocks to one line (09/10/2026)

## v1.63

Shared blocks travel with the content export and are translated like a page

### UiBundle

- Added `SharedBlockExportProvider` and `SharedBlockImportProvider` (kind `site_shared_block`, matched by slug) (09/10/2026)
- Added `SharedBlockTextProvider`, handing the shared blocks' texts to `c975l:translate:content` (09/10/2026)
- The "Blocs partagés" edit screen opens on the site's other languages (09/10/2026)
- Added `SharedBlockExportImportProviderTest`, `SharedBlockTextProviderTest` and `SharedBlockCrudControllerTest` (09/10/2026)
- Updated the readme and the `c975l-blocks` skill (09/10/2026)

## v1.62

Shared blocks, written once and shown on several pages

### UiBundle

- Added the `SharedBlock` entity, a named run of blocks, and its `SharedBlockRepository` (09/10/2026) **See [UPGRADE.md](UPGRADE.md)** [Needs db update]
- Added the `shared_block` block kind, a pointer drawing its shared block's run live (09/10/2026)
- Added the `render_shared_block()` Twig function (09/10/2026)
- Added the "Blocs partagés" screen (`SharedBlockCrudController`) (09/10/2026)
- Deleting a shared block still shown somewhere is refused (09/10/2026)
- `BlockCacheTagResolver` tags a pointer with its shared block's tags (09/10/2026)
- Added `SharedBlockCacheInvalidationListener` (09/10/2026)
- A pointer's "Edit" button opens its shared block's screen (09/10/2026)
- Added the "Blocs partagés" menu entry and the `ui-shared-block` guided project (09/10/2026)
- A card's default button names its destination (`label.learn_more_about`) (09/10/2026)
- A two-column FAQ keeps each question at its own height (09/10/2026)
- Added `SharedBlockCacheTagResolverTest`, `SharedBlockExtensionTest`, `SharedBlockUsageTest`, `SharedBlockEditUrlTest`, `SharedBlockCacheInvalidationListenerTest`, `SharedBlockOwnerResolverTest` and `CardButtonLabelTest` (09/10/2026)
- Updated `MenuProviderTest`, `UiGuidedProjectProviderTest` and `BlockEditUrlRegistryTest` (09/10/2026)
- Updated the readme and the `c975l-blocks` skill (09/10/2026)

## v1.61

Atom feeds contributed by bundles, announced in every page's head

### ConfigBundle

- Added `FeedProviderInterface`, `FeedRenderer` and the `feeds()` Twig function (09/10/2026)
- Added `FeedController`, serving each feed at `/feed/{name}.xml` (`config_feed`) (09/10/2026)
- Added the overridable `@c975LConfig/feeds/atom.xml.twig` template (09/10/2026)
- `UserCrudController`'s DELETE action dispatches `UserAnonymizedEvent` before the removal (09/10/2026)
- `TutorialAccount::close()` dispatches `UserAnonymizedEvent` before the removal (09/10/2026)
- Config groups' sensitive toggle carries a `data-config-sensitive-toggle` attribute (09/10/2026)
- Added `FeedRendererTest`, `FeedControllerTest` and `FeedExtensionTest` (09/10/2026)
- Updated `UserCrudControllerTest` and `TutorialAccountTest` (09/10/2026)
- Updated the readme and the `c975l-operations`, `c975l-management` and `c975l-users` skills (09/10/2026)

### UiBundle

- `layout.html.twig` announces the Atom feeds with a `<link rel="alternate">` (09/10/2026)
- A plain-text email gets its HTML twin in the site's layout (`emails/text.html.twig`) (09/10/2026)
- `SendEmailFormAction`'s default body is wrapped in the site's layout (09/10/2026)
- `emails/form_submission.html.twig` renders the body alone, without its own `<html>` (09/10/2026)
- Updated `EmailServiceTest` and `SendEmailFormActionTest` (09/10/2026)
- Updated the readme and the `c975l-forms-emails` and `c975l-ui-assets` skills (09/10/2026)

## v1.60.2

Social content sources can be browsed and report their post status

### UiBundle

- Added `Contract\BrowsableSocialContentSourceInterface`, listing a source's free contents and their group (09/10/2026)
- Added `Contract\SocialContentStatusProviderInterface` and `Model\SocialContentStatus` (09/10/2026)
- Updated the readme (09/10/2026)
- Updated the `c975l-blocks` skill (09/10/2026)

## v1.60.1

Account with a pending password reset can be deleted

### ConfigBundle

- Scaffold `ResetPasswordRequest.user` deleted along with its account (`onDelete: 'CASCADE'`) (09/10/2026) [DB-Migration]
- Added the scaffold's `ResetPasswordRequestAnonymizedListener`, deleting an anonymized account's pending resets (09/10/2026)
- Added `ResetPasswordRequestRepository::removeForUser()` to the scaffold (09/10/2026)
- Added the `config-registration` and `config-seo` guided projects (09/10/2026)
- `config-health-check` guided project shows the edit pencil (09/10/2026)
- `config-messenger-failed` guided project walks the grouped errors first and closes on the purge (09/10/2026)
- `config-settings` guided project points at the list's "translate" button instead of the language tabs (09/10/2026)
- `config-not-found` guided project shows the internal column in a step of its own (09/10/2026)
- `config-user-anonymize` guided project says why the button may show on no row (09/10/2026)
- Added `ResetPasswordRequestTest` and `ResetPasswordRequestAnonymizedListenerTest` to the scaffold (09/10/2026)
- Updated `ConfigGuidedProjectProviderTest` (09/10/2026)
- Updated the readme, the `c975l-users` and `c975l-operations` skills and `UPGRADE.md` (09/10/2026)

## v1.60

Alerts name their type with a word instead of an icon

### UiBundle

- `Alert` component names its type above the text (`alert__label`, keys `label.alert_{type}`) instead of an icon (09/10/2026)
- `Alert` component's `icon` prop replaced by `label` (09/10/2026) [BC-Break]
- Removed the `alert--icon` layout (09/10/2026)
- Added the `--alert-{type}-label` tokens (09/10/2026)
- Legal documents' PDF cached under the kernel's cache directory instead of `var/pdf/` (09/10/2026)
- Updated `AlertMarkupTest` and `LegalDocumentTest` (09/10/2026)
- Updated the readme (09/10/2026)
- Updated the `c975l-blocks` skill (09/10/2026)

### ConfigBundle

- Back-office alert lists call the `Alert` component with `label="false"` (09/10/2026)
- Content exports no longer leave an empty temporary file behind (09/10/2026)
- Updated `ContentExporterTest` (09/10/2026)

## v1.59.1

Alerts restyled with a colored left edge and side icon

### UiBundle

- Alerts marked by a colored left edge, left-aligned and rounded (08/10/2026)
- Added the `--alert-{type}-accent` tokens (08/10/2026)
- `Alert` component lays its icon beside the text (`alert--icon`, `alert__body`) (08/10/2026)
- Added `AlertMarkupTest` (08/10/2026)
- Updated the readme (08/10/2026)

## v1.59

PWA pages downloadable for offline use, iOS install

### UiBundle

- Added the `Pwa:Download` component and `pwa-download` controller keeping a page for offline use (08/10/2026)
- Added the `/pwa-downloads` page (`ui_pwa_downloads`) and its `pwa-downloads` controller (08/10/2026)
- Added `pwa-downloads-store.js`, the shared `c975l-pwa-downloads` cache and registry (08/10/2026)
- Service worker serves downloaded pages and files once offline, ranges included (08/10/2026)
- Offline page lists the downloaded pages (08/10/2026)
- Offline page set to `noindex` (08/10/2026)
- Install button opens the `pwa-ios-install` dialog on iOS (08/10/2026)
- Layout declares `apple-mobile-web-app-title` and a 180px `apple-touch-icon` (08/10/2026)
- `ui_pwa_icon` serves an opaque 180px variant (08/10/2026)
- Added the `ui-pwa-orientation` config (08/10/2026)
- Added `PwaDownloadsTest` and the iOS, orientation and 180px icon tests (08/10/2026)
- Updated the readme and the `c975l-ui-assets` skill (08/10/2026)

### The package

- Declared the `caches` and `Response` globals to ESLint (08/10/2026)

## v1.58.5

Install button driven by the pwa controller

### UiBundle

- `pwa` controller keeps the `beforeinstallprompt` offer across Turbo visits (08/10/2026)
- Added the `install` target and `pwa#install` action to the `pwa` controller (08/10/2026)
- Added `PwaInstallControllerTest` (08/10/2026)
- Updated the readme and the `c975l-ui-assets` skill (08/10/2026)

## v1.58.4

Media players fetch nothing with the page, theme and Play Store tours

### UiBundle

- `SvgTextDetector::drawsText()` ignores text whose font the SVG embeds as a data: url (07/10/2026)
- `SvgTextDetector` still reports text naming no family of its own beside an embedded font (07/10/2026)
- `SvgTextDetector` matches embedded families without case and after a `local()` source (07/10/2026)
- `SvgTextDetector::fontFamilies()` leaves out the embedded families (07/10/2026)
- A primary too light to be read on the page gets a darkened `--c975l-color-primary-ink`, read by `--primary-ink` (07/10/2026)
- `--c975l-color-primary-ink` is measured against `theme-color-background` (07/10/2026)
- Scaffolded `ui.css` shows `--primary-ink` reading `--c975l-color-primary-ink` (07/10/2026)
- Added the `mediaPreload` controller, raising a player's preload to metadata once on screen (07/10/2026)
- `Video` component always sets `preload="none"`, poster or not (07/10/2026)
- `Audio` component sets `preload="none"` and mounts `mediaPreload` (07/10/2026)
- `Hero` background video sets `preload="none"` instead of `auto` (07/10/2026)
- `heroVideo` controller fetches the first frame on screen under reduced motion or a refused play (07/10/2026)
- Added the `ui-pwa-play-store` and `ui-theme-colors` guided projects (07/10/2026)
- Guided config value steps highlight `[data-guided-config-value]` instead of `#Config_value` (07/10/2026)
- `ui-pwa-setup` steps name the app description and the screenshots (07/10/2026)
- Added cases to `SvgTextDetectorTest`, `ThemeVariablesCssListenerTest` and `HeroVideoMotionTest` (07/10/2026)
- Updated `VideoPreloadTest`, `AudioPreloadTest` and `HeroVideoBackgroundTest` (07/10/2026)
- Updated `UiGuidedProjectProviderTest` and `ScaffoldThemeTest` (07/10/2026)
- Added `MediaPreloadControllerTest` (07/10/2026)
- Updated the readme and the `c975l-ui-assets` skill (07/10/2026)

### ConfigBundle

- Accessibility and content quality health checks keep 4 requests in flight instead of 10 (07/10/2026)
- `AccessibilityHealthCheckProvider` reads `ContentQualityAnalyzer::BATCH_SIZE` (07/10/2026)
- Added the failed messages link under "Avancé" (07/10/2026)
- Corrected the `config-not-found` and `config-health-check` guided step texts (07/10/2026)
- Updated `AccessibilityHealthCheckProviderTest` and `MenuProviderTest` (07/10/2026)
- Updated the readme and the `c975l-operations` skill (07/10/2026)

## v1.58.3

Accessibility and seo files health checks made exhaustive

### ConfigBundle

- `SeoFilesHealthCheckProvider` is now exhaustive, dropping the rows of files it no longer reads (07/10/2026)
- `SeoFilesHealthCheckProvider` now throws without a site url (07/10/2026)
- Added the exhaustive case to `SeoFilesHealthCheckProviderTest` (07/10/2026)
- `AccessibilityHealthCheckProvider` is now exhaustive, dropping the rows of urls the sitemaps no longer declare (07/10/2026)
- Added the exhaustive case to `AccessibilityHealthCheckProviderTest` (07/10/2026)
- Updated the readme and the `c975l-operations` skill (07/10/2026)

## v1.58.2

App screenshots command, declared urls health check made exhaustive

### ConfigBundle

- `DeclaredUrlsHealthCheckProvider` is now exhaustive, dropping the rows of urls no longer declared (07/10/2026)
- Added the exhaustive case to `DeclaredUrlsHealthCheckProviderTest` (07/10/2026)
- Updated the `c975l-operations` skill (07/10/2026)

### UiBundle

- Added the `c975l:ui:app-screenshots` command, replacing the `app-screenshot` pool with a folder's images (07/10/2026)
- Updated the readme and the `c975l-media` skill (07/10/2026)
- Added `AppScreenshotsCommandTest` (07/10/2026)

## v1.58.1

Health check findings of 07/10/2026

### ConfigBundle

### UiBundle

## v1.58

Web app made ready for the Play Store, stored images optimized

### ConfigBundle

- An empty alt inside an `aria-hidden` ancestor is no longer reported as missing (07/10/2026)
- Added the hidden link case to `ContentQualityClientTest` (07/10/2026)

### UiBundle

- Added the `ui_pwa_icon` route, cutting the 192px and maskable icons from the `app-icon` (07/10/2026)
- Added the `/.well-known/assetlinks.json` route, from `ui-pwa-android-package` and `ui-pwa-android-fingerprint` (07/10/2026)
- Added `ui-pwa-description` and the `app-screenshot` site graphic role to the manifest (07/10/2026)
- The manifest declares its `id` and writes its colors in hexadecimal (07/10/2026)
- Installed app hides the footer, the share band and the scroll buttons (07/10/2026)
- Added the `c975l:ui:media-optimize` command, converting and resizing stored images in place (07/10/2026)
- Added `VichImageResizeListener::optimizeStoredImage()` (07/10/2026)
- `UiMediaNamer` names `.webp` only the files of a `VichImageResizableInterface` entity (07/10/2026)
- `Blocks:Blocks` gives `priority` to its first two blocks (07/10/2026)
- A priority block gets `fetchpriority="high"` on its first non-svg image, whatever its kind (07/10/2026)
- `Video` autoplay goes through the `heroVideo` controller instead of the attribute (07/10/2026)
- `heroVideo` plays a video only while on screen (07/10/2026)
- An untitled `ai_search` is wrapped in a `div` instead of a `section` (07/10/2026)
- Updated the readme and the `c975l-media`, `c975l-ui-assets` and `c975l-blocks` skills (07/10/2026)
- Added `MediaOptimizeCommandTest`, `AiSearchWrapperTest`, the new cases to `PwaControllerTest`, `VichImageResizeListenerTest`, `UiMediaNamerTest`, `BlockExtensionTest`, `VideoPreloadTest` and `HeroVideoMotionTest` (07/10/2026)

## v1.57.8

Page titles kept within what a search engine shows

### ConfigBundle

- A site-wide health check row's label now links to its edit screen (07/10/2026)
- Updated the readme's `editUrl` paragraph (07/10/2026)
- Added `HealthCheckLabelLinkTest` (07/10/2026)

### UiBundle

- The site's name is no longer appended to a page title when the whole would exceed 65 characters (07/10/2026)
- `Audio` component preloads its metadata only (07/10/2026)
- Updated the readme and the `c975l-ui-assets` skill (07/10/2026)
- Added the title case to `MinimalLayoutTest`, added `AudioPreloadTest` (07/10/2026)

## v1.57.7

First block prioritized as LCP, metas cut by excerpt

### ConfigBundle

- Added the `--all` option to `c975l:status:dump`, printing the full health check report (07/10/2026)
- The health check report now carries each row's `editUrl` (07/10/2026)
- Updated the readme's status report section and the `c975l-operations` skill (07/10/2026)
- Added the `--all` case to `StatusDumpCommandTest`, `editUrl` to `HealthCheckReportBuilderTest` (07/10/2026)

### UiBundle

- Added the `excerpt` Twig filter, cutting a plain text on a word with an ellipsis (07/10/2026)
- The meta `description` and `og:description` are now cut to 160 characters on a word, instead of the whole summary and a mid-word cut at 150 (07/10/2026)
- Added the `excerpt` cases to `TrixExtensionTest`, updated `MinimalLayoutTest` (07/10/2026)
- `render_block()` takes a `priority` argument, cached under its own key (07/10/2026)
- `Blocks:Blocks` renders its first block with `priority` (07/10/2026)
- `image` and `video` adapters pass `priority` to their component (07/10/2026)
- `Video` component preloads its poster with `fetchpriority="high"` under `priority` (07/10/2026)
- Added the `excerpt` Twig filter, cutting a text on a word boundary (07/10/2026)
- Layout's `description` and `og:description` metas cut to 160 characters through `excerpt` (07/10/2026)
- `animate-scroll` uses an `IntersectionObserver` instead of a scroll listener (07/10/2026)
- Updated the readme and the `c975l-blocks`/`c975l-ui-assets` skills (07/10/2026)
- Added tests for `excerpt`, the priority render, the poster preload and `animate-scroll` (07/10/2026)

## v1.57.6

Video preload set by the presence of a poster

### UiBundle

- `Video` component preloads nothing with a poster, its metadata without one (07/10/2026)

## v1.57.5

Replaced font file stored on upload

### UiBundle

- `Font::setFile()` clears the size so a replaced file gets stored (07/10/2026)

## v1.57.4

Broken links list freed of forged referers and handled paths

### ConfigBundle

- `NotFoundSubscriber` skips scanner paths through `PROBE_PATH_PATTERN` (07/10/2026)
- `NotFoundSubscriber` skips a referer naming the requested url itself (07/10/2026)
- `NotFoundRedirectListener` deletes the broken link a new `Redirect` answers for (07/10/2026)
- `NotFoundRepository::deleteByPath()` added (07/10/2026)

## v1.57.3

Stale robots contradictions cleared on the next run

### ConfigBundle

- `SitemapRobotsHealthCheckProvider` implements `HealthCheckExhaustiveInterface` (07/10/2026)

## v1.57.2

Neutral texts kept as they are by the content translation

### UiBundle

- `TranslateContentCommand` keeps texts without letters and domain names untranslated (06/10/2026)
- `TranslateContentCommand` translates a table's cells one by one (06/10/2026)

## v1.57.1

No robots contradiction reported on a private site

### ConfigBundle

- `SitemapRobotsHealthCheckProvider` skips its check when `seo-robots-private` is on (06/10/2026)

## v1.57.0

Back-office films linked, no longer played in place

### ConfigBundle

- `TutorialFilmUrlProviderInterface::getFilmPlayer()` removed (06/10/2026) **See [UPGRADE.md](UPGRADE.md)** [BC-Break]
- Guided projects lose their `player` key, every film linked (06/10/2026)

## v1.56.0

A catalog's file says what it is, in every language

### UiBundle

- `CatalogProductItem` takes a `description` by locale, what the item's sheet says of the file (06/10/2026)

## v1.55.4

No sitemap written or expected on a private site

### ConfigBundle

- `SitemapWriter` writes no sitemap and removes existing ones when `seo-robots-private` is on (06/10/2026)
- `SeoFilesHealthCheckProvider` skips the sitemap checks on a private site (06/10/2026)

## v1.55.3

Accessibility check skips hidden duplicate links

### ConfigBundle

- `AccessibilityClient` leaves out links both `aria-hidden` and `tabindex="-1"` from unnamed links (06/10/2026)

## v1.55.2

Scaffold smoke test reads guided projects from their own page

### ConfigBundle

- The scaffold's `ManagementSmokeTest` walks guided projects on `management_guided_projects_index` instead of the dashboard (06/10/2026)

## v1.55.1

Guided project role checked without building projects

### ConfigBundle

- `GuidedProjectBuilder::isGranted()`, a project's role checked without building any (06/10/2026)

## v1.55.0

Guided projects on a page of their own, health check errors mailed

### ConfigBundle

- Guided projects listed on their own page `management_guided_projects_index`, one section per bundle (06/10/2026) **See [UPGRADE.md](UPGRADE.md)** [BC-Break]
- `TutorialFilmUrlProviderInterface::getFilmPlayer()`, back-office films played in place (06/10/2026) **See [UPGRADE.md](UPGRADE.md)** [BC-Break]
- `c975l:health-check:run` mails new errors to `site-backup-mailto` via `HealthCheckAlertMailer` (06/10/2026)
- Guided tour steps onto the dashboard's guided projects button (06/10/2026)
- Health check guided project ends on the alert e-mail (06/10/2026)

### UiBundle

- New `ProductCatalogWriterInterface`, `CatalogProduct` and `CatalogProductItem`, a catalog writing its products into the shop (06/10/2026)
- `AiAssistantClientInterface::ask()` takes the reader's `$locale`, sent to the backend (06/10/2026) [BC-Break]
- Donovan backend skeletons answer in the sent `locale`, cached per language (06/10/2026) **See [UPGRADE.md](UPGRADE.md)**
- Donovan screen texts cover the whole back office, not only blocks (06/10/2026)
- Turbo link prefetch on hover disabled in the layout (06/10/2026)

## v1.54.1

Framework endpoints spared by redirects, slider tells its turns

### ConfigBundle

- `RedirectSubscriber` skips framework endpoints (`/fr/_components/...`) (05/10/2026)

### UiBundle

- `slider:changed` event on every slide change, `detail.page` counted from 1 (05/10/2026)

## v1.54.0

Sites installable as a web app, off by default

### UiBundle

- `PwaController`: manifest, service worker and offline page, behind `ui-pwa-enabled` (05/10/2026)
- `ui-pwa-short-name` and `ui-pwa-share-target` settings (05/10/2026)
- `app-icon` media role, 512px png listed by the manifest (05/10/2026)
- `pwa` Stimulus controller registering the worker, `pwa_enabled()` Twig function (05/10/2026)
- Service worker cache named after the container build, capped at 100 files (05/10/2026)
- Self-unregistering service worker served while `ui-pwa-enabled` is off (05/10/2026)
- Dashboard alert for a missing `app-icon` while `ui-pwa-enabled` is on (05/10/2026)
- `ui-pwa-setup` guided project (05/10/2026)

## v1.53.0

Donovan's writer key, config entries renamed in place

### ConfigBundle

- `former_slugs` in `configs.json`: `c975l:config:load-all` renames the row of a former slug, its value kept (05/10/2026)
- `c975l:config:load-all` merges a former slug's value into a still empty new row (05/10/2026)
- `c975l:config:prune` never lists a former slug (05/10/2026)

### UiBundle

- `ui-ai-assistant-rephrase-*` renamed `ui-ai-assistant-writer-*`, the value carried over by `config:load-all` (05/10/2026) **See [UPGRADE.md](UPGRADE.md)** [BC-Break]
- Labels "Donovan (Writer)" and "Donovan (Site Q&A)", writer descriptions and alerts aligned (05/10/2026)
- `ui-ai-assistant` guided project points at the rephrase/translate select on a multilingual site (05/10/2026)
- `PickableMediaProviderInterface`: a bundle offers its pictures and videos to be picked by another one (05/10/2026)

## v1.52.1

Further listing pages canonical to themselves

### ConfigBundle

- `canonical_url()` keeps the page number of a further listing page (05/10/2026)

## v1.52.0

Offsite mirror left to the destination's snapshots

### ConfigBundle

- Offsite mirror is an exact copy, history left to the destination's snapshots: `--backup-dir`, `--max-delete`, the `previous/` purge and `site-backup-offsite-keep-days` removed (05/10/2026) **See [UPGRADE.md](UPGRADE.md)** [BC-Break]

### UiBundle

- Email button colors and radius left to the theme instead of a fixed inline blue (05/10/2026)

## v1.51.3

Offsite mirror guard lifted for regenerated folders

### ConfigBundle

- Offsite deletion guard lifted when a folder kept its size against the destination (05/10/2026)
- Failed offsite mirror logged with rclone's reason (05/10/2026)

## v1.51.2

Stale sitemap index removed

### The package

- `phpunit.xml.dist` sets `COLUMNS=120`, so a suite run from a narrow terminal no longer fails on console output wrapped mid-sentence (04/10/2026)

### ConfigBundle

- `sitemap-index.xml` removed when no sitemap has any url left, instead of pointing at deleted files (04/10/2026)

## v1.51.1

Donovan opens from the top bar and helps editors on more fields

### ConfigBundle

- Url metadata summary gets the AI toolbar (03/10/2026)
- Language screen pins the AI toolbar to the language it writes (03/10/2026)

### UiBundle

- Donovan opens from EasyAdmin's top bar or Ctrl/Cmd+K, as a drawer (03/10/2026)
- Donovan drawer folds from its header or with Escape (03/10/2026)
- Rephrase route opened to `site-role-editor` (03/10/2026)
- AI toolbar under review replies, media descriptions and e-mail block content (03/10/2026)
- AI toolbar under map point text, progress tracker note and features intro (03/10/2026)
- AI toolbar hidden under a disabled textarea (03/10/2026)
- AI toolbar translates a `source` text when its field starts empty (03/10/2026)
- Donovan guided step texts no longer list where the toolbar appears (03/10/2026)

## v1.51.0

Config switches give way to filled settings, reviews moderated when off

### UiBundle

- `site-enable-matomo` removed, Matomo on once its url and id are filled (02/10/2026) **See [UPGRADE.md](UPGRADE.md)** [BC-Break]
- `ui-ai-assistant-dashboard-enabled` removed, assistant on once endpoint and token are filled (02/10/2026) [BC-Break]
- `ReviewCrudController`, `MenuProvider` and `UiGuidedProjectProvider` constructors changed (02/10/2026) [BC-Break]
- `ui-enable-reviews` only governs the public side of reviews (02/10/2026)
- Review menu entry, guided project and pending alert shown whatever `ui-enable-reviews` says (02/10/2026)
- Review index warns when reviews are off, with the switch's edit link (02/10/2026)
- Review back-office texts use formal address in fr and es (02/10/2026)
- Legacy column help texts use formal address in fr and es (02/10/2026)

## v1.50.0

Donovan opens from a panel on every admin page

### ConfigBundle

- New `PageOverlayProviderInterface`, for templates drawn over every admin page (02/10/2026)
- Account page lists the roles without `ROLE_USER` (02/10/2026)

### UiBundle

- Donovan panel on every admin page replaces its dashboard card (02/10/2026)
- Donovan panel keeps its conversation across page loads, per account (02/10/2026)
- Donovan panel stores a question only once answered (02/10/2026)
- Donovan panel disables "clear" while an answer is pending (02/10/2026)
- New `ui-donovan-ask` guided project (02/10/2026)

## v1.49.3

Matomo is enabled through one shared Twig check

### UiBundle

- New `matomo_enabled()` Twig function, for bundles pushing a measure of their own (02/10/2026)
- Matomo component and layout preconnect use `matomo_enabled()` and a trimmed instance url (02/10/2026)
- `ui-review` guided project decides from the list, after replying and saving (02/10/2026)
- `ui-media-add` and `ui-site-graphic` guided projects highlight `#Media_file_file` (02/10/2026)
- `ui-content-export` guided project names the fonts and the sync export (02/10/2026)
- Email templates screen no longer shows the forms' GDPR note (02/10/2026)

## v1.49.2

Social content sources may be narrowed to some of their groups

### UiBundle

- New `ScopedSocialContentSourceInterface`, narrowing a social content source to some of its groups (30/09/2026)

## v1.49.1

Scaffold User implements Stringable

### ConfigBundle

- Scaffold `User` entity implements `\Stringable`, casting to its email (30/09/2026)

## v1.49.0

Admins anonymize an account from the Users screen

### ConfigBundle

- `UserCrudController` gains an "Anonymize" row action, dispatching `UserAnonymizedEvent` (30/09/2026)
- `UserCrudController` takes `EventDispatcherInterface`, `AdminUrlGeneratorInterface` and `CsrfTokenManagerInterface` (30/09/2026) [BC-Break]
- `config-user-anonymize` guided project walks the anonymize action (30/09/2026)
- Users screen help text explains anonymizing versus deleting (30/09/2026)

## v1.48.7

Sign-out links carry rel="nofollow"

### ConfigBundle

- Sign-out links of the login, login code and account pages carry `rel="nofollow"` (29/09/2026)

### UiBundle

- `FormAlreadyAuthenticated` sign-out link carries `rel="nofollow"` (29/09/2026)

## v1.48.6

A customized scaffold file the bundle withdrew can be kept for good

### ConfigBundle

- `c975l:scaffold:diff --acknowledge` marks a customized withdrawn file as kept (29/09/2026)
- `c975l:scaffold:install` no longer reports a kept withdrawn file, only `--force` deletes it (29/09/2026)

## v1.48.5

Config values changed at runtime reach the Messenger workers

### ConfigBundle

- `ConfigService` implements `ResetInterface`, so a worker reads a changed config between messages (29/09/2026)

## v1.48.4

The dev profile reads a page in the language it is written in

### ConfigBundle

- `DevProfileCollector` announces no `Accept-Language`, so a bare url is no longer sent to its `/en/...` one (29/09/2026)

## v1.48.3

The footer's and the navbar's blocks read their translations in one query

### UiBundle

- `Blocks:Blocks` defers its run's translations, read in one query by the first block missing the cache (29/09/2026)

## v1.48.2

A page's blocks read their translations in one query

### ConfigBundle

- The scaffolded `FunctionalTestCase` client reads the site in its default language (29/09/2026)

### UiBundle

- `render_owned_blocks()` reads the whole run's translations, slots and medias included, ahead on a miss (29/09/2026)

## v1.48.1

A front page drops "?_locale=" once the language is kept in session

### ConfigBundle

- `LocaleListener` drops `?_locale=xx` from a front page url once the choice is in session (29/09/2026)

### UiBundle

- `contact_details` opening hours laid out as one centered column (29/09/2026)

## v1.48.0

Opening hours shown day by day

### UiBundle

- The `contact_details` block lists its opening hours one line per day, every range of the day side by side, and the days without any as "Closed" (29/09/2026)
- Replaced the `contact_day_runs()` Twig function with `contact_week()`, an override calling the former has to move to the latter (29/09/2026)
- Added the `label.closed` translation (29/09/2026)

## v1.47.1

The scaffolded account test checks every fixed section of the page

### ConfigBundle

- Scaffolded `AccountControllerTest` asserts the email, sessions and actions sections too (29/09/2026)

## v1.47.0

Shared JSON-LD builder, video and faq structured data, and the whole site translated in one command

### ConfigBundle

- New `LoginEntryPoint`: an anonymous visitor asking for `/en/...` reaches the login form in English, as `/login?_locale=en` (28/09/2026)
- `ConfigTranslator` hands `c975l:translate:content` the settings written in words, `site-age-warning` today (28/09/2026)

### UiBundle

- The captcha is off in the `dev` environment, whose production keys refuse localhost (27/09/2026)
- A form field's label links its words in brackets ("I accept the [terms of use]") instead of appending "(read)", the seeded terms checkboxes using it (27/09/2026)
- Brackets in a label are only read when the field has a url, the last pair being the link (28/09/2026)
- The notification email lists a linked label without its brackets (28/09/2026)
- The register form shows the "Continue with Google" buttons too, when a provider is configured (27/09/2026)
- The `france/terms-of-sales` model includes PurchaseCreditsBundle's credits section after "payment", nothing when that bundle is absent (28/09/2026)
- The `france/privacy-policy` model gets a "third-parties" section: reCAPTCHA, OAuth sign-in and Google Maps when configured, plus PaymentBundle's and the site's own `templates/legal/privacy-policy.{locale}.html.twig` (28/09/2026)
- The `france/terms-of-use` model includes the site's own `templates/legal/terms-of-use.{locale}.html.twig` before "personal-data", nothing when it has none (28/09/2026)
- The layout adds an `hreflang="x-default"` link to a page's language group, the site's default language (28/09/2026)
- New `captcha_configured()` Twig function and `CaptchaVerifier::isConfigured()`, the keys set whatever the environment (28/09/2026)
- **New `JsonLdBuilder`: the encoding, breadcrumb, item list and plain text every bundle's structured data shares** (28/09/2026)
- New Twig `json_ld()`, `breadcrumb_json_ld()` and the `json_ld_text` filter (28/09/2026)
- `video` block: a `VideoObject` when it has a title and a cover, dated by its file (28/09/2026)
- `faq` block and `ContactSnippetBuilder` encode through `JsonLdBuilder`, an invalid byte no longer emptying the graph (28/09/2026)
- `faq` block: a question with no answer yet is left out of the `FAQPage` (28/09/2026)
- `faq` blocks of one page share the `FAQPage`'s `@id`, merged into one FAQ instead of several (28/09/2026)
- A `contact_details` block named like the site takes the site publisher's `@id`, so the home page publishes one business and not two (28/09/2026)
- `video_iframe` block: new `uploadDate` field and a `VideoObject` whose `embedUrl` is the player's (28/09/2026)
- New `c975l:ui:video-upload-dates` command filling `uploadDate` from YouTube, Vimeo or Dailymotion (28/09/2026)
- **New `c975l:translate:content` command: translates what the site says - pages, blocks, menus, forms - into a declared language through the AI key, moved from bundles.975l.com** (28/09/2026)
- New `TranslatableTextProviderInterface`, through which each bundle hands the command its texts, and `BlockTextCollector` reading a set of blocks' texts (28/09/2026)
- `FormTextProvider` hands over the form fields and result lines (28/09/2026)

## v1.46.0

The comparison table block, and features shown as tiles

### UiBundle

- **New `comparison_table` block: offers side by side, one column highlighted, ticks, crosses or a few words per cell** (27/09/2026)
- `section_features` gets an optional `intro` sentence under its head (27/09/2026)
- `section_features` gets a centered "tiles" variant, its icon in a primary disc (27/09/2026)
- Front pencils: a `data-edit-item="rows.3"` mark opens its block's form on that very item (`focusItem`), each `comparison_table` row carrying one (27/09/2026)
- `comparison_table` fits a phone's width, tighter cells instead of a sideways scroll (27/09/2026)
- A `hero` without media stays one centered column on a desktop instead of leaving its right half empty (27/09/2026)
- A card given CSS classes keeps the height of its row of cards, its wrapper no longer standing in its place (27/09/2026)
- `comparison_table` cells read in the text's font, a theme's th rule no longer giving them the titles' one (27/09/2026)

## v1.45.0

The member's account page, and an emailed login code for admins

### ConfigBundle

- **Email change on `/account`, confirmed from the new address before it replaces the old one** (27/09/2026)
- **New `AccountProfileType`: every column of the site's own `User` editable on the member's page, read off its mapping** (27/09/2026)
- New `EmailChanger` service and `config_account_email_confirm` route, the new address carried by the signed link (27/09/2026)
- `UserAnonymizedEvent` carries the address held before anonymization (27/09/2026)
- **New `login-admin-code` setting: an emailed code for an admin's password login from an unknown browser** (27/09/2026)
- New `LoginCode`, `TrustedDevice`, `LoginCodeSubscriber` and `config_login_code` route (27/09/2026)
- New `login_code` email template (27/09/2026)
- A dashboard toggle tile switches the admin login code on and off (27/09/2026)
- New `config-login-code` guided project walks the admin login code tile (27/09/2026)
- New `account_email_change` and `account_email_changed` email templates (27/09/2026)
- No email change for a session opened through OAuth (27/09/2026)
- New `EmailVerifier::sendSignedLink()`, shared by registration and email change (27/09/2026)
- "My account" in the back office's user menu (27/09/2026)
- The account deletion page says paid orders stay nominative, and the rest is deleted (27/09/2026)
- **Data export at `/account/export` (GDPR access and portability), each bundle adding its part through `AccountDataProviderInterface`** (27/09/2026)
- The export holds the favorites, ratings and reviews written here (27/09/2026)
- An `account_password_changed` email after every password change (27/09/2026)
- "Sign out my other devices" on `/account`: the password hashed again, every other session and remember-me cookie dropped (27/09/2026)
- The profile says how the member signed in, and offers the site's OAuth providers (27/09/2026)
- The column a member logs in with left out of the profile form (27/09/2026)
- Sign out and account deletion at the bottom of `/account`, confirmed in a dialog, disabled and explained for the owner (27/09/2026)
- `/account` sections on the tight rhythm, their forms and texts aligned with the section edge (27/09/2026)

### UiBundle

- **New `Dialog` component: a native `<dialog>` opened with no script through `commandfor`** (27/09/2026)
- **New `block_page_url()` and `BlockPageUrlProviderInterface`: where the site shows a block of some kind** (27/09/2026)
- New `.blocks--tight` page modifier, its tables flush left, and `.form--section` form variant (27/09/2026)
- A `select` styled like the text fields around it (27/09/2026)
- **New `PasswordPolicy` constraint: a lowercase, an uppercase, a digit, a sign, 8 characters at least, replacing `PasswordStrength` on every new password** (27/09/2026)
- The `ui-ai-search-setup` guided project moves to 3150, back on the step of 10 (27/09/2026)
- The `ui-review` guided project asks to pick a pending review written on the site (27/09/2026)

## v1.44.0

The member's own page, with a section per bundle

### ConfigBundle

- **New `/account` page (`config_account`, `ROLE_USER`, localised twin), made of page sections: profile, password change, link to the account deletion** (26/09/2026)
- **New `AccountSectionProviderInterface`: a bundle or the site adds a page section to the member's page, drawn as a block template draws one** (26/09/2026)
- `config_account` offered as a SiteBundle menu target, in every site language (26/09/2026)
- No password change for a session opened through OAuth, its account holding a password nobody knows, until the next login through the form (26/09/2026)
- The password constraint messages ship in the bundle's own `validators` catalogue (26/09/2026)
- A login no longer opens a session on a stateless firewall to clear the OAuth flag (26/09/2026)
- New `config-content-export` guided project: the whole site exported in one zip (26/09/2026)
- Guided project highlights on the roles and value fields and the not-found rows survive TomSelect/Trix (26/09/2026)
- Guided projects of an application documented, from `order` 20000 up (26/09/2026)

### UiBundle

- **New `Facts` component: a few label/value facts about one thing, laid out as a grid** (26/09/2026)

## v1.43.0

A site's own tutorial films are linked from its dashboard

### ConfigBundle

- **New `TutorialFilmUrlProviderInterface`: a guided project's film link leads to the site's own film when one answers** (26/09/2026)

### UiBundle

- Translation key for SiteBundle's "Tutorials" collection source (26/09/2026)

## v1.42.2

The faq block, a page section like the other kinds

### UiBundle

- **The faq block renders as a page section (`block-section`, `section-wrap`), a visible change on every site** (26/09/2026)
- The faq block's title goes through the shared section head (26/09/2026)

## v1.42.1

The pricing card, one offer among several

### UiBundle

- **New `card--pricing` variant: one offer among several, its name and price centered without the colored band** (26/09/2026)
- The pricing card grows its price through PaymentBundle's `--price-size` token (26/09/2026)
- The pricing card's name at the enlarged card's size, `--card-pricing-title-size` (26/09/2026)
- The pricing card's header icon follows a secondary button's, no longer white on white (26/09/2026)
- Adds the `card-features` list, each line ticked in the card's accent (26/09/2026)
- Adds the `card--featured` modifier and the `card-ribbon` badge, putting one offer forward (26/09/2026)
- A card title set beside a mention (`titleAside`) keeps the title font, no longer the body's (26/09/2026)
- `--section-title-weight` token for a section's title, 500 by default as before (26/09/2026)
- `QrCodeGenerator`: an SVG carries its label below the code, as a PNG does (26/09/2026)
- `QrCodeGenerator`: the label is drawn in the code's color, no longer always black (26/09/2026)
- New `ui-content-export` guided project, exporting forms to another site (26/09/2026)
- The `ui-legal-model` guided project highlights its own save button, `data-legal-model-submit` (26/09/2026)

## v1.42.0

A local account to film the back office with

### ConfigBundle

- **New `c975l:config:tutorial-account`, opening a throwaway local account with a fresh password printed as JSON** (26/09/2026)
- `--as` picks the tutorial account's level, contributor by default (26/09/2026)
- `--close` removes the tutorial account (26/09/2026)
- The tutorial account is refused outside `dev` (26/09/2026)
- `RolePreview::ladder()` public (26/09/2026)

## v1.41.1

The account deletion scaffold test reads the flash before any redirect

### ConfigBundle

- The scaffolded `AccountDeleteControllerTest` reads the flash from the deletion's own session (26/09/2026)
- The scaffolded `AccountDeleteControllerTest` checks the User's interface by reflection, for PHPStan (26/09/2026)

## v1.41.0

A user deletes their own account

### ConfigBundle

- **New `/account/delete` (`config_account_delete`), where a signed-in user deletes their own account, anonymized as `c975l:config:users-cleanup` does** (26/09/2026)
- New `AccountDeleteType`, the account's email typed again to confirm (26/09/2026)
- A super admin is refused the account deletion (26/09/2026)
- The account deletion returns the firewall's logout response (26/09/2026)
- The README and the `c975l-users` skill document the account deletion (26/09/2026)

### UiBundle

- New `france/photo-licence` legal model, in the three locales (26/09/2026)
- The README and the `c975l-blocks` skill list the photographs licence model (26/09/2026)

## v1.40.0

The maintenance page is generated for deployments

### ConfigBundle

- **New `MaintenancePageCacheWarmer`, writing `public/maintenance.html` from the maintenance template at every `cache:warmup`** (26/09/2026) **See [UPGRADE.md](UPGRADE.md)**
- The README and the `c975l-config` skill document the generated page (26/09/2026)
- The README documents the OAuth `_target_path` fallback (26/09/2026)
- The OAuth login buttons bring back to the `_target_path` the login url carries, as a form login does (26/09/2026)

### UiBundle

- A calculator checkbox no longer carries `autocomplete="off"`, which HTML forbids there (26/09/2026)
- The `c975l-forms-emails` skill notes the checkbox exception (26/09/2026)

## v1.39.1

The language menu moves a /{_locale}/ route to the language picked

### ConfigBundle

- A `?_locale=xx` on a route whose path holds `{_locale}` redirects to that route in the language asked, and keeps it in session (25/09/2026)
- The language menu offers such a route in each language it accepts, Symfony's per-language routes included (25/09/2026)
- New `LocalizedUrlGenerator::sameRouteIn()`, never following a `_locale` that is only a default (25/09/2026)
- New `config-content-import` and `config-prune` guided projects (25/09/2026)
- The `config-redirect` guided project walks the `gone` box (25/09/2026)
- The `config-health-check` guided project highlights the acknowledge button (25/09/2026)
- The `config-settings` translate step names the setting to open (25/09/2026)
- The README and the `c975l-config` skill document the language redirect (25/09/2026)

### UiBundle

- A shared error page, registered as TwigBundle's own, drawing from the `error-image` pool or six shipped images (25/09/2026)
- `QrCodeGenerator::generate()` takes `cached: false`, drawing a code without keeping it (25/09/2026)
- The `ui-form` guided project walks the `links` collection and every action setting (25/09/2026)
- The `ui-email-template` guided project walks the preview action (25/09/2026)
- The `ui-ai-search-setup` guided project moves to 3045, beside the rephrasing's key (25/09/2026)
- The README and the `c975l-media` skill document the error page and `cached: false` (25/09/2026)

## v1.39.0

Inactive accounts are warned then anonymized

### ConfigBundle

- **New `c975l:config:users-cleanup`, warning then anonymizing the accounts left unused**, weekly (25/09/2026) **See [UPGRADE.md](UPGRADE.md)** [Needs db update]
- New `InactivityAwareInterface`, implemented by the scaffolded `User` with `lastLogin` and `inactivityNoticeSentAt` (25/09/2026)
- New `user-inactivity-days` and `user-inactivity-notice-days` configs, 1095 and 30 by default (25/09/2026)
- New `LastLoginSubscriber`, recording every login and withdrawing a pending notice (25/09/2026)
- New `UserAnonymizedEvent`, dispatched for each anonymized account (25/09/2026)
- New `account_inactivity_notice` email template (25/09/2026)
- The User screen shows `lastLogin` and `inactivityNoticeSentAt` read-only (25/09/2026)
- The README and the `c975l-users` skill document the inactive accounts (25/09/2026)

### UiBundle

- Opening a FAQ question folds the one already open in the same block (25/09/2026)
- The README and the `c975l-blocks` skill document it (25/09/2026)

## v1.38.1

A form sets its own submit button wording

### UiBundle

- A form may set its submit button's wording in `submitLabel`, one text or one per language (25/09/2026)
- The README and the `c975l-forms-emails` skill document `submitLabel` (25/09/2026)

## v1.38.0

An image shows a file of its own in each language

- The README opens on its bundle page, tutorials, block kinds and live demo with its back-office (25/09/2026)
- The README shows the Codacy grade badge, as every other bundle does (25/09/2026)
- Rector turns Symfony, Doctrine and Sensio annotations into attributes (25/09/2026)

### ConfigBundle

- A guided project's `role` may list several roles, all required (25/09/2026)
- The role preview parcours highlights the desktop header's user menu (25/09/2026)

### UiBundle

- **An image can have a file per language**: the language screen offers an upload, and a box to go back to the original, for a picture carrying words such as a screenshot or a banner (25/09/2026)
- `MediaTranslator::stageFile()` names that file after the media's own with the language and a content hash added, and stages its path as a `filename` translation (25/09/2026)
- `Media::getFilename()` reads the overlay, so `vich_uploader_asset()` serves the language's file with no template change (25/09/2026)
- New `MediaTranslationFileListener`, which writes the file on the flush saving the block and deletes it with its media or when another replaces it, unless another media still shows it (25/09/2026)
- New `TranslationRepository::isValueUsedElsewhere()`, what tells a file a duplicated page still shows (25/09/2026)
- The Sync export carries these files in its archive (`translatedFiles`), and the import puts them back, never outside `public/` (25/09/2026)
- The README, the `c975l-media` and `c975l-blocks` skills document the file per language (25/09/2026)
- The AI assistant parcours walks the setup list or the textarea, never both, the setup one ending on a come-back step (25/09/2026)
- New `QrCodeGenerator`, drawing a QR code once then reading it from the tagged cache, with `QrCodeOptions`/`QrCodeImage` and a cacheable HTTP response (25/09/2026)
- A form can lead to a page of its own on success: `successUrl` in its action config, or `SuccessUrlFormActionInterface` for the page its action created (25/09/2026)
- Requires `endroid/qr-code` (25/09/2026)
- A form may set its own anti-bot delay in `minDelay`, over `site-form-delay` (25/09/2026)
- The Sync import writes and stores a language's file only under a name made after the media's own (25/09/2026)
- The Sync export leaves out the path of a language's file gone from the disk (25/09/2026)
- The form parcours points at the action's config, where `successUrl` is set (25/09/2026)

## v1.37.1

The scaffold's tour test finds a highlighted step by its selector

### ConfigBundle

- The scaffold's `ManagementSmokeTest` checks a tour step's `highlight` selector instead of its url (25/09/2026)

## v1.37.0

The dashboard lists the features the site doesn't use yet

### ConfigBundle

- Dashboard "Not used on this site yet" panel, the empty CRUDs and the empty feature entries (25/09/2026)
- `'creatable' => false` keeps a menu entry's CRUD out of that panel (25/09/2026)
- `"feature": true` in `configs.json` lists an empty entry in that panel (25/09/2026)
- The guided tour ends on that panel when it lists anything (25/09/2026)
- A guided tour step may name a `highlight` selector instead of its url (25/09/2026)
- The dashboard header links to the tutorials and the block showcase, the tour walking both (25/09/2026)
- `EcosystemUrls` holds the films' and the block showcase's addresses (25/09/2026)
- `site-tutorials-url` config entry removed, replaced by `EcosystemUrls::TUTORIAL_FILM` (25/09/2026) [BC-Break]
- `MenuEntryResolver` and `ConfigEntryLink` share the url and role resolution of menus and config entries (25/09/2026)
- `OnboardingStepBuilder`, `GuidedProjectBuilder` and `ConfigAlertProvider` take new constructor arguments (25/09/2026) [BC-Break]
- The essential actions list only the ones left to do and go away once all are done (25/09/2026)

### UiBundle

- The block showcase leaves the sidebar for the dashboard header (25/09/2026)
- `ui-block-showcase-url` config entry removed (25/09/2026) [BC-Break]
- The reviews, AI answers and site graphics screens set `'creatable' => false` (25/09/2026)

## v1.36.2

Donovan links a film for a guided project its reader cannot start

### UiBundle

- A cited guided project the reader cannot start comes back as a link to its film (25/09/2026)
- `ai_search/_search.html.twig` takes an optional `url` to ask another route (25/09/2026)

## v1.36.1

A guided project links its film, and a demo builds its own stylesheets

### UiBundle

- The generated stylesheets go under the `c975l_ui.build_dir` parameter, `bundles/build` by default (25/09/2026)
- `BuildFileWriter::write()` and `StylesheetRegistry::isGenerated()` take that directory (25/09/2026)
- `BuildDirPass` trims the directory's edge slashes and rejects an empty one (25/09/2026)
- Donovan links a cited guided project's film beside its button (25/09/2026)

### ConfigBundle

- `DashboardController` links the `admin.css` of that directory (25/09/2026)
- `site-tutorials-url` config entry, the address of the guided projects' films (25/09/2026)
- Each guided project links its film in the dashboard list (25/09/2026)
- `/management?guided-project=<slug>` starts that guided project (25/09/2026)

## v1.36.0

A Sync archive carries the blocks' translations

### UiBundle

- `BlockDataExporter` exports each block's and media's translations (25/09/2026)
- `BlockDataImporter` hands an archive's translations to `TranslationCopier` (25/09/2026)
- `TranslationCopier::carry()` writes imported translations over the row's own once it has an id (25/09/2026)
- `withTranslations()` and `importTranslations()` are public for the entity owning the blocks (25/09/2026)

### The package

- The CI moves to `actions/setup-python@v6` (25/09/2026)

## v1.35.6

The compiled stylesheets catch up with the sass

### UiBundle

- `public/css/styles` and `emails` recompiled from the v1.35.4-v1.35.5 sass (24/09/2026)
- Scaffolded `ui.css` mirrors the new `--button-background-*-dark` defaults (24/09/2026)

## v1.35.5

A calculator offers a link back to its defaults

### UiBundle

- `calculator.js` shows a reset link once a control leaves its default (24/09/2026)
- `calculator.js` puts every control and the query string back on reset (24/09/2026)
- `Calculator.html.twig` renders the reset link beside the estimate note (24/09/2026)
- `--button-background-primary-dark`/`-secondary-dark` mix towards the label's inverse (24/09/2026)
- `.section-btn--ghost:hover` takes the section's accent colour (24/09/2026)

## v1.35.4

A calculator's select options stay readable on a dark theme

### UiBundle

- `_calculator.scss` paints a select's options from the theme's text and background pair (24/09/2026)

## v1.35.3

A calculator's estimate is shared by its link

### UiBundle

- `calculator.js` writes the moved controls into the page's query string (24/09/2026)
- `calculator.js` sets the controls back from the query string on load (24/09/2026)
- `FormSubmissionType` turns autocomplete off on the controls a formula reads (24/09/2026)

## v1.35.2

A calculator recomputes the controls a browser restored on load

### UiBundle

- `calculator.js` refreshes its results when the browser restored moved controls on load (24/09/2026)

## v1.35.1

A priced choice shows each option's amount, options unique by value

### UiBundle

- `FormField::validateOptionValues()` refuses two options sharing a value (24/09/2026)
- `PriceFormatter::optionLabel()` shows a priced choice's value × price after each option (24/09/2026)
- `PriceFormatter::label()` takes the `FormField` and skips a choice's own label (24/09/2026)
- `SendEmailFormAction` writes a priced choice's option with its amount (24/09/2026)

## v1.35.0

A priced form field feeds formulas, its quote line hidden at zero

### UiBundle

- **`FormField::$price`**, shown after the field's label and multiplied into a formula's variable (24/09/2026) [DB-Migration]
- **`PriceFormatter`** writes every amount, calculator results and field prices alike (24/09/2026)
- **`FormOutput::$hiddenWhenZero`** hides a quote line worth nothing, on the page and in the email (24/09/2026) [DB-Migration]
- `SendEmailFormAction` labels a priced field with its price (24/09/2026)
- `FormExportProvider`/`FormImportProvider` carry a field's price and an output's `hiddenWhenZero` (24/09/2026)

## v1.34.1

A calculator reads a checkbox as a yes/no switch

### ConfigBundle

- `c975l:config:check-importmap` warns when `controllers.json` fetches `@symfony/ux-live-component` eagerly (24/09/2026)

### UiBundle

- **A `checkbox` field feeds a calculator's formulas**, reading 1 ticked and 0 otherwise (24/09/2026)
- The calculator sends a checkbox by its state, unticked included (24/09/2026)
- A calculator checkbox is drawn as the back office's switch (24/09/2026)
- `SendEmailFormAction` writes a checkbox as a translated yes/no (24/09/2026)
- **`ui_image_size()`** Twig function reads the pixel size of an image under `public/` (24/09/2026)
- `Image:Link` given no size emits the file's own `width`/`height` (24/09/2026)

## v1.34.0

A block's link field picks a page or a section, as a menu link does

### UiBundle

- **`LinkTargetType`**: every block link field lists the site's pages and sections, and still takes an address typed by hand (24/09/2026)
- **`LinkTargetProviderInterface`**, auto-discovered by `LinkTargetProviderPass` into `LinkTargetRegistry` (24/09/2026)
- `ChoiceAutocompleteExtension` keeps the autocomplete on a list taking typed values, whatever its length (24/09/2026)
- A card button with no label reads `label.learn_more` rather than its target (24/09/2026)
- The cards of a collection are saved in the order they were dragged to (24/09/2026)
- A card's translations follow it when it moves, instead of being dropped (24/09/2026)
- The calculator's highlighted figure reads `--primary-ink` (24/09/2026)

## v1.33.1

Image:Zoom builds its enlarged image on first opening

### UiBundle

- `Image:Zoom` renders an empty `<dialog>`, no longer an `<img>` without a src (24/09/2026)
- The `imageZoom` controller creates the enlarged image on first opening, with the picture's alt (24/09/2026)
- The `image` target of `imageZoom` is removed (24/09/2026)

## v1.33.0

Every public page served from the cache reads its own row and little else

### ConfigBundle

- **`url_metadata()` reads the table through the cache**: only the path => id map is kept, under `UrlMetadataResolver::CACHE_TAG`, so an url with no row costs no query and one with a row a lookup by id (23/09/2026)
- `CacheTagListener` empties that tag when an `UrlMetadata` is written or removed, once per flush - a `{% cache %}` fragment printing `url_metadata()` carries the same tag (23/09/2026)
- **`RedirectSubscriber` reads the redirects through the cache**, every row under `RedirectSubscriber::CACHE_TAG`, emptied by `CacheTagListener` - a page no longer costs a `site_redirect` query (23/09/2026)
- `RedirectRepository::findCandidatesForPath()` is removed, the subscriber filtering the cached rows itself (23/09/2026)
- An exact redirect matches its path whatever the case, as the SQL lookup did (23/09/2026)
- **`LinkableRouteCacheTagsInterface`**: a route provider listing its own rows declares the tags its bundle empties when one is saved, and `LinkableRouteRegistry` keeps its entries in the cache under them; `cacheTags()` hands them to a menu item pointing at one (23/09/2026)
- Guided projects `config-redirect` and `config-messenger-failed`, the failed messages' buttons carrying `data-messenger-*` markers (23/09/2026)

### UiBundle

- `site_random_media()` keeps the ids of the role cached under `media_roles` and draws among them in PHP, `BlockCacheInvalidationListener` emptying it with `media_singletons` on any media saved, one leaving its role included (23/09/2026)
- `MediaRepository::findRandomByRole()` gives way to `findIdsByRole()` (23/09/2026)
- An item drawn by its source's own `itemTemplate` goes through the entry cache like any other, included by `CollectionItem.html.twig` and keyed on the template too; a source naming a template declares the tag its entity invalidates (23/09/2026)
- An item with no slug is keyed on its `data["id"]`, so a review has its entry (23/09/2026)
- `CollectionRuntime` no longer takes the Twig environment (23/09/2026)
- `Paginator::paginateSlice()` hands over a page and a total read in SQL, `paginate()` cutting an array through it (23/09/2026)
- **`render_owned_blocks()`** renders an owner's whole run of blocks (a page, a product sheet) as one cache entry, tagged with every block's tags and the owner's (`OwnedBlocksExtension::ownerTag()`): a hit reads neither the blocks, their medias nor their slots. Live for an editor and in a preview (23/09/2026)
- `OwnedBlocksCacheListener` empties an owner's tag when a block is added, removed or moved, the join table being the one trace of it (23/09/2026)
- `BlockRepository::preloadTree()` reads a run of blocks with their medias and their slots, `BlockExtension::renderNested()` lays the nonce and the links on a run stored whole (23/09/2026)
- A random `collection` renders its whole source once and keeps the html under the source's tags, the draw made in PHP at each render (23/09/2026)
- `RatingCacheListener` empties `ui_rating_cache_tag(type, id)` and `ui_rating_type_cache_tag(type)` on any vote, so a fragment printing an average can be cached (23/09/2026)
- `AiSearchChunkRepository::currentVersion()` is cached, emptied by `replaceAll()` - the search asked it three times per page (23/09/2026)
- **Requires `twig/cache-extra` and `twig/extra-bundle`**, for `{% cache %}`; `TwigCachePoolPass` points its `twig.cache` pool at `cache.app.taggable`, so every tag a bundle empties reaches the fragments too (23/09/2026)
- `SocialContentSourceInterface` and its `SocialContent` hand the contents to post to SocialBundle's scheduled publication (23/09/2026)
- **A calculator given an action is sent**, protected, timed, rate-limited and flashed like any Form; `FormController::isComputeOnly()` keeps the compute-only path for one with no action (23/09/2026)
- `Calculator.html.twig` wraps a submittable calculator in a `<form class="ui-calculator-form">` set to `display: contents`, its button under both columns (`.ui-calculator-submit`); the button and its notes are the `_submit.html.twig` partial, the flashes `_flashes.html.twig`, both shared with `Form.html.twig` (23/09/2026)
- `calculator.js` sends `ui_form_compute` the number, range and select controls alone (`COMPUTED`), a name, an email or a message never riding the query string (23/09/2026)
- `SendEmailFormAction` writes a choice by its option's label rather than its value, and appends a calculator's visible results to the fields, through an optional `ExpressionEvaluator` (23/09/2026)
- Added tests for a submittable calculator in `FormControllerTest`, `SendEmailFormActionTest`, `CalculatorOutputsFirstTest` and `CalculatorControllerAssetsTest` (23/09/2026)
- **A calculator keeps the number format of its page**: `ui_form_compute` becomes `/form/{name}/compute/{_locale}`, the template passing the page's language (23/09/2026)
- A checkbox's row is matched by its direct child in `_forms.scss`, the wrapper of a calculator's fields being laid out on one reversed line otherwise (23/09/2026)
- The `ui-calculator` guided project walks the action field, and its texts no longer say a calculator is never sent (23/09/2026)

## v1.32.2

The (AI) mention follows the name the site gave its assistant

### UiBundle

- `label.ai_search_badge` takes the assistant's name as `%name%`, the `(AI)` mention following it whatever the site named it (22/09/2026)
- `label.ai_search_assistant` holds "Donovan", the name the badge carries when `ui-ai-assistant-site-label` is empty (22/09/2026)

## v1.32.1

The site names its assistant, and its button takes its colour

### UiBundle

- **`ui-ai-assistant-site-label` names the assistant the search badge shows**, "Donovan (AI)" when a site named none (22/09/2026)
- The search badge carries a robot rather than a spark (22/09/2026)
- The search's button is painted with the site's own colour instead of the library's blue (22/09/2026)

## v1.32.0

A visitor asks the site, and the site answers from its own pages

### UiBundle

- **An `ai_search` block lets a visitor ask a question about the site**, answered by the site's own LLM from the site's own pages, with links to the pages it read (22/09/2026) **See [UPGRADE.md](UPGRADE.md)**
- `AiSearchIndexer` reads the titled urls of every sitemap provider as an anonymous visitor, and keeps their text as passages in `site_ai_search_chunk` (22/09/2026)
- `AiSearchPageReader` keeps a page's `<main>` text, leaving out the menus, header, footer, forms and anything marked `data-ai-search-ignore` (22/09/2026)
- The passages are found with a MariaDB `FULLTEXT` index, which needs no `VECTOR` type (22/09/2026)
- `AiSiteSearch` serves a question already asked against the same index from `site_ai_search_answer`, and never calls the model when no passage is close (22/09/2026)
- The links shown come from the index alone, the model only naming the passages it used (22/09/2026)
- `AiSearchController` answers `POST /ai-search`, same-origin json only, limited per caller (`ui_ai_search`) and for the whole site (`ui_ai_search_site`) (22/09/2026)
- `c975l:ui:ai-search:index` purges the answers past `ui-ai-assistant-site-retention-days`, even with the search off, then rebuilds the index, scheduled nightly by `UiMaintenanceTaskProvider` (22/09/2026)
- `ui-ai-assistant-site-provider`, `-base-uri`, `-model` and `-retention-days` join the site assistant's key (22/09/2026)
- `AbstractAiProviderClient` holds the provider call `AiRephraseClient` and `AiSiteSearchClient` share (22/09/2026)
- `AiUsage` gains a `feature` column, each feature counting its spend and its failures on its own row (22/09/2026)
- `AiAlertProvider` warns when the last site search failed (22/09/2026)
- `SameOriginRequest` is the one same-origin check of the rating, favorite and site search routes (22/09/2026)
- **The layout places the site search in a dialog on every page** once it is configured, opened by `AiSearch:Trigger` (SiteBundle's navbar carries it) or by Ctrl/Cmd+K - no block to add (22/09/2026)
- `_search.html.twig` is the one search markup the block and the dialog share (22/09/2026)
- A question is matched on the stems of its words (`AiSearchChunkRepository::booleanQuery()`, BOOLEAN MODE), "contacter" finding the "Contact" page (22/09/2026)
- `AiSearchCardProviderInterface` lets a bundle draw a source as its own card (a product with its price and basket button), rendered live on each answer and taken out of the plain links (22/09/2026)
- `c975l:content-loaded` has `controllers.js` register the lazy controllers of markup injected after the load (22/09/2026)
- `LegalPlaceholderCacheListener` invalidates a rendered legal model when one of the four site search entries changes (22/09/2026)
- The block offers up to four suggested questions, asked in one click, and shows its answer as a card with the pages it read (22/09/2026)
- `AiSearchAnswerCrudController` lists what visitors asked, filterable on what found nothing, in the sidebar once the search is configured (22/09/2026)
- The privacy policy model gains a "site search" section, shown once the search is configured, stating the retention (22/09/2026)
- A question is searched in the locale of the page it was asked on, checked against the site's locales (22/09/2026)
- `AiSiteSearch::retentionDays()` is the one reading of the retention, applied by the purge and printed by the privacy policy (22/09/2026)
- The same question asked twice at once, or the month's first two AI calls, no longer answer 500 (22/09/2026)
- `ui-ai-search-setup` and `ui-ai-search-answers` guided projects walk the search's settings and the questions it could not answer (22/09/2026)
- `label.block_ai_search*` and `label.ai_search_*` in the three locales (22/09/2026)

## v1.31.1

A poster-sized PDF saves again, and PDFs upload several at once

### UiBundle

- `ui-ai-assistant-site-api-key` is declared as a sensitive config row for the upcoming site assistant (22/09/2026)
- The rephrasing config labels read `Donovan (Rephrasing)` rather than `Donovan (Site)` (22/09/2026)
- A PDF's thumbnail is rendered at a resolution fitted to its page size instead of a fixed 300 dpi (22/09/2026)
- A poster-sized PDF no longer runs GD out of memory on save (22/09/2026)
- `document_download` takes several PDFs in one go, each card named after its file (22/09/2026)

## v1.31.0

Agent skills reach the project that installed them

### The package

- `symfony/validator` is required explicitly rather than relied on through another package (21/09/2026)

### ConfigBundle

- `c975l:skills:install` links the agent skills every registered bundle ships into `.claude/skills/` (21/09/2026)
- `SkillsInstaller` links rather than copies (21/09/2026)
- It reads the kernel's whole bundle list, picking up any bundle shipping `skills/<name>/SKILL.md` (21/09/2026)
- A directory of the site's own carrying the name of a shipped skill is left untouched and reported (21/09/2026)
- The links of a skill no bundle ships anymore are deleted (21/09/2026)
- `c975l-management` states that the dashboard's `configureMenuItems()` belongs to this bundle, a contribution being a `MenuProviderInterface` (21/09/2026)
- `c975l-operations` lists `c975l:skills:install` and rules out EasyAdmin's own installer beside it (21/09/2026)
- `SkillsTest` also checks the `deprecations` and `skills` command names a skill quotes (21/09/2026)

### UiBundle

- **The layout places PaymentBundle's basket bar once on every page**, through an `include` with `ignore_missing`: no site layout has to add it anymore (21/09/2026) **See [UPGRADE.md](UPGRADE.md)**
- The `Image:Zoom` wrapper is a `<div>` rather than a `<span>` (21/09/2026)
- `c975l-ui-assets` states that the layout places the basket bar once (21/09/2026)

## v1.30.3

A back office seen through a lower role, and edit pencils on entities

### ConfigBundle

- `UrlMetadataImportProvider` builds an imported og-image with `BlockDataImporter::buildOgImage()`, keeping the current one when refused (12/09/2026)
- A `site-role-contributor` setting, `ROLE_CONTRIBUTOR` by default, opens the back-office floor alone (12/09/2026)
- `user-roles-available` offers `ROLE_CONTRIBUTOR` by default (12/09/2026)
- `RolePreview` lets an account see the site as a lower level, from a "View as" section of the user menu (12/09/2026)
- `RolePreviewRoleVoter` hands every `isGranted()` the previewed roles, through the site's `role_hierarchy` if any (12/09/2026)
- `RolePreviewRoleVoterPass` decorates whichever role voter the security configuration kept (12/09/2026)
- `RolePreviewController` starts and stops a preview through CSRF-checked links (12/09/2026)
- The `Security:RolePreviewBanner` component shows the previewed level and the way back (12/09/2026)
- The banner sits above the guided-project panel (12/09/2026)
- `config-user-role` and `config-role-preview` guided projects, in the three locales (12/09/2026)
- The `config-url-metadata` image step mentions the SVG conversion, description and narration (12/09/2026)

### UiBundle

- An SVG uploaded as the site-wide og-image is rasterized and stored as `og-image.webp` (12/09/2026)
- `Media::rasterizesSvg()` covers the two fixed icons and the og-image (12/09/2026)
- `FixedIconFormat` refuses an SVG og-image the server can't render (12/09/2026)
- `SvgRasterizer::rasterizeInPlace()` takes the rendering width (12/09/2026)
- A portrait SVG keeps the requested width instead of being fitted into a square (12/09/2026)
- `Media::markAsOgImage()` gives a Page's or a URL's own og-image the og-image width and conversion (12/09/2026)
- `OgImageType` marks its `Media` on submit and validates it with `FixedIconFormat` (12/09/2026)
- `UiMediaNamer` names a marked og-image `.webp` (12/09/2026)
- `SiteGraphicImportProvider` skips a file the conversion can't handle (12/09/2026)
- The media library's New action takes `site-role-editor` instead of `ROLE_SUPER_ADMIN` (12/09/2026)
- `label.site_graphic_file_help` names the og-image and the SVG conversion in the three locales (12/09/2026)
- The `ui-site-graphic` file step mentions the SVG conversion, description and narration (12/09/2026)
- The block edit button is clamped below `--scroll-offset` rather than the viewport top (12/09/2026)
- `BlockDataImporter` takes a `ValidatorInterface` (12/09/2026) [BC-Break]
- `BlockDataImporter::buildOgImage()` marks and validates an imported og-image, null when refused (12/09/2026)
- `entity_edit_url()` and `entity_edit_pattern()` give an editor the back-office form of a public entity (12/09/2026)
- The `Edit:Entity` component wraps a public fiche in the block edit pencil (12/09/2026)
- The `edit-pencils` controller turns `data-edit-entity` and `data-edit-field` marks into edit urls (12/09/2026)
- The layout mounts the entity pencils for editors, and the role preview banner (12/09/2026)
- A `ui-media-add` guided project walks adding an image to the library, in the three locales (12/09/2026)
- The `ui-media` opening step mentions an image added straight into the library (12/09/2026)

## v1.30.2

A map lists its places in a picker, and a lone photo keeps its credit

### ConfigBundle

- `controllers-admin.js` joins the page's one Stimulus application (12/09/2026)

### UiBundle

- `controllers.js` and `controllers-admin.js` join one Stimulus application per page, `live` no longer built once per barrel (12/09/2026)
- A favicon or apple-touch-icon is fitted whole inside its square instead of being cropped (12/09/2026)
- That padding is transparent on the favicon and opaque white on the apple-touch-icon (12/09/2026)
- An undersized icon upload is carried to the role's full size (12/09/2026)
- The map block takes a `list` option, `select` handing its places to a picker (12/09/2026)
- Picking a place brings the map onto its marker and opens its popup, in both providers (12/09/2026)
- The picker's first option frames every place again (12/09/2026)
- A place picked before the library arrives is found once the map draws (12/09/2026)
- The canvas and the picker take their room before the library loads, so the page no longer reflows (12/09/2026)
- A map that never draws keeps the written-out list (12/09/2026)
- The opening view is framed without animation, ending an uncaught `transitionend` error on leaving the page (12/09/2026)
- `.ui-map` opens its own stacking context, Leaflet's controls no longer drawn over a sticky header (12/09/2026)
- `.ui-map` takes `scroll-margin-top: var(--scroll-offset, 80px)` (12/09/2026)
- A printed map block shows its written-out list rather than the picker (12/09/2026)
- `--ui-map-select-background` and `--ui-map-select-color` join the scaffolded theme (12/09/2026)
- `label.map_choose_place`, `label.map_list`, `label.map_list_full` and `label.map_list_select` in the three locales (12/09/2026)
- The `Slider` draws a single media's credits and rights notice (12/09/2026)
- `.slider-single-media` gives those mentions a box sized to the media (12/09/2026)
- `DrawableMediaInterface` declares `getCredits()` and `isRightsReserved()` (12/09/2026) [BC-Break]
- A kind a context no longer offers is warned about in that context's own terms, the columns wording kept for `flex_columns_slot` (12/09/2026)
- `label.block_kind_legacy_context_help` and `label.slots_legacy_context_help` in the three locales (12/09/2026)

## v1.30.1

A page's two scroll buttons share one corner, and a test suite is no longer refused by its own limit

### The package

- **PHP Mess Detector is gone from the gate**, its PDepend parser reading neither `new Foo()->method()` nor 6% of the files (12/09/2026)
- `phpmd.xml.dist`, the `mess` script and the tool in the CI go with it (12/09/2026)
- Its `export-ignore` line and the `.phpmd-report.log` ignore go too (12/09/2026)
- The 11 `@SuppressWarnings(PHPMD.*)` markers are removed, five docblocks becoming a plain comment (12/09/2026)
- `var_dump`, `print_r`, `exit`, `die` and `eval` move into `phpcs.xml.dist`, the only findings it alone caught (12/09/2026)
- Both PHPStan configs drop the `phpDoc.parseError` exception those markers needed (12/09/2026)
- `rector.php` no longer skips `UiBundle/src/Testing/JsCase.php`, the exclusion having been PDepend's (12/09/2026)

### ConfigBundle

- The front limiter takes the `no_limit` policy under `test` (12/09/2026)
- The listener stays wired there, only the refusal disappearing (12/09/2026)

### UiBundle

- The four limiters the bundle prepends take the `no_limit` policy under `test` (12/09/2026)
- `a.pullDown` moves to the bottom-right corner, stacked under `a.backTop` (12/09/2026)
- `--back-pull-color`, `--back-pull-opacity` and `--back-pull-size` retune the two buttons (12/09/2026)
- `--back-pull-background-color-hover` defaults to `#9c9fa3` rather than `#90ee90` (12/09/2026)
- The arrow is an inline svg painted in `currentColor`, and the two `public/images/*.png` are gone (12/09/2026)
- The resting opacity is `0.7`, the arrow reaching 3:1 against its own disc (12/09/2026)
- `:focus-visible` lifts the dimming as `:hover` does (12/09/2026)
- The buttons are laid out with `display: flex`, centring the arrow (12/09/2026)

## v1.30.0

A site refuses a caller asking for too much, and stops counting its own probes

### ConfigBundle

- `site-rate-limit` refuses a caller past 60 requests in 10 seconds, answered with a 429 and a `Retry-After` (12/09/2026)
- `RateLimitListener` runs at priority 200, above the session, so a refusal costs no database connection (12/09/2026)
- One budget per address, IPv6 counted on its `/64` (12/09/2026)
- The back office, `/login`, `/status/report`, the dev tools and the asset paths never count (12/09/2026)
- The limiter and its own filesystem cache pool are prepended by the bundle, an install declaring nothing (12/09/2026)
- `Service\HealthCheck` holds the one `User-Agent` every client probing a site sends (12/09/2026)
- Five probe clients that sent none now do, so a run is no longer counted against the site it measures (12/09/2026)
- `HealthCheckUserAgentTest` sweeps `src/Service/` for a request issued without it (12/09/2026)
- `HealthCheckRunProgress::isRunning()` refuses a second run queued by the same administrator (12/09/2026)
- The `config-settings` guided project closes on what a system setting changes for the visitor (12/09/2026)

### UiBundle

- `collection` carries the optional `background` field, painting a row of items as a colored flat (12/09/2026)
- `cta_band` carries it too, the band no longer having to be wrapped in a container to be set apart (12/09/2026)
- `Collection:Grid` and `Cta:Band` pass the prop through to `.section--bg-*`, matched and never interpolated (12/09/2026)
- Both pad their bottom edge when painted, the two kinds otherwise stating a top step only (12/09/2026)
- Unset keeps meaning "no flat": every block of either kind saved before the field renders unchanged (12/09/2026)
- `<twig:c975LUi:Map:Map>` draws a point carrying an `icon` url with that image, in both providers (12/09/2026)
- `Contract\DrawableMediaInterface` declares what a component reads off a media to draw it, every value optional (12/09/2026)
- `Media` implements it, unchanged - it already answered all seven (12/09/2026)
- `DrawableMediaInterfaceTest` reads the three components back, so the contract and what they name cannot drift apart (12/09/2026)
- A point naming no `icon` keeps the pin `sass/_map.scss` draws, unchanged (12/09/2026)
- `MapExtension::points()` gains its own tests, which it had none of (12/09/2026)
- `L.icon` declared in `config/vendor-assets.json`, the api this bundle calls on Leaflet (12/09/2026)

## v1.29.3

A reserved PDF shows members its thumbnail and others a lock

### UiBundle

- A PDF reserved to members gets its thumbnail next to it under `private/` (11/09/2026)
- `MediaMembersOnlyListener` moves the thumbnail along with its PDF (11/09/2026)
- `ui_media_thumbnail` route serves that thumbnail to members and `document-locked.svg` to anybody else (11/09/2026)
- `document_thumbnail_url()` Twig function, used by the `document_download` block and the media library (11/09/2026)
- `PdfThumbnailHealthCheckProvider` looks a reserved document's thumbnail up under `private/` (11/09/2026)
- `VichPdfThumbnailListener::toWebpPath()` ignores the extension's case (11/09/2026)
- The `ui-media` guided project gains a step on the members-only box (11/09/2026)
- `BlockRemovalListener` skips uninitialized owner proxies instead of loading them (11/09/2026)
- A reference to a deleted owner no longer aborts the flush (11/09/2026)

## v1.29.2

A block group's link buttons sit together

### UiBundle

- `.blocks-group > .btn` drops the horizontal auto margins, so a group's inline buttons no longer spread across its width (11/09/2026)
- `ButtonRowLayoutTest` checks that rule in both compiled sheets (11/09/2026)

## v1.29.1

A --primary fill writes a primary button's ink

### UiBundle

- An unaccented card's header band writes `var(--button-color)` in place of a stated `#fff` (11/09/2026)
- Its icon follows `--button-icon-invert` the same way (11/09/2026)
- The paginator's current page chip writes `var(--button-color)` in place of a stated `#fff` (11/09/2026)
- The eight dark accent hues state `--card-accent-color: #fff` and `--card-accent-invert: 1` themselves (11/09/2026)

## v1.29.0

A PDF can be reserved to signed-in members

### The package

- **`doctrine/orm` moves from `^3.6` to `^3.7`**, which deprecates `'ASC'`/`'DESC'` in favor of `\SortDirection` (11/09/2026)
- `\SortDirection` comes from `symfony/polyfill-php86`, which ORM 3.7 requires itself (11/09/2026)
- `phpunit.xml.dist` sets `DOCTRINE_DEPRECATIONS=trigger`, so the suite fails on Doctrine's deprecations (11/09/2026)
- `phpstan/phpstan` and `phpstan/phpstan-deprecation-rules` join `require-dev` (11/09/2026)
- Both PHPStan configs include the deprecation rules (11/09/2026)
- The CI and `bin/ci.sh` no longer install PHPStan on their own (11/09/2026)
- Tests call `expectExceptionMessageIsOrContains()`, PHPUnit deprecating `expectExceptionMessage()` (11/09/2026)

### ConfigBundle

- `ConfigRepository` and `HealthCheckResultRepository` order by `\SortDirection` (11/09/2026)

### UiBundle

- **A PDF media can be reserved to signed-in members** through a new `membersOnly` switch on the upload form and the media screen (11/09/2026) [DB-Migration]
- Its file leaves `public/` for `private/`, served by `MediaController` on `/media/{id}` behind `MediaVoter` (11/09/2026)
- `MediaMembersOnlyListener` moves the stored file when the box changes without a new upload (11/09/2026)
- `MediaFileRemoveListener` finds a replaced file where the old flag put it (11/09/2026)
- No thumbnail is made of such a document, and a leftover one is removed (11/09/2026)
- The media screen links such a document through its route, with no thumbnail (11/09/2026)
- The flag is ignored on an image, whose size variants would stay in `public/` (11/09/2026)
- `PrivateDirectory::resolve()` tells the file listeners and the media files check where a file lives (11/09/2026)
- New `media_url()` Twig function, used by the `document_download` block instead of `vich_uploader_asset()` (11/09/2026)
- **A cached `Block` or `Media` no longer loads its user**: `__serialize()` leaves it out, which threw once that account was deleted (11/09/2026)
- `FavoriteRepository`, `FontRepository`, `MediaRepository`, `ReviewRepository` and `SiteGraphicExportProvider` order by `\SortDirection` (11/09/2026)
- `#[ORM\OrderBy]` on `Block`, `EmailTemplate` and `Form` takes `\SortDirection` (11/09/2026)
- The README and the `c975l-blocks` skill show the same attribute (11/09/2026)
- `DompdfGenerator` no longer calls the deprecated `setIsHtml5ParserEnabled()` (11/09/2026)
- The README and the `c975l-media` skill document the PDFs reserved to members (11/09/2026)

## v1.28.2

The status report carries each error row's checker messages

### ConfigBundle

- **`/status/report` carries each error row's checker messages** under a new `errors` key (11/09/2026)
- Only `details.errors` travels, five messages at most, 200 characters each (11/09/2026)
- Warnings, benign lists and raw payloads stay on the site (11/09/2026)
- A site not updated yet sends no `errors` key, so existing receivers keep working (11/09/2026)
- `StatusReportBuilderTest` covers the cap, the cut and the payload left behind (11/09/2026)

## v1.28.1

Customized scaffold files are reported once per change

### ConfigBundle

- **`c975l:scaffold:install` no longer reports a customized file whose scaffold still ships its recorded base** (11/09/2026)
- `c975l:scaffold:diff --acknowledge` silences that warning too, not only the diff (11/09/2026)
- `--force` still takes such a file, backing it up into `existingFiles/` (11/09/2026)
- The warning points at `c975l:scaffold:diff` and `--acknowledge` (11/09/2026)
- `c975l:scaffold:diff` no longer lists the files whose scaffold never moved (11/09/2026)

## v1.28.0

A site says its content, its urls and its links in every language

### UiBundle

- **The repeated texts a block holds as json are translatable**, declared as `cards[].title` beside the plain keys (10/09/2026)
- Five kinds say so: a FAQ's questions and answers, a features grid's cards, a process's steps, a feature bar's items, a map point's label and text (10/09/2026)
- `BlockRegistry::getTranslatableCollections()` reads them apart, `getTranslatable()` keeping the contract its six callers know (10/09/2026)
- `ContentTranslator::expand()` names one field per entry the data really holds, so an entry deleted in the writing language is never brought back in another (10/09/2026)
- A language screen renders those collections with their prose alone - an icon, a link, a pair of coordinates say the same thing everywhere (10/09/2026)
- A card reordered, removed or rewritten in the writing language drops its translations rather than leaving them on whatever took its place (10/09/2026)
- Compared on the words alone, so a rich text editor's re-serialisation is not read as a rewrite - saving a block without changing a thing kept every translation (10/09/2026)
- **A language screen offers neither Add nor Delete on such a collection**: a card added there was accepted and then dropped without a word, and one removed would have been removed from every language (10/09/2026)
- Those collections are pruned on `POST_SET_DATA`, a collection building its entries only once `data` has been given its own (10/09/2026)
- **The group of fields acting on every language is painted apart** in the back-office, `.form-fieldset.fieldset-all-languages` in `sass/management/_form-fields.scss` (10/09/2026)
- `BlockFocusUrl::build()` takes the extra query parameters the owning bundle adds to an edit screen - the language a page is being read in, which only that bundle names (10/09/2026)
- **A hero rotating through several medias states each one's `alt`**, where the layout used to print `alt="" aria-hidden="true"` on all of them whatever the field held (10/09/2026)
- The rule is the one the single image beside it already followed: a media left without an alt stays decorative, so a hero whose medias carry none renders exactly as before (10/09/2026)
- **A block's sub-form is loaded from under `/management`**, `ui_block_data_form` keeping its name: it came back in the front's language once the back office kept one of its own, and sat outside the rule a site puts on its back office (11/09/2026)
- The form parcours reopens the form before pointing at its language tabs, and only on a site declaring several languages (11/09/2026)
- `ContentTranslator::read()` reads a value under a name `expand()` gave, what SiteBundle's menu screen and its health check both need (11/09/2026)
- **`TranslationPurgeListener` purges for real**, the id read on `preRemove`: Doctrine nulls it before `postRemove`, so a removed row always left its translations behind (11/09/2026)

### UiBundle - internal links follow the language being read

- **A link stored in a block is read in the language the page around it is read in**, `InternalLinkLocalizerInterface` and its registry letting each bundle rewrite the urls it owns (10/09/2026)
- Applied to the html a block renders rather than to the keys named "url": a link is as often a word inside a rich text as a field of its own, and a portfolio card's target is read off a row rather than off the data (11/09/2026)
- Outside the render cache, at the outermost render like the nonce: an entry keyed on the block alone went on sending a visitor to the old language of a page that had since gained or lost one (11/09/2026)
- Chained rather than first-wins, a rich text holding links of several bundles at once (10/09/2026)
- A site with no localizer registered - one declaring a single language above all - leaves every link exactly as it was stored (10/09/2026)

### ConfigBundle

- **The back office keeps a language of its own**, `LocaleListener::SESSION_KEY_MANAGEMENT` beside the front's (10/09/2026)
- One key for both had the back office change language behind an editor the moment they clicked a flag on the front (10/09/2026)
- `DashboardController::ROUTE_PATH` names the back office once, read by `LocaleListener` and `MaintenanceListener` rather than spelt again in each (10/09/2026)
- `DashboardController::isManagementPath()` draws the frontier the constant alone did not, a front route named `/management-de-projet` staying a front route (10/09/2026)
- **The settings parcours saves the value before a language tab is picked**, a tab reloading the screen with nothing warning of what is left unsaved (11/09/2026)
- Its language steps are offered on a site declaring several languages alone, `ConfigGuidedProjectProvider` reading `SiteLocales` (11/09/2026)
- **`ConfigTranslationPurgeListener` purges for real**, the id read on `preRemove`: Doctrine nulls it before `postRemove`, so a pruned setting always left its translations behind (11/09/2026)

### ConfigBundle - what a bundle needs to answer both "/shop" and "/en/shop"

- **`c975l_config.locales_pattern` moved here from SiteBundle**: ShopBundle requires this bundle and not that one, and needs the very same string in its own route requirements (10/09/2026)
- **`LocalizedRouteNegotiator` holds the three rules a controller answering both urls needs**: refuse a language the thing says nothing in, move a visitor who asked for one, vary a bare url on `Accept-Language` (10/09/2026)
- The languages are passed in rather than read off an entity, what a page, a book and a product have in common being the list and not how it is arrived at (10/09/2026)
- **A linkable route says in `locales` which languages it answers in**, so a menu item pointing at one is written in the language being read only where that language really answers (10/09/2026)
- Left out, the entry is localised whenever a twin exists, the `null` the registry fills in saying the provider did not answer (10/09/2026)
- **`localized_path()` reads a template's own links in the language being read**, the one thing an InternalLinkLocalizer cannot reach (10/09/2026)
- A sort link, a filter and a "see the basket" button all say `path('shop_index')`, and on "/en/shop" every one of them sent the visitor back into the writing language (10/09/2026)
- `LocalizedUrlGenerator` holds that rule once: try the localised twin, fall back on the bare url (10/09/2026)
- It takes the languages the target answers in, so a row not translated yet keeps its bare url rather than being written as one that 404s (10/09/2026)
- **`screen_languages()` is the language menu of a screen with no `Page` behind it**: a shop listing, a product sheet, a basket had no way to say they answer in every language (10/09/2026)
- Each url is the bare one carrying `?_locale=xx`, never the localised url itself: it is the query `LocaleListener` reads to keep the choice for the rest of the visit (10/09/2026)
- A screen answered in one language alone - a back-office url, an endpoint, a token url - offers nothing, and so does a single-language site (10/09/2026)
- **`ContentLocaleScreen` is the plumbing behind "the same edit screen, opened on another language"**: the `?contenu=xx` parameter, the tabs, and the hand-over of what was typed (10/09/2026)
- `@c975LConfig/management/_content_locale_tabs.html.twig` renders those tabs, and nothing at all on a site declaring a single language (10/09/2026)
- The settings and the forms screens draw their tabs through that partial rather than each carrying a copy, `data-content-locales` replacing `data-config-content-locales` (10/09/2026)
- The `config-settings` guided project says how a named setting is written in another language, a step it walked past until now (10/09/2026)
- Held here rather than in each CRUD controller: a product, a category, a campaign and a page all open their language screen the same way, and only what is written on it differs (10/09/2026)
- The settings and the forms screens are its only callers so far, a CRUD carrying page-specific extras being the natural next step (10/09/2026)

### UiBundle - a language is named as a label names it, and a demo dataset speaks every language the site declares

- **`language_name` says a language in its own words the way a menu entry does**, where Twig's `locale_name` gives Intl's lowercase form, right inside a sentence and wrong alone on a tab (10/09/2026)
- Only the first letter is touched, so "English" is untouched and a script without case is given back as it came (10/09/2026)
- The language menu and both language-screen tab strips read it; the sentences that name a language inside them - "Translate into %language%" - keep `locale_name`, which is right there (10/09/2026)
- **`section_cards` and `flex_columns` say their eyebrow and their title are translatable**, where they said nothing at all: both take them from `AbstractSectionHeadContainerType`, and an inherited field was as invisible to the declaration as to whoever wrote it (10/09/2026)
- **Every language file of a domain is checked against the one the bundle is written in**, `CatalogueCompletenessCase` catching the three ways a catalogue drifts: a key added without its translations, a translation left blank, a key renamed on one side only - Symfony's own fallback makes all three silent, which is what lets them live for months (10/09/2026)
- It is what keeps the promise this ecosystem makes about languages: adding one is adding its file, and nothing else (10/09/2026)
- **`DemoFixtureTranslator` seeds a demo dataset in every language the site declares**, taken from the very catalogues it was seeded from (10/09/2026)
- A sample catalog holds translation keys rather than prose, and the same key read in another language is that row's translation - already written, proofread and shipped with the bundle (10/09/2026)
- Two passes, a translation naming its owner by identifier: a provider stages its rows as it builds them and yields them through `DemoFixtureLinkerInterface` once the first pass is flushed (10/09/2026)
- A catalogue saying nothing in a language writes nothing: an untranslated row is what a reader already sees (10/09/2026)
- Not shared, so what one bundle stages is never yielded by another's linker - which would record those rows under the wrong bundle and take them back with it (10/09/2026)
- It takes what the provider wrapped the words in, so a block holding its prose as `<div>...</div>` stores its translation the same way - the same words outside their box read as another text to whatever compares the two (10/09/2026)

### UiBundle - a file served from behind a firewall opens in the browser

- **`asset_file` (`/asset/{file}`) joins `download_file`** on `DownloadController`: the same file from `public/`, opened in place rather than saved, behind whatever `access_control` rule the site sets (10/09/2026)
- It opens a media or a pdf and nothing else, read off the content: an `.htaccess`, an `index.php` or a `.user.ini` the web server itself refuses answers a 404 (11/09/2026)
- Comes from the private genealogy site, which had written it for itself after SiteBundle 7 dropped the route it used to carry (10/09/2026)
- Its requirement takes any file name, so the action refuses any path holding a `..` segment, read off the path as asked for rather than off `realpath()` (10/09/2026)
- Its response is `private` and carries `AbstractSessionListener::NO_AUTO_CACHE_CONTROL_HEADER`, so its hour survives a request with a session; `download_file` keeps its public caching untouched (10/09/2026)

## v1.27.0

The texts a media carries are translated like any other prose

### UiBundle

- **A media's `label`, `description` and `alt` are translatable**, `Translation::OWNER_MEDIA` joining the three owner types already stored (10/09/2026)
- `MediaTranslator` reads and writes them, on the exact pattern of `PageTranslator` and `FormTranslator` (10/09/2026)
- `Media` carries what the language being rendered says as an unmapped overlay, `getLabel()`/`getDescription()`/`getAlt()` preferring it (10/09/2026)
- The overlay is never persisted, Doctrine computing its changeset from the mapped properties, and the templates go on saying `media.label` (10/09/2026)
- `Media::getUntranslated()` hands back the text the row itself holds, which is both the thing to translate and what tells an untouched field from a written one (10/09/2026)
- **A language screen now offers each media's texts**, one `MediaTranslationType` sub-form per media (10/09/2026)
- Named `mediaTranslation_<id>`, so it never crosses the `medias` collection's own add/remove choreography (10/09/2026)
- Only the fields the media says something in are offered: no source text, no msgid, no empty box (10/09/2026)
- The file, its link, its credits and its dimensions stay off a language screen, a media being the same media in every language (10/09/2026)
- `ContentTranslator::preloadBlocks()` collects the medias of the tree it already walks, so a grid of a dozen cards costs one query rather than a dozen (10/09/2026)
- A `mediaTranslationsRendered` marker gates the staging, on the same guard as `slotsRendered` (10/09/2026)
- Without it an unrendered child, submitted as null, would take the translations away on every save (10/09/2026)
- `BlockCacheInvalidationListener` resolves a `ui_media` translation to the block its media hangs from (10/09/2026)
- Nothing else would reach that entry: a language screen changes no mapped property of the block, and the render cache never expires (10/09/2026)
- `Block::getMedia()`, the Twig alias, gains the generic annotation `getMedias()` already carried (10/09/2026)
- `MediaTranslator::apply()` and `preload()` return before touching the collection on a single-language site, leaving the Doctrine proxy behind it uninitialised (10/09/2026)
- A language screen reads its medias' translations ahead as well, rather than one query per sub-form (10/09/2026)
- `MediaTranslationType` declares `media` as a required option rather than defaulting it to an impossible null (10/09/2026)
- The media translation sub-forms carry `data-media-translation`, for a guided step to point at (10/09/2026)

## v1.26.5

The language fragment nobody has included since 2018 goes

### UiBundle

- `templates/fragments/navbarLanguagesDropdownMenu.html.twig` is removed, nothing having included it since 2018 (10/09/2026)
- It read a `languagesAlt` variable nothing sets any more, and was written against Bootstrap 3's `data-toggle` dropdowns (10/09/2026)
- The bar's language menu is SiteBundle's `General:Languages` component (10/09/2026)

## v1.26.4

A label's grey is mixed out of the palette instead of stated

### UiBundle

- `--label-color` is mixed out of `--text` and `--background` rather than held as `#808080`, which followed neither a site's palette nor its dark mode (09/09/2026)
- The scaffolded `themes/ui.css` shows that value as the one in force (09/09/2026)
- The email `.text-muted` states its grey instead, `resolve_css_variables` mixing that token against the admin's palette and a message keeping a fixed white (09/09/2026)
- `EmailStylesheetTest` refuses a themed color on `.text-muted` the way it already does on the blanket rule (09/09/2026)
- The compiled email stylesheet catches up with `--card-width-portrait` and `--card-portrait-media-max-width` (09/09/2026)
- The `c975l-ui-assets` skill and the README state that an email rule states its color rather than reading a palette-derived token (09/09/2026)

## v1.26.3

A colored flat is parted from the block above it

### UiBundle

- A block standing above a colored flat pads its bottom edge, the flat's own top step being painted inside its color (09/09/2026)
- A band above a flat is left out of that step, two bands being meant to touch (09/09/2026)
- That step names `.block-animation` and `.block-editable` on both ends of the pair, both being `display: contents` (09/09/2026)
- The step is written as two relative selectors inside one `:has()`, a `:has()` not being nestable inside another (09/09/2026)
- `SectionRhythmTest` locks that step, its exclusions and refuses any nested `:has()` in the compiled sheet (09/09/2026)
- The `c975l-ui-assets` skill names the nested `:has()` and the two `display: contents` wrappers (09/09/2026)
- The README states the step a flat makes the block above it carry (09/09/2026)

## v1.26.2

A lost tab no longer takes the rest of the run with it

### UiBundle

- `JsCase` runs a scenario again on a tab of its own when the run's tab is destroyed under it - a Chrome upgraded mid-suite, a renderer taken for its memory - where every scenario left answered "The session is destroyed" without ever running (09/09/2026)
- The docroot and its server are made once and kept across that reopening, the bundles already published being named under that docroot alone (09/09/2026)
- The docroot is published only once its server answers, so a `serve()` that throws is attempted again instead of sending every later test to port 0 (09/09/2026)
- The run's page is shared only once fully set up, a half-built one no longer being handed to every scenario left (09/09/2026)
- **New `JsCase::tab()`**, the run's tab reachable by a test describing the harness itself (09/09/2026)
- New `JsCaseRecoveryTest`, which destroys the run's tab and asserts the next scenario still answers (09/09/2026)
- `serve()` and a new `openPage()` are protected, the seam a test describing the harness needs to refuse a server or a page (09/09/2026)
- New `JsCaseGuardTest`, which refuses both and asserts an attempt that failed halfway left nothing shared for the run (09/09/2026)
- **New `c975l-js-testing` skill**, the harness documented for the coding agent of a bundle depending on this one (09/09/2026)
- `--form-width` is capped at its container, so a form dropped into a narrower column no longer runs over what stands beside it (09/09/2026)
- The harness's README says what a lost tab costs and what is replayed after one (09/09/2026)
- The README says `--form-width` is the measure a form is given when it has the page to itself (09/09/2026)

## v1.26.1

A grid of pictures drops its frames, and a click opens one over the page

### UiBundle

- **New `portfolio_grid` field "Presentation"** (`variant`): `plain` and `thumbnail` drop the card chrome, each file keeping the shape it was uploaded in (09/09/2026)
- `thumbnail` draws the grid on the listing gabarit ShopBundle gives its products, so covers, posters and products read at one size (09/09/2026)
- **New `portfolio_grid` field "Image zoom"** (`zoom`), one click opening the picture over the page through `<twig:c975LUi:Image:Zoom>` (09/09/2026)
- The zoom only fires on a project carrying no url, an outbound link winning over it - the two anchors cannot nest (09/09/2026)
- A project body holding neither title nor description is no longer drawn as padding under the picture (09/09/2026)
- `Image:Zoom` takes optional `width`/`height`, emitted on the `<img>` so a grid reserves its box (09/09/2026)
- `Image:Zoom` announces `label.enlarge_image` when the caller hands the same file twice, no high resolution being promised (09/09/2026)
- New `_page-sections.scss` rules for the two frameless variants, on the shared `$thumbnail-track` gabarit (09/09/2026)
- New `label.enlarge_image`, `label.image_zoom`, `label.image_zoom_help`, `label.variant_plain` and `label.variant_thumbnail` in the three locales (09/09/2026)
- The showcase's "Miniature" fixture attaches linkless projects, the variant demonstrating a zoom that fires on those alone (09/09/2026)
- `PortfolioLinkTargetTest` covers both branches of the zoom rule (09/09/2026)

### ConfigBundle

- **New optional `icon` key on `getMenuSection()`**, drawn beside a section's caption now that every section is a collapsible submenu (09/09/2026)
- A link naming no `target` is drawn inside its own provider's section, sorted among its menu entries - only a link leaving the admin goes to the shared "Liens" section (09/09/2026)
- `getOrderedMenus()` walks those internal links in place, so the guided tour follows the sidebar instead of sending the user back to the top (09/09/2026)
- A link never inherits its section's `tier`, which applies to `getMenus()` alone (09/09/2026)
- `MenuBuilder::leavesTheAdmin()` becomes public, `OnboardingStepBuilder` splitting the two kinds of link on the same rule (09/09/2026)

## v1.26.0

The high resolution of a picture opens over the page, from any bundle

### UiBundle

- **New component `<twig:c975LUi:Image:Zoom>`**, the picture whose high resolution opens over the page rather than on a page of its own (08/09/2026)
- A real `<a>` toward the file, a native `<dialog>` and the `imageZoom` controller, which assigns the heavy file's address on the first opening only (08/09/2026)
- It renders the `-highres.webp` that `VichMultiSizeImageInterface` and `VichImageResizeListener` already produced and nothing displayed (08/09/2026)
- The gesture leaves GalleryBundle, where no other bundle could reach it (08/09/2026)
- A modified click is let through, so Cmd/Ctrl/Maj+clic still opens the file in a new tab (09/09/2026)
- A `<dialog>` hoisted out of a `<p>` leaves the link working rather than dead (09/09/2026)
- `priority` defaults to eager, `:priority="false"` putting a zoom further down back to lazy (09/09/2026)
- New `_image-zoom.scss` reading `--image-zoom-max-width`, `--image-zoom-max-height` and `--image-zoom-backdrop` (08/09/2026)
- New `label.see_high_resolution` in the three locales (08/09/2026)
- `ImageZoomBehaviourTest` covers the browser side and `ImageZoomPriorityTest` pins the priority default (09/09/2026)

## v1.25.1

A dark navbar gets a logo of its own, and nobody is nagged for it

### UiBundle

- **New site graphic `logo-on-dark`** (`Media::ROLE_LOGO_ON_DARK`), the same logo drawn for a dark page - a logo whose lettering is black disappears into a dark navbar (08/09/2026)
- Uploaded beside the other one on the site graphics screen, resized to the same 600px, read through `site_media('logo-on-dark')` (08/09/2026)
- Optional, a site whose logo reads on both grounds uploading none - and absent from `SiteGraphicAlertProvider`, like the two watermarks (08/09/2026)
- New `label.logo_on_dark` in the three locales (08/09/2026)
- `MediaTest` covers the new role being a singleton resized like the light logo (08/09/2026)

## v1.25.0

The uploader moves a major, and nothing lists a file it must not delete

### The package

- **`vich/uploader-bundle` moves from `^2.9` to `^3.0`**, whose signatures the storage and the namer here override - the two majors cannot be satisfied at once, `PropertyMappingInterface` not existing in 2.x (08/09/2026)
- The five satellite bundles pinning `^2.9` have to move in the same lot, a site otherwise having no resolvable set (08/09/2026)

### UiBundle

- The `portfolio` variant of a collection prints its items' description as its source wrote it: it was the only branch of `CollectionItem` rendering the stored Trix markup escaped, so a name set in italics reached the page as its own tags (08/09/2026)
- `NestedFileSystemStorage` and `UiMediaNamer` take `PropertyMappingInterface` where they took the now-final `PropertyMapping`, and `MediaFileRemoveListener` takes `PropertyMappingFactoryInterface` (08/09/2026)
- `UiMediaNamer::name()` widens its subject to `object|array` as Vich 3 requires, and names the refused one with `get_debug_type()` - `$entity::class` on an array is a fatal error (08/09/2026)
- **New `NestedFileSystemStorage::listFiles()`**, required by Vich 3's `StorageInterface` and returning nothing on purpose: **the new `vich:cleanup` command therefore deletes nothing here** (08/09/2026)
- It diffs, one mapping at a time, what the storage lists against the filenames that mapping's entities hold - and `block_media` and `site_font` share a single upload destination, so each would call the other's files orphans (08/09/2026)
- Every image also carries `-thumb`/`-highres`/original siblings and every PDF a poster, none of them held in any `filename` column: a listing would delete each one while still in use (08/09/2026)
- `NestedFileSystemStorageTest` covers that nothing is ever named, siblings and other-mapping files included (08/09/2026)
- **`AbstractDeclaredFilesHealthCheckProvider` now accepts a `directory` on a declared row**, so a bundle whose file is served by a controller from outside `public/` is looked for where it actually sits - ShopBundle's digital items are moved to `private/` after upload (see `VichPrivateFileInterface`) and every one of them would have been reported missing (08/09/2026)
- The row's identity stays the public url whatever directory holds the file, an exhaustive purge retiring a row by that value (08/09/2026)
- New `AbstractDeclaredFilesHealthCheckProviderTest` covers the default root, a row naming its own, and the copy left behind in the other (08/09/2026)
- **`FontFilenameParser` reads several suffix segments and no longer the last one alone**: Google names a variable italic `SourceSans3-Italic-VariableFont_wght.ttf`, putting the style before the axis segment - the style was missed and `Italic` welded into the family name, which declared an upright face under a family nothing referenced (08/09/2026)
- The family name splits on an acronym and on a number too: `IBMPlexMono` gives `IBM Plex Mono` and `SourceSans3` gives `Source Sans 3`, the names a theme is written with - a face named `IBMPlex Mono` answered to nothing and fell back to the generic `monospace` (08/09/2026)
- `FontFilenameParserTest` covers the variable italic, the numbered family, the acronym and a weight and a style named in separate segments (08/09/2026)
- **New `faq` block kind**: questions unfolding under their own `<details>`/`<summary>`, an optional first one open, one or two columns (08/09/2026)
- Laid in one column, `faq` publishes a `FAQPage` JSON-LD payload built from its own questions (08/09/2026)
- A silhouette for `faq` in the back-office block picker (08/09/2026)
- **New `portrait` variant of the `collection` block**: each item's picture over its name and its text, everything centered (08/09/2026)
- The portrait card's name keeps the accent it is painted with when it is a link, the theme's own link rules having beaten the inherited color (08/09/2026)
- The portrait's picture and name follow the item's `target`, which its button already did (08/09/2026)
- The portrait's picture carries the attached media's measure, a row of four having recomposed as the files arrived (08/09/2026)
- **The `collection` block's `portfolio` variant draws a container carrying two links, and no longer one anchor around the whole tile**: a link written in an item's description nested in it and closed it early, leaving the rest of the card unclickable - the `portfolio_grid` block's own cards are unchanged (08/09/2026)
- `CollectionItemPortraitVariantTest` and `PortfolioLinkTargetTest` cover the target, the reserved box and the description's own link (08/09/2026)
- New `PortfolioCardUnderlineTest` locks the underline override for both markups drawing that card, a rule written for one of them leaving the other underlined (08/09/2026)
- New `FaqTypeTest`, `FaqItemTypeTest` and `FaqMarkupTest` cover the questions form, the accordion and the payload published on one column only (08/09/2026)

## v1.24.1

Every PDF of the site reaches the thumbnail check, not the library alone

### The package

- The CI runs `composer mess` and `composer lizard`, the two gate checks the workflow left out (07/09/2026)
- `bin/ci.sh` installs phpmd and lizard beside the four other tools, and prints their versions too (07/09/2026)
- Lizard is pinned to 1.17.31 in both, its counting having changed between releases (07/09/2026)

### UiBundle

- **`PdfThumbnailHealthCheckProvider` now reports the whole site, not this bundle's library alone**: a bundle holding its documents in a table of its own was invisible to it (07/09/2026)
- New `PdfDocumentSourceInterface`, `PdfDocumentRegistry` and `PdfDocumentSourcePass`: a bundle declares its PDFs and the check reports them beside its own (07/09/2026)
- A declared row carries the label and the edit screen its own bundle names, this one knowing neither the entity nor the controller behind it (07/09/2026)
- `PdfThumbnailHealthCheckProvider` is now exhaustive (`HealthCheckExhaustiveInterface`), so the warning a re-saved document replaces leaves the dashboard (07/09/2026)
- `PdfThumbnailHealthCheckProviderTest`, `PdfDocumentRegistryTest` and `PdfDocumentSourcePassTest` cover the declared documents (07/09/2026)
- Readme and the `c975l-media`/`c975l-operations` skills document the new extension point (07/09/2026)

## v1.24.0

A check that never ran says the verdict is missing, not that the page is broken

### The package

- `composer mess` counts the files PDepend cannot read rather than failing on them: `composer qa` was red on the 43 files PHP 8.4's `new X()->y()` costs it, every other tool having analysed them (07/09/2026)
- `phpunit.xml.dist` fails on a notice as well, and `composer run -l` describes `rector`, `mess` and `lizard`, three scripts the list showed without a word (07/09/2026)

### ConfigBundle

- **`HealthCheckErrorRow` now builds a warning rather than an error**: a check that never managed to run says the verdict is missing, not that the page is broken - a site whose PageSpeed quota had run out announced five broken pages it had never looked at, and `StatusReportBuilder` mailed each of them out (07/09/2026)
- Breaking for the satellites calling it: `SitePageHealthCheckProviderTest`, `W3cHtmlHealthCheckProviderTest` and `W3cCssHealthCheckProviderTest` in SiteBundle and `ShopIntegrityHealthCheckProviderTest` in ShopBundle assert `STATUS_ERROR` on that path and now assert `STATUS_WARNING` (07/09/2026)
- `ContentQualityAnalyzer` reports a page whose existence request never completed as a warning too, the two halves of the same "nothing was read" case having ranked it differently (07/09/2026)
- `AccessibilityHealthCheckProvider` now fires its requests ten at a time (new `BATCH_SIZE`): every url is this site's own, and the whole sitemap sent at once came back as 503s from the site answering its own check (07/09/2026)
- `HealthCheckErrorRowTest` and the four provider tests cover the new status (07/09/2026)

### UiBundle

- `AiAssistantClient` now waits 45 s rather than 15, above the whole budget a Donovan backend spends on a question it has never seen (07/09/2026)
- The assistant widget now shows a pending line for as long as the backend is being waited on, a disabled field having been the only sign anything was happening (07/09/2026)
- New `label.ai_assistant_pending` in the three locales (07/09/2026)
- `AiAssistantClient` now answers null on a response carrying no text, which the widget shows as the failure it is rather than as an empty line (07/09/2026)
- `AiAssistantClientTest` and `AiAssistantErrorMessageTest` cover the textless answer and the pending line (07/09/2026)
- The `make:donovan-qa` skeleton carries the same two guards, a generated backend having shipped both defects: an answer with no text is neither stored nor served, and the `SOURCES:` split takes the last occurrence rather than the first (07/09/2026)
- Two skeleton test cases come with them, so a generated project is locked against both (07/09/2026)
- The skeleton's system prompt now asks for a written answer above the `SOURCES:` line, that line having been sent on its own on a question the context did not cover (07/09/2026)
- The skeleton's `findBestSemanticMatch()` skips a row whose stored answer is blank, the guard on the exact-hash path having been walked round by the semantic one - the very row just refused came back at distance 0 and was served (07/09/2026)
- The skeleton's read guard trims before judging, a row holding only spaces having passed it (07/09/2026)
- **`background` no longer reaches `video_grid`**: the field moves from `AbstractSectionHeadContainerType` down to `SectionCardsType` and `FlexColumnsType`, the grid writing its class in the template and storing a choice it never painted (07/09/2026)
- A `hero` dropped in a `flex_columns` slot lays its wrap on one track: the two-track rule of the md breakpoint left the title a fifth of the row to stand in (07/09/2026)
- Two `_page-sections.scss` rules that painted nothing removed with it, one naming a padding the hero does not carry, the other beaten by a rule of equal weight sitting after it (07/09/2026)
- `MapCspHealthCheckProvider` answers a list on a failed call, the bare row it returned making the dashboard read a string as a row (07/09/2026)

## v1.23.2

A path is not a package name

### ConfigBundle

- `c975l:deprecations:check` stops cutting a Composer package name out of a quoted file path (07/09/2026)
- New `CheckDeprecationsCommand::PACKAGE_PATTERN`, matching a package with nothing of a path around it (07/09/2026)
- A `CheckDeprecationsCommandTest` case covers a message quoting a template rather than a class (07/09/2026)
- README and the `c975l-operations` skill document `c975l:deprecations:check`, named in neither (07/09/2026)

## v1.23.1

A break stored verbatim gets the space its neighbour has

### UiBundle

- `trix_inline` separates a break already stored as `<br>` too, the rule ahead of it only covering the ones it makes out of the editor's divs (04/09/2026)
- A break already carrying its space keeps the one it has, rather than collecting a second (04/09/2026)
- Two `TrixExtensionTest` cases cover the stored break and the one left alone (04/09/2026)

## v1.23.0

A named setting is said in the reader's language

### ConfigBundle

- **A setting written in words is said in the reader's language**: a named setting now carries a "Traduire" action opening its very edit screen on another language, the typed value playing the part of the msgid the way `Page::$title` does (new `ConfigTranslator`, owner type `site_config`, see ECOSYSTEM.md §26) (04/09/2026)
- The settings offered are named one by one in `ConfigTranslator::TRANSLATABLE` (`site-age-warning` today): holding words is not enough, a url, a postal address or a technical key being said the same way in every language and read straight from `ConfigService::get()`, which never sees the layer (04/09/2026)
- `config()` takes the language to read in - `config('site-age-warning', book.language)` - a page rendering in a language other than the visitor's asking for its own (04/09/2026)
- A site declaring a single language never leaves the value it typed, and every existing `config()` call is unchanged (04/09/2026)
- New `ConfigTranslationPurgeListener`: a removed setting takes its translations with it, which no foreign key does (04/09/2026)
- New `ConfigRepository::idsBySlug()`, read once per request - the values are handed around by slug, the translation table names its owner by id (04/09/2026)
- New `action.translate`, `description.config_translation` and `help.value_translation`, in the three locales (04/09/2026)
- A `sensitive` setting is never offered for translation whatever its kind, the flush encrypting its stored envelope a second time (04/09/2026)
- The language screen no longer opens on a setting holding no words, the url being typed as easily as followed (04/09/2026)
- `ConfigTranslator` reads every slug's translations ahead of the first one asked for, a page reading ten settings costing one query rather than ten (04/09/2026)
- `EmailVerifier` sends one confirmation email per hour and per address (`EmailVerifier::COOLDOWN`, held in `cache.app`), the form's rate limiter counting the caller and not the mailbox (04/09/2026)
- `ConfigTranslatorTest`, `ConfigTranslationPurgeListenerTest` and two more `ConfigExtensionTest` cases cover the layer, the purge and the value handed back untouched (04/09/2026)
- `ConfigCrudControllerTest` covers the language screen, the setting that refuses it and the language bar's parameters (04/09/2026)
- `EmailVerifierTest` covers the cooldown, its reading of an address whatever its case, and a missing template not burning it (04/09/2026)
- Two `UserCrudControllerTest` cases cover the frozen and the editable `isEnabled` (04/09/2026)
- **The "pick a group" screen reads in three bands** rather than as one flat alphabetical list of twenty-two drawers: what the site says of itself (identité, légal, crédits, e-mail, thème, SEO), what its bundles brought, and what is only ever touched once (système, sécurité, sauvegarde, messenger, bilan de santé). A drawer named by a bundle and listed in neither falls under the second, so a bundle installed tomorrow lands where it belongs without naming itself here (new `ConfigGroupLabelResolver::bands()`, `label.band_*` in the three locales) (04/09/2026)
- **A drawer is no longer picked from a closed list.** `Config::$group` carried an `Assert\Choice` over `Config::GROUPS`, written before the satellites named their own, and it refused every BookBundle and GalleryBundle entry from the back office (04/09/2026)
- A bundle now names its drawer and ships `label.group_<slug>` in the `config` domain, which `ConfigsJsonTest` locks in each of them (04/09/2026)
- `Config::GROUPS` stays, and says what it really is: the drawers ConfigBundle itself labels (`legal`, `shop`, `security`, `email`) (04/09/2026)
- New `Config::GROUP_HEALTH_CHECK`, which SiteBundle files its PageSpeed key under (04/09/2026)
- New `testGroupsAreEitherSharedOrLabelledByThisBundle` in every bundle's `ConfigsJsonTest`: a drawer named and not translated fails the suite (04/09/2026)
- A band holding nothing is left out rather than drawn with a heading over an empty list (04/09/2026)
- The guided step on picking a group highlights `[data-config-group-link]`, a band's heading row carrying no link at all (04/09/2026)
- Three `ConfigGroupLabelResolverTest` cases cover the bands' order, the fallback and the band left out (04/09/2026)
- The scaffolded `RegisterFormAction` sends a new confirmation email when the submitted address belongs to an unverified account, the only way out of an undelivered or expired link (03/09/2026)
- The resend is keyed on `isVerified` rather than `isEnabled`, an account an administrator disabled no longer re-enabling itself by registering again (03/09/2026)
- The Users screen freezes `isEnabled` until the address is confirmed: an unconfirmed account is deleted rather than disabled, the two states being indistinguishable on a fresh sign-up (04/09/2026)
- The registration flash says a confirmation email may not have left, one already sent to that address less than an hour ago not being sent again (new `label.form_registered`, in the three locales) (04/09/2026)
- `RegisterFormActionTest` covers the resend and the verified-but-disabled account (03/09/2026)

### UiBundle

- `FormController` picks a registration wording after a `register` form is submitted, `label.form_registered` saying a confirmation email may not have been resent (04/09/2026)
- A `FormControllerTest` case covers that wording (04/09/2026)
- **The twelve settings that sat in *Général* move to three drawers of their own**: `media` (the watermark), `reviews` (the ratings and the reviews switch) and `ui` (the map, the PDF engine, the showcase urls) (04/09/2026) **Needs `c975l:config:load-all`**
- *Général* was the drawer of "the bundle had no group" and held twenty-eight unrelated entries; it now holds the site's identity alone (04/09/2026)
- New `translations/config.{en,es,fr}.xlf`, holding `label.group_media`, `label.group_reviews` and `label.group_ui` (04/09/2026)
- `Alert:AgeWarning` takes the `age` the item declares and the `locale` it is read in, so a book sheet states the site's warning in the book's own language (04/09/2026)
- The component carries the "does the item declare an age" guard too, a calling sheet passing the age instead of wrapping the call in an `if` of its own (04/09/2026)
- `Alert:AgeWarning` called with no `age` at all reads the setting as it always did, the `default` filter having made an absent attribute indistinguishable from an empty one (04/09/2026)
- `PrimaryInkRoleTest` reads every `border-*`, `column-rule-color` and `text-emphasis-color` property (03/09/2026)
- The declaration is rebuilt from its property and value, an end-of-line comment no longer hiding a breach (03/09/2026)

## v1.22.0

The brand color splits into ink and fill

### ConfigBundle

- Added the `site-age-warning` config, the sentence a site states next to an item carrying an age restriction - empty by default, nothing showing on a site declaring none (03/09/2026)
- New `url_metadata_title()` and `url_metadata_summary()` Twig functions, what a listing setting its own label hands it over to, the row written for it being otherwise unreachable (03/09/2026)

### UiBundle

- Added `--primary-ink`, the brand color as ink where `--primary` stays the fill, SiteBundle lightening the ink alone in dark mode (03/09/2026)
- Every rule writing text, an outline, a rule or a focus ring in the brand color reads `--primary-ink` (03/09/2026)
- `.section--bg-muted` states its accent as ink, the flat having neutralised the migrated fallbacks under it (03/09/2026)
- `.section-btn--ghost` gains a `:focus-visible` ring, its underline being all a keyboard had to go on (03/09/2026)
- `.block-section` joins the block rhythm lists, the class a satellite bundle's own listing wears to read the page's step (03/09/2026)
- Added `--input-placeholder-color`, mixed out of the palette, a browser's own grey clearing no contrast threshold on a dark ground (03/09/2026)
- New `PrimaryInkRoleTest` fails on any ink property reading `--primary` (03/09/2026)
- The scaffolded `ui.css` offers the two new tokens and shows the two values that had drifted from `_tokens.scss` (03/09/2026)
- Added `Alert:AgeWarning`, rendering that sentence as a warning alert, and nothing at all when the site wrote none (03/09/2026)
- `MediaFileRemoveListener` now takes the update path, deleting the private file a new upload replaces (03/09/2026)
- `MediaFileRemoveListener` defers its deletions to `postFlush`, a failed flush no longer removing a file its row still points at (03/09/2026)

## v1.21.6

A browser that dies on its way up is started again

### UiBundle

- `JsCase` starts Chrome a second time when the first launch dies before the first message reaches it (03/09/2026)
- `JsCase` starts Chrome with `--disable-dev-shm-usage`, an image sizing `/dev/shm` small killing the tab instead of saying so (03/09/2026)

## v1.21.5

A provider matched by an instanceof conditional reaches its registry

### UiBundle

- `AbstractProviderPass` skips abstract definitions, which no reference may point at (03/09/2026)
- `AbstractProviderPass` reads a service's class off its parent when it carries none of its own (03/09/2026)
- `Text:Readmore` takes a `locale`, the language its text is written in (03/09/2026)
- `Rating:Rating` takes a `locale`, the language the rated thing is written in (03/09/2026)

## v1.21.4

A guided step drops a highlight its own screen never draws

### UiBundle

- The translation step of the `ui-form` guided project drops its `.nav-pills` highlight: the save before it returns to the index, so the selector was looked for on a screen that never carries it - and only a site declaring several languages draws it at all (03/09/2026)

## v1.21.3

The deprecations report stops listing files that have nothing to do with the deprecation

### ConfigBundle

- **`c975l:deprecations:check` requires the deprecated class' own name before listing a file under a namespace or package match**: every maker of a bundle was reported under a maker-bundle deprecation about a maker none of them uses, and the command listed its own source for quoting a package name in a comment. The case the loose match exists for - `use Foo\Bar\Annotation as X;` then `X\Uploadable` - still spells the name out, so it is kept; a message quoting no class at all, a deprecated method being written `Foo\Bar::baz()`, has no name to require and matches as before (02/09/2026)

## v1.21.2

The one-off legal-sections migration command retires

### UiBundle

- **`c975l:ui:legal-models:adopt-config-sections` is gone**, the whole fleet having run it: it moved the `site-other-cookies`/`site-other-copyright` entries into the legal models as added sections, and a site already through it had nothing left to move - see UPGRADE.md (02/09/2026) [BC-Break]
- `composer qa` runs `@mess` last: PDepend cannot parse PHP 8.4's parentheses-free `new`, so a link nothing can fix short of a dev branch was stopping the chain before `@lizard` and `@test` ever ran (02/09/2026)

## v1.21.1

An e-mail keeps the words it was written with, in the language it is read in

### UiBundle

- **New `EmailBlock::TYPE_HTML`**: markup an admin wrote, rendered as written where a text block escapes everything it is given - the wording that needs a link, a bold word or a line break. Placeholder values are escaped on the way in, so a site name holding a `<` cannot open a tag nobody typed (02/09/2026)
- **`EmailLayoutProviderInterface::wrap()` takes the locale the body was rendered in**, handed down by `EmailTemplateRenderer::render()` from the template's own row: a layout's own wording followed whichever version the database returned first, so an English body went out wrapped in French sentences - see UPGRADE.md (02/09/2026) [BC-Break]
- A placeholder value carrying a broken encoding no longer escapes to an empty string, dropping itself out of the e-mail (02/09/2026)

## v1.21.0

A form speaks every language, and a new block puts places on a map

### ConfigBundle

- **This bundle's own javascript is now run rather than read**, through the harness `c975L/UiBundle` ships (`Testing\JsCase`): the health-check table filtered, sorted and acknowledged over the rows `_table.html.twig` renders, the progress banner followed through a run given up on, and the guided helpers pointed at something that has moved - 46 scenarios over all five of this bundle's scripts, where it had none. All it declares is where its assets are (`tests/Assets/JsCase`) (02/09/2026)
- The two guided controllers are the ones that earn it most, almost nothing they do being visible in the file they are written in: `onboarding-tour.js` appends its overlay and its panel to `<body>`, matches each step against EasyAdmin's own sidebar `a[href]` and answers the arrow keys on the document - so what it leaves behind on the body, and whether a closed tour still answers those keys, is only readable off something that ran it. `guided-project.js` is rebuilt from browser storage on every admin page, and a project resumed one step short, a paused one coming back unasked or a finished one still offering to be resumed are differences of stored state rather than of code (02/09/2026)
- Both are now held to the two guarantees a reader would have to take on trust: a step whose url leads off-site - or reads `javascript:` - is rendered in place instead of followed, that url being written in the back-office; and a browser refusing `localStorage` costs the resume and the badge rather than the parcours (02/09/2026)
- **A config entry carries its value, the code no longer repeats it**: `site-backup-db-host`, `site-backup-max-age-hours` and `site-role-admin` are read as they stand, the `localhost`/`30`/`ROLE_ADMIN` written a second time in `BackupCommand`, `ExportTablesCommand`, `BackupAlertProvider` and `BackupDigestBuilder` being two sources of truth for one setting (01/09/2026)
- An empty `site-backup-max-age-hours` drops the staleness check instead of reading as a threshold of zero, which would have raised a danger alert on every backup older than an hour (01/09/2026)
- A guided project now starts from any button naming it, wherever that button sits: `guided-project.js` delegates the click on the document instead of binding the ones present when it mounts, and only relabels those inside the dashboard list (01/09/2026)
- **A media only used by a page in the bin leaves the media library's gallery**, and the `svg-fonts` check skips it: a binned page keeps its blocks and their medias, which crowded the gallery with files nobody could act on - a link on the gallery shows them back, nothing is deleted, and restoring the page brings them straight back. `MediaUsageProviderInterface` usages carry an optional `binned` flag, `MediaUsageRegistry::getBinnedOnlyMediaIds()` reads the verdict across every provider - a single live usage is enough to keep a media, a provider with no verdict to give does not vote (`BlockMediaUsageProvider` knows a media hangs off a block, never what owns that block), and a media used nowhere is never hidden (01/09/2026)
- New `MediaRepository::findAttachedToBlock()`, which the above reads: only the rows hanging off a block are read - the only ones a binned page can hold on its own - each with its block joined rather than fetched lazily one row at a time (01/09/2026)
- **A link is only reported broken when a GET says so**: a url routed client-side - `bsky.app/intent/compose`, and every share intent or single-page app route like it - answers 404 to the `HEAD` it serves in 200, which had a working share button listed as a dead external link on every page carrying it. `ContentQualityAnalyzer` and `ContentQualityClient::checkLink()` now retry a `HEAD` that answered >= 400 alongside the ones it couldn't conclude on, and keep the GET's verdict - a host that filters this client is still left alone (01/09/2026)
- The offenders behind a content-quality advice line are listed straight away instead of behind a *See the detail* to click, `label.health_check_advice_details` retiring with the disclosure (01/09/2026)
- **`config/reference.php` no longer reads as code changed since deployment**: FrameworkBundle redumps it on every debug-mode container compile - which a deployment running its migrations in a dedicated env does - and the file being versioned, the `intrusion` check warned about it at every run. It is now dropped from what that row reports, being a file nothing ever loads, written for the IDE alone (01/09/2026)
- **New `ConfigDemoFixtureProvider`**: the three missing addresses a demo site is browsed with - one a release moved, one someone mistyped, one the site itself links to - and the redirection the guided project answers the first with. What arrives from outside is the only part of this bundle's screens a dataset writes: the url descriptions and the health check are generated by the commands a deployment already runs (01/09/2026)
- **A menu entry and a guided project step take an optional `narration`**: what the step sounds like spoken rather than read, resolved in the item's own domain suffixed `_narration` and written in French and English alone; without one, the label and the description stand in (01/09/2026)
- `GuidedProjectBuilder` and `OnboardingStepBuilder` resolve it, and the two bundles ship the catalogues their own entries and steps read (01/09/2026)
- **`c975l:scaffold:diff --acknowledge` no longer marks a file it did not write**: the dry run walking the whole scaffold recorded the new hash for every file merely behind, which the next install then read as the site's own work and never refreshed again (01/09/2026)
- A `--path` no scaffold file answers to fails on `--acknowledge` as it already did on the diff, instead of reporting nothing to acknowledge (01/09/2026)
- A scaffold source resolved outside the project - a Composer `path` repository, symlinked - is hashed where it actually sits, rather than prefixed with the project directory a second time (01/09/2026)
- **New `GuidedProjectBuilder::getAllProjects()`**, every parcours whatever role it asks for, where `getProjects()` answers one reader and drops what they could not open: what a documentation of the whole back office reads - the ecosystem's showcase serves Donovan the parcours of every bundle installed on it, and starting one still checks the reader's own role (`getProject()`) (01/09/2026)
- **The edit links a health check run records point at the site rather than at localhost**: EasyAdmin builds an absolute url whenever there is no `AdminContext`, which a console run never has, so the host came from `framework.router.default_uri` - a per-site `.env` nobody sets. `HealthCheckRunCommand` now fills the `RequestContext` from `site-url`, which is already what the checks are run against (01/09/2026)

- Past entries no longer name the maintainer's own site either: the block showcase ones read as the ecosystem's showcase, the Donovan Q&A one as the ecosystem's backend (01/09/2026)
- The fixtures and comments of both bundles no longer carry the maintainer's own sites, books or a client's business: `example.com` and neutral names stand in their place (01/09/2026)
- The offsite backup target reads `storagebox:example.com` everywhere it is shown as an example - the Readme, the config entry's own description in all three languages, `OffsiteSynchronizer`'s comment and the fixtures: a public bundle names nobody's site but the reader's (01/09/2026)

### UiBundle

- **`email_template_body()` reads the recipient's language**: it took whichever row the name matched first, which on a multilingual site was whichever locale happened to be created first. It now resolves like `renderNamed()` does - the recipient's language, the site's own, then the wording the bundle declares - through the new `EmailTemplateRenderer::renderNamedBody()` (02/09/2026)
- **The two "other ..." legal texts leave the configuration**: `site-other-copyright` and `site-other-cookies` were config entries the cookies and copyright models read through `config()` and printed as a section of their own - the very thing an added section does, and does better: it belongs to the model rather than to the site, it is written on the screen where the rest of that document is written, and it lives in the block's own data, which is translated where a config entry is not (their own description said "non traduit"). Two mechanisms for one need; the older one goes (02/09/2026)
- **New `c975l:ui:legal-models:adopt-config-sections`**, which moves what those two entries hold into the model that carried them, then deletes them. Idempotent - the section is recognised by its own identifier - and it never deletes a text with nowhere to go: a site that filled the entry without ever creating the page showing it keeps the row and is told to move it by hand. The line breaks are kept, the models having printed the text through `nl2br`. A one-off, unlike `c975l:ui:email-templates:ensure` beside it in the deployment: it is meant to be taken out, with the command, once the fleet has run it (02/09/2026)

- **A form says what it says in each of the site's languages**: what an admin types in the form builder is text a visitor reads, not a translation key, and it had none - the contact page of a bilingual site was one translated page carrying a form that only spoke French. New `FormTranslator` puts `FormField`'s label, placeholder and default value, and `FormOutput`'s label and unit, in the same table a page's and a block's own texts live in (`Translation::OWNER_FORM_FIELD` / `OWNER_FORM_OUTPUT`) - a form is one form in every language, `Form::$name` being unique site-wide, so a second row was never an option. No migration: the table takes a new owner type as it stands (02/09/2026)
- The public form reads them (`FormSubmissionType`, one query for the whole form rather than one per field), a calculator's results too (`ExpressionEvaluator` for the unit, the `ui_form_label()` Twig function for the label - named apart from Symfony's own `form_label()`) (02/09/2026)
- The back office writes them: the form screen gains the language selector the page screen already had, `?contenu=en` offering the fields and the results as their translatable texts alone, unmapped, the source between brackets marking what is left to do (`FormFieldType`/`FormOutputType`'s `translation_locale`, shared through `FormTranslationBuilder`) (02/09/2026)
- A language screen neither adds nor deletes a row: a form is composed once, and a field taken away from one language was taken away from every language at once (02/09/2026)
- The `ui-form` parcours ends on writing the form in the site's other languages, the selector being the screen's only untaught control (02/09/2026)
- A seeded form carries the wording the declaration already shipped for the site's other languages, so a bilingual site's contact form is readable in both from the moment it is seeded - only ever for a form the run has just created, one already in place having been through the back office since. `SeededTranslationWriteListener` writes them once the caller's flush has given the fields their ids (02/09/2026)
- `TranslationPurgeListener` takes a removed field's or result's translations with it, orphanRemoval firing a removal like any other - left behind, they would be inherited by whatever landed on the same id (02/09/2026)
- Choice options and the links under the submit button are not covered yet: both live inside a JSON column rather than in a column of their own (02/09/2026)

- **New `DemoFixtureLinkerInterface`**, a second pass over a demo dataset once the first has been flushed: the rows that copy an identifier rather than point at one - an order naming the very items it holds - could not be written before, nothing having an identifier yet. Registered like the providers are (`DemoFixtureLinkerRegistry`, `DemoFixtureLinkerPass`), and what it yields is recorded and taken back exactly like the rest (01/09/2026)
- **A form field with no wording no longer answers 500**: a row added to a form's fields and left empty reached the database, where the column refuses a label of nothing - the back office submits without the browser's own check, and nothing on the server refused it. `FormField::$label` carries `Assert\NotBlank` and `Form::$fields` carries `Assert\Valid`, without which the first would never have been read (02/09/2026)
- **The calculator parcours says to name the form**, which it never did: it went straight from the "create" button to the field catalogue, and a form has no name until someone types one - the reader met a field outlined in red and no step explaining it (01/09/2026)
- **New `UiDemoFixtureProvider`**: one review per status, the pending one first, so the moderation screen shows what it is for rather than "no result found". The reviews brought back from a platform are seeded by the bundle that syncs them, the e-mail templates and the health check by the commands that write them (01/09/2026)
- **A `form` block takes the page's step above itself**: the kind's wrapper carried no class at all, which left it the one page-level block outside the vertical rhythm - a form sat flush against the block above it, plainly under a `banner_title`, that one declaring no gap below itself for the next block to lean on. The form, the calculator and the two notices standing in for a closed or already-answered form now open on `.ui-form-block`, which `sass/_forms.scss` gives `--section-space-tight` on its top edge, in the three run-of-blocks contexts alone - a form rendered standalone or by a site's own `render(controller(...))` is spaced by whatever surrounds it, as before (01/09/2026)
- `SectionRhythmTest` locks that step, its three contexts, and the class on each of the four templates the kind renders through (01/09/2026)
- **A `collection` block says which heading its items' titles are drawn with**: the new **Items title level** field, left on *Automatic*, deduces it from the block's own head - `h3` under a titled block, `h2` under one standing on its items alone, which is what a page's `h1` is directly followed by. A listing with no title printed `h3` right under the page's `h1`, skipping a level (01/09/2026)
- The level reaches both presentations - the `card` items through the component's own `level` prop, the `portfolio` ones in place of their hardcoded `h3` - and enters the items' cache key, so two blocks pulling the same source at two levels never serve each other's html (01/09/2026)
- The `portfolio_grid` block gets the same field and the same automatic reading, its projects' `h3` having been hardcoded too; its head is now only printed when a heading or a "see all" link fills it, instead of standing empty over the projects (01/09/2026)
- **Donovan points to the guided project that covers the question asked**: the `donovan-qa` skeleton's context builder writes one prompt section per parcours beside the block kinds, and the model cites one as `tour:<slug>` (01/09/2026)
- A cited parcours is resolved by the site that asked rather than trusted as sent: `AiAssistantClient` turns its slug into a button starting it on the spot, and drops one whose bundle this site doesn't install or whose role this user doesn't hold (01/09/2026)
- The generated context builder reads the guided-project providers directly, `GuidedProjectBuilder` filtering by a user the token-authenticated API call never has (01/09/2026)
- The skeleton's context version moves to `v2`, retiring the answers cached before parcours were part of the context (01/09/2026)
- The maker now also writes a test for the generated context builder, the piece telling a cited parcours apart from a cited block (01/09/2026)
- The Readme and the maker's printed setup no longer name a site as the operator of the shared Donovan backend: the shape is what a self-hosting app needs, and the address of a back office is nobody else's business (01/09/2026)
- **`ui-ai-assistant-rephrase-base-uri` and `-model` are now required whatever the provider**, and no endpoint or model is hardcoded any more: `claude-haiku-4-5`, `gpt-4o-mini` and both providers' URLs are gone from `AiRephraseClient`. An entry left empty keeps the feature off rather than calling a model nobody chose - see UPGRADE.md (01/09/2026)
- The same in the `donovan-qa` skeleton the maker writes, and its printed setup now says the four entries are required (01/09/2026)
- `site-form-delay` is read as it stands in `FormBotProtection`, the 7 seconds repeated in the code being the value its entry already ships with (01/09/2026)
- `ui-block-showcase-url` carries the showcase address alone: an empty entry drops the menu link instead of opening a tab on the ecosystem's own site (01/09/2026)
- A `collection` item's title level is matched against the offered headings before it is drawn, the same rule its two neighbouring templates already state (01/09/2026)
- The generated `donovan-qa` test suite passes as delivered: its two `ask()` stubs were missing the model and base uri its client now requires (01/09/2026)
- Its master-switch test states the whole rule too, the same two entries missing there having made it green whatever `donovan-qa-llm-enabled` held (01/09/2026)
- The `ui-media` parcours says where a media attached to a binned page went, the gallery's own link showing them back (01/09/2026)
- An unset semantic-cache threshold turns the similarity search off in the skeleton, where a defaulted `0.0` matched every question against every other (01/09/2026)
- **A backend that does not answer is said in words, not in its own error key**: `ask()` answering 503 wrote "unavailable" in the log as if the assistant had said it, which is what a reader saw where an answer belonged. `ai-assistant.js` now reveals a message the template carries - translated, and never built from the response - and the caller passes the link it ends on: the assistant's own page from the dashboard, the endpoint's config entry from that page (01/09/2026)
- `AiAssistantErrorMessageTest` covers the hidden message, the link written only where a caller passes one, and the error key never reaching the log again (01/09/2026)
- **New `map` block kind**: a list of places drawn as a map, each placed either by its address or by its GPS coordinates - the second being the only way to pin what no postal address names. The list itself is rendered server-side, every entry carrying a link to the place on OpenStreetMap, and the map is drawn over it: a visitor with no JavaScript, an app that never required `leaflet`, a Google key that was refused, all keep the addresses and their links, which is also the only version a keyboard and a screen reader can work through (02/09/2026)
- Which service draws it is a site-wide setting rather than a field of the block: `ui-map-provider` picks between OpenStreetMap and Google, `ui-map-google-api-key` holds the key the second needs, flagged sensitive. `Map\MapProvider` is where a provider is declared - its tile server, its attribution, whether it needs a key, whether it needs consent - and `ui_map_settings()` hands all of it to the component (02/09/2026)
- Google is held behind the same consent contract as `video_iframe`, writing cookies of its own and being billed per load, where OpenStreetMap's tiles are never gated: they write none. The `sensitive` flag hides the key in the back office and nothing more - a browser key is necessarily published in the page, and what protects it is the HTTP-referrer restriction set on it (02/09/2026)
- An address is geocoded once, when the block is saved (`MapGeocoder`, Nominatim, aliasable through `MapGeocoderInterface`), and the coordinates are stored beside it - so a page carrying a map never geocodes anything while a visitor waits, and a block saved again is not geocoded again. Nominatim whatever the provider the site draws with: a Google key restricted by referrer is refused on a server-to-server call (02/09/2026)
- **A Google map no longer costs a site its `style-src`.** Google's API injects `<style>` elements a nonced policy refuses, and this bundle's own README said the only way out was `'unsafe-inline'` - which is wrong: [Google's Content Security Policy guide](https://developers.google.com/maps/documentation/javascript/content-security-policy) says the API copies the nonce of the first `<script>` and the first `<style>` it finds onto everything it injects, and its strict example is `style-src: 'nonce-…'` with no `'unsafe-inline'` at all. `map.js` now reads `<meta name="csp-nonce">`, puts it on the loader it appends and lays an empty `<style>` carrying it in front. A page serving no policy answers `""` and nothing is appended. **No site has to widen anything for a map**, and a client switching `ui-map-provider` in the back-office changes no deployment file (02/09/2026)
- **And the block says it itself, in place**: whoever placed a map is looking at the page, not at a health check they have no reason to open. `ui_map_settings()` now answers `diagnostic`, true for a user granted the back-office, and the component renders a notice for them alone - a Google map with no key says so without a controller being mounted at all, and a map whose library never loaded says why once it has failed. `map.js` listens for `securitypolicyviolation` and names the directive that refused Google's host, telling a refused policy apart from a key Google turned down - the two look identical to a script otherwise. A visitor's page carries neither the sentences nor the element they are written into: a missing key and a security policy are not theirs to fix, and the list of places is the content either way (02/09/2026)
- What that notice deliberately does not cover: a map that draws over a policy naming its script host and not its tiles is a grey grid nothing in the page can see. That one stays the health check's to raise (02/09/2026)
- **New `MapCspHealthCheckProvider`**, silent on a site drawing over OpenStreetMap and only then: the provider is picked in a back-office, and a policy widened for a Google map nobody asked for is a policy widened for nothing. On a site that did turn it to `google` it reads the site's own `Content-Security-Policy` and names the origins it does not - per directive, `script-src` left to a `'strict-dynamic'` nonce being asked for none. Without it the browser refuses the fetch in silence and all that stays on screen is the list of places (02/09/2026)
- The `ui-map-provider` description says so too, in the three catalogues: Google needs a policy naming its hosts, beside the key, the billing account and the consent. `'unsafe-eval'` and `blob:` appear in Google's own recommended sets and are deliberately *not* written there - whether the narrow use this block makes of the API trips them is unverified, and their list covers Places and Street View too (02/09/2026)
- **Leaflet is served by the bundle**, not required by each app: `public/js/leaflet.js` and its stylesheet are appended on demand by the controller, the way `cookie-consent.js` already serves its own banner - a consuming site gets a working map on the bundle's own update, no third party receives the visitor's ip, and a page carrying no map downloads none of it. The stylesheet is waited for before the map is built, Leaflet reading the sizes its own rules give the panes as it builds (02/09/2026)
- The origins the providers need are exposed as three container parameters rather than one - `c975l_ui.map.img_origins`, `.script_origins`, `.connect_origins` - the way `c975l_ui.video.embed_origins` already was. Three and not one because a single list holding a tile server and a script host at once would authorise scripts from that tile server the day a site named it in its `script-src`; a site staying on OpenStreetMap names the image one alone, Leaflet being served from `self` (02/09/2026)
- **New `config/vendor-assets.json`**, the one place saying which version of Leaflet, `vanilla-cookieconsent` and `canvas-confetti` this bundle serves, with the url each file is fetched back from - three libraries that went through no package manager and that nothing said anything about until now. `bin/vendor-assets.sh` reads it to say what npm has published since, and to fetch a named version back; `VendorAssetsTest` checks offline, at every commit, that each library really carries the version the manifest claims, and that it still carries the api this bundle calls on it - the version check alone passes on any file bearing the new number, working or not (02/09/2026)
- **`LeafletContractTest` runs the vendored library for real**, in headless Chrome, through the very sequence `map.js` drives it with, and reads back the DOM it built: its panes, its tile elements, the two `ui-map__pin` markers, the framing `fitBounds` produced, a popup's escaped text. No tile is ever fetched - the url points nowhere on purpose - so it runs offline in about a second. The first test of this bundle to drive a browser, hence a `browser` group and a skip when `chrome-php/chrome` or the binary is absent (02/09/2026)
- **This bundle's javascript is now run rather than read**: new `Testing\JsCase` mounts a fragment of markup in that same headless Chrome, starts the named controllers over it and reads back what they made of the DOM - 141 scenarios over 17 of this bundle's own scripts and the three libraries it vendors, where 71 of the 72 tests under `tests/Assets/` until now read those scripts as text, passing on a line sitting in a branch nothing reaches and failing on a rename that changed no behaviour. A real browser and not a DOM emulated in node, because 24 of this bundle's 59 scripts measure a layout or watch one, and an emulated DOM answers 0 to every measure without erroring: `readmore.js`'s `scrollHeight <= clientHeight + 1` then reads `0 <= 1` and the suite goes green over a broken controller. No `package.json` comes with it - `chrome-php/chrome` was already a dev dependency (see `LayoutAuditor`) (02/09/2026)
- **The harness now serves this bundle's assets whatever the bundle under test**, and resolves the bare `@c975l/ui-bundle/...` specifiers a satellite's controller imports the way `importmap.php` does (see `ImportmapProvider`: the name is an alias, not a path). Without it, `PaymentBundle/assets/js/handlers.js` and `GalleryBundle/assets/js/gallery-media-sort.js` - the two that borrow from here by name - could not be loaded at all outside this repository (02/09/2026)
- `window.open` joins `matchMedia`, `fetch` and `XMLHttpRequest` among the globals snapshotted when the page opens and put back between scenarios: a share button's popup is stood in for rather than opened, a window really opening being one that would sit over every scenario that follows (02/09/2026)
- **Six bundles now extend `Testing\JsCase`** - ConfigBundle, SiteBundle, BookBundle, PaymentBundle, SocialBundle and GalleryBundle - each declaring where its assets are and nothing else, and each running its own scenarios in its own suite (02/09/2026)
- One browser and one page for the whole run, served over `http://127.0.0.1` from a temporary docroot: a `file://` document has no cookie jar, so vanilla-cookieconsent remembered nothing, and a module served from a `data:` url cannot resolve the relative import its neighbour is behind. A scenario on that shared page costs about a millisecond, the whole group about 35 seconds, and nothing leaves the machine - tile servers and Google's endpoints are pointed at an address that refuses the connection (02/09/2026)
- Stimulus is vendored beside it in `src/Testing/` for it, declared in `config/vendor-assets.json` with a new `"scope": "tests"` saying it reaches no site, and pinned by a `sha256` rather than by a version banner: `@hotwired/stimulus` 3.2.2 still ships one reading "Stimulus 3.2.1", so no marker could prove which release is on disk. `VendorAssetsTest` accepts either, and `bin/vendor-assets.sh` recomputes the digest when it bumps one (02/09/2026)
- **The harness ships, so every bundle depending on this one runs its javascript the same way**: `Testing\JsCase` lives in `src/` rather than in `tests/`, for the reason `StylesheetCascade` beside it already gives - a bundle's `tests/` is autoload-dev and never reaches the bundles depending on it. A satellite declares where its assets are and nothing more; its controllers are then served beside this bundle's, the bare `@hotwired/stimulus` they import rewritten towards the vendored copy. Each bundle's tree is copied under the docroot the moment one of its tests first asks for it, and served under a name of its own: the server lives for the whole run, and a shared name would belong to whichever bundle's class happened to start it (02/09/2026)
- **The tests that read a script as text were narrowed rather than deleted**: fifteen of them asserted lines of implementation the scenarios now prove - `setAttribute("aria-current", "true")`, `this.observer?.disconnect();`, a `for` loop and the `break` inside it. What stayed is what a scenario cannot see, because it mounts markup of its own: the barrel entry, the `data-controller` and the `data-*-target` a template writes, the class a stylesheet paints, the value a PHP service and a controller must spell alike - and every guarantee of *absence*, which no scenario can demonstrate. Where a guarantee had no scenario, the scenario was written instead: a text re-measured when its box narrows, a consent banner registered under the other spelling, a player four thousand pixels below the fold, an autocomplete the form declared none of, and the tally a one-icon or compact rating widget writes (02/09/2026)
- That half earned its keep at once: `templates/components/Map/Map.html.twig` writes `ui-map`, and the first behaviour test drove the controller as `map` - which Stimulus accepts, and which no scenario would ever have caught (02/09/2026)
- **`video-iframe.js` now hears a consent withdrawn by a visitor who had already accepted**: `connect()` returned before ever attaching the banner's listeners on that path, so a withdrawal left the play button on screen offering a video just refused - the click was still checked against the answer of the moment, so nothing was ever framed without consent, but the button had no business being there. Found by `VideoIframeBehaviourTest` (02/09/2026)
- **Duplicating a media or a nested row no longer gives the copy its source's position**: `copyMediaValues()` and `copyItemValues()` copied the `[position]` field along with the values, undoing the renumbering run a line earlier and leaving two rows claiming the same place - an order nothing can resolve on save. Found by `BlockDuplicateBehaviourTest` (02/09/2026)
- The three images `leaflet.css` names travel with it (`public/css/images/`): AssetMapper resolves a stylesheet's `url()` strictly, so one it cannot find fails the compilation of every bundle stylesheet at once - a single missing PNG answered 500 on the Ui, Payment and Gallery sheets together. `MapControllerTest` now reads the sheet's own `url()` calls back and checks each is shipped and declared (02/09/2026)
- **A `contact_details` block builds its map link instead of being handed one**: the new *Build the Google Maps link* box has `GoogleMapsLinkBuilder` assemble it from the coordinates, or failing that from the postal address, so nobody has to go to Google, search for their own business and paste the url back. A plain Maps url - no key, no billing account, no script loaded - and the map field still wins when both are filled. Resolved once in the component, so the button and the graph's `hasMap` can never point at two different places (02/09/2026)

## v1.20.0

A site speaks several languages, and a block says the same thing in each

### ConfigBundle

- Added `SiteLocales`, the one place answering what languages a site offers, read from `framework.enabled_locales` (31/08/2026)
- `SiteLocales` always holds the default locale and drops a code the Intl catalogue does not know (31/08/2026)
- A site declares its languages in `config/packages/translation.yaml`, next to its default one (31/08/2026)
- Added `LocaleListener`, setting a request's language from the `_locale` query parameter, then the session, then the browser (31/08/2026)
- `LocaleListener` runs at priority 20, above Symfony's `LocaleAwareListener` (31/08/2026)
- The back office's language menu is now EasyAdmin's own selector (`Dashboard::setLocales()`); `LocaleController` and the hand-built menu are gone (31/08/2026)
- `configureDashboard()` declares no locale below two, leaving a single-language back office unchanged (31/08/2026)
- A sitemap url accepts an `alternates` map, written out as `xhtml:link rel="alternate"` (31/08/2026)
- `AlertBuilder::groupBySeverity()` is now `private`; call `groupOwnBySeverity()` instead (31/08/2026) [BC-Break]
- A restricted config addresses its alert to `ROLE_SUPER_ADMIN` rather than to the site's admin role (31/08/2026)
- Removed the `label.language` translation, which the hand-built menu was the only user of (31/08/2026)
- Added `symfony/intl` to the `require` (31/08/2026)
- `SiteLocalesTest`, `LocaleListenerTest` and `DashboardControllerTest` cover the languages offered, kept and refused (31/08/2026)
- `AlertBuilderTest` and `ConfigAlertProviderTest` cover the alerts dropped for their reader (31/08/2026)
- `SitemapWriterTest` covers the alternates declared, defaulted and refused (31/08/2026)

### UiBundle

- Added `Translation` (`site_translation`), holding one field of one thing in one other language (31/08/2026) [DB-Migration]
- The default language is never stored, staying in `Block::$data` and playing the part of the msgid (31/08/2026)
- Added `ContentTranslator`, the one service reading and writing them for a page's fields as much as a block's (31/08/2026)
- `BlockExtension` lays a translation over the stored data, a field nobody translated keeping its own text (31/08/2026)
- A `ui.block` tag declares a `translatable` list, read back with `BlockRegistry::getTranslatable()` (31/08/2026)
- `BlockType` takes a `translation_locale`, rendering the same fields unmapped and narrowed to that list (31/08/2026)
- A language screen fills an untranslated field with the source text between brackets (31/08/2026)
- A language screen locks the block's kind and leaves out its entrance animation (31/08/2026)
- A container's slots inherit that language, are neither added nor removed, and its medias are not rendered (31/08/2026)
- `ContentTranslator::stage()` holds what a form wrote until `TranslationWriteListener` writes it on the owner's own flush (31/08/2026)
- A field handed back still holding the bracketed source is stored as nothing, compared on its words (31/08/2026)
- A language screen reads its whole tree ahead in `PRE_SET_DATA`, a container of twenty slots costing one query instead of forty-two (31/08/2026)
- Added `TranslationPurgeListener`, deleting a block's translations on its removal (31/08/2026)
- `BlockCacheInvalidationListener` watches `Translation`, a row of another table otherwise touching no block (31/08/2026)
- Added `TranslationFormContext`, carrying the language being written to the fields a form option cannot reach (31/08/2026)
- Added `AiRephraseClient::translate()` and the `ai_translatable_locales` Twig function (31/08/2026)
- Donovan's toolbar offers each declared language beside the rephrasing styles, on the same key and budget (31/08/2026)
- Donovan's toolbar becomes a single "Translate into `language`" button on a language screen (31/08/2026)
- Donovan's suggestion replaces the field on a language screen, and the bracketed source is unbracketed before being sent (31/08/2026)
- Added the `label.ai_rephrase_action_*` and `label.ai_translate_*` translations (31/08/2026)
- Block translations are read inside the render cache's miss callback, a fully cached page costing no query (31/08/2026)
- Removed the `preload_block_translations` Twig function (31/08/2026)
- The legal document PDF is revalidated rather than stored, being drawn in the visitor's own language (31/08/2026)
- `ContentTranslatorTest`, `BlockTypeTest`, `TranslationWriteListenerTest` and `TranslationPurgeListenerTest` cover the translation mode and its deferred write (31/08/2026)
- `TranslationRepositoryTest` covers the values read for a whole page and grouped by language (31/08/2026)
- `BlockExtensionTest` covers the translations left unread on a cache hit and read once on a miss (31/08/2026)
- `AiRephraseClientTest` and `AiAssistantControllerTest` cover the translation, its prompt and the languages refused (31/08/2026)
- `BlockRegistryTest` covers the translatable fields a kind declares, `BlockCacheInvalidationListenerTest` the block a translation dresses (31/08/2026)

## v1.19.4

A site with no user entity yet still boots its console

### ConfigBundle

- `ConfigService::loadAll()` now leaves the configuration empty on an unresolvable mapping, as it already did on an unreadable schema (31/08/2026)
- A fresh install has yet to write the `App\Entity\User` that `Config::$user` maps to, and `make:user` - the very command that writes it - could no longer boot (31/08/2026)
- `ConfigServiceTest` covers the configuration left empty when the mapping cannot be resolved (31/08/2026)

## v1.19.3

The sitemap index dates what it declares, and sign-in stays unindexed

### ConfigBundle

- The scaffold's sign-in and password reset templates set `robots` to `noindex, follow`: neither has anything to offer a search result, and Search Console was reporting the sign-in url as one it had crawled (31/08/2026)
- `sitemap-index.xml` dates each sub-sitemap it declares, from the most recent `lastmod` of the urls that sitemap holds: a crawler reads it to decide which files are worth downloading again, and an undated index has it fetch all of them on every pass (31/08/2026)
- The dates are compared as moments rather than as text, a provider being free to declare a full W3C datetime where another gives a plain date (31/08/2026)
- `@c975LConfig/sitemaps/sitemap-index.xml.twig` now gets `sitemaps` as a list of `{loc, lastmod}` instead of a list of urls - a breaking change for an overridden template only, see UPGRADE.md (31/08/2026)
- `SitemapWriterTest` covers the dated index, the time comparison, the defaulted date and the index written without any (31/08/2026)

## v1.19.2

The RGAA is read off the markup, and a fleet's CVEs off one report

### The package

- `c975l/social-bundle` enters the `suggest`, leaving SiteBundle's (31/08/2026)
- The `mess` script prints the files PDepend failed to parse, the previous `grep` keeping violation lines only and silencing them (31/08/2026)
- The script now fails on those files rather than reporting them: 41 of them are skipped whole, PDepend parsing no `new X()->y()` in any released or nightly build, and a gate green over an unanalysed file says nothing (31/08/2026)
- Refreshed `.github/images/UiBlocks.png` (31/08/2026)

### ConfigBundle

- The status report gains a `dependencies` section: every installed package with its version, platform entries aside, so a console can look a site up against a vulnerability database - `packages` lists the bundles alone, and a CVE lands on Doctrine, Dompdf or Twig as readily as on one of those (31/08/2026)
- The lookup stays the receiver's to make: one call to the advisory API covers a whole fleet, where each site checking itself would call out on a schedule to learn what that one lookup already knows (31/08/2026)
- `StatusReportBuilder::VERSION` moves to `2`, a receiver having to tell a site that omits the section from one that has nothing in it (31/08/2026)
- Updated the readme's status report section, and its sample payload (31/08/2026)
- The `c975l-operations` skill's status report section names the two lists and the version bump, an agent reading it on a deployed site otherwise describing the payload as it stood before (31/08/2026)
- `StatusReportBuilderTest` covers the new section, and that it holds what `packages` leaves out (31/08/2026)
- New `AccessibilityHealthCheckProvider` and its `accessibility` kind: the eight RGAA 4.1 criteria a page's rendered markup can settle on its own (2.1, 5.6, 6.2, 8.3, 8.4, 9.1, 11.1, 12.6), one row per url, over the list the sitemap providers already declare - a bundle declaring a sitemap is checked without a line of its own (31/08/2026)
- Each row's `details` carries the whole verdict table, conforming criteria included, with up to ten named offences apiece: an accessibility statement is written from what was found conforming as much as from what was not (31/08/2026)
- 1.1, 8.5 and the `<h1>` count stay with `content-quality`, which already traces the offending image back to the block holding it - a dashboard stating one fix twice teaches its reader to skim it (31/08/2026)
- Monthly, and capped at fifty urls per sitemap: a gallery declaring two thousand photos would turn the check into a crawl, for pages built by one template that fail in the same place (31/08/2026)
- New `AccessibilityClient`, reading the markup for those criteria, and reading nothing a DOM cannot settle without a false positive - contrast, focus, tab order and relevance are left unanswered rather than guessed at (31/08/2026)
- New `HtmlDocument`, the libxml precautions `ContentQualityClient` opened its own documents with, now shared with the checker beside it rather than written twice (31/08/2026)
- Added the `label.health_check_accessibility_conform`, `label.health_check_accessibility_offences` and `label.health_check_accessibility_call_failed` translations, in the three catalogues (31/08/2026)
- Added the readme's own section on the check, its eight criteria and what it does not claim, and the row in the providers table (31/08/2026)
- The readme's OWASP paragraph now points a fleet console at the report's `dependencies` rather than leaving CVEs to the CI alone (31/08/2026)
- Added the whatsnew entry announcing the section, in the three languages (31/08/2026)
- Added the `AccessibilityClientTest` and `AccessibilityHealthCheckProviderTest` cases (31/08/2026)
- Added the `HtmlDocumentTest` case, over the UTF-8 forcing, the restored libxml setting and the element filtering (31/08/2026)
- The `c975l-operations` skill gains the `accessibility` kind, its own paragraph and the two rules it comes with - claiming conformity from eight criteria, and opening a bare `DOMDocument` (31/08/2026)

### UiBundle

- New `BlockFixtureMediaAttacher::placeholderImagesFor()`: the `Media` of the images a site keyed under one name, in the declared order — the sibling of `nextPlaceholderImage()` for a showcase previewing a single named thing rather than the rotating pool (31/08/2026)
- Empty for an undeclared key, each caller falling back on its own (31/08/2026)
- A calculator output's unit is set off from the number by a non-breaking space: it was concatenated raw, printing "1,52t", and the admin could not type the space themselves - the field carrying the unit trims it away (31/08/2026)
- The unit is trimmed before being appended, one typed with a space of its own no longer printing two (31/08/2026)
- The help under the field says the space is added, in the three catalogues (31/08/2026)
- The percent sign is set off the same way, `' %'` having stayed a breaking space when the unit stopped being one (31/08/2026)
- `ExpressionEvaluatorTest` covers the single space, the unit left empty and the percent format (31/08/2026)
- The `ui-review` guided project gains a step on the two decision buttons, `.action-publishReview` and its neighbour, on the edit screen as on the list (31/08/2026)
- The status step follows them as the manual fallback, relabelled accordingly in the three catalogues (31/08/2026)
- The review-pick step's description says the pencil only shows on a review this site can answer (31/08/2026)
- The readme and the `c975l-media` skill name `placeholderImagesFor()` beside the registry method it wraps (31/08/2026)
- The `c975l-forms-emails` skill states the unit's non-breaking space, an agent otherwise writing the space into the field (31/08/2026)

## v1.19.1

A palette for a block's kind, and Codacy's checks before the push

### The package

- New `phpmd.xml.dist`: the PHP Mess Detector rules, kept to what the code chooses rather than what the framework imposes (30/08/2026)
- The rules counting a contract are excluded: a CRUD's `configure*` methods, a controller's routes, an entity's accessors (30/08/2026)
- `CyclomaticComplexity` reports at 15, the tier Lizard already uses here, `ExcessiveParameterList` at 16 (30/08/2026)
- `.codacy.yaml` excludes each directory in both glob forms, `**/` never matching the repository root (30/08/2026)
- Both PHPStan configurations ignore `phpDoc.parseError`, PHPMD's `@SuppressWarnings` marker not being a typed tag (30/08/2026)
- `.gitattributes` keeps `phpmd.xml.dist` out of the dist archive (30/08/2026)
- `composer qa` runs PHP Mess Detector and Lizard too: both were Codacy checks nothing replayed before a push, and a green `qa` said nothing about either (30/08/2026)
- `mess` reads `phpmd.xml.dist`, `lizard-ccn` and `lizard-nloc` the thresholds `GitPush.sh` already applied (30/08/2026)
- `NPathComplexity` is excluded from the ruleset: it multiplies where `CyclomaticComplexity` adds, so the `??` and `?:` PHP 8 makes concise cost it a factor each (30/08/2026)
- PHPMD writes its report to a gitignored `.phpmd-report.log`, its own parse traces landing in it too - only the lines opening on a path are findings (30/08/2026)
- PHPMD 2.15's parser stops on PHP 8.4's `new Foo()->method()`, leaving 41 of 657 source files unread - here and on Codacy alike, no newer release existing (30/08/2026)

### ConfigBundle

- New `MessengerStatusProvider`: the report carries one count per countable transport plus the name of the failure transport, under the `messenger` key of `extra` (30/08/2026)
- A stopped worker is the one state of a site nothing else reports - it raises no error, turns no health check red and answers every page normally, while mails and scheduled commands stop coming out (30/08/2026)
- Both counts travel because they fail in opposite ways: a message in the failure transport has exhausted its retries and waits to be replayed by hand, one piling up in an ordinary transport has never been tried at all - a dead worker shows zero failures (30/08/2026)
- Transports that cannot count themselves (the scheduler's) are left out rather than reported as zero, and a transport whose broker is down costs its own line and not the section (30/08/2026)
- Wired with `@?` on both arguments: a site without Messenger, or one without a `failure_transport`, reports an empty section instead of failing to compile (30/08/2026)
- New `MessengerStatusProviderTest`, covering the id/alias pair counted once, the naming of the failure transport, and the two ways a transport drops out (30/08/2026)
- The README's status report section documents the third `extra` key, its payload and what a zero failure count does not mean (30/08/2026)
- The `c975l-operations` skill names the three `extra` keys the bundle fills, and why a zero failure count is not a healthy worker (30/08/2026)
- Methods too long to read are split into named private ones in `ScaffoldInstallCommand`, `ScaffoldInstaller`, `HealthCheckRunner`, `MenuBuilder`, `OffsiteState`, `ExternalLinkCheckSchedule` and the two import providers (30/08/2026)
- A private method reached only as a callable carries `@SuppressWarnings(PHPMD.UnusedPrivateMethod)`, PHPMD resolving none of them (30/08/2026)
- A method that is one long declaration - a shortcut list, a maker's file map, a fixture set - carries `@SuppressWarnings(PHPMD.ExcessiveMethodLength)` rather than being cut in two (30/08/2026)
- `DashboardController::__construct` carries `@SuppressWarnings(PHPMD.ExcessiveParameterList)`, its 19 services owed a grouping of their own rather than a silence (30/08/2026)

### UiBundle

- New `assets/js/block-picker.js`: a block row's kind is chosen from a grid of silhouettes, a full-height sheet on a phone and a centred dialog above it (30/08/2026)
- The palette is grouped by the categories the select already carries, and searched over a kind's label, its description and its slug (30/08/2026)
- The `<select>` is hidden by CSS rather than removed, so `BlockType` still reads a posted `kind` and a browser without JavaScript keeps the plain field (30/08/2026)
- `BlockType` writes `data-label` and `data-description` on every option, the two lines a tile shows apart (30/08/2026)
- Adding a block row opens the palette instead of focusing a select the stylesheet has just hidden (30/08/2026)
- New `sass/_block-thumbs.scss`: each kind's silhouette drawn in CSS, a capture of the real block going stale the day a template or the theme moves (30/08/2026)
- New `block-thumbs.min.css`, compiled on its own for a site's public showcase and deliberately left out of `StylesheetProvider` (30/08/2026)
- New `c975LUi:Blocks:Thumb` component: the very markup the picker builds, for a page listing kinds outside the back office (30/08/2026)
- Three `block.picker.*` strings in `translations.js`, the palette's wording being built in the browser (30/08/2026)
- New `BlockPickerTest`, covering the select left in the form, the single change event a chosen kind fires, the mobile-first sheet and the silhouette of a kind declaring no rule of its own (30/08/2026)
- New `ui-showcase-demo-url` configuration entry: the address a showcase's examples lead to, the rows they stand in for existing in a demonstration site and never in the one rendering the showcase (30/08/2026)
- Pre-filled with the ecosystem's own demonstration, and left empty the examples render as plain images rather than as links going nowhere (30/08/2026)
- New `RoutingTest`: every route of `FormController` and `ReviewController` must resolve to a public method, a helper extracted between an attribute and its action otherwise stealing the route in silence (30/08/2026)
- New `FormImportProviderTest`, covering the match by name, the fields and outputs dropped with the sheet, and the `restricted` flag only ever written on creation (30/08/2026)
- Methods too long to read are split into named private ones across the controllers, the form types, the registries and the services (30/08/2026)
- The arrow callbacks of four controllers get a body, an expression returning a value nobody reads (30/08/2026)
- `BlockRegistry::register` carries `@SuppressWarnings(PHPMD.ExcessiveParameterList)` too, its 18 scalars owed a value object (30/08/2026)
- `BlockType::dropForeignEntryKeys` and `VichPdfThumbnailListener::generateThumbnail` carry `@SuppressWarnings(PHPMD.UnusedLocalVariable)`: a key-only foreach, and `exec()` taking $output before $returnVar (30/08/2026)
- `BlockFixtureProvider::getFixtures`, `MakeDonovanQaCommand::generate` and `LayoutAuditor::script` are marked `#lizard forgives`, three declaration lists a cut would say nothing more about (30/08/2026)
- `VideoPlatform::embedUrl` and `VichMediaTrait::__toString` are marked the same way for another reason: Lizard parses neither a PHP enum nor a trait, and reports the whole construct's length and complexity on its first method (30/08/2026)
- `matomo.js` no longer assigns `window._paq` and its local in the same statement (30/08/2026)
- The README documents the picker and the standalone silhouette sheet, lists `Blocks:Thumb` among the components, and the `c975l-blocks` and `c975l-ui-assets` skills say the same (30/08/2026)
- The README documents `ui-showcase-demo-url` beside `ui-block-showcase-url`, the `c975l-media` skill beside `keyed_images` (30/08/2026)

## v1.19.0

A block is set aside instead of deleted, and comes back whole

### ConfigBundle

- `Config::$user` is joined `ON DELETE SET NULL`: it only records who last changed the entry, and a setting outlives whoever set it (28/08/2026)
- The `c975l-users` skill names the three `user_id` keys an account deletion no longer trips on (30/08/2026)

### UiBundle

- `PlaceholderMediaProviderInterface` takes a `keyed_images` key: the pictures of one named row, in the order they are to be attached (28/08/2026)
- New `PlaceholderMediaRegistry::getImagesFor()`, reading a named row's pictures back (28/08/2026)
- `addProvider()` merges `keyed_images` one named row at a time - a provider declaring one product's pictures would otherwise take away every other provider's (28/08/2026)
- A `keyed_images` row declared empty no longer blanks out the pictures an earlier provider put under it (30/08/2026)
- `Block::$user` and `Media::$user` are joined `ON DELETE SET NULL` too: neither records an author, only who last edited the block or uploaded the file (30/08/2026)
- `VichMediaTrait` is joined `ON DELETE SET NULL` as well, for the media tables the satellite bundles build on it (30/08/2026)
- The README documents `keyed_images` and `getImagesFor()` alongside the other provider keys (30/08/2026)
- The `c975l-media` skill follows (30/08/2026)
- UPGRADE.md names the foreign keys a site has to add back `ON DELETE SET NULL`, the satellite bundles' media tables included (30/08/2026)
- `PlaceholderMediaRegistryTest` covers the named rows, the per-row merge and the empty declaration (30/08/2026)
- New `Block::$hidden`: a block set aside is kept whole in the database and renders nowhere, instead of being deleted and built back to see the page without it (30/08/2026)
- New `blockHide` back-office controller: an eye button in each block row's toolbar, between the duplicate and the delete (30/08/2026)
- `BlockExtension::renderBlock()` returns an empty string for a hidden block, before the render cache and whatever the block is a slot of (30/08/2026)
- `Blocks.html.twig` drops the hidden blocks before its card grouping counts them - a hidden card opened a `.cards` row with nothing to put in it (30/08/2026)
- `Section/FlexColumns`, `Section/Cards` and `Video/Grid` drop their hidden slots too: a slot renders nothing, but the cell around it was still written, and a container whose every slot is set aside opened an empty row (30/08/2026)
- The delete button of a row's toolbar moves to `order: 4`, the hide toggle taking the 3 it held (30/08/2026)
- A hidden block travels through `BlockDataExporter`/`BlockDataImporter` as hidden (30/08/2026)
- The README documents setting a block aside, and UPGRADE.md the `hidden` column a site has to add (30/08/2026)
- The `c975l-blocks` skill follows (30/08/2026)
- `BlockExtensionTest`, `BlockToolbarOrderTest`, `BlockDataExporterTest`, `BlockDataImporterTest` and the new `HiddenBlockMarkupTest` cover the flag, the toolbar order and the page's own run (30/08/2026)

## v1.18.1

A calculator travels, and its variables are clicked instead of typed

### ConfigBundle

- `TaggedInterfacePass` leaves abstract definitions alone: Symfony builds one per `_instanceof` rule a class matches, and tagging it has the container refuse to build (28/08/2026)
- `TaggedInterfacePassTest` covers an abstract definition carrying the tagged class (28/08/2026)

### UiBundle

- New `FormExportProvider`/`FormImportProvider` (kind `site_form`), a Form joining ConfigBundle's export sync and content import (28/08/2026)
- New "export selection" batch action on the Form screen, gated by `site-role-admin` (28/08/2026)
- A Form, its fields and its outputs are matched by name on import and updated in place - a re-inserted output had `form_output_unique` refuse the import (28/08/2026)
- A restricted field survives an import that no longer carries it, and `restricted` is only ever set on a row the import creates (28/08/2026)
- New `formulaVariables` back-office controller: the variable names a calculator's formulas may read are buttons inserting them at the cursor (28/08/2026)
- `ExpressionEvaluator::lint()` now answers in the site's own language, naming the mistyped variable and the closest declared one (28/08/2026)
- `ExpressionEvaluator::lint()` now says which way the brackets fail to match (28/08/2026)
- New `Form::$outputsFirst` (column `site_form.outputs_first`, a switch on the Form screen): which of the two columns a calculator is read first (28/08/2026)
- Added the `ui-calculator` guided project, walking a form into a calculator (28/08/2026)
- `sass/_calculator.scss` reads the results in one panel, the highlighted output being a card of its own inside it (28/08/2026)
- A slider's value now sits on its own label line rather than under the track (28/08/2026)
- New `--calculator-panel-*`, `--calculator-highlight-*` and `--calculator-slider-color` tokens, listed in the scaffold's `themes/ui.css` (28/08/2026)
- A bare `form` block now gets a gutter and the page measure of its own, as `contact_details` already did (28/08/2026)
- The `ui-calculator` controller now writes a slider's value grouped in the document's language, "15 000" rather than "15000" (28/08/2026)
- `AbortController` and `HTMLInputElement` added to the eslint globals (28/08/2026)
- The README documents the outputs-first switch, the variable buttons and the Form export/import (28/08/2026)
- UPGRADE.md names the `site_form.outputs_first` column and the Form export/import (28/08/2026)
- The `c975l-forms-emails` and `c975l-management` skills follow (28/08/2026)
- Added `FormExportImportTest` and `CalculatorOutputsFirstTest` (28/08/2026)
- `FormCrudControllerTest` covers the export selection and the attributes the outputs collection hands to the client (28/08/2026)
- `ExpressionEvaluatorTest` covers the translated lint messages, `UiGuidedProjectProviderTest` the tenth project (28/08/2026)

## v1.18.0

A form computes instead of being sent, and the formula is the admin's

### UiBundle

- New `FormOutput` entity (table `site_form_output`): a named result, its formula, its format and its unit - a `Form` owning one is a calculator (28/08/2026)
- New `ExpressionEvaluator` and `CalculatorExpressionLanguage`, which drop Symfony's `constant()`/`enum()` and keep six arithmetic functions (28/08/2026)
- New `ValidExpressions` constraint, checking every formula on every save of a `Form` - a relabelled field renames the variable it read (28/08/2026)
- New `CalculatorController` (`ui_form_compute`), answering a recomputation as JSON outside the form rate limiter, with no session and no CSRF (28/08/2026)
- New `ui-calculator` Stimulus controller and `components/Form/Calculator.html.twig`, the results being rendered server-side before any script runs (28/08/2026)
- New `range` and `choice` field types, plus `minValue`/`maxValue`/`stepValue`/`defaultValue`/`options` on `FormField` (28/08/2026)
- `FormFieldNamer` now names the outputs in the same pass and the same namespace as the fields (28/08/2026)
- `FormController` no longer 404s a `Form` with no action when it owns outputs, and skips the honeypot, the captcha and the session timer for it (28/08/2026)
- New `sass/_calculator.scss`, laying the fields beside their results and lining the digits up (28/08/2026)
- New dependency on `symfony/expression-language` (28/08/2026)
- A `number` field is now rendered as a real HTML5 input, its bounds and increment no longer inert and a decimal no longer lost to the locale (28/08/2026)
- A default value is now only handed to the field types whose transformer accepts it, one set on a `date` no longer breaking the public page (28/08/2026)
- A calculator's first render now starts a `range` at the middle of its span and a `choice` on its first option, instead of on zero (28/08/2026)
- An invalid formula now reports on the outputs collection rather than on a row index, which a deleted output shifted (28/08/2026)
- An output's `label` and `unit` now carry their column's length, refused on the screen rather than at the `INSERT` (28/08/2026)
- New `DemoFixtureProviderInterface` and `DemoFixtureRegistry`: a bundle declares the dataset a demo site is seeded with, auto-discovered like the block fixtures (28/08/2026)
- No command and no table ship with it - loading the dataset rewrites a real database, which is a demo site's own business (28/08/2026)
- The README documents the calculator and the demo dataset (28/08/2026)
- UPGRADE.md names the new table and the five `site_form_field` columns a site has to migrate (28/08/2026)
- Added `ExpressionEvaluatorTest`, `CalculatorControllerTest`, `ValidExpressionsValidatorTest`, `FormFieldCalculatorTest`, `CalculatorControllerAssetsTest`, `FormOutputTypeTest`, `DemoFixtureRegistryTest` and `DemoFixtureProviderPassTest` (28/08/2026)
- `FormCrudControllerTest` covers the outputs collection and the variables its help spells out (28/08/2026)

## v1.17.7

A missing default is filled in a line, not in a guard

### ConfigBundle

- `c975l:deprecations:check` collects its package and namespace tokens with `??=` (28/08/2026)

### UiBundle

- The block form types fill their absent defaults with `??=` in place of an `isset` guard (28/08/2026)

## v1.17.6

A throttled vote says so, and a form stops scrolling sideways

- The README banner is redrawn wide, its wordmark carried as paths (28/08/2026)

### UiBundle

- The rating widget tells a vote refused by the rate limiter apart from any other failure (28/08/2026)
- The favorite button says the same, in a `role="status"` line of its own under the heart (28/08/2026)
- The favorites page tells a listing refused by the rate limiter apart from a failure (28/08/2026)
- Added `label.rating_throttled` and `label.favorite_throttled` to the three locales (28/08/2026)
- Added `.favorite-status`, the line the favorite button reads its message on (28/08/2026)
- A back-office form no longer scrolls sideways, its `.row` allowed to shrink below what its nested collections hold (28/08/2026)
- At a phone's width, a collection entry's fields now stack under their labels instead of facing them across a 20% column (28/08/2026)
- The chosen option of a searchable select is now cut with an ellipsis (28/08/2026)
- The README states the message each widget shows on a refusal, and the element the favorite button needs (28/08/2026)
- The `c975l-blocks` skill states the throttled message and the `status` target the favorite button needs (28/08/2026)
- UPGRADE.md says what that target costs a site overriding the button's template (28/08/2026)
- Extended `FavoriteButtonControllerTest` and `RatingVoteControllerTest` (28/08/2026)

## v1.17.5

The mirror sizes its own guard, and a failed one is seen

### ConfigBundle

- The "pick a group" screen of the config listing is ordered on the label each row shows rather than on the English slug it is stored under (26/08/2026)
- Added `ConfigGroupLabelResolver`, which names a config group and orders the groups by that name (26/08/2026)
- `c975l:config:backup:offsite` sizes its deletion guard on what each folder holds, a quarter of its files with a floor of 30, in place of a fixed 100 (26/08/2026)
- `c975l:config:backup` carries a failed offsite mirror onto its row and into its report (26/08/2026)
- Added `FileCounter`, the file count the two backup commands each held their own copy of (26/08/2026)
- A redirect row answers the same url with a trailing slash, `/contact/` landing on the row written `/contact` rather than needing one of its own (26/08/2026)

### UiBundle

- Added the `absolute_urls` Twig filter, which rewrites the root-relative `src` and `href` of a rendered email against the site's address (26/08/2026)

## v1.17.4

A comparison is framed, and says where it stops

### UiBundle

- `.image-compare-frame` now carries a border (25/08/2026)
- Added `--image-compare-border`, offered by the scaffolded theme - `none` takes the frame back off (25/08/2026)

## v1.17.3

The health check hands its run over, and spares the hosts it links to

### UiBundle

- Added `--viewport-width`, read by `--card-width-compact` in place of a bare `100vw` (25/08/2026)
- Fixed the W3C CSS validator reporting an error on every page of a site, a `calc()` subtracting a `var()` from a `vw` length (25/08/2026)
- The `c975l-ui-assets` skill states `--viewport-width` and the rule it carries (25/08/2026)

### ConfigBundle

- Added `HealthCheckReportBuilder`, the status report plus the rows needing action, carrying the checkers' own `details` (25/08/2026)
- Added a "Diagnostic report (JSON)" button beside the CSV export on the health check page (25/08/2026)
- Added `action.health_check_report` to the `config` domain, in the three locales (25/08/2026)
- `HealthCheckRunner` reconnects a database connection the server dropped, before each provider and before the flush (25/08/2026)
- Added `ExternalLinkCheckSchedule`, calling external links once a month and reporting that pass back on the runs in between (25/08/2026)
- `ContentQualityAnalyzer` takes it as a last constructor argument, internal links staying checked every run (25/08/2026)
- External link checks are spread over their hosts, at most one url per host in flight at a time (25/08/2026)
- A link whose host answers 403/429/999 is no longer retried in GET (25/08/2026)
- Added `ContentQualityClient::LINK_FILTERED` and `FILTERED_STATUSES`, telling those apart from the 405/501 a GET retry resolves (25/08/2026)
- Added `HealthCheckResultRepository::findLatestPerUrlAndKindIn()`, the latest row of each (url, kind) of a batch of urls in one query (25/08/2026)
- The README states the link check cadence and the diagnostic report beside the CSV (25/08/2026)
- The `c975l-operations` skill states both, and that a filtered host is not called again (25/08/2026)
- UPGRADE.md says what `ContentQualityAnalyzer`'s extra argument costs a site building it by hand (25/08/2026)
- Added `ExternalLinkCheckScheduleTest`, `HealthCheckReportBuilderTest` and `HealthCheckResultRepositoryTest` (25/08/2026)
- Extended `ContentQualityAnalyzerTest`, `HealthCheckRunnerTest`, `ContentQualityClientTest`, `HealthCheckControllerTest` and `DeclaredUrlsHealthCheckProviderTest` (25/08/2026)

## v1.17.2

A listing grows as it is read, and no bundle pages any more

### UiBundle

- Added `Paginator`, cutting a listing into pages without KnpPaginatorBundle (25/08/2026)
- Added `Pagination`, the countable and iterable page it returns (25/08/2026)
- `Pagination` answers the figures a listing prints, and the route and query its next page's link is built from (25/08/2026)
- `Paginator::getPage()` reads the page number from a query bag, under the `p` parameter (25/08/2026)
- Removed the `Pagination` component, whose page links no listing renders any more (25/08/2026) [BC-Break]
- Added `OgImageField`, the EasyAdmin field drawing `OgImageType` for a share image an entity owns alone (25/08/2026)
- `Field/` leaves the autowired resource glob, an EasyAdmin field having a private constructor (25/08/2026)
- The README states `Paginator` beside the infinite scroll, and `OgImageField` beside `OgImageType` (25/08/2026)
- The `c975l-ui-assets` skill states how a listing grows and what cuts its pages (25/08/2026)
- The `c975l-media` skill states `OgImageField` and why a `TextField` cannot carry that form type (25/08/2026)
- UPGRADE.md says what removing KnpPaginatorBundle costs a site already running (25/08/2026)
- Added `PaginatorTest` and `OgImageFieldTest` (25/08/2026)

### ConfigBundle

- Fixed `UrlMetadataCrudController` breaking the edit screen of an url whose share image had been uploaded (25/08/2026)
- Extended `UrlMetadataCrudControllerTest` (25/08/2026)

## v1.17.1

A bundle says for itself that its check reads the whole site

### ConfigBundle

- Added `HealthCheckSiteWideInterface`, the marker a provider carries to have its rows shown in the Health check page's "Site" section (25/08/2026)
- Added `HealthCheckRunner::getSiteWideKinds()`, the kinds the installed providers declare that way (25/08/2026)
- `HealthCheckController` merges them with its own `SITE_WIDE_KINDS` (25/08/2026)

## v1.17.0

Every container kind of the showcase has an example

### UiBundle

- `GalleryShowcaseProvider` covers `block_group`, in both directions, and `video_grid` (25/08/2026)
- Added `BlockRegistry::getContexts()`, reading back the contexts a kind opted into (25/08/2026)
- Added `label.gallery_showcase_block_group`, `label.gallery_showcase_video_grid` and their descriptions to the `ui` domain, in the three locales (25/08/2026)
- The README states `getContexts()` and the kinds the showcase provider now covers (25/08/2026)
- The `c975l-blocks` skill states `getContexts()` beside the `contexts` option (25/08/2026)
- Extended `BlockRegistryTest` and `GalleryShowcaseProviderTest` (25/08/2026)

## v1.16.0

A form informs the visitor instead of making them tick a box

### ConfigBundle

- The Health check table opens on the warning and error rows nobody has acknowledged instead of listing every conforming row beside them (24/08/2026)
- A *Tous les statuts* option and a count of what is hidden keep the rest one click away (24/08/2026)
- `label.health_check_status_skipped` reads *Non vérifiable* / *Not verifiable* / *No verificable* (24/08/2026)
- `HealthCheckResult` carries an `acknowledged_at` column, stamped or cleared from the table itself (24/08/2026)
- UPGRADE.md says what that column costs a site already running: the `ALTER`, run before the first visit to the page (24/08/2026)
- `HealthCheckController::acknowledge()` toggles it on `site-role-admin` and a CSRF token, answering JSON (24/08/2026)
- An acknowledgement is borne by the row and not by the (url, kind) pair, the next run recording a fresh unacknowledged one (24/08/2026)
- `HealthCheckAlertProvider` leaves acknowledged rows out of the dashboard alert (24/08/2026)
- The CSV export gains an `acknowledgedAt` column rather than dropping those rows (24/08/2026)
- Extended `HealthCheckControllerTest` and `HealthCheckAlertProviderTest` (24/08/2026)
- `login-google-oauth-client-secret` carries the *info* severity instead of *warning* (24/08/2026)
- Its two labels say *(connexion)* in the `site_config` catalogs, telling them from SocialBundle's review keys (24/08/2026)
- Added `url-privacy-policy` to the *legal* group, beside `url-terms-of-use` (24/08/2026)
- Added `site-has-accounts` to the *legal* group, on by default (24/08/2026)
- `ShortcutProviderInterface` takes an optional `warning` key, saying the current state deserves an admin's attention (24/08/2026)
- `ShortcutBuilder` fills it from `active` when the provider leaves it out (24/08/2026)
- The registration tile warns on a closed - or never seeded - form, instead of on an open one (24/08/2026)
- The dashboard template paints a tile on `warning` rather than on `active` (24/08/2026)
- The README and the `c975l-users` skill state the information line where they stated the checkbox (24/08/2026)
- The README and the `c975l-management` skill document `warning` (24/08/2026)
- The `c975l-operations` skill states the default view and how a row is acknowledged (24/08/2026)
- Extended `ConfigShortcutProviderTest`, `ShortcutBuilderTest` and `ShortcutTileWarningTest` (24/08/2026)

### UiBundle

- `FormSubmissionType` no longer adds a GDPR consent checkbox (24/08/2026) [BC-Break]
- `Form.html.twig` renders `text.gdpr_information` instead, linking to the page `url-privacy-policy` names, and nothing at all while that setting is empty (24/08/2026)
- Dropped the `site-form-gdpr` setting and the `text.gdpr` key from the `ui` catalogs; `c975l:config:prune --force` takes the orphan row away (24/08/2026) [BC-Break]
- The Forms and Email templates indexes link their GDPR note to `url-privacy-policy` (24/08/2026)
- The privacy policy drops its account, password and login-identifier passages while `site-has-accounts` is off (24/08/2026)
- `LegalPlaceholderCacheListener` also drops the cached legal renders when a setting the models only branch on changes (24/08/2026)
- `ui_review_new` is `/review/{token}` instead of `/review/{ownerType}/{ownerId}` (24/08/2026) [BC-Break]
- Added `ReviewTokenSigner`, signing `ownerType:ownerId` with the app secret (24/08/2026)
- Added the `ui_review_url()` Twig function, which is how that link is built now (24/08/2026)
- Added `ui_reviews_section()`, rendering the whole section once and holding it in the blocks' own tagged cache (24/08/2026)
- The form opens in a `<details>` fold under the reviewed thing, fetched on the first open (`review-form.js`, `review/_form.html.twig`) (24/08/2026)
- The same route serves the form alone to an XHR and the whole page to a plain visit (24/08/2026)
- The score field is five radios drawn as the stars the published review carries (`form/review_rating_theme.html.twig`) (24/08/2026)
- `ReviewItem` reads its score in the very row of icons a rating is read in everywhere else (24/08/2026)
- The name and email fields carry an `autocomplete` attribute, and the comment ten rows (24/08/2026)
- Added `ReviewNotifier`, telling the site's `email-to` address that a review was written (24/08/2026)
- `ReviewService::submit()` calls it after the flush, its result ignored (24/08/2026)
- Added `ReviewAlertProvider`, saying on the dashboard how many reviews are waiting (24/08/2026)
- A review's score enters the ratings on the site's own scale, a 5/5 no longer counting as a 5/10 where the site rates out of ten (24/08/2026)
- `ReviewCrudController` publishes and rejects in one click, from the list as well as from the review itself (24/08/2026)
- It gains a *view on site* action, and names the reviewed page where it printed an owner type (24/08/2026)
- Deleting moves to the review itself, the pencil becoming the reply action it opens (24/08/2026)
- `ReviewStatus::badgeFor()` answers the value EasyAdmin hands its badge selector, a callable typed the other way round taking the whole screen down (24/08/2026)
- `ReviewShortcutController` flips `ui-enable-reviews` from the dashboard, on `site-role-admin` (24/08/2026)
- `UiShortcutProvider` draws that tile in the toggle row (24/08/2026)
- The `collection` block's **Presentation** field offers a third look, `compact`, drawing the same cards at a thumbnail's width (24/08/2026)
- A source shipping an item template of its own is handed the same `variant` (24/08/2026)
- The block showcase prints the three looks the field offers (`GalleryShowcaseProvider`) (24/08/2026)
- Added `label.variant_compact` to the three `ui` catalogues (24/08/2026)
- `Card:Card` takes a `tag` prop - `article`, `section` or the `div` it has always been - matched and never interpolated (24/08/2026)
- A collection item and a wishlist entry are drawn as `<article>` (24/08/2026)
- `BlockCacheInvalidationListener` reads the change set before the pre-flush snapshot, a media or a slot removed as an orphan no longer leaving its container's cached html stale (24/08/2026)
- `ComponentCenteringAnalyzer::elements()` reports the classes element by element, `SectionMarginResetTest` reading the block margin on the whole element (24/08/2026)
- A `video`, `video_iframe` or `audio` block dropped straight in a page stops at the page measure and starts at the gutter (24/08/2026)
- The title of such a block is drawn at a `.section-title`'s scale and on its staircase indent (24/08/2026)
- The `video_iframe` player fills the figure it stands in, the back-office **Width** and **Height** becoming an optional ceiling (24/08/2026)
- `--card-width-compact` caps on what the wrap leaves for a pair rather than on `45vw` (24/08/2026)
- `--favorite-on` defaults to `#e60000`, the red the rest of the interface reads (24/08/2026)
- The scaffolded theme mirrors both new defaults (24/08/2026)
- Added `management/_datagrid.scss`, a zero minimum on the dashboard's content track so a wide table scrolls instead of widening the page (24/08/2026)
- The README documents the `tag` prop, the third presentation and the standalone media figure (24/08/2026)
- The README and the `c975l-blocks` skill state the token url, the fetched fold, the notification and the moderation actions (24/08/2026)
- The `c975l-forms-emails` skill states the information line, the `c975l-blocks` one `site-has-accounts` and the reviews tile (24/08/2026)
- The README states what `ComponentCenteringAnalyzer::elements()` answers that `tagsByClass()` does not (24/08/2026)
- `UPGRADE.md` walks an app through the dropped checkbox and the review url (24/08/2026)
- Added `MediaFigureMeasureTest`, locking the standalone media rules in the compiled stylesheets (24/08/2026)
- Added `FormGdprInformationTest`, locking the line's wording, its link and its absence on an empty setting (24/08/2026)
- Added `ReviewTokenSignerTest`, `ReviewNotifierTest`, `ReviewAlertProviderTest`, `ReviewShortcutControllerTest`, `ReviewRatingWidgetRenderTest` and `ReviewStatusTest` (24/08/2026)
- Extended `ComponentCenteringAnalyzerTest` with `elements()` (24/08/2026)
- Extended `UiShortcutProviderTest`, `LegalModelTemplatesTest`, `ReviewServiceTest`, `ReviewRuntimeTest`, `ReviewControllerTest` and `ReviewCrudControllerTest` (24/08/2026)
- Extended `CardStatVariantTest`, `CollectionItemStatVariantTest`, `CollectionTypeTest`, `GalleryShowcaseProviderTest` and `BlockCacheInvalidationListenerTest` (24/08/2026)
- Updated `FormSubmissionTypeTest`, `FormFlashMarkupTest` and `ConfigLinkExtensionTest` for the dropped checkbox (24/08/2026)

## v1.15.2

Each bundle's guided projects run their own thousand-block

### ConfigBundle

- `GuidedProjectProviderInterface` states every bundle's thousand-block, at a step of 10, instead of each provider recopying a range (23/08/2026)
- `ConfigGuidedProjectProvider` runs the 1000 block (23/08/2026)
- Updated `ConfigGuidedProjectProviderTest` (23/08/2026)

### UiBundle

- `UiGuidedProjectProvider` runs the 3000 block, its nine projects back at a step of 10 (23/08/2026)
- Updated `UiGuidedProjectProviderTest` (23/08/2026)

## v1.15.1

iOS no longer turns the dates and prices of a page into phone links

### UiBundle

- The layout writes `<meta name="format-detection" content="telephone=no">` again (23/08/2026)
- Added `FormatDetectionMetaTest` (23/08/2026)
- The `c975l-ui-assets` skill carries the tag, next to the CSP nonce (23/08/2026)

## v1.15.0

An e-mail is written once per language, and carries its documents

### ConfigBundle

- Added the `made-by-wording` config (`made`, `powered`), the "Made by" credit naming either the party that built the site or the one whose system it runs (23/08/2026)
- `CreditsExtension` gains `made_by_label()`, answering `label.made_by` or `label.powered_by` (23/08/2026)
- `DashboardController` words the sidebar credit through it, instead of `label.made_by` alone (23/08/2026)
- Added `label.made_by_wording` and `description.made_by_wording` to the three `site_config` catalogues (23/08/2026)
- The README documents the wording next to `credits_mode()` (23/08/2026)
- Extended `CreditsExtensionTest` and `DashboardControllerTest` (23/08/2026)
- Added `OAuthLoginProviderInterface`, `OAuthLoginClient`, `OAuthUserResolver` and `OAuthLoginController`: "sign in with Google" on the login page, without any new dependency (23/08/2026)
- Added `GoogleOAuthLoginProvider`, the only provider shipped - another one is a tagged class, two config keys and an icon, nothing else to change (23/08/2026)
- Added the `login-google-oauth-client-id` and `login-google-oauth-client-secret` configs, and the `connecter-google` procedure that tells where to get them (23/08/2026)
- Added the `c975LConfig:Security:OAuthLogin` component and `oauth_login_providers()`, rendering nothing until a site fills those credentials (23/08/2026)
- An OAuth account is linked by e-mail alone, and only on an address the provider vouched for: no per-provider column, hence no migration (23/08/2026)
- An account that never confirmed its e-mail has its password replaced before being enabled, so registering someone else's address grants nothing (23/08/2026)
- An account an admin disabled is refused at the OAuth door and told so, instead of being taken over and re-enabled (23/08/2026)
- An account created by an OAuth sign-in is announced to the site owner, as any registration is (23/08/2026)
- A closed registration form now closes the OAuth door too: an existing account still signs in, a new one is refused (23/08/2026)
- `/connect/{provider}` takes a `redirect` query parameter, a path of this site only, so a visitor comes back where they clicked (23/08/2026)
- The scaffold's `security/login.html.twig` renders the component, the only scaffold file this touches (23/08/2026)
- The account e-mails read their sentences from the `config` catalog instead of holding a copy in PHP (23/08/2026)
- Added `label.account_validation_*` and `label.password_reset_*` to the `config` catalogs (23/08/2026)
- `UserFormSeeder` declares its two email templates through `EmailTemplateProviderInterface` (23/08/2026)
- Added `Entity\NotFound` and `NotFoundRepository` (table `site_not_found`), one row per dead path with its last referer, whether that referer is the site's own, its hit count and its dates (23/08/2026)
- Added `NotFoundSubscriber`, recording the 404s that carry a `Referer` - the ones a link led to, scanners sending none - on `GET`, off static asset paths, on a `http`/`https` referer only, and never on a `410` (23/08/2026)
- The row is written in plain SQL on the connection: a flush failing inside `kernel.exception` would close the entity manager and take the error page down with it, and any failure at all is swallowed (23/08/2026)
- Added `NotFoundCrudController`, read-only but for deleting a row, with a *Create the redirect* action opening a new `Redirect` on that very path (23/08/2026)
- `RedirectCrudController::createEntity()` prefills `fromPath` from the query, which is what that action hands it (23/08/2026)
- Added `NotFoundAlertProvider`, alerting on the broken links the site's own pages carry - the external ones being a redirect to make when convenient, not something to interrupt anyone with (23/08/2026)
- Added `c975l:config:not-found-cleanup` and its weekly `MaintenanceTask`, deleting what nothing has followed for `site-not-found-retention-days` (90 by default, `0` keeping everything) (23/08/2026)
- Added the `site-not-found-retention-days` config, the *Broken links* menu entry (advanced tier, editor role) and the twelve `config`/`site_config` keys behind them in the three catalogues (23/08/2026)
- Added `NotFoundSubscriberTest`, `NotFoundCrudControllerTest`, `NotFoundAlertProviderTest` and `NotFoundCleanupCommandTest`, and extended `RedirectCrudControllerTest` with the prefill (23/08/2026)
- The README documents it next to the redirects, and says why Monolog is deliberately not that place (23/08/2026)
- `UserRegistrar::register()` returns `void`, an undelivered confirmation e-mail no longer reporting a registration as failed (23/08/2026) [BC-Break]
- The `register` scaffold action returns `true` once the account is persisted, and `UserRegistrarTest` covers the undelivered e-mail (23/08/2026)
- Added the `config-not-found` guided project, walking a dead link to the redirect that answers it (23/08/2026)
- Added its fifteen `label.guided_*`/`description.guided_*` keys to the three `config` catalogues (23/08/2026)
- `ResetPasswordRequestFormAction` refuses a `reset_password_request` form whose `email` field an admin renamed, instead of failing on an undefined key (23/08/2026)
- The `c975l-operations` skill carries the broken links, next to the redirects they become (23/08/2026)

### UiBundle

- The reviews left SocialBundle and live here, with what visitors write on the site: one `Review` entity, one `site_review` table, `source` telling an import from a submission (23/08/2026) [BC-Break]
- `Review` carries `ownerType`/`ownerId`, the same vocabulary as `Rating`: a book gathers a score and a text under one word (23/08/2026)
- Added `ReviewStatus` (`pending`/`published`/`rejected`): a submission is held until someone lets it through, an import is born published (23/08/2026)
- Only published reviews are ever served, every visitor-facing query going through the same filter (23/08/2026)
- Added `ReviewService`: what a submission is born as, what publishing does to the owner's average, and where an answer goes (23/08/2026)
- Publishing a scored review records it in `Rating` under a key derived from the author's e-mail, and rejecting it takes it back out (23/08/2026)
- Added `RatingService::record()` and `withdraw()`, which store and remove a score without the toggle `vote()` needs (23/08/2026)
- Added `GET|POST /review/{ownerType}/{ownerId}` and `ReviewType`: name, e-mail, optional score and text, honeypot, no account (23/08/2026)
- The submission form is a page of its own, the reviewed pages being served from a shared cache no session may travel with (23/08/2026)
- Added the `ui_review` rate limiter, three an hour per caller (23/08/2026)
- Added `ReviewReplyPublisherInterface` and `ReviewReplyRegistry`: a platform's answer is pushed by whoever brought the review (23/08/2026)
- The moderation screen publishes and rejects a local review, deletes it, and only ever answers an imported one (23/08/2026)
- Added `ui_reviews()` and `ui_reviews_enabled()`, plus `components/Review/List.html.twig` (23/08/2026)
- Added `ui-enable-reviews`, which replaces `social-enable-reviews` (23/08/2026) [BC-Break]
- Added `ReviewVerifierInterface` and its registry: a bundle says whether the person leaving a review got hold of what they are reviewing, and the "vérifié" badge is earned rather than assumed (23/08/2026)
- `ReviewService::submit()` settles `verified` once, at submission, and never recomputes it - an order archived years later must not un-verify a review (23/08/2026)
- `label.review_form_moderation_notice` says what makes a review verified, art. L111-7-2 asking the site to state its own check (23/08/2026)
- The French rating tally counts votes and no longer "avis", the word now standing for the written reviews on the same page (23/08/2026)
- Added the `credit-card` ratio to the flip card, the ID-1 format of a bank card - `FlipCardType::RATIO_CHOICES`, which is the slider's own list plus that one shape (23/08/2026)
- Added `label.ratio_credit_card` to the three `ui` catalogues (23/08/2026)
- Added `.flip-card-ratio-credit-card` to `sass/_flip-card.scss` and rebuilt the stylesheets (23/08/2026)
- `FlipCardAccessibilityTest` reads the closed list off the form's own choices rather than restating it, and checks every offered ratio has a class (23/08/2026)
- The README documents the shape and names `c975l/payment-bundle`, which draws a gift card with it (23/08/2026)
- Added `Contract\PdfGeneratorInterface` and `Service\DompdfGenerator`, so a page a site publishes can be handed over as a file (23/08/2026)
- The engine fetches nothing remote and is penned under the site's public directory, a document being drawn out of markup an admin typed (23/08/2026)
- A paper size may be stated in millimetres, which is what a document that is an object rather than a page needs (23/08/2026)
- `composer.json` requires `dompdf/dompdf` `^3.1`: pure PHP, so a bundle installed by anybody imposes no runtime on them (23/08/2026)
- Added `Model\EmailAttachment` and `EmailSendRequest::$attachments`, files travelling with a message (23/08/2026)
- The debug preview names the attached files without carrying their bytes into the session (23/08/2026)
- Added `Service\WeasyPrintGenerator`, the other engine - a binary shelled out to, no Composer dependency added (23/08/2026)
- Added `Service\PdfGenerator`, which picks: `ui-pdf-engine` takes `auto`, `dompdf` or `weasyprint` (23/08/2026)
- `auto` asks the binary rather than the configuration, so one codebase across a fleet renders as well as each server allows (23/08/2026)
- `PdfGeneratorInterface` is aliased to the picker in `config/services.yaml`, three classes implementing it (23/08/2026)
- Added the `ui-pdf-engine` and `ui-pdf-weasyprint-path` configs and their `site_config` labels (23/08/2026)
- Added `Management\PdfEngineHealthCheckProvider`, saying which engine a site landed on (23/08/2026)
- Added `label.pdf_engine_summary_available` and `label.pdf_engine_summary_missing` to the three `ui` catalogues (23/08/2026)
- Added `DompdfGeneratorTest` and `PdfGeneratorTest`, and three cases to `EmailServiceTest` (23/08/2026)
- The README gained `Generating PDFs`, and the `c975l-media` and `c975l-forms-emails` skills carry the engine and the attachments (23/08/2026)
- Added `Service\LegalDocument`, one truth per legal document: the `legal_model` block's version where the site rewrote it, the model as shipped otherwise (23/08/2026)
- Added the `legal_document_html()` Twig function, which every page, file and attachment carrying a legal document reads (23/08/2026)
- Added `LegalDocumentController` and the `ui_legal_document_pdf` route, any legal document as a file, on every site (23/08/2026)
- The file is cached under `var/pdf/` and keyed by a hash of the rendered text, so a clause rewritten or a date changed regenerates it and nothing else does (23/08/2026)
- Added `LegalDocumentTest` (23/08/2026)
- Added `Contract\EmailAttachmentProviderInterface` and `Registry\EmailAttachmentRegistry`: a bundle says which documents it can draw, and draws the one asked for (23/08/2026)
- `EmailTemplate` carries an `attachments` column, the kinds an admin ticked - which files an e-mail travels with is stored, not coded (23/08/2026)
- `EmailTemplateCrudController` shows those kinds as checkboxes, and nothing at all on a site whose bundles offer none (23/08/2026)
- Added `EmailTemplateRenderer::attachmentsFor()`, read off the site's own row and handed to `EmailSendRequest::$attachments` (23/08/2026)
- Added `Service\LegalDocumentAttachmentProvider`: every legal model the site publishes, attachable, named in the recipient's language (23/08/2026)
- Added `label.email_attachments` and `description.email_attachments` to the three `ui` catalogues (23/08/2026)
- Added `EmailAttachmentRegistryTest` and `LegalDocumentAttachmentProviderTest`, and four cases to `EmailTemplateRendererTest` (23/08/2026)
- `EmailTemplate` carries a `locale`, unique with its name: one e-mail, one row per language it is written in (23/08/2026) [BC-Break]
- Added `EmailTemplateRepository::findForRendering()`, trying the recipient's language, then the site's, then any (23/08/2026)
- `EmailTemplateRenderer::renderNamed()` takes the recipient's locale, which is neither the request's nor the site's (23/08/2026)
- `FormSeeder::ensureEmailTemplate()` seeds one row per enabled language, the site's own always getting one (23/08/2026)
- Added `EmailBlock::TYPE_SLOT`, a fragment the sending code renders and hands over, named by the block's label (23/08/2026)
- A slot holding nothing renders nothing, so an order with no gift card shows no empty row (23/08/2026)
- Added `EmailTemplateProviderInterface` and its registry: a bundle declares its e-mails once, and the seeder, the command and the health check all read that (23/08/2026)
- Added `c975l:ui:email-templates:ensure`, safe on every deployment, which is what reaches a site built before a bundle gained an e-mail (23/08/2026)
- Added `EmailTemplateHealthCheckProvider`, reporting the e-mails whose wording no admin can edit yet and the ones that would go out empty (23/08/2026)
- `EmailTemplateRenderer::renderNamed()` renders the declaration itself when the site has no row for it, so a template deleted in the back-office is an uneditable e-mail rather than a missing one (23/08/2026)
- Added `EmailTemplateFactory`, the one place a declaration becomes an `EmailTemplate` - shared by the seeder, which persists it, and the renderer, which does not (23/08/2026)
- A missing template row reads as a warning and no longer as an error, the e-mail still leaving (23/08/2026)
- Added `EmailBlock::DATA_TYPES` and `isDataBlock()`: a slot and a fields table are what an e-mail is for, not decoration (23/08/2026)
- A seeded template keeps its data blocks - they move, they are never deleted, and their kind and slot name are locked (23/08/2026)
- `c975l:ui:email-templates:ensure` adopts the templates a site had before e-mails carried a language, instead of seeding a duplicate beside each one - a generated migration brings the column and never the rows (23/08/2026)
- Added `FormEditUrl`: the pencil over a form block opens the Form's own screen, where its fields are (23/08/2026)
- The email preview carries a pencil back to the screen it is composed on (23/08/2026)
- Added `label.locale` and `label.email_block_type_slot` to the `ui` catalogs, and `error.email_template_name_locale_taken` to `validators` (23/08/2026)
- Added `tests/Management/EmailTemplateHealthCheckProviderTest.php`, and cases for the slot block and the recipient's language (23/08/2026)
- `EmailTemplate` carries `seededBlocks`, the data blocks it has already been offered - what tells a template that never received one from a template whose admin removed it (23/08/2026)
- `c975l:ui:email-templates:ensure` backfills the data blocks a declaration gained since a template was seeded, appended at its end, once each and never again (23/08/2026)
- Wording is never backfilled: a sentence is the admin's to write and has no identity to match on (23/08/2026)
- `FormSeeder::ensureEmailTemplate()` returns how many blocks it backfilled, and the command reports them (23/08/2026)
- `FormSeeder::ensureEmailTemplate()` adopts a template written before e-mails had a language instead of seeding a duplicate beside it, so `c975l:config:user-create` no longer has to wait for `c975l:ui:email-templates:ensure` (23/08/2026)
- UPGRADE.md says what the `locale` column costs a site already running: the `ALTER`, the unique index moving to `(name, locale)`, and the command to run once after the migration (23/08/2026)
- `EmailTemplateRenderer::attachmentsFor()` no longer overwrites a language the context carries with the one it was not given, so a document travels in the reader's (23/08/2026)
- Added `Review::SCALE`: a review is scored out of five, whatever `ui-rating-scale` says for the ratings, and the form no longer offers a note the reviews are not read on (23/08/2026)
- Added `PrivateFileResponseFactory::createInlineResponse()`, what a paywall needs and the download response cannot give: a private file drawn or played in the page instead of being saved (23/08/2026)
- That response is marked `private` and `nosniff`, and leaves `BinaryFileResponse` free to answer `Range` requests - without them a video plays from its start and cannot be moved through (23/08/2026)
- Extended `PrivateFileResponseFactoryTest` with the inline response, its private cache directive and its fallback to the file's own name (23/08/2026)
- The README and the `c975l-media` skill document it beside the download response, with the access check named as staying the caller's (23/08/2026)
- `layout.html.twig` becomes the single source for the `<head>`, SiteBundle's layout extending it instead of restating it (23/08/2026)
- Added the `header`, `main`, `heading`, `container`, `share`, `navigationBottom` and `footer` blocks, what a child layout fills without touching the shell (23/08/2026)
- A child layout's own values - `ogImageMedia`, `headingDisplayed`, `bodyClasses`, `bodyControllers` - are read here without this file knowing one of its entities (23/08/2026)
- The body carries `bodyClasses` and `bodyClass`, so a screen laid on its own background paints the navbar and the footer with it (23/08/2026)
- The `password` controller is declared on the body, one declaration covering a page carrying several forms (23/08/2026)
- Added `<link rel="alternate" hreflang>`, printed when the rendering template hands over the whole group (23/08/2026)
- The preconnect list merges `site-preconnect` with Matomo's origin, where the shell only ever printed Matomo's (23/08/2026)
- A flash label outside the four tinted variants falls back on `info`, instead of printing black ink on the dark page (23/08/2026)
- A flash message keeps the line breaks it was written with (23/08/2026)
- `og:image:width` and `og:image:height` read the media's intrinsic pair, a column an admin may have typed as a css length being no pixel count (23/08/2026)
- The style nonce is minted next to the script one and printed as `csp-nonce`, the value Turbo nonces its progress bar's own `<style>` with (23/08/2026)
- The share buttons band is included with `ignore_missing`, so a site not installing SocialBundle still compiles (23/08/2026)
- The scroll buttons and the table of contents point at a bare `#anchor` again, the `<base href>` they were working around being gone (23/08/2026)
- Added `ReviewCollectionSourceProvider`: the published reviews are a source of the generic `collection` block, so they need no block kind of their own (23/08/2026)
- Added `ReviewCacheInvalidationListener`, emptying the `ui_reviews` tag once per flush rather than once per row (23/08/2026)
- Added the `emailDataBlock` controller, which takes away the button that would drop a data block the save puts back (23/08/2026)
- Added `BodyClassBlockTest`, `CspNonceMetaTest`, `FlashVariantTest`, `FlashesSessionGuardTest`, `HeadAssetTrackingTest`, `RobotsMetaTest`, `ShareImageMetaTest`, `UrlMetadataFallbackTest` and `OptionalBundleTemplateTest` (23/08/2026)
- The README gained `The page layout` and `Visitor reviews`, the two subjects this lot left undocumented (23/08/2026)
- The `c975l-forms-emails` skill carries the declared e-mail, its language and its data blocks, and `c975l-ui-assets` the layout they render in (23/08/2026)
- Added `EmailTemplateFactoryTest`, `EmailTemplateProviderRegistryTest`, `EmailTemplateRepositoryTest`, `FormEditUrlTest`, `WeasyPrintGeneratorTest`, `PdfEngineHealthCheckProviderTest` and `LegalDocumentControllerTest` (23/08/2026)
- Added a test for each of the four new provider passes, as every other one carries (23/08/2026)
- The reviews index carries a line saying what the screen moderates, and `label.info_reviews` joins the three `ui` catalogues (23/08/2026)
- The README shows the block gallery as a picture (`.github/images/UiBlocks.png`) (23/08/2026)

## v1.14.1

Debug mode shows every email, whatever sent it

### UiBundle

- `EmailService` leaves its debug preview in the session, every email of the site being shown the same way whatever sent it (22/08/2026)
- `EmailService::consumeDebugPreview()` becomes `consumeDebugPreviews()`, returning one preview per email (22/08/2026) [BC-Break]
- Removed `Contract\DebugPreviewCapableInterface` and the `FormController` branch reading it (22/08/2026) [BC-Break]
- `SendEmailFormAction` no longer declares a preview of its own, a form action having nothing left to implement (22/08/2026) [BC-Break]
- Added `Email:DebugPreview`, rendered by the layout above the flashes (22/08/2026)
- Added `Twig\EmailDebugExtension` and its `ui_email_debug_previews()` function (22/08/2026)
- Added `label.email_debug_preview` to the three `ui` catalogues (22/08/2026)
- Added `.email-debug-preview` to `sass/_iframe.scss` (22/08/2026)
- The README documents the single circuit and the component showing it (22/08/2026)
- The `c975l-forms-emails` skill carries the session preview and the component drawing it (22/08/2026)
- Added `EmailDebugExtensionTest` and `DebugPreviewMarkupTest`, and extended `EmailServiceTest` (22/08/2026)

## v1.14.0

A visitor puts aside what the site publishes and finds it back

### ConfigBundle

- `Security\SessionNonceGenerator` renamed `Security\CookieNonceGenerator`: the nonce is held in a cookie rather than in the session, which opened a connection to the session store on every request of every visitor - 14 331 rows in ten days on a site nobody logs into (21/08/2026) [BC-Break]
- Added `EventSubscriber\CspNonceCookieSubscriber`, sending that cookie ahead of NelmioSecurityBundle's signing listener (21/08/2026)
- Added `EventSubscriber\ProfilerNonceSubscriber`, the web debug toolbar nonced with the visit's own nonce rather than one of its own, so it still runs after a Turbo navigation (22/08/2026)
- `csp_nonce` prepended to `nelmio_security.signed_cookie.names`, so only a value this server issued is ever read back (21/08/2026)
- That cookie is named `__Host-csp_nonce` over https, a subdomain no longer able to hand the parent domain a nonce it knows (22/08/2026)
- `hash_algo` stated on that prepended config, its default being deprecated since `nelmio/security-bundle` 3.4 and changing in 4.0 (22/08/2026)
- `RedirectSubscriber` returns before querying for a path that is a static asset, a missing file no longer turning into a database connection (21/08/2026)
- That guard covers `/assets` and `/bundles` only, a removed upload under `/medias` being redirectable again (22/08/2026)
- `Redirect` refuses a `fromPath` the web server answers itself, rather than storing a row that could never fire (22/08/2026)
- Added `CookieNonceGeneratorTest` and `CspNonceCookieSubscriberTest`, `SessionNonceGeneratorTest` removed (21/08/2026)
- Added `Command\SessionsCleanupCommand`, deleting the expired rows of the `sessions` table PHP's own garbage collection only prunes on a dice roll (22/08/2026)
- `ConfigMaintenanceTaskProvider` declares it nightly, so no site adds a cron line for it (22/08/2026)
- Added `SessionsCleanupCommandTest`, and the scaffold's `AnonymousSessionTest`, which fails a site starting a session on a plain visit (22/08/2026)
- `c975LConfigBundleTest` covers the prepended `signed_cookie`, and `ConfigMaintenanceTaskProviderTest` the session cleanup task (22/08/2026)
- Extended `RedirectTest` and `RedirectSubscriberTest` for the static path refused and skipped (22/08/2026)
- `SkillsTest` matches a constant quoted by a skill through its type, `const string FOO` answering no to the plain substring it looked for (22/08/2026)
- Added the `site-address` config, the seller's postal address the model withdrawal form asks for - left empty by a site run from a home (22/08/2026)
- Added `Security\Voter\BackOfficeAccessVoter`, the floor the back office is entered on: any of the two role configs or `ROLE_SUPER_ADMIN`, each held outright, no `role_hierarchy` being shipped (22/08/2026)
- The dashboard is gated by that attribute rather than by `site-role-admin`, an editor standing in the back office at last (22/08/2026)
- `WhatsNewController` and `GuidedProjectController` moved to that same floor (22/08/2026)
- `ConfigCrudController` states the admin bar on its own index and edit, the screen having been unreachable for want of a menu entry until now (22/08/2026)
- `MenuProviderInterface::getMenus()` takes an optional `role`, `MenuBuilder` falling back on the admin bar every entry used to be given (22/08/2026)
- `MenuProvider` and `SocialMenuProvider` name the editor bar on the redirects, "What's new" and url metadata entries (22/08/2026)
- The four alert providers of this bundle carry the role of the screen they link to, an editor no longer reading an alert about something they cannot open (22/08/2026)
- The four guided projects carry theirs too, none being offered to someone its very first step turns away (22/08/2026)
- `OnboardingStepBuilder` skips a menu the current user lacks the role for, as it already skipped a link (22/08/2026)
- The essential-actions checklist is built for an admin alone, its heading no longer standing above nothing (22/08/2026)
- `ConfigCrudController::index()` denies the admin bar itself, the "pick a group" screen never reaching the branch EasyAdmin enforces it in (22/08/2026)
- `CspNonceCookieSubscriber` marks the response carrying the cookie private, a shared cache no longer able to hand one visitor's nonce to everyone (22/08/2026)
- The "What's new" link is barred by `BackOfficeAccessVoter::ACCESS`, the very attribute its screen denies on (22/08/2026)
- `_shortcuts.html.twig` draws the "Shortcuts" heading itself, an editor no longer reading it above an empty grid (22/08/2026)
- Added `BackOfficeAccessVoterTest`, and extended `DashboardControllerTest`, `ConfigCrudControllerTest`, `MenuBuilderTest`, `MenuProviderTest`, `SocialMenuProviderTest`, `OnboardingStepBuilderTest`, `ConfigGuidedProjectProviderTest` and the four alert provider tests (22/08/2026)
- `ShortcutBuilder::getShortcuts()` renamed `getCategories()`, the dashboard drawing one titled row per category rather than a single grid where an export sat next to a toggle (22/08/2026) [BC-Break]
- `_shortcuts.html.twig` takes `categories` and `index.html.twig` passes it `shortcutCategories` (22/08/2026) [BC-Break]
- A category row is not drawn at all when the current user has the role for none of its tiles (22/08/2026)
- Added `ShortcutProviderInterface::CATEGORY_TOGGLE`, the row an admin scans to read what the site currently has switched on (22/08/2026)
- The registration and maintenance tiles moved to that category (22/08/2026)
- A tile whose `active` is true wears `shortcut-tile-warning`, on Bootstrap's subtle warning tokens (22/08/2026)
- The "Update the AI crawlers" tile no longer states `active`, being a one-shot regeneration rather than a toggle (22/08/2026)
- Added `.shortcuts-category` to `management.scss`, the row heading quieter than the "Shortcuts" one above it (22/08/2026)
- Added `label.shortcuts_category_toggle` to the three `config` catalogues (22/08/2026)
- Added `ShortcutTileWarningTest`, and extended `ShortcutBuilderTest`, `ConfigShortcutProviderTest` and `ManagementTargetsTest` (22/08/2026)

### UiBundle

- `ThemeVariablesCssListener` derives the ink of a button from the theme colour behind it, dark mode included (22/08/2026)
- `--button-color`, `--button-link-color`, `--button-icon-invert` and the secondary pair read that derivation, their stated values becoming the fallback (22/08/2026)
- Added `--button-status-color`, `--button-grey-background` and `--button-grey-color`, the inks of the fixed-background variants (22/08/2026)
- `.btn-grey` writes dark (22/08/2026)
- `.slider-play-pause` takes `--button-color` in place of a stated white (22/08/2026)
- The scaffolded `ui.css` carries the three new tokens and the derived defaults (22/08/2026)
- Four cases added to `ThemeVariablesCssListenerTest` (22/08/2026)
- `infinite-scroll.js` stops growing the listing while a scroll heading for an anchor is under way, the button pulling to the bottom of the page having landed in the middle of a listing that kept loading under it (22/08/2026)
- It grows again on the visitor's own scroll - a wheel, a touch or a key - the footer they asked for not being a request for more items (22/08/2026)
- Added `assets/js/scroll-buttons.js` and `<twig:c975LUi:Scroll:Buttons/>`, the two buttons a long page is walked with and the scrolling of every same-page anchor, moved over from SiteBundle: a satellite bundle's listing paused its growth only on a site installing SiteBundle, which neither ShopBundle nor BookBundle requires (22/08/2026)
- `templates/layout.html.twig` renders them, carrying the `id="top"` and the `span id="bottom"` they point at, so an app running without SiteBundle gets them too (22/08/2026)
- Added `sass/_scroll-buttons.scss` and the `--back-pull-background-color` pair, the buttons laid out by the `fade-in`/`fade-out` classes rather than by an inline style a nonced `style-src` drops (22/08/2026)
- Added `@keyframes fadeOut` and the bare `.fade-in`/`.fade-out` classes, until now declared by SiteBundle for a fadeOut only ShopBundle shipped (22/08/2026)
- Added `label.top` and `label.bottom` to the three `ui` catalogues, the buttons' labels having been hardcoded in English (22/08/2026)
- Added `ScrollButtonsControllerTest`, `BottomBarOffsetTest` moved over from SiteBundle, and the pause added to `InfiniteScrollControllerTest` (22/08/2026)
- A compact rating row keeps a tap size that fits the card it sits in: five icons at the coarse-pointer size measured 191px in a 174px catalog card, whose overflow clipped the outer two (22/08/2026)
- The flashes of the layout and of the `Form` component are only read when the visitor can actually hold one, reading `app.flashes` being enough to start a session (21/08/2026)
- That guard is the `ui_can_hold_flash()` function, `{% block flashes %}` now wrapping it rather than the other way round: a theme overriding the block no longer loses it for every visitor without a session (22/08/2026)
- Added `Twig\FlashExtension` and its test (22/08/2026)
- A lit rating icon is painted in the color of its own sign - golden for a star, red for a heart, blue for a thumb, golden for a smile - where the four were the site's one accent and a heart read as a star drawn twice (22/08/2026)
- The color is held in `sass/_rating.scss` beside the glyph and offered to no theme: it belongs to the sign, not to the site, and `--rating-on` still takes every glyph back to one accent for a site wanting that (22/08/2026)
- `ScaffoldThemeTest` lists `--rating-icon-on` among the per-variant properties, with why a value in `:root` would undo the whole thing (22/08/2026)
- A row of cards flushes its last line to the start again, an item carrying a `.width-*` utility no longer keeping the `margin: 0 auto` that ate the line's free space (22/08/2026)
- Added `Entity\Favorite`, `Repository\FavoriteRepository` and `Service\FavoriteService`: a visitor puts anything the site publishes aside, the thing being named (`ownerType`/`ownerId`) rather than related (22/08/2026) [DB-Migration]
- Added `Contract\FavoriteItemProviderInterface` and `Registry\FavoriteItemRegistry`, what turns a stored name and id back into a `CollectionItem` a page can draw (22/08/2026)
- Added `FavoriteItemProviderPass`, so a provider is auto-discovered like every other one of this bundle (22/08/2026)
- Added `Controller\FavoriteController` and its three routes, none of them taking a csrf token nor letting the server open a session (22/08/2026)
- `ui_favorite` prepended to `framework.rate_limiter`, so those routes are never served unlimited (22/08/2026)
- Added `<twig:c975LUi:Favorite:Button>` and the `/favorites` page, an empty shell the list is fetched into (22/08/2026)
- A list started anonymously is handed over to the account on the next authenticated request carrying its token (22/08/2026)
- Added `assets/js/favorite.js`, `favorites.js` and `favorite-store.js`, the token minted on the click and never before (22/08/2026)
- Added `sass/_favorite.scss` and the `--favorite-*` tokens, commented out in `scaffold/assets/styles/themes/ui.css` (22/08/2026)
- The filled wishlist heart is painted in the red the rating heart is read in, rather than in the site's secondary color (22/08/2026)
- Added `Management\LinkableRouteProvider`, offering `/favorites` to SiteBundle's menus - the page was reachable by typing its url alone (22/08/2026)
- Added `assets/js/favorite-count.js`, how many things are put aside painted beside a menu's link to the list, from this browser's own store and never fetched (22/08/2026)
- `favorites.js` announces the count it just fetched under the heart's own event, a navbar whose browser was behind correcting itself on that visit (22/08/2026)
- Added the `favorite_link` block and `Form\Block\FavoriteLinkType`, the menu item leading to that page with the heart and the count - offered from here rather than declared in SiteBundle, the feature being this bundle's (22/08/2026)
- Added `label.category_navigation` to the `ui` catalog, the category that block is picked under (22/08/2026)
- Added `FavoriteLinkBlockTest` (22/08/2026)
- Added `Service\RatingSnippetBuilder`, the schema.org `AggregateRating` fragment a bundle nests in the node of the thing rated (22/08/2026)
- Added `FavoriteServiceTest`, `FavoriteItemRegistryTest`, `FavoriteRepositoryTest`, `FavoriteTest`, `FavoriteControllerTest`, `FavoriteItemProviderPassTest` and `RatingSnippetBuilderTest` (22/08/2026)
- Added `FavoriteButtonControllerTest`, holding the three scripts, the barrel and the component to what each of them assumes of the others (22/08/2026)
- `SkillsTest` matches a typed constant too, this bundle shipping its own copy of that check (22/08/2026)
- The `france/terms-of-sales` model carries a `delivery` section: shipping zone, costs left to the shop, and the thirty-day default of article L 216-1 (22/08/2026)
- Its `withdrawal` section is written for goods too, the fourteen days running from reception, with the digital-content exception of article L 221-28 (22/08/2026)
- Added the `withdrawal.form` sub-section, the model withdrawal form of the annex to article R 221-1 (22/08/2026)
- Added a `returns` section: return delay and costs, condition of the goods, refund of the standard delivery costs (22/08/2026)
- Added a `warranties` section, holding the two boxes of the annex to article D 211-2 verbatim, goods and digital content each in their own sub-section (22/08/2026)
- Added `.legal-boxed`, the frame those two notices and the withdrawal form are only compliant inside (22/08/2026)
- `site-address` added to the `legal_var()` whitelist, printed line by line as the hosting provider is (22/08/2026)
- The Spanish models are written with their accents, `terms-of-sales.es`, `copyright.es` and `privacy-policy.es` carrying none (22/08/2026)
- `MenuProvider` names the editor bar on the media library, the fonts and the site graphics, those screens being the editor's own (22/08/2026)
- `AiAlertProvider` carries the admin bar its own screen states (22/08/2026)
- `FavoriteService::toggle()` answers with the count the drawer will show, a favorited item since unpublished no longer making the badge alternate (22/08/2026)
- `infinite-scroll.js` resumes on `pointerdown` too, a listing paused by the anchor button no longer staying so for whoever drags the scrollbar (22/08/2026)
- Extended `MenuProviderTest`, `AiAlertProviderTest` for those bars, and `FavoriteServiceTest` and `InfiniteScrollControllerTest` for the two above (22/08/2026)
- Added `Controller\Management\EmailDebugShortcutController` and its tile, the `email-debug` config flipped from the dashboard rather than found on the Config screen (22/08/2026)
- That tile sits in `CATEGORY_TOGGLE` and stays warning-colored while the mode is on, nothing leaving the site for as long (22/08/2026)
- `UiShortcutProvider` reads that config for the tile's label and its state (22/08/2026)
- Added `label.email_debug_enable`, `label.email_debug_disable` and their two flashes to the three `ui` catalogues (22/08/2026)
- Added `public/images/up-arrow.png` and `down-arrow.png`, the glyphs `_scroll-buttons.scss` paints, moved over from SiteBundle with the buttons (22/08/2026)
- The `c975l-forms-emails` skill carries the debug preview mode and the tile switching it (22/08/2026)
- Added `EmailDebugShortcutControllerTest`, and extended `UiShortcutProviderTest`, `ManagementTargetsTest` and `LegalModelPlaceholdersTest` (22/08/2026)

## v1.13.4

A rating row is big enough to tap where the pointer is coarse

### UiBundle

- A rating row is drawn at `--rating-size: 2.2rem` under `pointer: coarse` (21/08/2026)
- The enlarged icons are spaced apart, two of them no longer reading as one target (21/08/2026)
- Added `RatingTouchTargetTest` (21/08/2026)

## v1.13.3

A catalog card carries the score without the sentence beside it

### UiBundle

- `<twig:c975LUi:Rating:Rating compact="true"/>` prints the score alone, what a catalog card has room for (21/08/2026)
- A compact widget nobody voted on says nothing, the empty row of icons saying it already (21/08/2026)
- On a scale of 1 the count stays, there being no average to drop it for (21/08/2026)
- The widget takes an `aggregate`, the tally a listing already read, so a row of cards runs no query of its own (21/08/2026)
- `ui_rating()` takes that tally as a fifth argument, reading its own only when none is handed over (21/08/2026)
- Added `.rating-vote--compact`, smaller and centered, its tally holding a line of its own height (21/08/2026)
- Added `<twig:c975LUi:Search:Busy/>`, the sign a live search gives while it is fetching (21/08/2026)
- It keeps its place when silent, so the results below it do not jump (21/08/2026)
- It goes visible through `data-loading="addClass(...)"`: `show` writes a style a `style-src` without `unsafe-inline` refuses (21/08/2026)
- Added `label.searching` and `sass/_search-busy.scss` (21/08/2026)
- Added `video_watch_url`, where a video is watched on its platform rather than played inside the page (21/08/2026)
- It carries the params the embed url does, a YouTube playlist opening at `/playlist?list=` and an unlisted Vimeo keeping its access token (21/08/2026)
- TikTok is addressed by its legacy mobile permalink, its own page needing an author handle nothing stores (21/08/2026)
- Added `--cards-gap`, read by the `.cards` row and by the card widths measured off it (21/08/2026)
- The buttons of a `.flex-center` row group at its center, their `margin: 1em auto` no longer absorbing the free space (21/08/2026)
- `a.btn` states its layout apart from the ink it restates in each state, so hovering a button in a row no longer moves it (21/08/2026)
- Extended `RatingRuntimeTest`, `RatingVoteMarkupTest`, `RatingVoteControllerTest`, `VideoExtensionTest` and `CardMeasureTest` (21/08/2026)
- Added `SearchBusyTest` and `ButtonRowLayoutTest` (21/08/2026)

## v1.13.2

A card carries a mention at the end of its title band

### UiBundle

- `<twig:c975LUi:Card:Card>` takes a `titleAside`, a second mention at the end of the header band - a date, a price, a count (21/08/2026)
- A band holding one lays its two parts out in flex, the title at the start and the mention at the end (21/08/2026)
- Added `--card-header-aside-size` and `--card-header-aside-opacity`, the mention being read second on its line (21/08/2026)
- A card given no mention keeps the markup it had, its title still a direct child of `.card-header` (21/08/2026)
- Added `CardTitleAsideTest` and `CardHeaderAsideTest` (21/08/2026)

## v1.13.1

A guided tour opens the field catalog no menu entry names

### UiBundle

- Added the `ui-form-field-template` guided project, walking the catalog reached from the Forms and Email templates toolbars alone (21/08/2026)
- Added its labels and descriptions to the `ui` translations (21/08/2026)
- Added `RatingRepository::deleteForOwners()`, deleting the ratings of a whole set of things at once (21/08/2026)
- `AiAlertProvider` names its target through `AiAssistantController::INDEX_ROUTE` instead of the route string (21/08/2026)
- Extended `RatingRepositoryTest` and `UiGuidedProjectProviderTest` (21/08/2026)

## v1.13.0

A visitor rates anything the site publishes if desired

### UiBundle

- Added `Entity\Rating`, `Repository\RatingRepository`, `Service\RatingService` and `Controller\RatingController`: a visitor rates anything at all, the rated thing being named (`ownerType`/`ownerId`, the vocabulary `BlockOwnerResolverInterface` already round-trips) rather than related, so no bundle maps a collection it never reads and a listing prints its averages in one query (20/08/2026) [DB-Migration]
- Added `<twig:c975LUi:Rating:Rating ownerType="book" ownerId="…"/>`, `ui_rating()` and `ui_ratings()` — the read-only `Progress:Rating` row with buttons on it, the tally rendered server-side and the visitor's own vote painted over it by the browser, the rated page being public and shared (20/08/2026)
- Added `ui-rating-icon` (star, heart, thumbs-up, face-smile) and `ui-rating-scale` (1 to 10): a scale of 1 is a "like", where the count replaces the average and clicking the icon again takes the vote back (20/08/2026)
- Added `rating.js`, minting its 32-hex token on the click and never before — nothing is stored for a visitor who merely reads the page, which is what keeps the widget out of consent territory; an authenticated visitor is keyed on their account instead, and votes once across their devices (20/08/2026)
- `POST /rating/{ownerType}/{ownerId}` answers `no-store` and takes no csrf token, which would open a session whose `Set-Cookie` the shared cache would hand to the next visitor: a json body, an `Origin`/`Referer` of this site and the new `ui_rating` limiter stand in its place (20/08/2026)
- Added `public/icons/heart.svg` and `thumbs-up.svg`, and moved the `.rating*` rules out of `sass/_progress.scss` into `sass/_rating.scss`, where each offered glyph is masked and the row previews up to the icon under the pointer (20/08/2026)
- Added `RatingTest`, `RatingRepositoryTest`, `RatingServiceTest`, `RatingControllerTest`, `RatingRuntimeTest`, `RatingVoteMarkupTest` and `RatingVoteControllerTest` (20/08/2026)
- The bare `ui_form_submit` route now renders through a page shell (`form/page.html.twig`), the app's own layout first, then SiteBundle's, then this bundle's (19/08/2026)
- Served bare, it carried neither the stylesheet hiding the honeypot field nor the importmap the `captcha` Stimulus controller needs, so every submission was rejected as a bot (19/08/2026)
- That page is never indexed, whichever Page carries the matching "form" Block being the canonical address (19/08/2026)
- `ui_form_fragment` is unchanged and stays bare, being embedded in an already-rendered page (19/08/2026)
- Added `BlockRepository::preloadSlots()`, initializing the slots of a whole tree of blocks, and their medias, in one query per level of depth (19/08/2026)
- A container's slots being a lazy collection, every render walking the tree read one query per block, the leaves included - a joined level only moved the problem one step down (19/08/2026)
- `FontPreloadExtension` reads the fonts once for the whole computation instead of once per font family (19/08/2026)
- Added `BlockRepositoryTest`, and a `FontPreloadExtensionTest` case on the single read (19/08/2026)
- `ImportmapProvider` declares `@c975l/ui-bundle/handlers.js`, PaymentBundle's basket handlers importing the language reading and the translation from it rather than copying them (20/08/2026)
- `<twig:c975LUi:Audio:Audio>` takes a `sticky`, the player then resting against the bottom of the screen (`audio-figure--sticky`, `--audio-sticky-background`) (20/08/2026)
- Added `ea-index-sort.js`, reordering an EasyAdmin index by dragging its rows (20/08/2026)
- Added `infinite-scroll.js`, growing a paginated listing as the visitor scrolls, its next link left as an ordinary link (20/08/2026)
- Added `InfiniteScrollControllerTest` (20/08/2026)
- Added `sort-icon.js`, the move grip shared by both sortables (20/08/2026)
- Added `<twig:c975LUi:Text:Toc>`, a page's summary of anchors - sticky bar of chips on a phone, column from 1200px on (20/08/2026)
- Added `toc.js`, marking the section being read through an `IntersectionObserver` (20/08/2026)
- Added the `--toc-*` tokens, `sass/_toc.scss` and the `toc-target` room-leaving class (20/08/2026)
- Added `label.toc` to the `ui` translations (20/08/2026)
- Added `TocControllerTest`, `TocStyleTest` and `TocMarkupTest` (20/08/2026)
- `field-focus.js` reaches a `CollectionField`, which prints no name of its own, through its entries or its prototype (20/08/2026)
- Donovan's rephrase toolbar now reaches every EasyAdmin `TextEditorField`, not only `TrixEditorType` (20/08/2026)
- Added `AiRephraseThemeTest` (20/08/2026)
- `img.icon` reads `--icon-filter`, an icon laid on the page itself following its ambience instead of keeping its file's black (20/08/2026)
- `.btn .icon` is painted with the button's own ink through `--button-icon-invert`, a template no longer stating a color the site cannot retune (20/08/2026)
- `.slider-sized` states a width and drops its ratio, an `aspect-ratio` left beside the height the controller writes driving the width instead and overflowing the column (20/08/2026)
- A collection's sorting markers are `data-ui-*`, any field naming a group exchanging rows with another naming the same one - `data-block-collection` becomes `data-ui-sort-group`, `data-block-container-id` becomes `data-ui-move-target` (21/08/2026) [BC-Break]
- The drop zone of an empty block collection is visible again, its rule still naming `[data-block-collection]` (21/08/2026)
- A rating's scale is read from `ui-rating-scale` and no longer from the request body, a forged POST having stored a 10 on a site rated out of five and the public average reading "7.3/5" - `RatingService::vote()` drops its `$scale` argument (21/08/2026) [BC-Break]
- A double-click on the vote sends one request only (`rating.js`), and two simultaneous votes answer 409 instead of 500, `uniq_rating_owner_voter` now being caught (21/08/2026)
- A separator splits the average from the vote count under the icons, "4/5 1 avis" having read as "4/51 avis" (`Rating:Rating`, `rating.js`) (21/08/2026)
- The consent cover of a third-party video holds the width of the player it stands in for, the size being applied on connect and bounding the whole component (`video-iframe.js`) (21/08/2026)
- That cover takes a panel's radius and not a button's, a theme drawing its buttons as pills having made it a large oval (`--radius-panel`) (21/08/2026)
- Its message centers itself, a `div { text-align: left }` from another bundle of the stack being an element selector that wins over inheritance (21/08/2026)
- The `confetti` controller reads `document.readyState` instead of subscribing to a `DOMContentLoaded` already fired, a dynamic import mostly connecting after it (21/08/2026)
- The `confetti` controller downloads nothing at all for a visitor asking for less animation, the library keeping its `disableForReducedMotion` besides (21/08/2026)

### ConfigBundle

- The "pick a group" screen of the configs carries the "show sensitive data" button (20/08/2026)
- `ConfigAlertProvider` alerts on a sensitive config filled but undecipherable, until now only logged (20/08/2026)
- Added `ConfigRepository::findSensitiveWithValue()` and `description.config_unreadable` to the `config` translations (20/08/2026)
- `ConfigService::loadAll()` leaves the configuration empty on an unreadable database instead of throwing, a schema predating the current entity having stopped the very commands that would migrate it (19/08/2026)

## v1.12.5

A file the database declares is looked for on the server

### UiBundle

- Added `Management\AbstractDeclaredFilesHealthCheckProvider`, checking that every file a bundle's rows name is under `public/` (19/08/2026)
- Added `Management\MediaFilesHealthCheckProvider` (kind `files-ui`), covering the media library, the site graphics and the uploaded fonts (19/08/2026)
- A declared file missing from the server is an error, never a warning: nothing else says it is gone (19/08/2026)
- The ok row is kept for a file in place, so a re-upload takes its row back to green (19/08/2026)
- `AbstractDeclaredFilesHealthCheckProvider` and `SvgFontsHealthCheckProvider` now declare themselves exhaustive, retiring the url a re-upload renamed (19/08/2026)
- A media carrying a role links to the Site graphics screen, one without to the media library (19/08/2026)
- Added `MediaRepository::findWithFilename()` and `FontRepository::findWithFilename()` (19/08/2026)
- Added `label.health_check_declared_file_found` and `label.health_check_declared_file_missing` in the three locales (19/08/2026)
- Added `MediaFilesHealthCheckProviderTest` (19/08/2026)
- The README documents the check, the watermark section pointing at it (19/08/2026)
- The `c975l-media` skill documents the check and how a bundle extends it (19/08/2026)

### ConfigBundle

- Added `Management\HealthCheckExhaustiveInterface`, for a provider whose run lists the whole of its domain (19/08/2026)
- `HealthCheckRunner` now drops the rows of a kind whose url an exhaustive provider no longer returns (19/08/2026)
- Added `HealthCheckResultRepository::deleteByKindNotInUrls()` (19/08/2026)
- The `files-ui` rows now show in the Health check page's Site section instead of the per-page table (19/08/2026)
- Added five `HealthCheckRunnerTest` cases covering the exhaustive purge (19/08/2026)
- Added three `ConfigCrudControllerTest` cases covering the restricted config guard (19/08/2026)
- The README documents a provider listing the whole of its domain (19/08/2026)
- The `c975l-operations` skill names the shared file check next to the declared urls one (19/08/2026)

## v1.12.4

The CI stops downloading again what it downloaded an hour ago

### The package

- Composer's archive cache is carried from one run to the next (17/08/2026)
- The cache is keyed on `composer.json`, so it owes nothing to a `composer.lock` this package does not version (17/08/2026)
- The workflow watches a push to main and pull requests only, no longer running twice for the same commit (17/08/2026)
- A `concurrency` group cancels a run that the next push has superseded (17/08/2026)
- `COMPOSER_TOKEN` is gone from the setup-php step, the redirect serving the archives dropping the header anyway (17/08/2026)

## v1.12.3

The CI fetches its dependencies as itself rather than anonymously

### The package

- The setup-php step passes `COMPOSER_TOKEN`, so Composer authenticates the archive downloads (17/08/2026)
- The runner's shared IP no longer draws a 429 from codeload.github.com (17/08/2026)

## v1.12.2

The contact graph names the profiles of the same business

### UiBundle

- A flip card and its inner lay out on a track that can shrink, so the cap on the card is applied instead of merely read (17/08/2026)
- A row of flip cards no longer pushes a phone into a horizontal scroll, on any screen narrower than the width a card asks for (17/08/2026)
- `CardMeasureTest` locks the track both boxes of a flip card lay out on (17/08/2026)
- Added `SameAsProviderInterface`, letting a bundle publish the profiles naming the same business (17/08/2026)
- The `contact_details` graph now carries `sameAs`, de-duplicated across providers (17/08/2026)
- Added `SameAsRegistryTest` and `SameAsProviderPassTest` (17/08/2026)
- The README documents contributing the profiles of the same business (17/08/2026)
- The blocks skill documents the contact graph and its provider (17/08/2026)

## v1.12.1

A card says it can be turned where no pointer can hover

### UiBundle

- A flip card draws its turn mark from the start where the primary pointer cannot hover (17/08/2026)
- The query reads the pointer's own ability rather than sniffing the user agent (17/08/2026)
- `FlipCardAccessibilityTest` locks the query and the source order it depends on (17/08/2026)
- The README states the mark being drawn from the start on a touch screen (17/08/2026)
- The compiled emails stylesheet carries the big card tokens (17/08/2026)

## v1.12.0

A bundle explains itself to the agent installing it

### The package

- Eight skills ship in the package, four per bundle, for the coding agents of the sites installing it (17/08/2026)
- `SkillsTest` checks every path, route, config slug, command, class member, Twig function and block kind they quote (17/08/2026)
- Both READMEs document where an agent reads the skills from, the root one pointing at the two (17/08/2026)
- The eslint globals declare `DOMParser`, `FormData` and `XMLHttpRequest` (17/08/2026)

### UiBundle

- Added `TrashableInterface` and `TrashableTrait`, the flag an entity carries to be deleted in two steps (17/08/2026)
- The trait carries its own `isDeleted` column mapping (17/08/2026)
- Method names match SiteBundle's `Page`, which adopts the trait without renaming anything (17/08/2026)
- Added `TrashableTraitTest` (17/08/2026)
- The README documents deleting an entity in two steps (17/08/2026)
- Added the `upload-progress` controller, the bar shown while a form posts its files (17/08/2026)
- The transfer is counted in megabytes, the processing that follows shown as an indeterminate `<progress>` (17/08/2026)
- The submit is taken away for the whole wait, handed back if the network refuses the batch (17/08/2026)
- Added `UploadProgress`, arming the bar on a form and answering its submission (17/08/2026)
- `formAttr()` composes with the controller and the action a form already declares (17/08/2026)
- `redirect()` hands an XHR submission the url instead of a redirect (17/08/2026)
- A response holding the form again replaces the one on screen, errors included (17/08/2026)
- Added `sass/management/_upload-progress.scss` (17/08/2026)
- Added the three progress messages in the three locales (17/08/2026)
- Added `UploadProgressTest` and `UploadProgressControllerTest` (17/08/2026)
- The README documents arming the bar on a form posting files (17/08/2026)
- UiBundle's README named a `BlockOrphanListener`, which is `BlockRemovalListener` (17/08/2026)
- `PaginatorPageSize` remembers the chosen size in the session, one value for every list (17/08/2026)
- An edit link drops the parameter, EasyAdmin regenerating it through a whitelist of its own (17/08/2026)
- A size read from the url wins and becomes the remembered one, a rejected one never stored (17/08/2026)
- `PaginatorPageSizeTest` reads the remembered size, the url winning and a tampered session (17/08/2026)
- ConfigBundle's README states the size being remembered (17/08/2026)

## v1.11.6

A card is sized by how many of it a row holds

### ConfigBundle

- Added the `site-timezone` config entry, a select of the European identifiers plus `UTC`, defaulting to `Europe/Paris` (15/08/2026)
- Added `TimezoneListener`, applying it to Twig on every request and console command (15/08/2026)
- Only the reading moves, PHP going on writing in its own timezone (15/08/2026)
- An identifier `DateTimeZone` does not know is left alone rather than thrown (15/08/2026)
- Added the site timezone label and description in the three locales (15/08/2026)
- Added `TimezoneListenerTest` (15/08/2026)
- The README states the site timezone (15/08/2026)

### UiBundle

- Added `BlockCardSizeChoiceType`, the **Taille** field picking how many cards go to the row (15/08/2026)
- `card` and `flip_card` carry it, both reading the very same width tokens (15/08/2026)
- Added `--card-width-big` and `--card-title-size-big`, read off the page measure like the other two (15/08/2026)
- Added the `.card--big`, `.flip-card--compact` and `.flip-card--big` rules measuring themselves off those tokens (15/08/2026)
- `Card.html.twig` and `FlipCard.html.twig` match the stored size against the two named steps (15/08/2026)
- The scaffolded theme comments the two new tokens beside the others (15/08/2026)
- `BlockType` drops from a kind switch whatever key the new kind declares no field for, the save going through on the first try (15/08/2026)
- It takes the medias and the slots of the kind left behind off the form too, the block keeping them (15/08/2026)
- Added `BlockType::dropForeignEntryKeys()`, read off the collection's own prototype (15/08/2026)
- Switching a kind posts what the shared fields hold, the new sub-form coming back filled in (15/08/2026)
- Added `appendBlockField()` in `block.js`, `block-duplicate.js` reading it instead of its own copy (15/08/2026)
- `BlockClassChoiceType` holds widths alone, its `box-shadow` choice having changed no pixel (15/08/2026)
- It carries its own `label.block_width` pair rather than the media screen's (15/08/2026)
- `card` and `cta_band` carry the free **Site CSS classes** field (15/08/2026)
- A `text_section`'s content is optional, a title alone being a section heading (15/08/2026)
- `BlockFixtureProvider` shows the card in its three sizes (15/08/2026)
- Added the card size and block width labels in the three locales (15/08/2026)
- Added `BlockCardSizeChoiceTypeTest`, `CardSizeTest` and `BlockKindSwitchTest` (15/08/2026)
- `CardMeasureTest` reads the third width, `BlockClassChoiceTypeTest` the widths alone and its own labels (15/08/2026)
- `CardTypeTest`, `CtaBandTypeTest`, `FlipCardTypeTest` and `TextSectionTypeTest` read the fields added to each (15/08/2026)
- The README states the card size, the kinds carrying the site classes and the width list (15/08/2026)

## v1.11.5

A site now says what an intrusion would leave behind

### ConfigBundle

- Added `IntrusionHealthCheckProvider`, the weekly check looking for the traces an intrusion leaves (15/08/2026)
- Its uploads row reports an executable file under any directory declared for the backup (15/08/2026)
- Its code row compares the working tree to the repository it was deployed from (15/08/2026)
- Its accounts row counts the holders of `site-role-admin` against the previous run (15/08/2026)
- `IntrusionHealthCheckProvider` reads the working tree with `--untracked-files=no`, what the site writes no longer reading as modified code (15/08/2026)
- The upload directory walk now skips a sub-directory it cannot read instead of aborting (15/08/2026)
- The uploads row caps its stored file list at 50, as the code row does (15/08/2026)
- Added `EnvironmentProbe`, reading what the PHP process actually allows (15/08/2026)
- Added `PrivilegedAccountCounter`, counting the accounts holding a given role (15/08/2026)
- Added `CapabilitiesStatusProvider`, the `capabilities` section of the status report (15/08/2026)
- Added `RegistrationStatusProvider`, the `registration` section of the status report (15/08/2026)
- The registration shortcut and its toggle find the register `Form` by its action, not by its name (15/08/2026)
- Added `UserFormSeeder::REGISTER_ACTION` (15/08/2026)
- `ScaffoldInstaller` gitignores `public/sitemap*`, alongside the other files regenerated on every deployment (15/08/2026)
- `HealthCheckRunner` isolates each provider, one throwing no longer discarding the rows of the others (15/08/2026)
- Added `HealthCheckResultRepository::findLatestByUrlAndKind()`, read by the privileged accounts row instead of the whole table (15/08/2026)
- No hosting provider is named in the comments anymore, a capability standing on its own (15/08/2026)
- Added the nine intrusion check labels in the three locales (15/08/2026)
- `ConfigsJsonTest` locks every label on the key its own slug derives (15/08/2026)
- `ScaffoldInstallerTest` and `HealthCheckRunnerTest` read the gitignored sitemaps and the isolated provider (15/08/2026)
- Added `IntrusionHealthCheckProviderTest`, `CapabilitiesStatusProviderTest`, `RegistrationStatusProviderTest`, `EnvironmentProbeTest` and `PrivilegedAccountCounterTest` (15/08/2026)
- The README states the intrusion check, the two status sections and the lookup by action (15/08/2026)

### UiBundle

- Added `HasCssClassesFieldTrait`, the free "Site CSS classes" field a kind opts into (15/08/2026)
- `text_readmore`, `text_hook`, `text_section`, `article` and `alert` carry it (15/08/2026)
- `BlockExtension` wraps a block in the classes stored for it, keeping only valid names (15/08/2026)
- A `text_readmore` laid out as a page-level block takes the page's own step (15/08/2026)
- Added `PdfThumbnailHealthCheckProvider`, listing the PDF medias whose thumbnail is missing (15/08/2026)
- Added `MediaRepository::findPdfs()` (15/08/2026)
- Added `VichTranslationDomainExtension`, the Vich delete and download labels resolved in their own domain (15/08/2026)
- `Portfolio/Grid.html.twig` names its own loop variable, the section no longer closing on the last project's tag (15/08/2026)
- A project's link opens a tab of its own only when it leaves the site, in the grid and in the `collection` block (15/08/2026)
- `configs.json` labels are the keys their own slugs derive, renamed in the three locales (15/08/2026)
- `label.health_check_pdf_thumbnail_missing` no longer promises a thumbnail on a server that cannot generate one from the web, in the three locales (15/08/2026)
- No hosting provider is named in the comments and in the README anymore (15/08/2026)
- Added the site classes and PDF thumbnail labels in the three locales (15/08/2026)
- `ConfigsJsonTest` locks every label on the key its own slug derives (15/08/2026)
- `SectionRhythmTest` reads the fold's step and that it is not written as a child selector (15/08/2026)
- `BlockExtensionTest` reads the wrapper, its filtering and its absence (15/08/2026)
- Added `HasCssClassesFieldTraitTest`, `VichTranslationDomainExtensionTest`, `PdfThumbnailHealthCheckProviderTest` and `PortfolioLinkTargetTest` (15/08/2026)
- The README states the site CSS classes field, the PDF thumbnail check and the link rule (15/08/2026)
- The `collection` block prints its eyebrow and its "see all" link in both presentations, the default one no longer dropping them (15/08/2026)
- `Collection/Grid.html.twig` heads both variants the same way, `.collection-grid__head` joining the portfolio head's own rule (15/08/2026)
- Added the `collection` block's **Display order** field, drawing its items at random over the whole source before the limit applies (15/08/2026)
- `CollectionBlockCacheTagProvider` vetoes the entry of a block drawing at random, its items keeping their own (15/08/2026)
- Added the display order labels in the three locales (15/08/2026)
- Added `CollectionGridHeadTest`, and the random draw read by `CollectionRuntimeTest` and `CollectionBlockCacheTagProviderTest` (15/08/2026)
- The README states the display order and the head shared by both variants (15/08/2026)

## v1.11.4

A share image says what it shows, and its thumbnail keeps its room

### UiBundle

- `layout.html.twig` writes `og:image:alt`, from the media's own alternative text or from the template's `ogImageAlt` (14/08/2026)
- It writes `og:image:width`/`og:image:height` for a media holding both (14/08/2026)
- The og-image chain keeps the media it picked, the url being written once for its three branches (14/08/2026)
- `SiteGraphicCrudController` offers an alternative text on the `og-image` role alone (14/08/2026)
- `OgImageType` embeds that alternative text beside the upload (14/08/2026)
- `MinimalLayoutTest` reads the three tags and the order of the chain (14/08/2026)
- `SiteGraphicCrudControllerTest` reads the field on the og-image, its absence elsewhere, and an edit context carrying no row (14/08/2026)
- Added `OgImageTypeTest` (14/08/2026)
- The README states what the layout writes beside `og:image` (14/08/2026)

### ConfigBundle

- Added `_sharing_debugger.html.twig`, the note on the preview a network caches from the first share on (14/08/2026)
- The url metadata edit screen carries it, linking Facebook's debugger on the row's own url (14/08/2026)
- Added `label.sharing_debugger_help` and `label.sharing_debugger_link` in the three locales (14/08/2026)
- Added `SharingDebuggerTest` (14/08/2026)
- The README states how another screen includes that note (14/08/2026)

## v1.11.3

A card's key figures stay centered when they come in an odd number

### UiBundle

- `Card.html.twig` gives a figure with no neighbour on its line the whole line (14/08/2026)
- The last figure of an odd count, and the one a `wide` entry follows, no longer flush right (14/08/2026)
- `CardStatVariantTest` reads both cases, and the even rows that must keep their two columns (14/08/2026)
- The README states which figures take the whole line on their own (14/08/2026)

## v1.11.2

A features section whose card carries no icon renders again

### UiBundle

- `Card.html.twig` reads its `icon` prop as a list, an empty one being no icon (14/08/2026)
- A card nested by `Section:Features` without an icon no longer reads `icon[0]` on an empty list (14/08/2026)
- Added `CardIconTest`, reading the card against `[]`, `""` and the four values of a real icon (14/08/2026)

## v1.11.1

A card with an image or a link shows its text again

### UiBundle

- `Card.html.twig` and `CollectionItem.html.twig` read their content under a name of their own (14/08/2026)
- The nested card's own empty `content` prop used to take its place, the card coming out with nothing but its title (14/08/2026)
- Added `BlockAdapterNestedContextTest`, reading what every block adapter nests against what the card declares (14/08/2026)
- The README states that a nested component's props shadow the caller's variables of the same name (14/08/2026)

## v1.11.0

Matomo lives where its legal text is written

### The package

- `.gitattributes` keeps the dev-only paths out of the dist archive Composer downloads, `README.md` and `UPGRADE.md` staying in (14/08/2026)

### UiBundle

- `<twig:c975LUi:Analytics:Matomo />` renders the tracking snippet, carrying its own `site-enable-matomo` guard (14/08/2026)
- The three `site-matomo-*` keys are declared here, next to `site-enable-cookie-consent` in the `analytics` group (14/08/2026)
- The cookies model offering Matomo's opt-out link no longer reads a key declared by SiteBundle (14/08/2026)
- `matomo` is registered as a lazy Stimulus controller (14/08/2026)
- The minimal layout renders the component and preconnects the instance's origin, under that same `site-enable-matomo` guard (14/08/2026)
- A flip card carries a turn mark in its corner, summoned by the pointer and by the keyboard, and only on a card whose toggle is live (14/08/2026)
- `.flip-card` is measured off `--card-width` like `.card`, capped on its own box, instead of a width written down (14/08/2026)
- The media library is opened to `site-role-editor`, `Action::NEW` staying at `ROLE_SUPER_ADMIN` (14/08/2026)
- A media still used by a block, a page or a site graphic is not deleted, the flash naming the "used in" list that says where (14/08/2026)
- The README states what refuses a media deletion, and where that list comes from (14/08/2026)
- Added the "Corriger ce qu'une image dit d'elle-même", "Ajuster un document légal" and "Faire reformuler un texte par Donovan" guided projects (14/08/2026)
- Each guided project states the role its own screen is gated by, so none is offered to someone its first step turns away (14/08/2026)
- The seven guided projects are renumbered at a step of 3, leaving the range's last two values free (14/08/2026)
- `AiAssistantController::INDEX_ROUTE` names the route `MenuProvider` and the guided project both point at (14/08/2026)

### ConfigBundle

- A sensitive value that cannot be decrypted is served empty and logged, instead of taking the whole configuration down with it (14/08/2026)
- `VaultEncryptor::decrypt()` tells a wrong key from a legacy value that did not come back as text, which no key will bring back (14/08/2026)

## v1.10.4

Sensitive values move to authenticated encryption

### ConfigBundle

- `VaultEncryptor` writes `aes-256-gcm`, whose tag is verified at decryption, where `aes-256-cbc` authenticated nothing (14/08/2026)
- A value altered in the database is refused rather than decrypted to whatever those bytes held (14/08/2026)
- Values written before this are read as they stand, under the same `C975L:` prefix and the same key (14/08/2026)
- The current format is tried first, the legacy one only as a fallback, a legacy payload being unable to satisfy the tag (14/08/2026)
- Added `VaultEncryptor::isLegacyEncrypted()`, which tells the two formats apart by reading them (14/08/2026)
- `c975l:config:encrypt-sensitive` converts a legacy value, keeping the key and the secret it holds (14/08/2026)
- It writes nothing on a site already converted, so it belongs in a deployment rather than in a manual pass (14/08/2026)
- A value the environment's key cannot read is reported and left alone, the command still exiting `0` (14/08/2026)
- Its summary counts conversions apart from encryptions (14/08/2026)
- The README states the conversion and `UPGRADE.md` what to run where, no key being generated and `.env.local` untouched (14/08/2026)

## v1.10.3

A wrong vault key can no longer decrypt to garbage

### ConfigBundle

- `VaultEncryptor::decrypt()` rejects a plain text that is not valid UTF-8, `aes-256-cbc` authenticating nothing and a wrong key satisfying its padding once in 256 (14/08/2026)
- Until now those random bytes were written over the encrypted value as the setting itself, its `sensitive` flag falling with them (14/08/2026)
- `VaultEncryptorTest` carries a payload picked for passing the padding under another key, the case having no other way to be reproduced (14/08/2026)
- `ConfigServiceTest::testLoadDefaultConfigKeepsSensitiveFlagWhenValueCannotBeDecrypted` no longer fails one run in 250 (14/08/2026)

## v1.10.2

A card's measure follows the page it is laid on

### UiBundle

- `--card-width` and `--card-width-compact` are read off `--section-wrap-max-width` and `--section-wrap-gutter` rather than written down, a page framed tighter than the default still holding three cards and six compact ones (14/08/2026)
- Both resolve to their former `380px` and `190px` on the `1440px` default measure (14/08/2026)
- `.card` takes `max-width: 100%`, a row nested in a slot narrower than the page measure no longer pushing past it (14/08/2026)
- A card no longer overflows its own wrap under a `420px` viewport, the floor the `clamp()` carried being gone with it (14/08/2026)
- The scaffolded `ui.css` offers both tokens in their computed form (14/08/2026)
- Added `CardMeasureTest`, the derivation, the gaps taken off the measure and the caps the default page still resolves to (14/08/2026)
- The README's "The `.cards` row" states what decides how many fit on a line (14/08/2026)

## v1.10.1

The suite runs the same on any machine, and skips nothing

### The package

- The scaffold suite leaves `tests/Deploy` out, its two tests answering for a deployed site rather than for this repository (14/08/2026)

### ConfigBundle

- `OffsiteSynchronizer::findRclone()` is `protected`, as `run()` already was (14/08/2026)
- `BackupOffsiteCommandTest` overrides it, a host without rclone no longer asserting on a command the guard clause never built (14/08/2026)
- `DeployWorkflowTest` drops its skip, the site it runs in always having a kernel to read the workflows with (14/08/2026)

## v1.10.0

The block cache reaches the containers and the collections

### The package

- `require` declares `symfony/twig-bundle`, `twig/twig` and `symfony/ux-twig-component`, until now only transitive (13/08/2026)
- Twig extensions declare their functions and filters with `#[AsTwigFunction]`/`#[AsTwigFilter]`, no `AbstractExtension` left (13/08/2026) [BC-Break]
- A site extending one of them to add a function of its own carries `getFunctions()`/`getFilters()` no longer, and declares its addition with the same attributes (13/08/2026)
- Their tests read what TwigBundle assembles, through `AttributeExtension` (13/08/2026)
- `#[Autowire]` names a container parameter with `param:` rather than with a `%…%` string (13/08/2026)
- A command's `setHelp()` moves into `#[AsCommand(help: …)]` (13/08/2026)
- A repository declares the entity it manages, `@extends ServiceEntityRepository<…>` (13/08/2026)
- `rector.php` binds its Symfony rules with `withComposerBased()`, the versioned sets being gone since Rector 2.6.2 (13/08/2026)
- Rector caches in `.rector.cache`, inside the repository rather than in the directory shared by every repository on the machine (13/08/2026)
- The `rector` script drops `--clear-cache`, `bin/ci.sh` leaving that cache out of its copy instead (13/08/2026)
- `bin/ci.sh` installs the four quality tools fresh, in the latest release the CI always takes (13/08/2026)
- It prints the versions it ran with, and runs on a private `TMPDIR` (13/08/2026)
- The README states that those tools are installed rather than borrowed from the machine (13/08/2026)
- `eslint.config.mjs` declares the `ResizeObserver` global (13/08/2026)

### ConfigBundle

- A `Redirect` whose `fromPath` and `toUrl` both end with `*` carries the end of the url over, `/character/*` → `/personnages/*` sending `/character/tuor` to `/personnages/tuor` (13/08/2026)
- A destination without the `*` keeps folding the whole tree onto one url, the two being what a renamed tree and a removed one respectively need (13/08/2026)
- A renamed url tree is a handful of rows rather than a redirecting route per old url, and it is edited in the back-office rather than deployed (13/08/2026)
- The help of "Chemin source" and "URL de destination" states the pairing, in the three catalogues (13/08/2026)
- Added five cases to `RedirectSubscriberTest`, the tail carried over, folded, left alone on an exact row, and the row requested as written (13/08/2026)

- Added `UrlMetadata`, what an url says of itself when no entity carries it — a listing, a filtered listing, a tool page (13/08/2026) [DB-Migration]
- Keyed by the path and not by the route name, one route serving many listings with different things to say (13/08/2026)
- Holds the `title`, the `summarySocialNetwork` and the `ogImage` a `Page` already holds, under the same names (13/08/2026)
- Added `UrlMetadataResolver`, which reads the whole table on the first lookup of a request rather than one query per path (13/08/2026)
- A table not created yet resolves to nothing rather than failing, a site updated before it migrates keeping its pages (13/08/2026)
- Added the `url_metadata()` Twig function, the row of the page being rendered or of a path stated explicitly (13/08/2026)
- Added `UrlMetadataCrudController`, listed under "Social" beside the social links rather than under "Gestion" (13/08/2026)
- No row is ever created by hand there: `Action::NEW` is disabled and the path is shown but not editable (13/08/2026)
- Added `UrlMetadataProviderInterface`, which a bundle implements to have its own urls listed, ready to be described (13/08/2026)
- What it declares is which urls exist and never what they say: the paths are structure, the sentences are content and live in the base (13/08/2026)
- Added `UrlMetadataSynchronizer` and the `c975l:url-metadata:sync` command, to run at deployment beside `c975l:sitemaps:create` (13/08/2026)
- It only ever creates empty rows, and a row whose url is no longer declared is reported rather than deleted (13/08/2026)
- Added `SocialMenuProvider`, which declares that section here too so it exists on an app running without SocialBundle (13/08/2026)
- Ships `label.social` in a `social` catalogue of its own for that case, SocialBundle's merging with it when installed (13/08/2026)
- Ships `label.management` in a `site` catalogue of its own too: the section it has always declared was named by SiteBundle alone, and showed as a raw key on an app running without it (13/08/2026)
- The layout fills only what the rendering template left unsaid, so an entity always speaks first (13/08/2026)
- Added `UrlMetadataExportProvider` and `UrlMetadataImportProvider`, so the rows travel with "export sync all" as the redirects do (13/08/2026)
- A row is matched on its path and never on an id, and its share image is carried into the archive beside it (13/08/2026)
- Added `UrlMetadataTest`, `UrlMetadataResolverTest`, `UrlMetadataSynchronizerTest`, `UrlMetadataExportProviderTest`, `UrlMetadataImportProviderTest`, `UrlMetadataCrudControllerTest` and `SocialMenuProviderTest` (13/08/2026)
- Added `UrlMetadataExtensionTest` and `UrlMetadataCrudControllerTest` (13/08/2026)
- Added the `config-url-metadata` guided project, one url's description walked from the screen to the save (14/08/2026)
- It highlights `.action-edit` and never `.action-new`, no row being created by hand there (14/08/2026)
- `ManagementTargetsTest` reads `SocialMenuProvider` and `LinkableRouteProvider` too (14/08/2026)
- The README states the `*` pairing, the `site_url_metadata` rows and `UrlMetadataProviderInterface` (14/08/2026)

- Added `UserCreationNotifier`, a plain-text notice to the site's own `email-to` whenever an account is created (13/08/2026)
- It is written in `kernel.default_locale`, the owner reading it rather than the visitor (13/08/2026)
- Its subject carries the site name, several sites otherwise sending one inbox the same line (13/08/2026)
- Added the `user-creation-notification` config, `bool` of the `email` group, on by default (13/08/2026)
- A notification that fails never fails the registration, its result being dropped (13/08/2026)
- Added `UserCreationNotifierTest`, and `UserRegistrarTest` covers the new call (13/08/2026)

### UiBundle

- `layout.html.twig` reads `summarySocialNetwork` where it read `description`, the name SiteBundle's own layout and `Page` column use (13/08/2026) [BC-Break]
- The two layouts being interchangeable, a template posing the old name lost its `<meta name="description">` and its `og:description` under one of them and kept them under the other, silently (13/08/2026)
- It falls back on the url's own `UrlMetadata` row for the title, the summary and the share image (13/08/2026)
- It reduces the summary with `plain_text` before writing the two metas, as SiteBundle's layout does (13/08/2026)
- Added the `MinimalLayoutTest` case pinning that reduction (13/08/2026)

- A `text_section` lays its copy on `--text-section-max-width`, the page's measure by default, a site whose sections are prose pointing it at `--reading-max-width` (13/08/2026)
- A `progress_tracker` takes the page's measure and the step above it, where it ran the full frame and sat flush against its neighbours (13/08/2026)
- `collection_entry` takes that same step, and drops it as a column slot like every other section-level kind (13/08/2026)

- Added the `collection_entry` kind, one item of a source under its own section head (13/08/2026)
- Its item is picked `first`, `last`, or by the slug it carries (13/08/2026)
- Nothing at all is rendered when nothing answers, a head standing over no item otherwise (13/08/2026)
- A source declares its own total with `count`, read into the `limit` field's help rather than built item by item (13/08/2026)
- A source names the template drawing its items with `itemTemplate`, the built-in card being the default (13/08/2026)
- That path renders live, the named template answering for its own caching (13/08/2026)
- A source declares the tags its items are cached under with `cacheTags`, none meaning rendered live (13/08/2026)
- `flex_columns`, `flex_column`, `block_group`, `section_cards`, `video_grid`, `collection` and `collection_item` are cacheable (13/08/2026)
- Added `BlockCacheTagResolver`, the one place answering whether a block is cached and under which tags (13/08/2026)
- A container's entry carries every slot's own `block_{id}`, its html holding theirs verbatim (13/08/2026)
- A slot that cannot be cached takes its whole container out of the cache with it (13/08/2026)
- `BlockCacheInvalidationListener` walks up the chain, a changed slot reaching every container above it (13/08/2026)
- Added `CollectionBlockCacheTagProvider`, vetoing a `collection` whose source declares no tag or whose block carries a `detailPage` (13/08/2026)
- Added `BlockRenderContext`, which takes a whole render out of the cache - an editor's preview (13/08/2026)
- `CollectionItem` takes a free `data` array, merged into the rendered item's own block data (13/08/2026)
- The runtime's own keys win over it, a source being unable to displace `title`, `detailUrl` or `variant` (13/08/2026)
- `CollectionItem.html.twig` opens the card's stat variant on `eyebrow`, `rating`, `stats` and `class` (13/08/2026)
- A stat card nests its item's own content bare, the card already carrying its alignment (13/08/2026)
- `_flip-card.scss` declares `.flip-card-face`, `.flip-card-back` and `.flip-card-inner` once each (13/08/2026)
- Added the `readmore` controller, taking the "read more" link away when the text ends inside the folded measure (13/08/2026)
- Added `.readmore--complete`, the class it adds after measure, and the `ReadmoreStyleTest` case locking it (13/08/2026)
- `Readmore.html.twig` carries that controller and its two targets, the fold itself staying the stylesheet's (13/08/2026)
- `BlockExtension` substitutes the csp nonce on the outermost render only, a slot's marker travelling into its container's cache entry intact (13/08/2026)
- Its cache tags are resolved inside the cache callback, so a hit no longer hydrates the whole slot subtree (13/08/2026)
- A block vetoed by `BlockCacheTagResolver` is rendered with `$save = false` rather than before the pool is reached (13/08/2026)
- `BlockCacheTagResolver` skips a slot already met on the way down, a cycle no longer spinning until the fatal (13/08/2026)
- `Card:Card` declares its props, what a caller writes on top reaching the card's own element through `attributes` (13/08/2026)
- `sass/_tokens.scss` declares its defaults on `:root, [data-theme]`, a derived token otherwise descending already computed (13/08/2026)
- The scaffolded `themes/ui.css` opens on that same pair, a value set on `:root` alone losing to the bundle's default (13/08/2026)
- A card carrying `data-theme` therefore opens a color ambiance of its own (13/08/2026)
- The block edit overlay is a round icon button, its translated label moving to `aria-label` (13/08/2026)
- Added `SvgFontsHealthCheckAdviceProvider`, naming the menu entry that vectorizes an SVG's text (13/08/2026)
- Added `LegalModelDriftHealthCheckAdviceProvider`, saying that a drifted document waits for a decision nobody takes in the reader's place (13/08/2026)
- `GalleryShowcaseProvider` shows the new kind, its own item drawn from the showcase's fixtures (13/08/2026)
- Added `ReadmoreControllerTest`, locking the barrel, the two targets and the class the controller alone adds (13/08/2026)
- Added `CollectionItemStatVariantTest` and `CollectionEntryMarkupTest` (13/08/2026)
- Added `CardAttributesTest`, `CollectionEntryTypeTest` and the two advice providers' own cases (13/08/2026)
- Added `BlockCacheTagResolverTest`, `CollectionBlockCacheTagProviderTest` and `BlockRenderContextTest` (13/08/2026)
- `CollectionSourceRegistryTest` covers `count()` and `cacheTags()`, `CollectionTypeTest` the total in the help, `BlockCacheTagRegistryTest` the resolver's veto (13/08/2026)
- Added `CacheInvalidatorInterface`, an app's own cache emptied along with the block render cache (14/08/2026)
- One failing invalidator no longer keeps the others from running, the failures being reported at the end (14/08/2026)
- The `ui-media` guided project becomes `ui-site-graphic`, the favicon and the logos being what nothing else puts in place (14/08/2026)
- Its second step highlights the button of the graphic still missing, `.action-new` pointing at the form that screen spares the user (14/08/2026)
- Added the `ui-font` guided project, the bulk import of a whole family (14/08/2026)
- `UiGuidedProjectProviderTest` reads the actions this bundle's own controllers declare too (14/08/2026)

## v1.9.1

A segmented tracker counts what the progress bar could only measure

### UiBundle

- Added the `progress_tracker` block kind, a segmented count against a known total (12/08/2026)
- Its eyebrow, title and note are optional, the two figures are not (12/08/2026)
- Both the form and the template clamp the count to `ProgressTrackerType::MAX_SEGMENTS` (12/08/2026)
- The segment is rectangular by default, retuned through `--tracker-segment-clip`, `--tracker-segment-on` and `--tracker-segment-off` (12/08/2026)
- Added the `Progress:Rating` component, a score read as a row of stars (12/08/2026)
- Its star is masked rather than served as an `<img>`, so it takes the theme's accent (12/08/2026)
- The row is retuned through `--rating-on`, `--rating-off` and `--rating-size` (12/08/2026)
- Added `public/icons/star.svg`, the same glyph as a file an editor can pick (12/08/2026)
- `Card:Card` takes a "stat" variant, opened by any of `src`, `eyebrow`, `rating` or `stats` (12/08/2026)
- A `rating` of `0` opens it too, an empty field being what means "not rated" (12/08/2026)
- The card's picture is linked to its own `titleUrl` when it has one (12/08/2026)
- The two figures of one line meet in the middle, the column being written on the cell by the component (12/08/2026)
- A figure marked `wide` takes the whole line and restarts the columns behind it (12/08/2026)
- A card nesting nothing no longer raises on its undefined `content` (12/08/2026)
- The eyebrow reads `--card-eyebrow-color` as a fallback, never as a `:root` token (12/08/2026)
- The card's width and title size move to `--card-width` and `--card-title-size` (12/08/2026)
- Added `.card--compact`, the same card at `--card-width-compact` (12/08/2026)
- The `.card-header` states its own `font-size` rather than inheriting the theme's `h1`-`h6` (12/08/2026)
- The `ThemeStylesheetProvider` the README hands a site contributes a sheet through its `.min.css` twin when one exists (12/08/2026)
- `Video:Video` now sets `playsinline`, as `Hero` and `Slider` already did (12/08/2026)
- Added the `progress_tracker` fixture to `BlockFixtureProvider` (12/08/2026)
- Added `ProgressTrackerTypeTest` and `TrackerSegmentsTest`, which lock the two clamps against each other (12/08/2026)
- Added `RatingScaleTest`, locking both ends of the star scale (12/08/2026)
- Added `CardStatVariantTest`, locking what opens the variant and what a plain card still renders (12/08/2026)
- Added `VideoPlaysInlineTest`, locking `playsinline` on every `<video>` this bundle writes (12/08/2026)

## v1.9.0

Rector joins the quality gate, and both bundles catch up

### The package

- Added the `rector` script, `rector process --dry-run` over both bundles' `src/`, `tests/` and `scaffold/` (11/08/2026)
- It closes `composer qa` before the tests, and the CI workflow installs the tool alongside phpstan and php-cs-fixer (11/08/2026)
- `rector.php` carries the same sets a site gets from `SymfonyMigrate.sh`, `scaffold/` included (11/08/2026)
- What the scaffold leaves unmodernised is rewritten in the application, where it stops matching the hash `ScaffoldInstaller` recorded (11/08/2026)
- `withPhpSets()` reads its target from `composer.json`, the bundles and the sites both requiring `>=8.4` (11/08/2026)
- `ReadOnlyClassRector` is skipped, a readonly class closing the override door these bundles leave open (11/08/2026)
- `AddParamBasedOnParentClassMethodRector` too, the CrudControllers' variadic `$args` being deliberate (11/08/2026)
- Class constants carry their type (11/08/2026)
- A method redeclaring a parent's carries `#[\Override]` (11/08/2026)
- `new` is chained without wrapping parentheses (11/08/2026)
- A string callable passed to `array_map()` becomes a first-class callable (11/08/2026)
- A property assigned only in the constructor is `readonly`, an anonymous test class too (11/08/2026)
- A `foreach` returning on the first match becomes `array_any()` (11/08/2026)
- A class holding `__toString()` declares `\Stringable` (11/08/2026)
- An unused `catch` variable is dropped (11/08/2026)
- Nested `dirname()` calls take a depth argument (11/08/2026)
- Updated the README's quality checks section (11/08/2026)

### ConfigBundle

- The stale-import reminder points at `App\Service\ThemeStylesheetProvider` to be checked, instead of stating what it holds (11/08/2026)
- A sheet named under `assets/styles/` counts as imported only when a quote or a closing parenthesis ends it (11/08/2026)

### UiBundle

- The README's `ThemeStylesheetProvider` example globs `assets/styles/*.css` and `assets/styles/themes/*.css` rather than listing two files (11/08/2026)
- `StylesheetCacheWarmer` rewrites the relative `url()` of every concatenated sheet, an app asset through AssetMapper (11/08/2026)
- It hoists the `@import` rules to the head of the compiled stylesheet (11/08/2026)

## v1.8.4

The scaffold writes PHP 8.4, dropping the parentheses around `new`

### ConfigBundle

- `new User()`, `new Schedule()`, `new UserChecker()` and `new MaintenanceSchedule()` are chained without wrapping parentheses (11/08/2026)
- The scaffold's promoted constructor properties are `readonly` (11/08/2026)
- `ChangePasswordFormTypeTest::getExtensions()` carries `#[\Override]` (11/08/2026)

## v1.8.3

White ink stays white on a dark ground, whatever the color mode

### UiBundle

- A hero opening on a background media writes a stated `#fff`, where `var(--white)` left its title near-black in dark mode (11/08/2026)
- The "primary" and "dark" section flats, and the derived tones mixed out of them, do the same (11/08/2026)
- The primary CTA sitting on one of those flats keeps its white background, its label being picked to read on white (11/08/2026)
- A card's header band and the paginator's current page chip write that same stated `#fff` (11/08/2026)
- `CardAccentTest` reads the band's new fallback, the four light hues keeping their own `#000` (11/08/2026)
- README states the rule under "Colored backgrounds" and under the card accents (11/08/2026)
- Added `DarkGroundInkTest` (11/08/2026)
- A hero's background media and a banner's picture are dropped when printing, black ink not being readable on a photograph (11/08/2026)
- The room a background video was given goes with it, or the printed page opens on a blank half-page (11/08/2026)
- Added `PrintedBackgroundMediaTest` (11/08/2026)

## v1.8.2

A minified sheet keeps its rules, "*/*" no longer read as a comment

### UiBundle

- `StylesheetCacheWarmer` no longer drops everything between a license header and the next comment (11/08/2026)
- A comment is matched whole and kept or dropped in a callback, instead of being excluded by the pattern (11/08/2026)
- Added `StylesheetCacheWarmerTest::testWarmUpKeepsARuleStartingWithTheUniversalSelectorRightAfterAHeader` (11/08/2026)

## v1.8.1

The banner writes no CSS: its picture is an image, its height a step

### UiBundle

- `banner_title` paints its picture as an `<img>` instead of a `background-image` (11/08/2026) [BC-Break]
- The picture carries the media's own `alt`, replacing the `role="img"`/`aria-label` the banner wore (11/08/2026)
- Its height is one of three steps, on top of the "automatic" default it keeps (11/08/2026) [BC-Break]
- A step raises the banner's floor and caps nothing: a title needing more room gets it (11/08/2026)
- The field is `height` where it was `maxHeight`, so a stored pixel value renders as "automatic" (11/08/2026)
- Added `BannerTitleType::HEIGHT_CHOICES` (11/08/2026)
- Added `--banner-title-height-small`, `--banner-title-height-medium` and `--banner-title-height-large` (11/08/2026)
- No block template writes a `<style>` element any more, invalid anywhere but the `<head>` (11/08/2026)
- `banner_title` takes its step from `--section-space-tight`, on its top edge only (11/08/2026)
- `BlockEditUrlRegistry` skips a provider that throws, where it used to 500 the page holding the blocks (11/08/2026)
- The `banner_title` fixture seeds a step, where it seeded the pixel value the field no longer takes (11/08/2026)
- `BannerTitleLayoutTest` locks each height step to a rule and the picture laid over the banner (11/08/2026)
- `BlockFixtureProviderTest` locks the banner fixture to a key and a value the FormType still has (11/08/2026)
- `BannerTitleStyleTest` locks the markup carrying neither a `<style>` element nor a `style` attribute (11/08/2026)
- UPGRADE.md documents the step, the picture and the pixel values left unmigrated (11/08/2026)
- README says the flip card's fold is undone by `@media (scripting: none)`, not a `<noscript>` (11/08/2026)
- README lists `banner_title` among the kinds reading the tight step, and carrying it as a margin (11/08/2026)
- A flip card's face, title and illustration are spaced tighter, the values coming back from a site (11/08/2026)
- A Trix editor keeps its `trix-change` to itself, EasyAdmin rebuilding a form-wide tracker on each one (11/08/2026)
- It re-runs the validity of its own required field instead, the one thing those handlers did for it (11/08/2026)
- Added `TrixEditorChangeScopeTest`, locking the scope and the validity it takes over (11/08/2026)

## v1.8.0

The flip card divorces the card, and both pick their own surface

### ConfigBundle

- `c975l:config:load-all` seeds a row holding nothing with the value its declaration carries (11/08/2026)
- A stored value is still never rewritten, empty being the only state written to (11/08/2026)
- A value seeded into a `sensitive` entry is encrypted on the way in (11/08/2026)
- `createConfig()` and the seeding share one `storableValue()` for that encryption (11/08/2026)
- `seo-robots-ai-crawlers-source` reads `none` as "keep this list by hand" (11/08/2026)
- An emptied source row is reseeded with its declared url by the next load-all (11/08/2026)
- Added `AiCrawlerListUpdater::NO_SOURCE` (11/08/2026)
- Added `RedirectRepository::findByFromPathPrefix()`, which sweeps the rows an url tree left behind (11/08/2026)
- Its LIKE wildcards are escaped rather than trusted, these rows being removed and not read (11/08/2026)
- README documents the seeded defaults and what an entry whose emptiness means something must do (11/08/2026)
- Added the `ConfigServiceTest` seeding cases and the `AiCrawlerListUpdaterTest` provider (11/08/2026)

### UiBundle

- `flip_card` is an object of its own: it reuses none of `.card`'s markup or rules (11/08/2026) [BC-Break]
- Its faces are outlined and rounded, and its title sits inside the face instead of a header band (11/08/2026)
- The card *is* the control: clicking it anywhere turns it, the toggle filling the whole face (11/08/2026)
- The content is lifted over the toggle and made pointer-transparent, its own links excepted (11/08/2026)
- The sway moved to `.flip-card-front`: on `.flip-card-inner` it swallowed every turn (11/08/2026)
- The accent moved to `flip-card--accent-*`, painting the outline and the two titles (11/08/2026) [BC-Break]
- Added `--flip-card-radius`, `-border-width`, `-front-background`, `-back-background` (11/08/2026)
- Added `--flip-card-title-size`, `--flip-card-text-size` and `--flip-card-media-max-width` (11/08/2026)
- A list on a face clears `list-style` whole, SiteBundle pointing every `ul` at an image (11/08/2026)
- `FlipCardAccessibilityTest` locks the title-as-control, its focus ring and the `.card` divorce (11/08/2026)
- The fold is the stylesheet's own: the card is painted in shape instead of flashing both faces (11/08/2026)
- `@media (scripting: none)` undoes it for a browser running no JS, where the toggles never appear (11/08/2026)
- Said from the stylesheet rather than from a `<style>` in a `<noscript>`, invalid outside the `<head>` (11/08/2026)
- The illustration takes the card's own ratio instead of a fixed 3/2 (11/08/2026)
- `flip_card`'s edit form groups its fields into a "Recto" and a "Verso" fieldset (11/08/2026)
- A FormType groups its fields through `row_attr`'s `data-block-fieldset`, any kind may (11/08/2026)
- A FormType hoists the block's media collection through `media_after`, any kind may (11/08/2026)
- Both are themed on the shared `ui_block_data` block prefix (11/08/2026)
- So the EasyAdmin screen and the fragment the kind picker loads lay a kind's fields out identically (11/08/2026)
- Added `BlockDataThemePrefixTest`, which locks that prefix on both entry points (11/08/2026)
- `flip_card` drops its bulk file input: it takes two images, each belonging to a named face (11/08/2026)
- Added `.block-fieldset` / `.block-fieldset-legend`, and `label.face_front` / `label.face_back` (11/08/2026)
- `card` and `flip_card` offer a "Coins arrondis" and an "Ombre" field, on one shared scale (11/08/2026)
- Added `BlockRadiusChoiceType` and `BlockShadowChoiceType`: theme / none / small / medium / large (11/08/2026)
- "Thème" is the placeholder, not a choice, so a block stored before the fields renders unchanged (11/08/2026)
- Added `sass/_block-surface.scss`, whose `block-radius-*` / `block-shadow-*` classes only set a token (11/08/2026)
- Added `--block-radius-small`, `-medium`, `-large` and `--block-shadow-small`, `-medium`, `-large` (11/08/2026)
- Each kind reads those through a default of its own, so "Thème" keeps the look it always had (11/08/2026)
- A card carries no shadow until a step is picked, where a flip card's step retunes the one it had (11/08/2026)
- The card's shadow is stated on two classes, so it never loses to `.box-shadow` on sheet order (11/08/2026)
- Added `BlockSurfaceTest` and `BlockSurfaceChoiceTypeTest` (11/08/2026)
- A `.cards` row resets a card's own margin as a descendant, not through the child combinator (11/08/2026)
- The `display: contents` wrappers keep the card the flex item but stay nodes a `>` is read against (11/08/2026)
- So an animated card kept its `1em` and sat a step below the row it belongs to (11/08/2026)
- `.flip-card` is a grid, so its inner fills the height the row gave the card (11/08/2026)
- Without it a row painted as many box heights as it held contents, one title wrapping being enough (11/08/2026)
- Added `CardRowAlignmentTest`, which also locks the two wrappers' `display: contents` (11/08/2026)
- Added `ChoiceAutocompleteExtension`, which decides on list length alone whether a choice field searches (11/08/2026)
- Below ten options a native `<select>` is rendered, at or above it EasyAdmin's TomSelect widget (11/08/2026)
- A `multiple` field always gets the widget, however short its list (11/08/2026)
- It overrides EasyAdmin, which handed the widget to every non-expanded choice field there is (11/08/2026)
- An expanded field and a list fed by an endpoint stay exempt, neither being countable (11/08/2026)
- The four block FormTypes writing `data-ea-widget` by hand drop it, the rule being one place now (11/08/2026)
- The widget's clear cross shows as soon as the field holds a value, not on hover alone (11/08/2026)
- Added `ChoiceAutocompleteExtensionTest` (11/08/2026)
- `CspNonceProvider` is wired on `nelmio_security.csp_listener`, the only id that listener is registered under (11/08/2026)
- Left to autowiring, it brought a consuming app's whole container down on its first `cache:clear` (11/08/2026)
- It takes that listener optionally, so a site that configured no `csp:` section still compiles (11/08/2026)
- A block's nonce marker is dropped altogether when there is no nonce, rather than left as `nonce=""` (11/08/2026)
- That marker is only substituted on a `<style>` tag, the string in a rich text field no longer nonced (11/08/2026)
- Added `CspNonceProviderTest`, and `c975LUiBundleTest` guards the wiring (11/08/2026)
- `createNoncedStyleElement()` copies the nonce off a stylesheet `<link>`, not off the first `[nonce]` (11/08/2026)
- That first one is importmap's own `<script>`, whose nonce style-src does not carry (11/08/2026)
- So every `<style>` the sliders, the image comparison, the video sizing and the overlay build was rejected (11/08/2026)
- `block-edit-overlay.js` gives up on a rejected element instead of throwing on its null sheet (11/08/2026)
- Its button measures past every transparent wrapper stacked around a block, not one fixed child (11/08/2026)
- The honeypot hides itself with `.ui-field-aside`, not a `style` attribute a nonce cannot cover (11/08/2026) [BC-Break]
- That class name states nothing: it ships in the stylesheet, where a telling one is a grep away (11/08/2026)
- It was being shown to every visitor as a "Department" field on any page with a nonced style-src (11/08/2026)
- Added `NoncedStyleSrcTest` coverage for the carrier, the overlay guard and the honeypot (11/08/2026)
- A slot's entrance animation plays: the wrapper moved from `Blocks:Block` to `renderBlock()` (11/08/2026)
- A slot of any container kind is rendered by `render_block()` straight, never through that component (11/08/2026)
- So its animation was stored, offered on the edit screen and read by nothing (11/08/2026)
- `recaptcha3-score-threshold` falls back on the 0.05 it is seeded with, instead of Google's 0.5 (11/08/2026)
- `site-form-delay` is seeded with the 7 seconds `FormBotProtection` falls back on, instead of 3 (11/08/2026)
- The four base `theme-color-*` ship with the color their fallback paints (11/08/2026)
- The three `theme-font-family-*` ship with the generic family their fallback names (11/08/2026)
- The two `-dark-mode` keys stay empty, their fallback being the light key rather than a color (11/08/2026)
- README documents the seeded palette and type, and why the dark-mode keys are not (11/08/2026)
- README documents the `.cards` row, the surface scale and the choice widget rule (11/08/2026)
- Prose comments spread over several lines are collapsed to one, across both bundles (11/08/2026)
- UPGRADE.md documents the `.card` divorce and the honeypot class a site theme has to pass on (11/08/2026)

## v1.7.0

The layout nonces style-src, and every inline style gives way

### ConfigBundle

- The maintenance page nonces its `<style>`, under a guard for a site with no `csp:` section (11/08/2026)
- The failed-message table truncates its cells by class instead of `style=""` (11/08/2026)
- Added `.failed-message-cell`, `.failed-message-cell-wide` and `.failed-message-cell-group` (11/08/2026)
- Added `MaintenancePageStyleTest` and `FailedMessagesCellWidthTest` (11/08/2026)

### UiBundle

- `layout.html.twig` calls `csp_nonce('style')` on every page, so `style-src` is nonced uniformly (11/08/2026) [BC-Break]
- `Banner:Title` writes its image and its height into a nonce'd `<style>` addressing its own id (11/08/2026)
- Those values are escaped for CSS rather than for HTML, an entity reaching a stylesheet undecoded (11/08/2026)
- `block-edit-overlay.js` writes its measured coordinates into a nonce'd `<style>` (11/08/2026)
- That sheet and its rule are dropped on disconnect, so a reconnect builds its own (11/08/2026)
- `block-toolbar.js` places its buttons by class instead of an inline `order` (11/08/2026)
- `ea-sortable.js` marks a dragged row, a grab zone and a hidden delete button by class (11/08/2026)
- `pointer-sort.js` carries its `touch-action` and its hit-testing opt-out by class (11/08/2026)
- `media-preview.js` and `form-field-template.js` drop their inline styling for a class (11/08/2026)
- `legal_model_customize.html.twig` spaces its action row by class (11/08/2026)
- Added `sass/management/_form-fields.scss` and `sass/management/_legal-model.scss` (11/08/2026)
- Added `.ui-field-locked`, the shared rule a consumer bundle's locked field wears (11/08/2026)
- The rules those scripts used to write moved into `sass/management/_block-collection.scss` (11/08/2026)
- The coarse-pointer handle drops its `!important`, the padding it widens being a class now (11/08/2026)
- Added `NoncedStyleSrcTest`, `BannerTitleStyleTest` and `BlockToolbarOrderTest` (11/08/2026)
- `MinimalLayoutTest` covers `style-src` being nonced on every page (11/08/2026)
- `PointerSortTest` reads its classes off the compiled stylesheets (11/08/2026)
- README documents the rule and the two forms a nonce authorizes (11/08/2026)
- The cookie banner's link to the `video_iframe` section points at a heading that exists (11/08/2026)
- UPGRADE.md documents what a site's own templates and scripts have to change (11/08/2026)

## v1.6.1

A config file left unloaded now fails the run

### ConfigBundle

- `c975l:config:load-all` exits with a failure code when a config file could not be loaded (10/08/2026)
- Every file is still attempted, the failure being reported once at the end with how many are missing (10/08/2026)
- `ConfigLoadAllCommandTest` now covers the failing exit code, all files failing and one among several (10/08/2026)
- README documents what an unloaded file does to the run (10/08/2026)

### UiBundle

- Added `--form-label-color`, the ink of a form label, defaulting to `--black` (10/08/2026)
- A focused field keeps `--form-input-color` instead of switching to `--black` (10/08/2026)
- The scaffolded `ui.css` offers the new token (10/08/2026)
- Added `FormInkTest`, locking both inks to their own token in the compiled stylesheets (10/08/2026)
- README documents the label token and the focus ink (10/08/2026)

## v1.6.0

Three new block kinds, and a hero opening on a video

### ConfigBundle

- Added the `choice` config kind, its value picked from a `<select>` over a fixed list rather than typed (10/08/2026)
- Added the `choices` column on `site_config`, declared per entry in `configs.json` and re-synced by `c975l:config:load-all` (10/08/2026)
- A `choice` value off its entry's list is now rejected on save and by `c975l:config:set` (10/08/2026)
- A stored value the list no longer offers stays selectable, so the entry can still be opened and fixed (10/08/2026)
- `choices` travels with the SQL and content exports (10/08/2026)
- Added the `label.invalid_choice` validator translations (10/08/2026)
- `display-made-by` and `display-hosted-by` are now `choice` configs: `none`, `logo`, `name` or `logo-name` (10/08/2026) [BC-Break]
- Added `site-made-by-name` and `site-hosted-by-name`, the text half of a credit whose logo and url were already there (10/08/2026)
- `site-hosted-by-url`, `site-hosted-by-logo`, `display-made-by` and `display-hosted-by` are declared here now, moved from SiteBundle (10/08/2026) [BC-Break]
- Added `Twig\CreditsExtension` and its `credits_mode()` function, the one place a credit's mode is read (10/08/2026)
- A row still holding the `true`/`false` of the bool era reads as `logo`/`none`, no value being ever rewritten (10/08/2026)
- Added `CreditsExtensionTest` (10/08/2026)
- UPGRADE.md documents the moved keys, the four modes and the values to re-pick (10/08/2026)
- `DevProfileAnalyzer::MAX_DUPLICATE_QUERIES` raised from 2 to 6, a block-composed page repeating a query shape by construction (10/08/2026)
- The n+1 offence now reads "repeats of a same SQL", the repeats being grouped with their parameters left out (10/08/2026)
- README documents the `choice` kind, its `choices` key and the raised duplicate threshold (10/08/2026)
- UPGRADE.md documents the new column and the three entries becoming `choice` (10/08/2026)
- Added the `choice` cases to `ConfigSetCommandTest` and `ConfigImportProviderTest` (10/08/2026)

### UiBundle

- Added the `block_group` block kind, a chrome-less container laying its slots out as a row or as a stack (10/08/2026)
- Added `BlockGroupType`, `blocks/BlockGroup.html.twig` and `sass/_blocks-group.scss` (10/08/2026)
- Its slots take the default `BlockRegistry::SLOT_CONTEXT`, so a group takes every pickable kind and never another group (10/08/2026)
- `BlockRegistry::isAllowedInContext()` reads the slot contexts off the registered containers instead of a fixed pair, so a satellite bundle's own `slot_context` gets the same depth guard (10/08/2026)
- Added `--blocks-group-gap`, offered by the scaffolded `ui.css` (10/08/2026)
- Added `BlockGroupMarkupTest` and `BlockGroupContainerTest` (10/08/2026)
- README documents the group, its layout fields and what it is for in a footer (10/08/2026)
- Added the `video_grid` block kind, a section head over a grid of whole nested `video_iframe`/`video` blocks (10/08/2026)
- Added `VideoGridType`, `blocks/VideoGrid.html.twig` and `components/Video/Grid.html.twig`, sharing `portfolio_grid`'s head and grid rules (10/08/2026)
- A `video_iframe` now takes an optional poster image, its single media (10/08/2026)
- Added `VideoPlatform::posterUrls()`, the stills a platform serves for a video id - YouTube only (10/08/2026)
- Added `VideoPosterImporter`, copying a platform's still into the site's own files rather than hotlinking it (10/08/2026)
- The import is a one-shot checkbox, cleared once done, so a still can be replaced by hand or refreshed by ticking again (10/08/2026)
- A `video_iframe` carrying a poster now waits for a click before creating its iframe, instead of loading it on approach (10/08/2026)
- Consent still comes first on a poster: the prompt sits over the still while it is undecided, never a bare play button (10/08/2026)
- Added `VideoGridTypeTest`, `VideoPosterImporterTest` and `posterUrls()` cases to `VideoPlatformTest` (10/08/2026)
- Added `VideoIframePosterTest`, and the click-to-play cases to `VideoIframeConsentSelectorTest` (10/08/2026)
- Added the poster context cases to `MediaUploadTypeTest`, `VideoIframeTypeTest` and `BlockTypeTest` (10/08/2026)
- `theme-mode`, `ui-watermark-position` and `ui-ai-assistant-rephrase-provider` are now `choice` configs, each declaring the values it accepts (10/08/2026)
- Added the `flip_card` block kind, a two-sided card turned by a button (10/08/2026)
- Added `FlipCardType`, `blocks/FlipCard.html.twig`, `components/FlipCard/FlipCard.html.twig` and `sass/_flip-card.scss` (10/08/2026)
- Added `assets/js/flip-card.js`, registered as the lazy `flipCard` front controller (10/08/2026)
- The face turned away is marked `inert`, and focus follows the face that just came up (10/08/2026)
- The fold and its buttons only exist once the controller ran, both faces staying readable without it (10/08/2026)
- A flip card now sways under the pointer, running the catalogue's own `rotateY5deg` keyframes (10/08/2026)
- A flip card now takes a ratio, the slider's own list, held as a floor under its shape rather than as a crop (10/08/2026)
- The turn and the sway are both dropped under `prefers-reduced-motion` (10/08/2026)
- A `flip_card` now joins the same auto-wrapped `.cards` row as a plain `card` (10/08/2026)
- Added `FlipCardTypeTest` and `FlipCardAccessibilityTest` (10/08/2026)
- A `hero` now takes a background video (`video/mp4`, `video/webm`, `video/ogg`), told from its images by mimetype (10/08/2026)
- An attached video turns the hero's background mode on by itself, whatever the toggle says (10/08/2026)
- Added `assets/js/hero-video.js`, registered as the lazy `heroVideo` front controller (10/08/2026)
- The video carries no `autoplay` attribute, the controller playing it and pausing it under `prefers-reduced-motion` (10/08/2026)
- An image uploaded beside the video is painted under it, as the section's LCP element (10/08/2026)
- A hero opening on a video takes `--hero-video-min-height` (70vh) of room, its text centered in it (10/08/2026)
- A hero title is now optional, and a hero holding no text at all prints no text block (10/08/2026)
- A hero background video declared without a `videoType` now plays, instead of being skipped over an empty `type` attribute (10/08/2026)
- Added the `video` hero variant to the block showcase, its placeholder video attached by `BlockFixtureMediaAttacher` (10/08/2026)
- Added `HeroVideoBackgroundTest`, `HeroVideoMotionTest` and `HeroMediaTypesTest` (10/08/2026)
- A `feature_bar` now takes an optional eyebrow and title (10/08/2026)
- A `feature_bar` renders as a `<section>` once a head is typed on it, a `<div>` otherwise (10/08/2026)
- A `feature_bar` zeroes the bottom margin its `<section>` shape earns from SiteBundle (10/08/2026)
- The head of a section with nothing under it no longer trails its bottom margin, whichever of its two lines is the last (10/08/2026)
- A section's eyebrow and title now state their own alignment, instead of being centered by the theme's heading rule (10/08/2026)
- Every block title now reads the same family, color and alignment: expertise banner, process step, portfolio project, video, audio, card band, banner and slider caption (10/08/2026)
- A block meaning to be centered - hero, cta_band, banner_title - now says so on its own container alone (10/08/2026)
- A legal document's headings now sit on the very measure their own copy is laid out on (10/08/2026)
- A section's title now starts one step in on its eyebrow, `--section-head-indent` (10/08/2026)
- Added `FeatureBarHeadTest` and `SectionHeadAlignmentTest` (10/08/2026)
- `SectionMarginResetTest` now reads a kind's own block margin off both its edges (10/08/2026)
- A `flex_columns` row now picks how its columns sit vertically - top, middle or bottom (10/08/2026)
- Added the `label.vertical_align` translations in the three locales (10/08/2026)
- A theme font-family is now quoted in `site-theme.css`, a name carrying a digit no longer being an invalid `<custom-ident>` (10/08/2026)
- A `text_section` now takes a presentation, `normal` or `secondary`, the quieter one for a section standing beside a louder one (10/08/2026)
- Added `--text-section-secondary-size`, `--text-section-secondary-line-height` and `--text-section-secondary-color`, offered by the scaffolded `ui.css` (10/08/2026)
- Added the `label.text_tone` translations in the three locales (10/08/2026)
- Added `TextSectionToneTest` (10/08/2026)
- Block text set in the body font is now sized in `em`, so it follows SiteBundle's `--font-size-body` (10/08/2026)
- A title and an eyebrow keep their own px lengths, each multiplied by `--font-size-title-scale`, resp. `--font-size-eyebrow-scale` (10/08/2026)
- `--hero-sub-size` now falls back to `1.1875em` instead of `19px` (10/08/2026)
- Added `BlockTextScaleTest` (10/08/2026)
- A refused block move now opens a modal carrying the server's reason, instead of a native `alert()` (10/08/2026)
- Added `assets/js/admin-modal.js`, exporting `showAdminMessage()` for any admin script (10/08/2026)
- `BlockMoveController` answers a translated message for a kind the target container does not take (10/08/2026)
- `BlockMoveRowAttrBuilder` adds the `data-block-move-close-label` the modal labels its button with (10/08/2026)
- Added the `action.close` and `flash.block_move_kind_not_allowed` translations (10/08/2026)
- Added `AdminModalTest` (10/08/2026)
- A container kind is now only offered in the `menu` context if it declared that context itself (10/08/2026)
- README documents the two new kinds, the hero's background video, the poster import and the heads' alignment (10/08/2026)
- README documents the presentation field, the two typographic factors and the move failure modal (10/08/2026)
- UPGRADE.md documents the menu opt-in, the failure modal and the `em` conversion (10/08/2026)

## v1.5.0

A console now asks a site what it runs, instead of waiting to be told

### ConfigBundle

- Added `StatusController`, serving the status report at `/status/report` to whoever presents the site's key (10/08/2026)
- A key missing, wrong, or not configured at all is answered 404, none of the three saying which (10/08/2026)
- The answer carries `Cache-Control: private, no-store`, its body depending on a header (10/08/2026)
- Removed `c975l:status:send`, nothing leaving a site on its own anymore (10/08/2026) [BC-Break]
- Removed the `site-status-url` config entry (10/08/2026) [BC-Break]
- Added `c975l:status:dump`, printing the report the route serves, needing no key and no network (10/08/2026)
- `site-status-key` now authenticates an incoming reader rather than signing an outgoing report (10/08/2026)
- A `site-status-key` shorter than 32 characters is treated as no key at all (10/08/2026)
- A refused status report request is logged as a warning, with the caller's IP and the reason (10/08/2026)
- `/status/report` stays reachable while the site is in maintenance mode (10/08/2026)
- Added `psr/log` to the required packages (10/08/2026)
- Updated the `description.site_status_key` translations (10/08/2026)
- Removed the two `site_status_url` translations (10/08/2026)
- README documents the route, its key, and the `config/routes.yaml` import it needs (10/08/2026)
- UPGRADE.md documents the move from a sent report to a read one (10/08/2026)
- Added the `StatusControllerTest` and `StatusDumpCommandTest` cases, replacing `StatusSendCommandTest` (10/08/2026)
- `MaintenanceListenerTest` covers the status report staying reachable during maintenance (10/08/2026)

## v1.4.3

An url the sitemaps declare is checked against robots.txt

### ConfigBundle

- Added `RobotsTxtMatcher`, deciding whether a `robots.txt` allows a path, longest matching rule first (08/08/2026)
- Added `SitemapRobotsHealthCheckProvider`, cross-checking every url the sitemap providers declare against the deployed `robots.txt` (08/08/2026)
- An url declared to search engines and forbidden to them by `robots.txt` is now reported, where `seo-files` only ever caught the blanket `Disallow: /` (08/08/2026)
- An url a sitemap provider declares on another host is left out of the cross-check (08/08/2026)
- The cross-check is read as `Googlebot`, not as the wildcard group alone (08/08/2026)
- The `sitemap-robots` rows are shown in the "Site" section (08/08/2026)
- Added `HostResolver`, telling a hostname that exists from one that doesn't, over both `A` and `AAAA` records (08/08/2026)
- Added `SslCertificateClient::fetchSubjectNames()`, reading the hostnames a certificate covers (08/08/2026)
- `DeploymentHealthCheckProvider` no longer reads a host variant that resolves and refuses the connection as one serving nothing (08/08/2026)
- The row names what the variant's certificate does cover, wildcards included (08/08/2026)
- A refusal a certificate covering the variant leaves unexplained is reported as such (08/08/2026)
- Added the `label.health_check_host_variant_certificate`, `label.health_check_host_variant_unreachable` and the four `label.health_check_sitemap_robots_*` translations (08/08/2026)
- README documents the two ways a site keeps crawlers out without meaning to (08/08/2026)
- Added the `RobotsTxtMatcherTest`, `SitemapRobotsHealthCheckProviderTest` and `HostResolverTest` cases (08/08/2026)
- `DeploymentHealthCheckProviderTest` covers a variant that resolves and refuses, with and without a certificate naming it (08/08/2026)
- `SslCertificateClientTest` covers the names read off a certificate, its alternative names included (08/08/2026)

### UiBundle

- `--hero-media-grid-padding` now defaults to `5%` instead of `27%`, a mark no longer sitting lost in the middle of its own tile (08/08/2026)
- The token is documented as the room a bare glyph needs (08/08/2026)
- `HeroMediaGridTileTest` locks the new default (08/08/2026)
- A downloadable document is shown as a card in a wrapping row, rather than as a full-width bar (08/08/2026)
- The thumbnail takes the card's own width and keeps its A4 ratio, rather than a fixed box (08/08/2026)
- The format is carried by a `badge`, darkened by a hover anywhere on the card (08/08/2026)
- A card lights up whole on hover and keeps the underline `a:hover` would add off (08/08/2026)
- `.btn` is drawn in the body font instead of the title one (08/08/2026)
- `.section-btn` states that same font rather than inheriting whatever the section wraps it in (08/08/2026)
- Added the `DocumentDownloadCardTest` and `ButtonFontFamilyTest` cases, `DocumentDownloadThumbTest` covers the ratio (08/08/2026)

## v1.4.2.1

- Updated Readme

## v1.4.2

A generated stylesheet is versioned by its own mtime

### UiBundle

- Added `StylesheetRegistry::isGenerated()`, telling a sheet written under `bundles/build/` from one an asset manifest versions (08/08/2026)
- `StylesheetExtension` appends a generated sheet's mtime as a cache-busting param, a theme color or font edited in the back-office no longer waiting for a hard reload (08/08/2026)
- A generated sheet not written yet is linked without a `?v=` param, rather than with `filemtime()`'s false (08/08/2026)
- `StylesheetExtension::resolve()` holds the per-path resolution the `array_map()` callback carried (08/08/2026)
- README documents versioning a generated sheet by its mtime (08/08/2026)
- `StylesheetRegistryTest`, `StylesheetExtensionTest` cover the generated path (08/08/2026)

## v1.4.1

An importmap entry is checked against what AssetMapper can serve

### ConfigBundle

- `c975l:config:check-importmap` judges a path by what AssetMapper can serve, rather than by the file being on disk (08/08/2026)
- An entry left pointing at a bundle's development checkout is repointed once Composer puts the real package back (08/08/2026)
- The warning names a path out of AssetMapper's reach, gone from disk or outside the mapped paths alike (08/08/2026)
- README documents what makes a customized path survive (08/08/2026)
- `CheckImportmapCommandTest` covers an entry sitting outside the mapped paths (08/08/2026)

## v1.4

A video platform is declared once for the whole ecosystem

### ConfigBundle

- A linkable route entry can name the `route` to generate and the `params` to fill it with, its key standing for one row of the contributing bundle's own data (08/08/2026)
- `translation_domain` accepts `false`, for an entry labelled with that row's own title (08/08/2026)
- Added `LinkableRouteRegistry::label()`, read by the target picker, the rendered menu item and `SiteCreateCommand` alike (08/08/2026)
- An entry can carry a `picker_label`, shown by the target select alone, where the rendered menu item keeps its `label` (08/08/2026)
- Added `LinkableRouteRegistry::pickerLabel()`, falling back to `label()` (08/08/2026)
- `LinkableRouteRegistry` normalizes every entry it hands back and only walks its providers when actually read (08/08/2026) [BC-Break]
- `ManagementTargetsTestCase` checks an entry's declared `route` rather than its key (08/08/2026)
- `ManagementTargetsTestCase` refuses a linkable route key that is a bare number, a row's id alone being ambiguous between two bundles (08/08/2026)
- `LinkableRouteRegistry` merges its providers by hand, a key surviving as the provider wrote it (08/08/2026)
- README documents contributing one entry per row (08/08/2026)
- Added `c975l:config:get`, reading back what `c975l:config:set` writes, from the database rather than from the cache (08/08/2026)
- The command takes a slug, or a prefix ending with `*` (a `%` is accepted too) (08/08/2026)
- `--show-sensitive` decrypts a secret, `--raw` prints the values alone to feed a shell variable (08/08/2026)
- An unknown slug, or a prefix matching nothing, exits non-zero, so a typo in a script doesn't read as an empty value (08/08/2026)
- `--raw` exits non-zero on an entry it would have to mask, instead of feeding the mask to a shell variable (08/08/2026)
- README documents reading values from the command line, naming the `site_config` table and its `slug` column (08/08/2026)
- The offsite `deleted/` folder is now `previous/`, naming what an operator looks for rather than the rclone mechanism filling it (08/08/2026) [BC-Break]
- Purging the offsite `previous/` folders no longer warns when the destination has none yet (08/08/2026)
- `OffsiteSynchronizer::run()` is protected, so the tests read back rclone's own output without a binary to run (08/08/2026)
- Added `LoginRequestSubscriber`, redirecting a login post carrying no usable username instead of letting it log an error (08/08/2026)
- README documents that subscriber next to the login throttling (08/08/2026)
- `c975l:scaffold:install` git-ignores `private/medias`, alongside `public/medias` (08/08/2026)
- `ConfigGetCommandTest`, `LoginRequestSubscriberTest` cover the new files, `ManagementTargetsTestCaseTest` the row-keyed entry (08/08/2026)

### UiBundle

- Added `Video\VideoPlatform`, the registry declaring a platform's urls, embed url, shape and CSP origin (08/08/2026)
- Added `Video\ResolvedVideo`, what a pasted url turns out to be (08/08/2026)
- Vimeo and Dailymotion join YouTube and TikTok as declared platforms (08/08/2026)
- `Twig\VideoExtension` reads the registry, so `privacy_embed_url` covers every declared platform (08/08/2026) [BC-Break]
- `privacy_embed_url` resolves an url to its platform's canonical embed url, player parameters not surviving (08/08/2026) [BC-Break]
- A YouTube playlist's `list` and an unlisted Vimeo's `h` do survive, being what makes the player play at all (08/08/2026)
- Added the `c975l_ui.video.embed_origins` parameter, for a site to build its CSP from the registry (08/08/2026)
- `Video:Iframe` gained a `caption` prop, hiding the figure's heading without losing the iframe's name (08/08/2026)
- `VichImageResizeListener` leaves a file that is not an image alone, an entity carrying a second Vich field no longer having it resized (08/08/2026)
- `Video:Video` gained the same `caption` prop as `Video:Iframe` (08/08/2026)
- The consent placeholder no longer names YouTube, every declared platform being behind it (08/08/2026)
- The framed player is given back its `allow` and `referrerpolicy` attributes, a platform's media server refusing a file to a player that cannot name the site it plays on (08/08/2026)
- Added `StylesheetShortcutController`, a dashboard tile recompiling the stylesheets an edit to the site's own theme files leaves stale (08/08/2026)
- `BlockFormController` submits a duplicated block's values instead of passing them as initial data, a non-string field no longer breaking the copy (08/08/2026)
- The duplication preview form is built without CSRF nor validation, a freshly copied field no longer coming back decorated with violations (08/08/2026)
- `.document-download__thumb` contains its thumbnail instead of covering the box, a landscape document no longer being cropped to a strip of its left edge (08/08/2026)
- README documents the registry, what it resolves, the CSP parameter, the caption prop and the recompile tile (08/08/2026)
- `VideoPlatformTest`, `StylesheetShortcutControllerTest`, `VideoIframeCaptionTest`, `VideoCaptionTest` and `DocumentDownloadThumbTest` cover the new files (08/08/2026)

## v1.3

A backup leaves the server, and a photo comes out signed

### ConfigBundle

- Added `BackupPathProviderInterface` and `BackupPath`, each bundle declaring its own irreplaceable files in `archive` or `mirror` mode (07/08/2026)
- Added `BackupPathCollector`, deduplicating the declarations and skipping what isn't on disk (07/08/2026)
- A declared folder already covered by another declaration's ancestor is dropped (07/08/2026)
- `ConfigBackupPathProvider` declares `.env.local` alone, `public/medias` and `private/medias` belonging to the bundles that write there (07/08/2026)
- `c975l:config:backup` no longer archives `public/` and `private/` whole, only the declared `archive` paths (07/08/2026) [BC-Break]
- Removed the complete/partial folder modes, their two marker files and the `site-backup-full-interval-months` config (07/08/2026) [BC-Break]
- `c975l:config:backup` now writes `var/backup/manifest.json`, naming the archives folder and the mirrored paths (07/08/2026)
- Added `c975l:config:backup:offsite`, mirroring the declared folders through rclone, and `--ack` for installs whose backups are pulled (07/08/2026)
- Added `OffsiteSynchronizer`, holding no credential and validating `site-backup-offsite-target` against `remote:path` before any `Process` (07/08/2026)
- `OffsiteSynchronizer` reads `rclone.conf` at the root of the project when the install has one, rather than depending on the `HOME` a task scheduler may not provide (07/08/2026)
- `c975l:scaffold:install` git-ignores `/rclone.conf`, the offsite credential never being committed (07/08/2026)
- Added `OffsiteState`, only a successful transfer moving the clock forward (07/08/2026)
- `OffsiteState::recordSuccess()` merges over the previous state instead of replacing it, the archives push no longer dropping what the mirror counted (07/08/2026)
- A success only clears the failure its own stream raised, `recordFailure()` taking the stream it names (07/08/2026)
- An emptied `site-backup-offsite-max-age-hours` falls back to 30 hours instead of switching the staleness alert off (07/08/2026)
- Added the `site-backup-offsite-target`, `site-backup-offsite-max-age-hours` and `site-backup-offsite-keep-days` configs (07/08/2026)
- The `backup` health check row now carries whether anything left the server, and what the mirror holds (07/08/2026)
- A backup that never left the server, or left too long ago, is now a warning on the run and an alert on the dashboard (07/08/2026)
- Scheduled `c975l:config:backup:offsite` nightly, `c975l:config:backup` keeping its 6-hourly slot (07/08/2026)
- Dropping the partial archive removes the file list it passed as command-line arguments, which broke past a few tens of thousands of files (07/08/2026)
- README rewrites the backup section around the three kinds of state and the two offsite models (07/08/2026)

### UiBundle

- Added `UiBackupPathProvider`, declaring `medias/site`, `medias/fonts` and the site-wide graphics `UiMediaNamer` writes at the root of `public/` (07/08/2026)
- `UiBackupPathProvider` reads its singleton graphics off `Media`'s own roles, covering the watermarks and the extensions a role can be stored under (07/08/2026)
- `MediaUploadType` validates a declared media type against the aliases its files are guessed as, a real `.wav` no longer being rejected by an `audio/wav` kind (07/08/2026)
- `VichImageResizeListener` generates the `-thumb.webp` derivative inset instead of outbound-cropped (07/08/2026) [BC-Break]
- UPGRADE describes the thumbnails no longer being cropped square, and what a grid counting on it has to do (07/08/2026)
- `VichMultiSizeImageInterface::getThumbnailSize()` now caps the thumbnail's longest side, not a square's side (07/08/2026)
- `VichImageResizeListenerTest` covers the multi-size derivatives, until now untested (07/08/2026)
- README describes `VichMultiSizeImageInterface` and its three sizes (07/08/2026)
- Added `Contract\VichOriginalKeepableInterface`, copying the untouched upload aside before the resize (07/08/2026)
- The kept original's extension comes from the file's own mime, against an allow-list (07/08/2026)
- README describes `VichOriginalKeepableInterface` (07/08/2026)
- Added `Contract\VichWatermarkableInterface` and `Service\ImageWatermarker`, stamping a site-wide signature into a corner of an upload (07/08/2026)
- The signature is picked between a dark and a light version on the luminance of the very corner it lands in (07/08/2026)
- Added the `watermark-on-light` and `watermark-on-dark` media roles, uploaded from the site graphics screen (07/08/2026)
- Neither watermark role raises a dashboard alert when missing, a site signing nothing being a finished site (07/08/2026)
- Added the `ui-watermark-position`, `ui-watermark-width` and `ui-watermark-margin` configs (07/08/2026)
- The signature is stamped once on the highres derivative, every smaller size being cut from it (07/08/2026)
- `ImageWatermarker` keeps the two logos for the whole request, a batch no longer reloading them per photo (07/08/2026)
- `VichImageResizeListener` applies an upload's EXIF orientation before measuring anything off it (07/08/2026)
- `VichImageResizeListener` derives every size from one resampling instead of three, halving the time a photo costs (07/08/2026)
- `VichImageResizeListener` re-arms `set_time_limit()` per file, a batch no longer sharing one request budget (07/08/2026)
- composer suggests `ext-exif`, without which a photo shot upright is stored on its side (07/08/2026)
- README describes the watermark, its two roles and its three configs (07/08/2026)
- Added `assets/js/pointer-sort.js`, the drag gesture behind the sortable, on Pointer Events instead of HTML5 drag and drop (07/08/2026)
- `ea-sortable.js` runs on it, so blocks and medias reorder at the finger (07/08/2026)
- At the finger a row is picked up by its move handle alone, the header bar staying a mouse-only grab zone (07/08/2026)
- The move handle gets a wider hit area on a coarse pointer (07/08/2026)
- The page scrolls itself when a drag comes within 60px of the top or bottom of the viewport (07/08/2026)
- Declared `@c975l/ui-bundle/pointer-sort.js` in the importmap, for a bundle sorting something that isn't a collection field (07/08/2026)
- Added `assets/js/mobile-file-accept.js`, dropping the `accept` attribute on touch devices (07/08/2026)
- An editor on Android reaches Drive and kDrive from an upload input instead of the photo gallery alone (07/08/2026)
- `MediaUploadType` enforces a kind's `media_types` server-side, which is what allows that attribute to be dropped (07/08/2026)
- `.portfolio-grid__project-img img` pads a contained screenshot off the card's edges (07/08/2026)
- Added `cancelAnimationFrame` to the eslint globals (07/08/2026)
- `ImageWatermarkerTest`, `PointerSortTest` and `MobileFileAcceptTest` cover the new files (07/08/2026)
- README describes the touch drag, its reuse from another bundle and the mobile file picker (07/08/2026)

## v1.2.5

A bundle keeps its own theme colors in its own group

### ConfigBundle

- Added `ConfigRepository::findBySlugPrefix()`, returning every config whose slug starts with the given prefix (05/08/2026)
- `Config::validateThemeColorValue()` checks any `theme-color-*` config, whatever its group (05/08/2026)
- `Config::validateThemeColorValue()` refuses a hex typed without its `#`, which CSS drops silently (05/08/2026)
- `ConfigTest` covers a `theme-color-*` declared outside the theme group, and a hex missing its `#` (05/08/2026)

### UiBundle

- A blocks collection's add button reads "Ajouter un UiBlock" instead of EasyAdmin's "Ajouter un nouvel élément" (05/08/2026)
- Added the `action.add_block` translation (05/08/2026)
- Added `assets/js/title-confirm.js`, moved in from SiteBundle and registered in `controllers-admin.js` (05/08/2026)
- Added `TitleConfirmControllerRegistrationTest` (05/08/2026)
- Documented the title-change confirmation in the readme (05/08/2026)
- `ThemeVariablesCssListener` compiles on the `theme-` slug prefix instead of the theme group (05/08/2026)
- A satellite bundle can therefore declare its colors in its own back-office group (05/08/2026)
- `ThemeVariablesCssListenerTest` covers a `theme-` slug carried by another group (05/08/2026)

## v1.2.4

A form counts the caller behind an address, not the address itself

### UiBundle

- Added `RateLimiterGuard::isAcceptedForIp()`, counting an IPv6 caller by its /64 rather than by the single address it uses (05/08/2026)
- A ceiling keyed on the address itself is walked straight through in IPv6, one more address out of one's own block opening a fresh bucket (05/08/2026)
- An IPv4 address stays counted whole, being scarce enough to stand for whoever holds it (05/08/2026)
- `FormController` reads it instead of `isAccepted()`, so the forms it serves are limited per caller (05/08/2026)
- `VichImageResizeListener` no longer enlarges an upload narrower than the entity's own target width, capping it at the original (05/08/2026)
- A `VichMultiSizeImageInterface` entity fed such a source served a stored "medium" bigger than its "highres", the two resolutions inverted (05/08/2026)
- `RateLimiterGuardTest`, `FormControllerTest` and `VichImageResizeListenerTest` cover the new cases (05/08/2026)
- Updated the readme's form protection section, and the UPGRADE notes (05/08/2026)

## v1.2.3

A deployed site is asked what it hands to a stranger and to a crawler

### The package

- Added the `audit-deps` script, `composer audit --abandoned=report` over the resolved dependencies (05/08/2026)
- It opens `composer qa` and the CI workflow, being the cheapest check and the one bearing on the dependencies just resolved (05/08/2026)
- Updated the README's quality checks section (05/08/2026)

### ConfigBundle

- Added `SecurityMisconfigurationHealthCheckProvider` and its `security-misconfig` kind, reporting what a deployed site hands to an anonymous visitor (05/08/2026)
- It probes `/_profiler` and `/_wdt/latest`, the `X-Debug-Token` header, `/.env`, `/composer.json`, `/composer.lock`, `/.git/config`, and the listings of `/vendor/` and `/var/` (05/08/2026)
- A path is only reported as served when the response carries a string its real content holds, a site answering 200 to everything otherwise being reported as serving the lot (05/08/2026)
- A session cookie missing `Secure`, `HttpOnly` or `SameSite` is a warning, `X-Powered-By` too, and a detailed `Server` banner is named without weighing on the status (05/08/2026)
- Added `SecurityProbeClient`, fetching one url without ever following a redirect and keeping the first bytes of its body (05/08/2026)
- The `security-misconfig` row shows in the Health check page's site-wide section (05/08/2026)
- `ContentQualityClient` reads the canonical url a page declares and the indexing directives it carries, `googlebot`'s merged into `robots`' own (05/08/2026)
- `ContentQualityAnalyzer` reports a canonical naming another url than the one checked, and a page declaring none at all (05/08/2026)
- A `noindex` on a url the site declares to search engines is an error rather than a warning: no amount of content quality makes up for a page absent from the results (05/08/2026)
- That check only runs on an entry the caller marks `indexable`, a page meant to stay out of the results carrying those directives on purpose (05/08/2026)
- `DeclaredUrlsHealthCheckProvider` marks its own entries so, being the urls a bundle hands to search engines through its sitemap (05/08/2026)
- `DeploymentHealthCheckProvider` checks that the site isn't served a second time under the other spelling of its host, `www` against the apex (05/08/2026)
- A variant host redirecting within itself weighs the same as one not redirecting at all, only the host it lands on settling which of the two is the site (05/08/2026)
- Nothing answering on the variant host is a pass, there being no page to deduplicate (05/08/2026)
- `seo-robots-block-ai` ships on: the crawlers that harvest pages to train a model give a site nothing back, where the answer engines that read a page to cite it - the very readers `llms.txt` is written for - were never in the blocked list to begin with (05/08/2026)
- The generated `robots.txt` names those answer engines in a comment under the blocked group, read from `AiCrawlerListUpdater::ANSWER_ENGINES` rather than fixed in the template, minus any a site added to its own blocked list by hand (05/08/2026)
- They are named rather than given a `User-agent:` group of their own, which would take them out of the `User-agent: *` rules and so out of `seo-robots-disallow` (05/08/2026)
- A config already in the database keeps its value, `c975l:config:load-all` never overwriting one: a site installed before this stays off until it is switched on, see UPGRADE (05/08/2026)
- Added `seo-robots-private`, for a site meant to stay out of search engines: `robots.txt` holds nothing but a global `Disallow: /`, no `llms.txt` is written and no `Sitemap:` declared (05/08/2026)
- Putting `/` in `seo-robots-disallow` could not say it, the `Allow: /` alongside winning the tie under RFC 9309 and leaving the site open (05/08/2026)
- `SeoFilesHealthCheckProvider` reads it too: the global `Disallow: /` it reports as the worst misconfiguration there is turns `ok` on such a site, and what it warns about instead is a `robots.txt` still open, the command not having run since the config was set (05/08/2026)
- `seo-robots-extra` is written inside the `User-agent: *` group instead of at the end of the file, a blank line closing no group under RFC 9309 (05/08/2026)
- Written last, its lines bound to the AI crawlers already blocked rather than to everyone (05/08/2026)
- A private site, declaring nothing besides its own rule, leaves those extra lines out (05/08/2026)
- Added the `label.health_check_security_misconfig_*`, `label.health_check_host_variant_*`, `label.health_check_content_quality_noindex`/`_canonical_*` and `seo_robots_private` translations (05/08/2026)
- Added the `SecurityMisconfigurationHealthCheckProviderTest` and `SecurityProbeClientTest` cases (05/08/2026)
- `ContentQualityAnalyzerTest`, `ContentQualityClientTest`, `DeploymentHealthCheckProviderTest`, `DeclaredUrlsHealthCheckProviderTest`, `SeoFilesWriterTest` and `SeoFilesHealthCheckProviderTest` cover the new cases (05/08/2026)
- Updated the readme's health check and SEO files sections, and the UPGRADE notes (05/08/2026)

## v1.2.2

A config shows the label its own site wrote, not a translation key

### ConfigBundle

- Added `ConfigLabelResolver`, falling back to the label stored by the import when a config's `label.xxx` key has no `site_config` translation (04/08/2026)
- The dashboard alert, the Configuration list, its edit page and its cross-group search all displayed that raw key instead (04/08/2026)
- `Config::$label` defaults to an empty string rather than staying uninitialized, no longer fataling when read back for display (04/08/2026)
- A menu entry can point at a plain controller carrying an `#[AdminRoute]`, not only at a CRUD one (04/08/2026)
- `MenuBuilder` names the action each entry opens (`index` unless the entry sets its own `action`) instead of leaving EasyAdmin to guess it (04/08/2026)
- `OnboardingStepBuilder` reads that same `action`, the tour highlighting a step by matching its url against the sidebar's own href (04/08/2026)
- `ManagementTargetsTestCase::testEveryMenuEntryPointsToACrudController()` becomes `testEveryMenuEntryPointsToAResolvableController()`, accepting either shape (04/08/2026)
- `ManagementTargetsTestCaseTest` runs that case over the entry shapes no bundle here declares yet (04/08/2026)

### UiBundle

- The `.blocks > .cards` row, synthesized around consecutive `card` blocks, carries the same `--section-space` step as every other page-level block instead of sitting flush against the one above it (04/08/2026)
- `SectionRhythmTest` locks that step, the row being the one page-level block the reset names no kind for (04/08/2026)

## v1.2.1

The deployment workflow answers to the same suite as the code

### ConfigBundle

- The scaffold ships `tests/Deploy/DeployWorkflowTest.php`, resolving every `bin/console` command its `.github/workflows/*.yml` call against the commands this site actually has - through the console's own resolution, so an abbreviation like `doctrine:migration:migrate` passes (04/08/2026)
- A workflow command a bundle renamed, or one written against a version `composer.lock` does not carry yet, fails the suite instead of stopping a deployment halfway through, workers already restarted (04/08/2026)
- The same test fails on any `vendor/` package installed as a symlink to a local working copy: what a suite proves about a working copy says nothing about the versions the deployment will install (04/08/2026)
- The health check keys `label.health_check_*` are asked for in the `config` domain, the catalogue shipping them, instead of SiteBundle's `site` where the translator found nothing and the raw key was displayed (04/08/2026)
- `TranslationDomainTest` reads every `trans()` and `HealthCheckErrorRow::build()` of `src/` and `scaffold/src/` and fails on a key asked from a domain other than the one it is shipped in (04/08/2026)

### UiBundle

- `PaginatorPageSize` reads a `pageSize` query parameter, whitelisted to 20, 50 or 100 rows, and `management/paginator.html.twig` offers the three as links under the paginator - wired once in `DashboardController::configureCrud()`, so every CRUD of every c975L bundle inherits it (04/08/2026)
- A thumbnail of the media library always opens a form: a site-wide graphic (favicon, logo, og-image, error-image) now goes to `SiteGraphicCrudController`, the only screen editing it, instead of the detail page EasyAdmin fell back to once its Edit action was hidden - a page showing neither the image nor a single action (04/08/2026)
- That link is only handed to an admin holding the `site-role-editor` permission, the one `SiteGraphicCrudController` gates itself with: without it the thumbnail is no longer a link at all, rather than one landing on a 403 (04/08/2026)
- `MediaCrudController` disables Detail altogether, `media_usages.html.twig` (its only content) going with it - the same summary already ships as the edit form's own "used in" widget (04/08/2026)

## v1.2

The three files a site hands to crawlers come from its own configs

### ConfigBundle

- `c975l:seo:files:create` writes `public/robots.txt`, `public/humans.txt` and `public/llms.txt`, from the new `seo` config group and from the urls every `SitemapProviderInterface` already declares - static files like the sitemaps, so they keep answering `200` during a maintenance where a controller would `503` (04/08/2026)
- The "Create the SEO files" dashboard shortcut runs the same writer, `ROLE_SUPER_ADMIN` like the sitemaps one (04/08/2026)
- `ConfigMaintenanceTaskProvider` schedules it nightly on the hours after the sitemaps, nothing to add to a site's own `MaintenanceSchedule` (04/08/2026)
- Seven `restricted` configs behind them, `seo-robots-block-ai` being off by default: blocking the models that train on the web while publishing an `llms.txt` for them to read contradicts itself (04/08/2026)
- The blocked crawlers are a config rather than a hardcoded list, that list ageing every few months (04/08/2026)
- `SitemapProviderInterface::getUrls()` accepts an optional `title` and `description`, ignored by the sitemap and listed in `llms.txt` - an url with no title is left out, and a provider with no titled url contributes no section, so it never becomes the sitemap in Markdown (04/08/2026)
- A file the site hand-wrote before this existed is copied to `existingFiles/public/` before being replaced, being told from a generated one by the marker each carries (04/08/2026)
- `c975l:scaffold:install` adds the three to the app's `.gitignore`, they are rewritten from this environment's own configs on every deploy - a site that used to commit them untracks them once, see UPGRADE (04/08/2026)
- `SeoFilesHealthCheckProvider` checks `humans.txt` too (missing or unrewritten for a month, the date it states having quietly started lying) and `llms.txt` when one is deployed, an absent one being a normal state that yields no row (04/08/2026)
- Added `AiCrawlersHealthCheckProvider`, monthly and only on a site that blocks them: it reports the crawlers that appeared in the community list at `seo-robots-ai-crawlers-source` since this site last updated its own (04/08/2026)
- `c975l:seo:crawlers:update` and its "Update the AI crawlers" dashboard tile merge them in, additively, never importing the answer engines the upstream list carries alongside the harvesters - it marks them with a free-text field no rule can sort reliably, so applying stays a `ROLE_SUPER_ADMIN` decision (04/08/2026)
- Added the `textarea` config kind, for a value ending up verbatim in a `.txt` file where the `html` kind's rich editor would add markup (04/08/2026)
- `TaggedInterfacePass` drops the two variables it never reads (04/08/2026)

### UiBundle

- `prependExtension()` declares the `ui_form` rate limiter itself, a site that never configured one having served every public Form unlimited (04/08/2026)
- A site declaring its own `ui_form` still decides, its config being merged over the prepended default (04/08/2026)
- `symfony/rate-limiter` moves to `require`, the prepended limiter being worth nothing without it (04/08/2026)
- The accent field's help and its empty option no longer describe a rule across the block's top edge, the accent having become the header band - an unset accent leaves the header on the site's own `--primary` (04/08/2026)
- An accented card is outlined in its own hue, the band's separator taking it too rather than cutting that outline in two - an unaccented card, and the `.card-header` the management accordion reuses outside any card, keep the neutral border (04/08/2026)
- A card's `.card-data` tail is pinned to the bottom of its body, a row of cards carrying images and texts of unequal heights lining every button up on one line (04/08/2026)
- That pinning is scoped to `.card-body:has(> .card-data)`, a body holding free content staying in the block flow where adjacent margins collapse (04/08/2026)
- Added `CardTailAlignmentTest`, locking the four rules the chain needs in the compiled stylesheets (04/08/2026)
- A form whose action emails the submission flashes "your message has been sent", the generic wording fitting neither a registration nor a password reset (04/08/2026)
- `SendEmailFormAction`'s default subject is translated, an admin reading their inbox got an English subject over a French email (04/08/2026)
- The assets' JS reads optional chaining and template literals rather than `&&` chains and concatenations (04/08/2026)
- The two CSS cache warmers return from their `catch` rather than falling through it (04/08/2026)
- The last French comment left in `src/` is in English (04/08/2026)

## v1.1.2

The bundle's own words come from its own catalogues

### The package

- The workflow's `GITHUB_TOKEN` is read-only, only the checkout needing it and the coverage going up on the Codacy secret (03/08/2026)
- Codacy leaves `tests/` out of its analysis (03/08/2026)
- The README's tree block is fenced as `text` (03/08/2026)

### ConfigBundle

- `c975l:scaffold:install` deletes a scaffold file its bundle has withdrawn, when this site never touched it - the hashes of every version ever delivered being declared in the bundle's own `scaffold/removed.json` (04/08/2026)
- A withdrawn file this site customized is left exactly where it is and reported with the bundle that withdrew it, `--force` deleting it into `existingFiles/` (04/08/2026)
- A withdrawn path some installed bundle still ships is never deleted, having moved between bundles rather than gone (04/08/2026)
- A guided project step navigates to a same-origin url only, a value the back-office edits reaching `location.href` unchecked otherwise (03/08/2026)
- `label.invalid_json`, `label.invalid_theme_color` and `label.slug_exists` move from `config` to the new `validators.{en,es,fr}.xlf`, the catalogue the validator reads (03/08/2026)
- Added `ConstraintMessageCatalogueTest`, covering the bundle's own `src/` and the scaffold's (03/08/2026)

### UiBundle

- The form's flash carries the translated sentence, the site layout rendering it as-is and showing the raw key otherwise (03/08/2026)
- The form component reads the `warning` flash too, the rate limiter's message vanishing otherwise (03/08/2026)
- It renders a flash escaped, the bag being shared with every other bundle and app (03/08/2026)
- `receiveCopy` is mapped, an unmapped child never reaching the data the action is handed - the copy a visitor asked for was never sent (03/08/2026)
- The Audio, Video, Slider, Readmore and authenticated-form components translate in `ui` rather than in the app's `site` domain (03/08/2026)
- The GDPR checkbox drops its own `site` override too (03/08/2026)
- The fifteen keys they ask for are declared in `ui.{en,es,fr}.xlf` (03/08/2026)
- `label.block_media_required`, `label.fixed_icon_invalid_format` and `text.password_mismatch` move to the `validators` catalogue (03/08/2026)
- An email's background is plain white rather than the site's own, a message being read in a client's own reading pane (03/08/2026)
- Its text is fixed black rather than themed, a dark palette resolving `--text` to a light color and sending white on white (03/08/2026)
- The Stimulus controllers brace the arrow bodies whose returned value is discarded (03/08/2026)
- Each raw `innerHTML` assignment names the server-rendered source it carries (03/08/2026)
- `ConstraintMessageCatalogueTest` reads the three other ways a message key reaches the validator, a named argument alone missing them (03/08/2026)
- `EmailStylesheetTest` skips a `var()` carrying a fallback, a deliberate override hook being no undeclared token (03/08/2026)
- It locks the blanket text color as fixed, the white background making a themed one unreadable (03/08/2026)
- Added `FormFlashMarkupTest` and `TemplateDomainCatalogueTest` (03/08/2026)
- `FormSubmissionTypeTest` covers the mapped `receiveCopy` over a real submission and the GDPR label's domain (03/08/2026)

## v1.1.1

The CI's checks are one list, replayable on fresh dependencies

### The package

- `composer qa` runs the five checks of the CI in its order, the list living in `composer.json` alone (03/08/2026)
- The workflow calls those scripts rather than the commands, its steps kept apart to name the one that failed (03/08/2026)
- Added `bin/ci.sh`, replaying `composer qa` on a copy whose dependencies are resolved from Packagist (03/08/2026)
- The local `vendor/` symlinks the sibling repositories, exposing code no tag published yet, which the CI never sees (03/08/2026)
- Added `scripts-descriptions`, `composer run -l` naming what each check covers (03/08/2026)
- `failOnPhpunitNotice` turns a PHPUnit notice into a failure, a green suite carrying none (03/08/2026)

### ConfigBundle

- The scaffold's `FunctionalTestCase` casts the admin role it reads, keeping the roles array typed at level 6 (03/08/2026)
- `BackupCommand`, `BackupDigestCommand` and `MessengerCleanupCommand` send through `EmailService` rather than `MailerInterface`, the last three emails of the ecosystem that didn't (03/08/2026)
- They gain the From/To resolution on the `email-*` config keys and the `email-debug` preview, and stop being the only emails a site can't see coming (03/08/2026)
- The messenger alert's marker only moves on a digest that actually left: `EmailService` swallows a transport failure, and touching it anyway buried the alert for good (03/08/2026)
- `c975l:config:backup:digest` reports a send that failed instead of letting the exception through, the digest itself having already been printed (03/08/2026)
- `c975l:config:messenger-cleanup` exits non-zero on a digest that was owed and never left, a green run having said nothing about the alert still pending (03/08/2026)
- `c975l:config:backup` says so too when its report doesn't leave, `--report` exiting non-zero then, `EmailService` returning false where `MailerInterface` used to throw (03/08/2026)
- The four operational emails carry their own sender as `Reply-To`, replying to an alert reaching the site's public contact address otherwise (03/08/2026)

### UiBundle

- Added `Service\GalleryShowcaseProvider`, putting `flex_columns`, `section_cards` and `collection` in the block showcase - the three built-in kinds no fixture can express (03/08/2026)
- Each stands in for its own kind, so the showcase draws one card per kind rather than an empty one next to it (03/08/2026)
- The two containers go through `BlockExtension::renderBlock()` with never-persisted slots, the collection through the `Collection:Grid` component with never-persisted `collection_item` blocks (03/08/2026)
- Added `GalleryShowcaseProviderTest` (03/08/2026)
- `EmailSendRequest` takes a `text` body, sent as plain text with no template and no layout - what an operational digest written by a command needs (03/08/2026)
- Its debug preview shows that text monospaced, there being no markup to re-render and an empty page to show otherwise (03/08/2026)
- A hero grid tile paints an opaque plate, `--hero-media-grid-background` (`#fff`), rather than the section's chip tone, so a mark's own colors never mix into the hero background (03/08/2026)
- It has no `:hover` left, lighting a tile up reading as if these marks were links (03/08/2026)
- `--hero-media-grid-padding` carries the inset of a mark inside its tile, a logo already margined needing far less of it than a bare glyph (03/08/2026)
- The twelve `--block-accent-*` take the c975L logo palette, muted and of an even weight, so a row of accented cards reads as one set (03/08/2026)
- A card's accent colors its header band rather than a rule across its top edge, `.card-header` reading `--card-accent` and a card without a header showing none (03/08/2026)
- Orange, yellow, lime and teal carry dark text and a non-inverted icon, white falling under 4.5:1 on them (03/08/2026)
- The header band rounds one pixel under `--radius-card`, the card's own background showing through as a white sliver otherwise (03/08/2026)
- Added `CardAccentTest` and `HeroMediaGridTileTest`, locking both looks in the compiled stylesheets (03/08/2026)
- `EmailService` refuses a request carrying more than one body, two of them going out as whichever its chain tested first (03/08/2026)
- The block fixtures' example company sits in Annecy rather than in Paris (03/08/2026)

## v1.1

Nothing deleted that no one asked to delete

### ConfigBundle

- `c975l:scaffold:install` never overwrites a file the site customized: it records what it delivers in `.c975l-scaffold.json` and only refreshes what is still identical to it (03/08/2026)
- A customized file is named in the output next to its scaffold source instead, the upgrade it needs being a decision only its author can make (03/08/2026)
- Added `--force` to take the new version anyway, backing the site's own copy up to `existingFiles/` first - `--path` narrows it (03/08/2026)
- A file still identical to its source is recorded on the way past, so a site predating the manifest is not read as having customized everything (03/08/2026)
- Refreshing an untouched file no longer writes a backup, `existingFiles/` keeping only what the site actually wrote (03/08/2026)
- `c975l:config:check-importmap` repoints an entry whose file is gone at the path its provider resolves, which is what the ConfigBundle+UiBundle merge did to every `vendor/` path (03/08/2026)
- An override is still left alone as long as it resolves; a dead path no provider claims is reported rather than left to answer 500 on the first page loading it (03/08/2026)
- Whether it resolves is answered by the importmap's own config reader: spelled out by hand, a plain filesystem path lost its leading slash and was looked for under the project root, so an override really there was reported missing and repointed (03/08/2026)
- The three retention configs now read a `0` the same way, as "keep everything", and an entry no row carries as "use the default" (03/08/2026)
- A field cleared at the back-office is read as that `0`, not as an unset entry: the three are declared `int`, so an emptied row comes back cast to zero and no fallback can tell it apart from a typed one - said so in the code and in the health check's own description (03/08/2026)
- `site-backup-retention-days` set to `0` now keeps every archive instead of purging at the 15-day default (03/08/2026)
- `site-messenger-cleanup-retention-days` set to `0` now keeps every failed message, a value `purgeOlderThan()` must never be handed (03/08/2026)
- `site-messenger-cleanup-retention-days` is declared `int` rather than `text`, as the two other retentions are - `c975l:config:load-all` aligns the stored rows (03/08/2026)
- `BackupRetentionPurger`'s "keep everything" guard was unreachable, `?: DEFAULT` reading a zero as an unset entry (03/08/2026)
- Added the two retention-reading cases to `BackupCommandTest` and said so in the config's own description (03/08/2026)
- Added `HealthCheckRetentionPurger`, bounding a `site_health_check_result` table that only ever grew (03/08/2026)
- Added the `site-health-check-retention-days` config, 90 days by default, `0` keeping everything (03/08/2026)
- Added the `health_check` config group and its three translations (03/08/2026)
- `c975l:health-check:run` purges before running, so an install with no provider gets its backup rows purged too (03/08/2026)
- Each check's latest row survives the purge whatever its age, the dashboard reading exactly those (03/08/2026)
- Added `HealthCheckResultRepository::findLatestIdPerUrlAndKind()` and `deleteOlderThan()` (03/08/2026)
- Added `HealthCheckRetentionPurgerTest` and the command's two purge cases (03/08/2026)

### UiBundle

- The page's vertical rhythm is one token, `--section-space`, with `--section-space-tight` for `text_section`, both offered by the scaffolded `ui.css` (03/08/2026)
- A section-level block now declares its step on its top edge only, so any two blocks are parted by exactly one instead of by one or two depending on the pair (03/08/2026)
- `flex_columns` was in no rhythm rule at all and sat flush against the block above it (03/08/2026)
- `hero` and `cta_band` no longer pad their bottom edge, which was added to the next block's top one (03/08/2026)
- A `hero` carrying a flat - an image or a color - keeps that bottom padding, its content sitting on the flat's own edge otherwise (03/08/2026)
- A `hero` showing a stat card gets back the 26px that card hangs below the grid, which it used to take off the step under it (03/08/2026)
- `feature_bar` carries its step as a `margin-block-start`, a padding parting the band's own hairlines from its items instead, and is left out of the margin reset for it (03/08/2026)
- A `flex_columns` column drops the theme's bottom margin off the element it ends on, an `image` slot's bare `<p>` pushing the section below it 16px lower (03/08/2026)
- `section_cards`, `section_features` and `flex_columns` render no row at all rather than an empty one, the heading's own bottom margin hanging under it otherwise (03/08/2026)
- Added `SectionRhythmTest`, locking the step on every kind the margin reset names, the bottom edge to flats alone, and the value to the token (03/08/2026)
- A card header's icon is whitened by the stylesheet, an `<img>` painting the SVG file's own fill on the colored band otherwise (03/08/2026)
- Added `CardHeaderIconTest` (03/08/2026)
- `BlockType` no longer reads an absent `slots` key as "the editor removed every slot": a marker rendered beside the collection tells that apart from a form that never carried it (03/08/2026)
- A submission PHP truncated at `max_input_vars` removes nothing at all, the marker proving nothing on a body cut wherever it landed (03/08/2026)
- Either way the collection is taken off the form rather than left declared unfed: an absent key reaches a declared child as a null, which `CollectionType` reads as "every row removed" (03/08/2026)
- Added `Form\Util\SubmissionIntegrity`, answering whether a request body arrived complete (03/08/2026)
- Added `SubmissionIntegrityTest` and `BlockSlotsGuardTest`, the latter reproducing over a real form the deletion the guard closes (03/08/2026)

## v1.0.0

ConfigBundle and UiBundle ship as a single package

### The package

- `c975l/config-bundle` and `c975l/ui-bundle` merged into `c975l/core-bundle`, two bundles in one package (03/08/2026) [BC-Break]
- Both bundles keep their namespace, services, templates, translations and `bundles.php` entry (03/08/2026)
- `replace` declared for both old package names, at the versions this package supersedes (03/08/2026)
- No PHP change at all: `getPath()` already anchors on each bundle class' own file, not on the package root (03/08/2026)
- One CI run, one PHPUnit run and one PHPStan run over the two bundles, catching the cross-breaks the two separate pipelines could not see (03/08/2026)
- First one caught: ConfigBundle left libxml's internal-error setting on for the whole process, and UiBundle's rasterizer then accepted a malformed SVG (03/08/2026)
- Both bundles' `phpstan-baseline.neon` are gone, the 27 errors they hid corrected in the two bundles rather than carried over (03/08/2026)
- The one exception is declared in `phpstan.dist.neon` instead: a trait a bundle ships for the consuming application's entities is used nowhere in the bundle itself (03/08/2026)
- The second PHPStan pass, level 6 on the scaffold alone, is kept and reads `ConfigBundle/scaffold` (03/08/2026)
- `nelmio/security-bundle` moved from `require-dev` to `require`: UiBundle's minimal layout calls `csp_nonce()` on every page (03/08/2026)
- `COMPOSER_ROOT_VERSION` dropped from the CI, the cross-requirement it worked around being gone (03/08/2026)
- `.stylelintrc.json` excludes `**/public/**` rather than `public/**`, as `.codacy.yaml` and `eslint.config.mjs` already did (03/08/2026)
- Both bundles' readme and header image say `composer require c975l/core-bundle`, the package the two are installed through (03/08/2026)
- Three UiBundle tests no longer skip themselves on a ConfigBundle class they could not see: it is now in the same package, and a skip there would be a test silently not running (03/08/2026)
- The nine translation files carrying hand-written `trans-unit` ids are normalised, their ids recomputed the way Symfony's own dumper writes them (03/08/2026)

### ConfigBundle

Accounts, scaffolding and shared plumbing move to the ecosystem root

- Added `Service\BundleLocator`, answering where the registered c975L bundles sit, off `%kernel.bundles_metadata%` (03/08/2026)
- `ConfigDeclarationLocator`, `ScaffoldInstaller`, `ImportmapSpecifierLocator` and `c975l:deprecations:check` read it instead of globbing `vendor/c975l/*`, a guess the merge invalidated (03/08/2026) [BC-Break]
- `ImportmapRegistry` prefixes each entry with the declaring bundle's own directory, so no bundle spells out its place under `vendor/` (03/08/2026) [BC-Break]
- `ImportmapProviderInterface` takes a path relative to the declaring bundle, not to the project root (03/08/2026) [BC-Break]
- `c975l:config:prune` and the "Obsolete configs" page keep an entry whose bundle is installed but not registered, reporting it apart instead of offering it for deletion (03/08/2026)
- Added `BundleLocator::unregisteredDirectories()` and `ConfigDeclarationLocator::findUnregisteredSlugs()`, read off Composer's installed-package registry (03/08/2026)
- Added the `label.config_prune_unregistered` translation in the three locales (03/08/2026)
- Added `BundleLocatorTest`, the registry's own prefixing cases and the prune command's kept-entry case (03/08/2026)
- `ContentQualityClient` restores libxml's internal-error setting after parsing a page, instead of leaving it on for the whole process (03/08/2026)
- Added `ContentQualityClientTest::testAnalyzeRestoresLibxmlInternalErrors`, locking that restore in both directions (03/08/2026)
- `ContentQualityClient` reads its attributes off elements only, an XPath node list carrying nodes that have none (03/08/2026)
- `PasswordResetter` and `UserRegistrar` say which entity is missing `setPassword()` instead of fataling on the call (03/08/2026)
- `UserCrudController` passes through a field yielded as a bare property name rather than configuring it (03/08/2026)
- `DeclaredUrlsHealthCheckProvider` reads a declared url defensively, the implementations being other bundles' code (03/08/2026)
- Failed Messenger dates are read as UTC, the digest no longer staying silent after an alert (03/08/2026)
- `ContentQualityAnalyzer` releases each batch's responses instead of holding them for the whole run (03/08/2026)
- `seo-files`, `deployment` and `redirect-chains` read the site root through `SiteUrlResolver` (03/08/2026)
- A `Redirect` row without a destination is skipped instead of erroring the whole path (03/08/2026)
- `RedirectImportProvider` no longer imports such a row (03/08/2026)
- `c975l:config:export-tables` judges mysqldump on its exit code rather than on stderr (03/08/2026)
- Its `--prefix` and `site-backup-database` must be plain identifiers (03/08/2026)
- `site_copyright()` ignores a `site-first-online-date` it cannot read (03/08/2026)
- `svg-fonts` added to the health check's site-wide kinds (02/08/2026)
- `Redirect` moved here from SiteBundle: entity, `RedirectSubscriber`, CRUD, export/import and the `redirect-chains` check (02/08/2026) [BC-Break]
- The `ssl-certificate`, `security-headers` and `seo-files` checks moved here too, none of them needing a Page (02/08/2026) [BC-Break]
- Added `SiteUrlResolver`, the one spelling of the site root every site-wide check groups on (02/08/2026)
- `security-headers` reads that root instead of resolving the home Page (02/08/2026)
- The content-quality machinery moved here: `ContentQualityAnalyzer`, `ContentQualityClient`, the `urls-<bundle>` check and its pass (02/08/2026) [BC-Break]
- Added `ContentOffenceLocatorInterface`/`ContentOffenceLocatorRegistry`, tracing an offence back to the screen holding it (02/08/2026)
- Added `SelfCheckedSitemapProviderInterface`, opting a sitemap out of the generic urls check (02/08/2026)
- SiteBundle's `PageExistenceChecker` landed here as `UrlStatusChecker` (02/08/2026) [BC-Break]
- `SessionNonceGenerator` moved here from SiteBundle, with its conditional Nelmio wiring (02/08/2026) [BC-Break]
- `site_copyright()` moved here too, with `site-author` and `site-first-online-date` (02/08/2026) [BC-Break]
- `MenuProvider` contributes the "Redirects" entry (02/08/2026)
- Added `ProcedureProvider` and its `procedures.json`, holding the redirect and account procedures (02/08/2026)
- The six legal identity configs moved here from SiteBundle: `site-owner`, `site-producer`, `site-hosting-provider`, `site-dpo`, `site-director-location`, `site-contact-phone` (02/08/2026)
- The account layer moved here from SiteBundle: `UserCrudController`, `UserManagementVoter`, `UserRegistrar`, `EmailVerifier`, `PasswordResetter` (02/08/2026) [BC-Break]
- The account half of SiteBundle's scaffold moved here too, `App\Entity\User` included (02/08/2026) [BC-Break]
- `MenuProvider` contributes the "Users" entry, and `configs.json` the `user-roles-available` key (02/08/2026)
- `EmailVerifier::sendEmailConfirmation()` and `UserRegistrar::register()` lost their `$template` argument (02/08/2026) [BC-Break]
- Both compose their email from the `account_validation` EmailTemplate (02/08/2026)
- Both return `false` without sending when that template has been renamed or deleted (02/08/2026)
- The scaffolded `RegistrationController`/`ResetPasswordController` redirect to `app_login` instead of a SiteBundle Page (02/08/2026) [BC-Break]
- The scaffolded `login.html.twig` calls UiBundle's `form_url()` (02/08/2026) [BC-Break]
- It and the scaffolded `reset.html.twig` extend `layout.html.twig` (02/08/2026) [BC-Break]
- The scaffolded `layout.html.twig` is shipped here now instead of by SiteBundle, and resolves to whichever layout is installed (02/08/2026) [BC-Break]
- Added `UserFormSeeder`, seeding the `register`/`reset_password_request` Forms and their two emails (02/08/2026)
- Added `AdminUserCreator`, shared by `c975l:site:create` and the new command below (02/08/2026)
- Added `c975l:config:user-create`, bootstrapping an admin on an app without a site foundation (02/08/2026)
- `ScaffoldInstaller` and `c975l:scaffold:install` moved here from SiteBundle (02/08/2026) [BC-Break]
- The failed-Messenger stack moved here: service, alert provider, controller, receiver, cleanup command (02/08/2026) [BC-Break]
- `c975l:site:messenger-cleanup` is now `c975l:config:messenger-cleanup`, and its routes `management_config_messenger_failed*` (02/08/2026) [BC-Break]
- `ExportTablesCommand` moved here, `c975l:site:export-tables` becoming `c975l:config:export-tables` (02/08/2026) [BC-Break]
- `ConfigShortcutProvider` gained the "Export tables" and "Enable/disable registration" tiles (02/08/2026)
- The `deployment` health check and `DeploymentClient` moved here (02/08/2026) [BC-Break]
- `ConfigMaintenanceTaskProvider` declares the messenger cleanup, `SiteMaintenanceTaskProvider` being removed (02/08/2026)
- The scaffolded `App\Scheduler\MaintenanceSchedule` is shipped by this bundle now (02/08/2026)
- Added `Management\ArchiveFileRegistrar`, replacing SiteBundle's `ArchiveFileTrait` (02/08/2026) [BC-Break]
- Added a `phpstan-baseline.neon` and a second PHPStan pass on the scaffold (02/08/2026)
- Added `symfonycasts/{reset-password,verify-email}-bundle` and `symfony/password-hasher` to the requirements (02/08/2026)
- Added `UserFormSeederTest`, `AdminUserCreatorTest` and the moved services' own tests (02/08/2026)
- The address configs `EmailService` resolves moved here: `email-to`, `email-to-name`, `email-reply-to`, `email-reply-to-name`, `email-from-name` (02/08/2026) [BC-Break]
- `email-from` is no longer declared twice, SiteBundle's identical copy being dropped (02/08/2026)
- `site-name`, `site-contact-email`, `site-director`, `site-made-by-logo`, `site-made-by-url` moved here (02/08/2026) [BC-Break]
- `url-terms-of-use` is declared here, its copies in Site/Shop/Payment being dropped (02/08/2026) [BC-Break]
- Added `ConfigsJsonTest`, guarding slug uniqueness and the translation of every label/description (02/08/2026)
- Added `Management\HealthCheckErrorRow`, replacing SiteBundle's trait (02/08/2026) [BC-Break]
- Its translation domain is a parameter, no longer hardcoded to `site` (02/08/2026) [BC-Break]
- `Twig\CanonicalUrlExtension` moved here from SiteBundle (02/08/2026) [BC-Break]
- The Messenger failure transport is optional, an app declaring none still compiling its container (02/08/2026)
- The failed-messages screen tolerates a `messenger_messages` table the transport hasn't created yet (02/08/2026)
- A role the edited user holds but `user-roles-available` no longer lists stays in `UserCrudController`'s choices (02/08/2026)
- `c975l:config:export-tables` writes no dump at all rather than a partial one (02/08/2026)
- Added the failed-Messenger stack's tests, plus `c975l:config:user-create`'s and `HealthCheckErrorRow`'s (02/08/2026)
- Every command's console output is in English, the eight that still spoke French included (02/08/2026)
- Documented the whole move in the readme and in UPGRADE.md (02/08/2026)

### UiBundle

Fonts, generic Twig helpers and this bundle's own menu entries

- Duplicating a card, a step or a slide now carries its rich text over: `block-duplicate.js` rebuilds the new row's Trix editor after copying the values, Trix reading its textarea only once, when the editor is built (03/08/2026)
- `block-duplicate.js` skips Trix's own toolbar when lining up the two rows' fields, its link dialog carrying a named input that shifted every field after it (03/08/2026)
- Added `DuplicatedItemTrixContentTest`, locking both statically, the repository having no browser to run the controller in (03/08/2026)
- `ImportmapProvider` declares its two entrypoints relative to this bundle, the `vendor/c975l/ui-bundle/` path it wrote no longer existing (03/08/2026)
- `SvgTextDetector::textNodes()` guards on `is_array()`, `xpath()` answering `false` on an expression it cannot parse (03/08/2026)
- `HasBlocksInterface` declares `reorderBlocks()`, which `BlockRelocator` has always called on it (03/08/2026) [BC-Break]
- `EmailTemplateRenderer::render()`, `renderBody()` and `renderNamed()` declare the `fields` array their own documentation described, alongside the scalars (03/08/2026)
- `VichImageResizeListener::processFixedIcon()` takes a `VichImageResizableInterface`, the type the caller actually holds (03/08/2026)
- The ICO writer reads its colour components off Imagine's `ColorInterface` rather than off the RGB class' own getters (03/08/2026)
- `UiMediaNamer` reads the uploaded file off the Vich mapping instead of off the entity, and falls back to the mime type for a file carrying no original name (03/08/2026)
- `RequiredMediaValidator` refuses a constraint that is not a `RequiredMedia`, like `FixedIconFormatValidator` already did (03/08/2026)
- `AiRephraseClient::callAnthropic()` and `callOpenAiCompatible()` are typed `string`, neither ever returning null (03/08/2026)
- `FormController` writes its flashes through the request's own session, no longer reaching for the container's `request_stack` (03/08/2026)
- `Form::setLinks()` no longer nulls out the `actionConfig` it has just filled, its `links` key always being set by then (03/08/2026)
- `SvgTextWarningListener` reads the flash bag off a `FlashBagAwareSessionInterface`, staying silent on a session that carries none (03/08/2026)
- `SvgTextDetector::textNodes()` compares `xpath()`'s return against `null`, the value it actually answers when it finds nothing (03/08/2026)

- Added `templates/layout.html.twig`, the minimal page shell an app running without SiteBundle falls back to (02/08/2026)
- The minimal layout now carries the theme, the site graphics, the share tags, the font preloads and the cookie banner (02/08/2026)
- The theme compiler moved here from SiteBundle: `ThemeVariablesCssListener`, `theme_variables_css()` and the ten `theme-*` configs (02/08/2026) [BC-Break]
- Added `ThemeVariablesStylesheetProvider`, loading the compiled theme between the bundles and the app's own files (02/08/2026)
- The site graphics moved here too: `SiteGraphicCrudController`, its alert/export/import providers, `OgImageType` (02/08/2026) [BC-Break]
- Added `SiteGraphicMediaUsageProvider`, the role half of SiteBundle's own usage provider (02/08/2026)
- The cookie banner moved here, `<twig:c975LUi:Cookie:Consent />` carrying its own enabled guard (02/08/2026) [BC-Break]
- `site-enable-cookie-consent` and `url-cookies-policy` are declared here now (02/08/2026) [BC-Break]
- `MenuProvider` declares the "Site graphics" entry (02/08/2026)
- The `svg-fonts` health check moved here from SiteBundle, reading only Media rows (02/08/2026) [BC-Break]
- The legal models moved here from SiteBundle: catalog, renderer, placeholders, customizer, the 18 templates, the `legal_model` block and its customization screen (02/08/2026) [BC-Break]
- `site-other-copyright` and `site-other-cookies` are declared here now (03/08/2026) [BC-Break]
- Added `BlockLocationProviderInterface`, `BlockLocationRegistry` and their pass, telling a site-wide block screen where each block sits (02/08/2026)
- Added the `legal_model_html()` Twig function, rendering a model with no block at all (02/08/2026)
- Added `Service\LegalModelEditUrl`, called by every `BlockEditUrlProvider` before its own fallback (02/08/2026)
- Added `BlockRepository::findByKind()` (02/08/2026)
- The `legal_model` drift health check moved here, reading blocks rather than pages (02/08/2026) [BC-Break]
- `MenuProvider` declares the "Legal models" screen, on `/ui/legal-models` (02/08/2026) [BC-Break]
- Added `twig/intl-extra` to the requirements, the dated models formatting their date with it (02/08/2026)
- `.legal div` and `.legal-editable` moved here, `--scroll-offset` joining the scaffolded theme (02/08/2026)
- Added `Service\SvgTextDetector`, finding the `<text>` an SVG still draws with a font instead of with paths (02/08/2026)
- Added `Listener\SvgTextWarningListener`, flashing that warning on the upload itself, whatever screen it came from (02/08/2026)
- Added `MediaRepository::findSvgCandidates()`, the rows a check has to read to tell (02/08/2026)
- Documented the whole thing in the readme, under the site graphics (02/08/2026)
- Shortened the scaffolded `themes/ui.css` header to five one-line comments (02/08/2026)
- The Fonts stack moved here from SiteBundle: entity, repository, two controllers, three services, listener, Twig extension, export/import providers (02/08/2026) [BC-Break]
- `MenuProvider` now declares this bundle's own entries (media library, forms, email templates, fonts), which SiteBundle used to contribute on its behalf (02/08/2026)
- `nl2br`, `linkify`, `route_exists`, `template_exists` and `asset_exists` moved here from SiteBundle (02/08/2026) [BC-Break]
- `StylesheetProvider` contributes `bundles/build/site-fonts-uploaded.css`, alongside the listener writing it (02/08/2026)
- `EmailTemplateRenderer` gained an `EmailTemplateRepository` argument and a `renderNamed()` method (02/08/2026) [BC-Break]
- Added `Service\FormSeeder`, the shared `ensureForm()`/`ensureEmailTemplate()` seeding each bundle's own Forms (02/08/2026)
- Added `FormPageUrlProviderInterface`, `FormPageUrlRegistry` and the `form_url()` Twig function (02/08/2026)
- Added `Service\BuildFileWriter`, replacing SiteBundle's `BuildFileWriterTrait` (02/08/2026) [BC-Break]
- Moved the `label.fonts`/`label.font_*`/`flash.font_*` translations into the `ui` domain (02/08/2026) [BC-Break]
- `site-form-delay` and `site-form-gdpr` moved here from SiteBundle, this bundle's Form layer being what reads them (02/08/2026) [BC-Break]
- Added the eight missing `label.*` translations of the AI assistant and block showcase configs (02/08/2026)
- Added `ConfigsJsonTest`, which is what would have caught them (02/08/2026)
- `Form\VichImageOptions` moved here from SiteBundle, four satellite bundles hand-duplicating those five options in fifteen forms (02/08/2026) [BC-Break]
- Added `Service\UniqueSlug` and `Service\BlockFocusUrl`, replacing SiteBundle's traits of the same job (02/08/2026) [BC-Break]
- Added `Service\BlockMoveRowAttrBuilder`, a service rather than a trait reaching for the calling controller's members (02/08/2026) [BC-Break]
- `Listener\AbstractBlockCacheInvalidationListener` moved here, SocialBundle having written the same wiring by hand (02/08/2026) [BC-Break]
- `Management\BlockDataExporter`/`BlockDataImporter` moved here, blocks and their medias being this bundle's own (02/08/2026) [BC-Break]
- Added `FormBlockDependencyProviderInterface` + registry, decoupling the importer from SiteBundle's DefaultPagesImporter (02/08/2026)
- `Controller\DownloadController` moved here - deliberately not merged with `PrivateFileResponseFactory`, which serves purchased digital items and keeps its own access checks (02/08/2026) [BC-Break]
- `EmailSendRequest` gained `bcc`, a real blind copy rather than `copyToEmail`'s second message (02/08/2026)
- `EmailSendRequest` gained `wrapLayout`, rendering a bundle's body template and wrapping it through `EmailLayoutRegistry` (02/08/2026)
- `EmailService` gained an `EmailLayoutRegistry` argument (02/08/2026) [BC-Break]
- `require` now asks for `c975l/config-bundle` v6 (02/08/2026) [BC-Break]
- The `site_font` Vich mapping is declared here, alongside the entity reading it (02/08/2026)
- `nl2br` keeps the native filter's `pre_escape`, an unescaped value no longer reaching the page (02/08/2026)
- `FontRegistry` merges every provider instead of keeping the first one (02/08/2026)
- `FontCssListener` regenerates once per flush rather than once per font (02/08/2026)
- Documented the whole move in UPGRADE.md (02/08/2026)
- Documented the moved helpers, Twig filters and export/import in the readme (02/08/2026)
- Covered the moved helpers, registries and compiler passes with their own tests (02/08/2026)

---

Each bundle's published history stops at its last release and stays in its directory: [ConfigBundle/ChangeLog.md](ConfigBundle/ChangeLog.md) up to `v5.17.1`, [UiBundle/ChangeLog.md](UiBundle/ChangeLog.md) up to `v1.17.0`. Everything after them is here.
