# UPGRADE

## v1.131.1

**Sign-in page and remembered sessions**: the scaffolded `templates/security/login.html.twig` shows its form to a session kept open by "Keep me signed in", the account page linking there to change the passkeys. An untouched copy is refreshed by `c975l:scaffold:install`. In a customized one, replace `{% if app.user %}` with `{% if is_granted('IS_AUTHENTICATED_FULLY') %}`, or that link leads to a page without a form.

## v1.129.14

**Languages of the seeded e-mails**: a template is now declared in the languages the site offers (`framework.enabled_locales`) and its bundle ships, no longer always in French, English and Spanish. A default language a bundle does not ship gets the English wording. Rows already there stay. A site serving several languages names them all in `enabled_locales`. **Constructor**: `UserFormSeeder` also takes `CatalogueLocalesInterface`: nothing to do with autowiring.

## v1.129.4

**Constructor**: `AgentTokenCrudController` no longer takes a `ConfigServiceInterface`. Nothing to do with autowiring; a class extending it and calling `parent::__construct()` drops it.

## v1.126.0

**OpenFreeMap** (optional): nothing changes on a site keeping `leaflet` or `google`. To switch, add `'%c975l_ui.map.connect_origins%'` to the policy's `connect-src`, beside `'%c975l_ui.map.img_origins%'` in `img-src` and `'self'` in `worker-src`, then set `ui-map-provider` to `openfreemap`. Until the policy allows it, the map is drawn by Leaflet.

## v1.124.0

**Block display dates** (**needs db update**, `doctrine:migrations:diff` on each site): columns `show_from` and `show_until` on `site_block`, both nullable, nothing else to do. A site template filtering blocks with `not block.hidden` writes `block is block_shown` to also leave out a block out of its dates.

## v1.123.0

**Invitations** (**needs db update**, `doctrine:migrations:diff` on each site): new table `site_invitation`, the `invitation` template created by `c975l:ui:email-templates:ensure`. Someone entering by an invitation stays signed in only where the firewall declares `remember_me`. **Constructors**: `ConfigMcpProvider` also takes `InvitationTools`: nothing to do with autowiring.

**Scaffold**: an email address longer than its column (180) is refused, by a `Length` constraint on `App\Entity\User::$email` and by `App\Service\RegisterFormAction`. `c975l:scaffold:install` brings both to a site that left them as delivered; a site that customized either file copies the check by hand.

**[BC-Break] Compiler passes**: the 29 passes handing a registry its providers (`FormActionProviderPass`, `EmailTemplateProviderPass`, `BlockOwnerResolverPass`...) are gone, `c975L\UiBundle\DependencyInjection\Compiler\ProviderPass` doing it for all of them. Nothing to do on a site; code building one itself writes `new ProviderPass(TheInterface::class, TheRegistry::class)`.

**[BC-Break] Form actions**: of two `FormActionProviderInterface` answering the same key, `FormActionRegistry` now keeps the first instead of the last. The application's services are read before the bundles', so a site's own action replaces a bundle's.

**Scaffold**: `App\Service\ResetPasswordRequestFormAction` now lives in `c975L\ConfigBundle\Service`. `c975l:scaffold:install` removes the delivered copy and its test; a copy the site customized is reported, stays, and keeps answering in place of the bundle's.

## v1.122.3

**Android app settings merged**: `ui-pwa-android-package` and `ui-pwa-android-fingerprint` become `app-android-package` and `app-android-fingerprints`, their values carried over by `c975l:config:load-all`. The route `ui_pwa_asset_links` is gone, `config_app_association_android` serving `/.well-known/assetlinks.json`, whether or not `ui-pwa-enabled` is on.

## v1.122.0

**Native sign-in of the mobile app**: nothing to do on a site without an app. With one, the `app_api` firewall over `^/app/api/` already there is enough; fill `app-ios-bundle-id`, `app-android-package`, `app-android-fingerprints` and `login-google-ios-client-id`, loaded by `c975l:config:load-all` (see the `connecter-application-mobile` procedure). An app already published keeps signing in through `/app/connect`. **Constructors**: `GoogleOAuthLoginProvider` and `AppleOAuthLoginProvider` also take `MobileApp`, `PasskeyManager` takes `MobileApp` and `OneTimeStore`, `LastLoginSubscriber` takes `LastLoginRecorder`, `ChildLoginController` takes `ChildAuthenticator`: nothing to do with autowiring.

**Health check index** (**needs db update**, `doctrine:migrations:diff` on each site): `idx_health_check_date_url_kind` on `site_health_check_result`, nothing else to do.

## v1.121.0

**Sign-in page and passkeys** (**needs db update**, `doctrine:migrations:diff` on each site): new table `site_passkey`, read by every password change and anonymization, the setting `login-passkeys` (off) loaded by `c975l:config:load-all`, the `passkey_added` and `child_recovery` templates created by `c975l:ui:email-templates:ensure`. New dependency: `web-auth/webauthn-lib`, installed with the bundle. **Scaffold**: `templates/security/login.html.twig` renders `<twig:c975LConfig:Security:Login>`: refresh it with `c975l:scaffold:install --path=templates/security/login.html.twig`, a site keeping its own page losing nothing but the new buttons. **Template** `security/child_login.html.twig` receives `state` instead of `error` and `last_username`. **Constructors**: `PasswordResetter` and `AppTokenSubscriber` also take `PasskeyRepository`, `ChildLoginController` `ChildLoginState`: nothing to do with autowiring.

## v1.118.0

**Form field prices are held in cents** (`site_form_field.price`, **needs db update**, nothing to write by hand): the conversion is a migration of this bundle, `c975L\UiBundle\Migrations\Version20261217100000`, registered through `doctrine_migrations.migrations` and played by the site's `doctrine:migrations:migrate` before its diff, so 400 € stays 400 €; it writes nothing on a site whose table is not there yet or already holds cents. **`FormField::getPrice()` and `setPrice()` now take an `int` in cents**: code reading a price in euros calls `getPriceAmount()`. Formulas and choice option values stay in euros. A form export carries `priceCents`; an older archive's `price` in euros still imports. **CodeRulesTestCase**: a new rule, `money_float`, fails on a `float` column named like money (`moneyPropertyNames()`), and `bulk_query` leaves out the classes under `src/Migrations/`.

**App tokens of children** (**needs db update**, played by the same `doctrine:migrations:diff`): `site_app_token.user_id` becomes nullable and `child_id` points at `site_child_profile`, so a child signed in on the children's door connects the mobile app too. `GET /app/api/me` answers `child` beside `identifier`. **Constructors**: `AppTokenManager` also takes `ChildProfileLoader`, `ChildController` `AppTokenRepository`: nothing to do with autowiring; `createCode()` takes a `Child` as well as a member.

**Health check index** (**needs db update**, played by the same `doctrine:migrations:diff`): `idx_health_check_kind_date` on `site_health_check_result` (`kind`, `checked_at`). **Back-office lists** are sorted by id by default (`DashboardController::configureCrud()`); a CRUD setting its own default sort keeps it.

## v1.111.0

**Visitors' reports** (off by default, `ui-enable-reports`): new tables `site_report` and `site_report_setting` (**needs db update**, `doctrine:migrations:diff` on each site), the setting loaded by `c975l:config:load-all` and the `report` form seeded by `c975l:ui:email-templates:ensure`. **Reviews**: `ReviewType` now builds on the seeded `review` Form, created by the same command; until it runs, the review fold is hidden and `/review/{token}` answers 404. The review form now carries the site's captcha. **Constructors**: `ReviewService` takes a `FormRepository` and a `FormSubmissionLabeller`, `ReviewType` nothing any more: nothing to do with autowiring. A site whose `access_control` opens `^/status/report$` alone opens `^/status/reports?$` instead, or the console reading the reports meets a login redirect. **Constructor**: `StatusController` takes `StatusKeyGuard` in place of `ConfigServiceInterface` and the logger: nothing to do with autowiring.

## v1.110.0

**Children's profiles** (off by default, `child-profiles`): new tables `site_child_profile`, `site_child_profile_co_parent` and `site_child_invitation` (**needs db update**, `doctrine:migrations:diff` on each site), the setting and the `child_invitation` email template loaded by `c975l:config:load-all`. A site that built its own children's profiles renames its tables in the migration to keep its rows, and drops its own authenticator and user provider: `ChildUserProviderPass` decorates the site's `entity` provider. **Every site** with an `entity` user provider of `App\Entity\User` now has it decorated by `ChildUserProvider`, which answers exactly as before while the feature is off.

## v1.96.0

**Agent tokens live in `site_agent_token`** (**needs db update**). To open the MCP endpoint on a site: check `mcp-enabled`, open `^/api/mcp$` to `PUBLIC_ACCESS` and add a stateless firewall before `main` (see ConfigBundle's README, "Opening the site to AI agents"). **Constructor**: `AppTokenSubscriber` and `PasswordResetter` also take `AgentTokenRepository`: nothing to do with autowiring.

## v1.90.2

**AVIF is refused on the way in**: an upload, a language's file, a content or site graphics import and a demo placeholder no longer take an avif, read off its name and its bytes. Nothing to migrate: an avif already stored is served as before, and its language files still leave the disk with it. A site's own form reusing `AllowedUploadExtension` refuses it too.

## v1.90.0

**Age verification is a connector**: `age-verification-provider` names the service, `gocam` by default (the one shipped): a provider whose own entries are empty closes no gate. **`age-verification-partner-id`, `-cipher-key` and `-hmac-key` are now `age-verification-gocam-*`**: nothing to do on a site, `c975l:config:load-all`, run at deploy, renames the rows and keeps their values (`former_slugs`), and seeds `age-verification-provider` with `gocam`. **Constructors**: `AgeVerifier` takes the tagged `c975l.age_verification_provider` services: nothing to do with autowiring. A gate's markup carries `data-age-gate-provider-value`: a site overriding `AgeGate.html.twig` has to write it.

**The captcha is a connector**: `captcha-provider` names the service, `recaptcha` by default (the one shipped). **`recaptcha3-site-key`, `-secret-key` and `-score-threshold` are now `captcha-recaptcha-*`**: nothing to do on a site, `c975l:config:load-all` renames the rows and keeps their values, and seeds `captcha-provider` with `recaptcha`. Code reading the slugs itself reads the new ones. **Constructors**: `CaptchaVerifier` now takes `(ConfigServiceInterface, RequestStack, iterable $providers, string $environment)`, the tagged `c975l.captcha_provider` services: nothing to do with autowiring, a test stubbing `CaptchaVerifier` keeps working. `CaptchaVerifier::getScoreThreshold()` moved to `RecaptchaProvider`. The widget carries `data-captcha-provider-value`: a site overriding `captcha_theme.html.twig` has to write it. The privacy policy model reads `captcha_provider()`: a site overriding it includes `models/france/providers/captcha-<slug>.*.html.twig`.

**Audience measurement is a connector**: `analytics-provider` names the service, `matomo` by default. **`site-matomo-url` and `site-matomo-id` are now `analytics-matomo-*`**: nothing to do on a site, `c975l:config:load-all` renames the rows and keeps their values, and seeds `analytics-provider` with `matomo`; code reading the slugs itself reads the new ones. **`<twig:c975LUi:Analytics:Matomo>` is now `<twig:c975LUi:Analytics:Tracker>`**, and the `matomo` Stimulus controller is gone (`analytics`). `Twig\MatomoExtension` is replaced by `Twig\AnalyticsExtension`: `matomo_enabled()` still answers, for c975l/payment-bundle up to v6.25; anything new asks `analytics_enabled()` and pushes an order through `<twig:c975LUi:Analytics:Order>`. The cookies policy model shows its audience section only when a provider is in use, from `models/france/providers/analytics-<slug>.*.html.twig`.

**Maps are a connector** (`Contract\MapProviderInterface`): `ui-map-provider` and its values are unchanged. **`Map\MapProvider` (the enum) is gone**: code reading it asks `Service\MapProviderResolver::getProvider()`, and the origins `MapProviderResolver::shippedOrigins()` (the `c975l_ui.map.*_origins` parameters are unchanged). **`GoogleMapsLinkBuilder` is now `MapLinkBuilder` and `google_maps_url()` is now `map_place_url()`**, the link following the map provider: a site drawing over OpenStreetMap links its contact block to OpenStreetMap. `ui_map_settings()` answers `settings` (what the driver draws with) instead of `apiKey`, `tileUrl` and `attribution`, and the map's markup carries `data-ui-map-settings-value`: a site overriding `Map.html.twig` follows.

**The consent banner is a connector** (`assets/js/consent.js`): nothing to do with this bundle's banner. A site running a banner of its own sets `window.c975lConsentAdapter` (see README, "video_iframe") rather than imitating `window.CookieConsent`.

**The AI API is a connector** (`Contract\AiProviderInterface`): nothing to do, the config entries and `AbstractAiProviderClient`'s constructor are unchanged, and a subclass keeps calling `send()`.

**Forms**: "receive a copy" sends the whole copy to the signed-in account's own address only; any other address gets a fixed acknowledgement (`label.form_acknowledgement_subject`, `text.form_acknowledgement`), nothing the visitor typed, and `text.form_copy_notice` is gone. **Anti-bot**: `FormBotProtection::isSuspicious()` now treats a POST no display armed as a bot: a controller of another bundle calls `isSuspicious()` before `handleRequest()` and `startTimer()` right before rendering. **Maps**: `ui_map_settings()` no longer answers `diagnostic`, read `ui_map_diagnostic()`; the layout includes `components/Map/_diagnostic.html.twig`, which a site overriding `layout.html.twig` or `Map.html.twig` includes too. **Constructors**: `ReviewRepository` takes a `TagAwareCacheInterface`, `LegalDocument` a `BlockLocationRegistry`: nothing to do with autowiring. **Emails**: `EmailSendRequest` takes an optional `headers` (name => value), set by `EmailService` on the message, not on its copy. **Imports**: an import provider hands Vich `new ReplacingFile($path, true, false, false)`, so the archive's file is never removed.

**Scaffold**: `App\Entity\User` implements `EquatableInterface` (an account disabled from the back office loses its open sessions) and `App\Scheduler\MaintenanceSchedule` calls `processOnlyLastMissedRun(true)`: refresh both files on each site (`c975l:scaffold:diff` shows them, `c975l:scaffold:install` writes them), or copy the two changes into a site that edited them. **Backups**: `c975l:config:backup:digest` without `site-backup-database`, and `c975l:config:backup:offsite` without a usable `site-backup-offsite-target`, now fail like `c975l:config:backup`: a site backed up elsewhere, or whose backups an outside machine pulls, drops them from `MaintenanceSchedule` (`addTasks($schedule, ['c975l:config:backup:offsite'])`). **Status report**: `checks.acknowledged` and each issue's `acknowledgedAt` are added, a backup issue's `errors` is always `[]`, and `lastRunAt` ignores the backup rows; `VERSION` is unchanged. **Health check**: the intrusion accounts row's details are `accounts` (the reference) and `current`, `previous` gone. **Constructors**: `LoginCode` takes the `limiter.c975l_login_code` factory, `HealthCheckReportBuilder` a `Security`, `ConfigImportProvider` a `ConfigServiceInterface`, `SeoFilesHealthCheckProvider` the tagged sitemap providers, `ConfigSetCommand` a `ValidatorInterface`: nothing to do with autowiring. **Imports**: a provider of another bundle resolves each file its manifest names with `ConfigBundle\Management\ArchivePath::resolve()`.

## v1.86.0

**New table** `site_activity_log`: generate the migration on each site (`doctrine:migrations:diff`). Until it runs, a back-office save goes through and leaves a warning in the log. **Load the new setting**: `site-activity-log-retention-days`, through `c975l:config:load-all`. An entity the machine writes during a back-office request takes `#[ActivityLogIgnored]`, and one whose `__toString()` is a secret or personal data takes `#[ActivityLogUnnamed]`. **`NotFoundCleanupCommand`** now extends `AbstractRetentionCleanupCommand`: a site's subclass overriding `execute()` or reading its constants has to follow.

## v1.85.0

**New dependency**: `symfony/html-sanitizer` (with `league/uri`). The bundle prepends `c975l.rich` and `c975l.legal` to `framework.html_sanitizer`: nothing to configure. **What a template passes to a `<twig:c975LUi:…>` component loses** `style`, `data-*`, `<form>`, `<iframe>`, `<script>` and inline `<svg>` in `content`, `text`, `description`, `label`, `subtitle` and the like: move such markup into the component's own block, or a template of your own. A test rendering these components from a bare Twig environment needs a `sanitize_html` filter. **Constructors**: `BlockFormController` takes a `ConfigServiceInterface`, `PasswordResetter` an `AppTokenRepository`, `LegalModelExtension` the `c975l.rich` sanitizer, `SendEmailFormAction`, `ReviewService` and `ReviewController` an optional `CurrentAccountAddress`: nothing to do with autowiring. **Verified reviews**: a `ReviewVerifierInterface` is only asked about the address of the account signing the review. **`PlayService::totals()` no longer grows with `ui_app_play`**: read `totals('app:book', $ids)` for what apps report. **Uploads**: `Validator\AllowedUploadExtension::EXTENSIONS` decides what is stored under `public/`, an extension off the list being read from the bytes and, failing that, becoming `.bin`; a `VichPrivateFileInterface` class keeps its own. **Forms**: "receive a copy" sends the whole copy to the address of the account signed in; any other address gets the message without its attachments, under the fixed sentence `text.form_copy_notice`. A form's own `template` is then rendered without the `email` variable Symfony's mailer gives it: a template using it for that copy does not leave, the message to the site staying sent. **Verified reviews and the signed-out**: a review written signed out is no longer verified, whatever was bought under that address. **To run once per site**: `php bin/console c975l:ui:review-ratings-rekey` (`--dry-run` to see how many). The unverified reviews already published have their score under their author's address: the command gives each its own key. Run twice, it finds nothing left; not run, `syncRating()` moves what it is handed and no score counts under both keys. **An average may move**: two unverified reviews of one address on one thing weighed once and now weigh twice, and one sharing an address with a verified review now weighs beside it. **Addresses**: `Validator\SafeUrl` refuses any scheme but `http`, `https`, `mailto`, `tel` on the url fields of the blocks, forms, email blocks, redirects and the `url-*`/`*-url` settings, and `VideoIframeType::src` takes http and https only. Nothing is rewritten: a value already stored outside this stays until its row is next saved, when it is refused. **`c975l.rich` now keeps `data-legal-id`**, and legal pages go through it: a `rel` in a legal page reaches the browser again, the PDF still dropping it through `c975l.legal`. **`framework.html_sanitizer: false`** in a site stops it booting, the templates and `LegalModelExtension` needing `c975l.rich` and `c975l.legal`.

## v1.76.0

**`ui_play` now counts only on a ticket**: an element carrying `data-controller="ui-play-count"` also needs `data-ui-play-count-start-url-value="{{ path('ui_play_start', {ownerType: …, ownerId: …}) }}"`, or nothing it plays is counted any more. BookBundle's listening page carries it from v2.24.0. A kind of thing whose length the server should check implements `PlayDurationProviderInterface`; without one, a play counts on the ticket alone. `PlayController` takes a `PlayTicket`: nothing to do with autowiring.

## v1.75.0

**`OAuthLoginProviderInterface` changed**, for "Sign in with Apple": `getClientIdSlug()` and `getClientSecretSlug()` give way to `getClientId(): ?string` and `getClientSecret(): ?string`, the provider reading its own credentials (`OAuthCredentialTrait` does it for a config slug); `getAuthorizationParameters(): array` is new (return `[]`); `fetchIdentity()` receives the token endpoint's whole answer (`array $token`, the access token in `$token['access_token']`). `OAuthLoginClient` no longer takes a `ConfigServiceInterface`, and `exchangeCodeForAccessToken()` is now `exchangeCodeForToken()`, returning that answer. Nothing to do on a site using the bundle's Google login alone: autowiring takes care of it.

## v1.72.0

**A legal model's rewritten sections now apply to the language they were written in only.** A site that rewrote a clause on its French page saw that French text on the English page too; the English page now shows the bundle's English text until the clause is rewritten there, on the customization screen with the back-office in English. Added sections keep showing their text in every language until translated. Nothing to migrate: the stored delta is read as before.

## v1.62

**A migration is needed** for the shared blocks (`site_shared_block`, `site_shared_block_blocks`): run `php bin/console make:migration` then `php bin/console doctrine:migrations:migrate`. **Constructors:** `BlockCacheTagResolver` takes an optional `SharedBlockRepository`, `BlockEditUrlRegistry` an optional `SharedBlockEditUrl`. Nothing to do with autowiring.

## v1.60.1

**`ResetPasswordRequest.user` is now `onDelete: 'CASCADE'`**: an account with a pending password reset can be deleted. Run `php bin/console doctrine:migrations:diff && php bin/console doctrine:migrations:migrate` once `c975l:scaffold` has refreshed `src/Entity/ResetPasswordRequest.php`. A site whose `ResetPasswordRequest.php` comes back as diverged adds `onDelete: 'CASCADE'` to the `#[ORM\JoinColumn]` of `$user` itself, then runs the same migration. The new `src/EventListener/ResetPasswordRequestAnonymizedListener.php` deletes the pending requests of an anonymized account, which keeps its row and never triggers the cascade: a site that customized `ResetPasswordRequestRepository.php` adds its `removeForUser()` too.

## v1.57.0

**`TutorialFilmUrlProviderInterface` loses `getFilmPlayer()`**: a film only the back office shows is no longer played in place on the guided projects' page, `getFilmUrl()` linking it like any other - SiteBundle sends it to a back-office page of its own from v8.31.0. The projects lose their `player` key. A class of your own implementing the interface drops the method.

## v1.55.0

**`TutorialFilmUrlProviderInterface` gains `getFilmPlayer(string $slug): ?array`**, the urls of a film only the back office shows, played in place on the new guided projects' page (`management_guided_projects_index`). SiteBundle implements it from v8.30.0: update both together. A class of your own implementing the interface returns null to keep its films linked.

**The guided projects left the dashboard for a page of their own**, one section per bundle: `_guided_projects.html.twig` and the `[data-guided-project-toggle]` button are gone, and the dashboard receives `hasGuidedProjects` instead of `guidedProjects`. A template overriding the dashboard links to `path('management_guided_projects_index')`.

**Donovan now answers in the reader's language**: `AiAssistantClient` sends a `locale` with the question, which a backend generated before this version ignores. On the Donovan backend, carry over from a fresh `c975l:ui:donovan-qa:create` the changes to the controller (reads `locale`), the LLM client (`ask()` takes it, the system prompt names it) and the cached service (`ask()` takes it, the hash and the context version carry it); their tests come with them. Nothing to migrate: answers cached without a locale stay valid for a request sending none.

## v1.53.0

**`ui-ai-assistant-rephrase-*` is now `ui-ai-assistant-writer-*`** (provider, api-key, base-uri, model): the key rephrases, translates and writes the social posts. Nothing to do on a site: `c975l:config:load-all`, run at deploy, renames the four rows and keeps their values (`former_slugs`); a site rebuilt from an export older than v1.53.0 gets the imported `rephrase` rows merged into the new ones at the next `load-all`. Code reading the slugs itself (`$configService->get('ui-ai-assistant-rephrase-...')`, a `configPrefix()` returning `ui-ai-assistant-rephrase`) reads the new ones.

## v1.52.0

**The offsite mirror is now an exact copy: `--backup-dir`, `--max-delete` and the `previous/` purge are gone.** A file deleted locally is deleted at the destination the same night, so **the destination must take its own snapshots** (automatic on a Hetzner Storage Box: check they are on before upgrading). `site-backup-offsite-keep-days` is read by nothing anymore - remove it from the "Obsolete configs" screen - and the `previous/` folders already at the destination are no longer purged: delete them by hand once the snapshots cover the same days (`rclone purge <target>/previous`).

**Constructors:** `BackupOffsiteCommand` no longer takes a `ConfigServiceInterface`; `OffsiteSynchronizer::sync()` takes the local and remote paths only, and `purgeBackupDirs()` is gone. Nothing to do with autowiring.

## v1.51.0

**`site-enable-matomo` is gone: Matomo tracks as soon as `site-matomo-url` and `site-matomo-id` are both filled.** A site that had them filled while the switch read `false` **starts measuring the day it upgrades** - empty `site-matomo-id` to keep it off. The CNIL note it carried now sits in the description of `site-matomo-url`.

**`ui-ai-assistant-dashboard-enabled` is gone too: the dashboard assistant is on as soon as `ui-ai-assistant-dashboard-endpoint` and `-token` are filled**, like the rephrasing and the site search already were. A site with both filled and the switch off sees the assistant appear - empty the token to keep it off.

**`ui-enable-reviews` only governs the public side now** (the visitor form and the published reviews): the "Avis" moderation entry and its guided project are listed whatever its value, the screen saying when the reviews are hidden on the site.

**Constructors:** `ReviewCrudController` takes two more arguments, `ConfigRepository` and `ConfigEditUrlResolver`; UiBundle's `MenuProvider` and `UiGuidedProjectProvider` no longer take a `ReviewService`. Nothing to do with autowiring; a class extending them or built by hand passes them on.

The two stored rows are now undeclared: remove them with `c975l:config:prune` (or from ConfigBundle's prune screen).

## v1.49.0

**`UserCrudController` takes three more constructor arguments**, `EventDispatcherInterface`, `AdminUrlGeneratorInterface` and `CsrfTokenManagerInterface`, for its new "Anonymize" action. Nothing to do with autowiring; a class extending it and calling `parent::__construct()` passes them on.

## v1.40

**`public/maintenance.html` is now generated** by ConfigBundle at every `cache:warmup`, from its maintenance template: stop versioning your own copy, which the next warmup overwrites anyway.

```bash
git rm --cached public/maintenance.html
echo 'public/maintenance.html' >> .gitignore
```

The deployment that removes the file from git deletes it on the server until its own `cache:warmup` writes it again, so that one deployment's first minutes answer a bare 503.

## v1.39.0

**A migration is needed**, for the `last_login` and `inactivity_notice_sent_at` columns (datetime, nullable) the scaffolded `User` gains, once your `App\Entity\User` implements `c975L\ConfigBundle\Contract\InactivityAwareInterface` in place of `UserInterface` - copy the two properties, their accessors, the constructor and `anonymize()` from the bundle's `scaffold/src/Entity/User.php`:

```bash
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

`anonymize()` blanks the scaffold's own personal fields: **add every personal field your `User` adds** (name, phone...). Until the `User` implements the interface, `c975l:config:users-cleanup` does nothing. The accounts already there get their clock started at its first run, so none is warned before `user-inactivity-days` (three years by default) have passed.

## v1.37.0

**Two config entries are gone**, `site-tutorials-url` and `ui-block-showcase-url`: the films and the block showcase are the c975L ecosystem's, the same for every site, and now live as constants in `c975L\ConfigBundle\Management\EcosystemUrls`. A value a site had stored is read by nothing anymore - remove it from the "Obsolete configs" screen. Nothing can hide the links now short of overriding `@c975LConfig/management/index.html.twig`.

The block showcase leaves the sidebar for the dashboard's header, beside a new "Tutorials" button, and the guided tour ends on both. `GuidedProjectBuilder` no longer takes a `ConfigServiceInterface`, `OnboardingStepBuilder` takes a `MenuEntryResolver` in place of its URL generators, `Security` and `ConfigServiceInterface`, and `ConfigAlertProvider` a `ConfigEntryLink` in place of its `AdminUrlGeneratorInterface`: a class extending one of them or building it by hand follows.

The dashboard lists the sidebar's CRUDs still empty, as features the site doesn't use yet. A bundle's CRUD listing what happened rather than what an admin makes (payments, 404s, imported reviews) adds `'creatable' => false` to its menu entry, or an empty one shows up there. A `configs.json` entry switching a feature on takes `"feature": true`, a key never a bool nor an entry with a `severity`, and is listed there while empty.

## v1.35.0

**A migration is needed**, for the `price` column `site_form_field` gains (float, nullable) and the `hidden_when_zero` column `site_form_output` gains (boolean, default `false`):

```bash
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

A priced field shows its price after its label ("Création du logo (400 €)") and reads as its value times its price in a formula: a ticked box reads its price, a number its quantity times its price. A priced choice shows value × price on each of its options instead ("Site vitrine (1 490 €)" for a price of 1, its values already being prices). A field left without a price behaves exactly as before, so nothing changes until an admin fills one in. **If you give a price to a field a formula already multiplies by that amount**, take the amount out of the formula, or it is counted twice.

An output ticked "Hide when 0" is a line of a detailed quote: its formula names one priced field (`creation_du_logo`), and the line only shows, on the page and in the email, once that option is chosen.

## v1.32.0

**A migration is needed**, for the site search's two tables and for the `feature` column `site_ai_usage` gains:

```bash
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

The generated migration drops `site_ai_usage`'s old unique index on `year_month` before creating the one on `feature` + `year_month`: write that `DROP INDEX` as `DROP INDEX IF EXISTS`, so a base where it never existed doesn't stop the deployment. The rows already there become the rephrase's, which is the column's default.

The search stays off until its four entries are filled in (`ui-ai-assistant-site-provider`, `-api-key`, `-base-uri`, `-model`) and `php bin/console c975l:ui:ai-search:index` has run once. The block `Recherche IA` can then be added to a page.

## v1.31.0

**UiBundle's layout places the basket bar itself.** It includes PaymentBundle's `Basket:Navbar` once on every page,
with `ignore_missing`, so a site without PaymentBundle renders nothing. Remove the one your own
`templates/layout.html.twig` added for ShopBundle v2.5.2, or the page gets two bars and the second one is never filled:

```twig
{% block footer %}
    {{ parent() }}
    <twig:c975LPayment:Basket:Navbar/>
{% endblock %}
```

## v1.30.2

**`DrawableMediaInterface` declares two more getters: `getCredits(): ?string` and `isRightsReserved(): ?bool`.** The `Slider` component had always read both off a media, but only in its several-medias branch, and the contract never said so - which is why a fiche showing a single photograph published it with neither its credit nor its rights notice. It now draws them for one media too, so **any entity you hand to that component must answer both**. An entity crediting nobody returns null from them:

```php
public function getCredits(): ?string
{
    return $this->credits;
}

public function isRightsReserved(): ?bool
{
    return $this->rightsReserved;
}
```

Nothing to change in your templates: the two mentions are drawn by the component, laid over the media as they already were in a gallery of several.

**The bundles no longer start a Stimulus application of their own, and your `assets/stimulus_bootstrap.js`
should stop starting one too.** Every call to `startStimulusApp()` starts an application AND registers whatever
`controllers.json` enables, so a page loading the app's bootstrap plus four bundle barrels ran five applications
and instantiated `live`, `chart` and `turbo-core` five times each - a Live Component answered five requests and
morphed its results in five times over. The bundles now join one shared application; the app's own bootstrap is
the file that usually creates it, so change its single line to:

```js
const app = (globalThis.c975lStimulusApp ??= startStimulusApp());
```

Leaving it untouched is not fatal - the page falls back to two applications instead of five - but a Live
Component or a `controllers.json` controller is still built twice.

## v1.30.1

**`UiBundle/public/images/up-arrow.png` and `down-arrow.png` are deleted.** The two scroll buttons draw their
arrow as an inline `<svg>` painted in `currentColor`, which follows `--back-pull-color` where a png stayed the
black it was drawn in. A stylesheet of your own naming either file - `/bundles/c975lui/images/up-arrow.png` -
now resolves to nothing, and under AssetMapper a `url()` it cannot resolve fails the compilation of every
bundle stylesheet at once. Drop the rule, or vendor the image beside your own sheet.

**`a.pullDown` moves from the bottom-left corner to the bottom-right**, stacked under `a.backTop` rather than
facing it: the bottom-left is where a cookie banner and a basket bar land, and only the right side is offset by
`--bottom-bar-height`. Anything of your own fixed to the bottom-right corner of a page now shares it with both
buttons - move it left, or push the buttons with `--back-pull-size` and that token.

**Three new tokens rule the pair** (`--back-pull-color`, `--back-pull-opacity`, `--back-pull-size`), and the
existing `--back-pull-background-color-hover` now defaults to `#9c9fa3` rather than `#90ee90`. A theme file
overriding the old hover green keeps deciding; one that never named it inherits the grey.

## v1.25.0

**`vich/uploader-bundle` is now required in `^3.0`.** The two majors cannot be supported side by side: this bundle
overrides Vich's storage and namer, whose signatures now take `PropertyMappingInterface`, a type 2.x does not have.
A site pulling another c975L bundle still pinned to `^2.9` has no resolvable set, so update them together.

**A custom storage or namer of your own has to follow the same move**: `PropertyMapping` becomes
`PropertyMappingInterface` in every overridden method, `NamerInterface::name()` takes `object|array`, and a storage
implementing `StorageInterface` directly gains a `listFiles()` method. Vich's own `UPGRADE.md` lists the rest.

**The new `vich:cleanup` command deletes nothing here, and that is deliberate.**
`NestedFileSystemStorage::listFiles()` returns an empty listing. The command diffs, one mapping at a time, what the
storage lists against the filenames that mapping's own entities hold, then deletes the rest - and two things here
make any listing destructive. `block_media` and `site_font` share a single upload destination (`public/`), so each
mapping would call the other's files orphans. And every image carries `-thumb`, `-highres` and original siblings,
every PDF a poster, none of which any `filename` column holds: they would all be deleted while still in use.
**Do not restore a listing** in a storage of your own overriding this one without solving both.

## v1.23.0

**UiBundle's twelve settings that sat in *Général* moved to `media`, `reviews` and `ui`**, and the drawer a
setting is filed under is no longer validated against a closed list - which is what made every BookBundle and
GalleryBundle entry unsavable from the back office. **Run `c975l:config:load-all` after deploying.** Until it runs, the moved settings sit in the drawers they
had, values untouched - nothing reads a setting by its group, and no page changes. The command moves them, and
nothing else about them changes.

**A site installed before this version keeps its own copy of `App\Service\RegisterFormAction`**, which the scaffold
only writes once: an account left unverified by an undelivered or expired confirmation link stays locked out there,
`UserChecker` refusing the login and nothing else setting `isEnabled`. Re-sync that one file from
`ConfigBundle/scaffold/src/Service/RegisterFormAction.php` (and its test) to take the resend - it gains an
`EmailVerifier` constructor argument, so a copy left alone keeps working but keeps the dead end.

## v1.21.2

**`c975l:ui:legal-models:adopt-config-sections` no longer ships**, the fleet having run it. A deployment script still
calling it fails on a command the archive does not hold any more - take that line out. A site that never went
through it, and still holds a `site-other-cookies` or `site-other-copyright` entry, has to pass through a 1.21.x
release and run it there **before** any `c975l:config:prune`, or move the two texts into the cookies and copyright
models by hand on the legal models screen: pruning a row no `configs.json` declares any more takes the text away for
good.

## v1.21.1

**Every `EmailLayoutProviderInterface` implementation has to be resignatured**: `wrap(string $bodyHtml)` becomes
`wrap(string $bodyHtml, ?string $locale = null)`. The parameter is optional, but PHP refuses an implementation
declaring fewer parameters than its interface, so one left alone is a fatal error rather than a silent lag. Pass the
locale on to whatever renders the layout's own wording - SiteBundle's provider hands it to its Twig template, which
gives it to each `email_template_body()` call.

## v1.21.0

**A self-hosted Donovan (Q&A) backend generated before this version keeps answering without ever citing a guided
project.** The consuming side ships in this bundle and needs nothing: `AiAssistantClient` already resolves a source
carrying a `project` slug into a button starting that parcours. What has to be brought over is the backend's own
half, which lives in the app that ran `c975l:ui:donovan-qa:create` - re-run the maker into a scratch project and
carry over three things: the context builder (it now writes one prompt section per guided project beside the block
kinds, reading the providers through `#[AutowireIterator('c975l.guided_project_provider')]` rather than
`GuidedProjectBuilder`, which filters by a user a token-authenticated call never has), the LLM client's system
prompt (it asks for `tour:<slug>` citations), and, if you generated the semantic cache, the context version moving
to `v2` in the service - without that last one, every answer already cached keeps being served exactly as it was
written, with no parcours to offer.

**The `site-other-cookies` and `site-other-copyright` entries are gone from `configs.json`, and the text they held
has to be moved before it is pruned.** The cookies and copyright models used to read them through `config()` and
print them as a section of their own; that section is now written on the legal models screen, where the rest of the
document is written, and it is translated - which a config entry never was.

Run `php bin/console c975l:ui:legal-models:adopt-config-sections` **at deployment, before any
`c975l:config:prune`**. It appends each entry's text to the matching model as an added section, then deletes the
row. It is idempotent: the section carries its own identifier, so a second run recognises what the first one wrote
instead of appending it again, and a site already through it says it has nothing left to move. An entry filled on a
site that never created the page showing it is *not* deleted - the command reports it, and the text is moved by
hand.

Skipping it loses the section from the deployed site straight away, and what is left is a row no `configs.json`
declares any more: "Obsolete configs" on the dashboard, and `c975l:config:prune`, both offer it for deletion, after
which the text is gone for good. The command, and the deployment line calling it, are meant to be taken out once the
whole fleet has run it.

**The rephrase feature now requires `ui-ai-assistant-rephrase-base-uri` and `-model` whatever the provider.** Both
were optional for `anthropic` and `openai`, which fell back on `AiRephraseClient`'s own `ANTHROPIC_URI` /
`claude-haiku-4-5` and `OPENAI_URI` / `gpt-4o-mini`. Those four constants are gone: a config entry is what carries
the value, and an empty one leaves `isEnabled()` at `false` rather than calling a model nobody chose and nobody can
read in the back office. `euria` already required both, so a site on Euria has nothing to do.

A site on `anthropic` or `openai` fills the two entries in *Configuration → AI* - the page's own setup guide links
straight to each - with the full messages endpoint for Anthropic and the product base for an OpenAI-compatible API:

| Provider | `-base-uri` | `-model` |
| --- | --- | --- |
| `anthropic` | `https://api.anthropic.com/v1/messages` | e.g. `claude-haiku-4-5` |
| `openai` | `https://api.openai.com/v1` | e.g. `gpt-4o-mini` |
| `euria` | `https://api.infomaniak.com/2/ai/<product>/openai/v1` | e.g. `mistralai/Mistral-Small-4-119B-2603` |

Two smaller entries stop being repeated in the code the same way. `ui-block-showcase-url` left empty now drops the
"Blocks showcase" menu item instead of falling back on `MenuProvider::BLOCK_SHOWCASE_URL` (removed); `site-form-delay`
left empty leaves `FormBotProtection` to the honeypot alone rather than enforcing a hidden 7 seconds. Both entries
ship with their value, and `ConfigService::loadDefaultConfig()` seeds an empty row on the next
`c975l:config:load-all`, so a deployed site is unaffected.

## Unreleased

**`AlertBuilder::groupBySeverity()` is now `private`.** It grouped a flat alert list without filtering anything, so a
screen calling it showed its reader alerts naming entries they may not open - a link to a 403. Call
`groupOwnBySeverity()` instead, which is the same grouping with the role filter the dashboard's own alerts already go
through; no other change is needed at the call site.

**A site declares the languages it offers in `config/packages/translation.yaml`**, next to the language it is written
in - nothing else to fill in anywhere:

```yaml
framework:
    default_locale: en
    enabled_locales: ['en', 'fr', 'es']
```

That one line turns on the whole set: the language selector in the back office, the front office following the
language a visitor picks, and the translation of block content. A site that declares nothing offers its default
language alone and behaves exactly as it always did - which is every existing site, none of them affected.

Two things to know when adding it to a site already serving several languages. `enabled_locales` **restricts**:
Symfony compiles only the catalogues it names, so list every language the site already serves, not just the new
ones. And it is unrelated to the interface translations (`messages.fr.xlf` and the like), which keep working through
Symfony's translator whether or not this list exists.

**The sitemap index template gets a different `sitemaps` variable.** It used to be a list of urls, rendered as
`{{ sitemap }}`; it is now a list of `{loc, lastmod}`, so that the index can date each sub-sitemap from the most
recent url it holds. Nothing to do unless you override
`@c975LConfig/sitemaps/sitemap-index.xml.twig` - in which case replace `{{ sitemap }}` with `{{ sitemap.loc }}`,
and add the date the crawler comes for:

```twig
    <sitemap>
        <loc>{{ sitemap.loc }}</loc>
{% if sitemap.lastmod %}
        <lastmod>{{ sitemap.lastmod }}</lastmod>
{% endif %}
    </sitemap>
```

`SitemapWriter::writeIndex()` takes the dates as a second, optional argument keyed by sitemap name, so a call
written against the previous signature still compiles and simply writes an index without dates.

**Three `user_id` foreign keys become `ON DELETE SET NULL`**, on `site_config`, `site_block` and `site_media`. None
of the three records an author: they only hold who last changed the entry, edited the block or uploaded the file,
and all three outlive whoever did. Left restricting, an account that had ever touched a single config entry, block
or media could no longer be deleted at all - which is what a demo site's reset runs into first, its visitors signing
in and changing things being the whole point. **Run the three alterations**, dropping each key then adding it back:

```sql
ALTER TABLE site_config DROP FOREIGN KEY FK_A4248123A76ED395;
ALTER TABLE site_config ADD CONSTRAINT FK_A4248123A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE SET NULL;
ALTER TABLE site_block DROP FOREIGN KEY FK_47414727A76ED395;
ALTER TABLE site_block ADD CONSTRAINT FK_47414727A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE SET NULL;
ALTER TABLE site_media DROP FOREIGN KEY FK_AE767109A76ED395;
ALTER TABLE site_media ADD CONSTRAINT FK_AE767109A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE SET NULL;
```

Replace `user` with your own user table if it is named otherwise - generating the migration gets the same result,
those being the statements it writes.

`VichMediaTrait` changes the same way, so **every media table of a satellite bundle using it** - ShopBundle's,
CrowdfundingBundle's - drops and re-adds its own `user_id` key too. Their names depend on each table, so generate
the migration rather than copying the statements above.

**A new column, `site_block.hidden`** (boolean, default `false`). It carries a block its editor set aside: kept
whole - fields, medias, slots, place in the order - and rendered nowhere on the front, so a page can be seen without
a block instead of it being deleted and built back afterwards. The eye button in each block row's toolbar is what
toggles it. **Generate and run the migration**; nothing else to do, every existing block landing visible.

**A new table, `site_form_output`.** It holds a `Form`'s computed results, which turn it into a calculator (see
UiBundle's README). `site_form_field` also gains `min_value`, `max_value`, `step_value`, `default_value` and
`options`, all nullable, for the new `range` and `choice` field types, and `site_form` gains `outputs_first`
(boolean, default `false`) - the switch saying a calculator is read results-first, above the fields on a phone and
in the left column on a wide screen. **Generate and run the migration**; nothing else to do, and a site building no
calculator simply leaves the table empty and the switch off.

Forms now travel between environments like pages and menus already did: `site_form` joins the kinds ConfigBundle's
**Export sync (everything)** shortcut writes and its **Import content** screen reads, and the Form index gains an
"Export selection" batch action. Nothing to do - a `Form` is matched by its `name` on the way in, so ids never have
to line up. Two rules worth knowing before you re-import over a Form that already exists: **its fields and its
outputs are matched by name too** and updated in place, one the payload no longer carries being dropped, and a
**restricted field** - one its own bundle seeded and the application reads by name - is kept whatever the payload
holds. `restricted` itself is only ever set on a row the import creates, so an import can never unmark what a
seeder maintains.

**The favorite button carries a status line.** `components/Favorite/Button.html.twig` now ends on a
`<p class="favorite-status" data-ui-favorite-target="status" role="status">`, the line a change the rate limiter
turned down is read on - the heart carries no visible text and is in no live region, so the message its
`aria-label` used to hold reached nobody. Nothing to do in an application rendering the component as it ships.
**A site overriding that template** (`templates/bundles/c975LUiBundle/components/Favorite/Button.html.twig`)
**has to add the element**: the controller empties it on every click, and Stimulus throws on a target it cannot
find - the heart then does nothing at all.

**`ContentQualityAnalyzer` takes one more argument.** Its last constructor argument is now an
`ExternalLinkCheckSchedule`, which decides whether a run calls the external links of the pages it analyzes or
reports back what the last monthly pass found (see ConfigBundle's README). Nothing to do in an application - the
service is autowired - but any code building the analyzer by hand has to hand it over, `c975l/site-bundle`'s own
`ContentQualityHealthCheckProviderTest` included.

**KnpPaginatorBundle is gone.** No listing in the c975L bundles renders page links any more - they grow as the
visitor scrolls (see `infiniteScroll` in UiBundle's README) - and the pages they walk are cut by UiBundle's own
`Paginator`. Once every c975L bundle a site holds has been updated, the package and what registered it go:

```bash
composer remove knplabs/knp-paginator-bundle
```

Delete `config/packages/knp_paginator.yaml` and the `Knp\Bundle\PaginatorBundle\KnpPaginatorBundle::class` line
from `config/bundles.php` - Flex leaves both behind. **Check first that nothing of the app's own calls
`knp_pagination_render()`, `knp_pagination_sortable()` or injects `PaginatorInterface`**: a template calling one
of them after the package is removed is an error at render time, not a missing paginator.

**`<twig:c975LUi:Pagination:Pagination>` is removed with it.** It rendered nothing but `knp_pagination_render()`.
A page of an app still calling it either grows its listing on scroll like the bundles' own do, or renders its
links itself from the `Pagination` the service now returns (`getCurrentPageNumber()`, `getPageCount()`,
`getRoute()`, `query()`).

**`site_health_check_result` gains an `acknowledged_at` column.** An admin who has just fixed something marks the
row as dealt with from the Health check table itself, rather than re-running a check that takes minutes and hits
every external platform again (see `HealthCheckController::acknowledge()`). Nullable, so the table's existing rows
need nothing beyond the column:

```sql
ALTER TABLE site_health_check_result ADD acknowledged_at DATETIME DEFAULT NULL;
```

**Generate and run the migration before the first visit to `/management/health-check`**: the page selects the
whole entity, so a deployed bundle whose database is missing the column answers an SQL error, not a degraded page.

Two display changes go with it, nothing to run for either: the table opens on the warning and error rows nobody
has acknowledged instead of listing every conforming row beside them (*Tous les statuts* shows them all back), and
`label.health_check_status_skipped` reads *Non vérifiable* rather than *Non testé* - the status covers a platform
that is up and turns automated probes down as much as a page that was never reached. A site overriding that key in
its own `translations/` keeps its own wording.

**The GDPR consent checkbox is gone from every public form.** Answering a visitor who wrote to you rests on the
site's legitimate interest, not on a consent, and a box they cannot refuse without giving up the form was never
one. `FormSubmissionType` no longer adds the `gdpr` field, and `Form.html.twig` renders an information line
instead - `text.gdpr_information`, linking to the page the new `url-privacy-policy` setting names. **Fill that
setting** (Configuration → Legal) after running `c975l:config:load-all`: while it is empty the line is skipped
entirely, and the form then says nothing at all. A site whose form action read the submitted `gdpr` value has
nothing left to read.

**`site-form-gdpr` is dropped.** `load-all` never deletes, so the row stays in `site_config` until it is taken
away:

```bash
php bin/console c975l:config:prune --force
```

The `text.gdpr` key goes with it, out of the three `ui` catalogues - an app that overrode it in its own
`translations/` can drop that override too.

**The review form's url changed shape.** `ui_review_new` was `/review/{ownerType}/{ownerId}` and is
`/review/{token}` now: what is reviewed travels signed by `ReviewTokenSigner` rather than as a
database id a public url had no business printing, and which `/review/book/1..n` walked the whole
catalog with. **Replace every `path('ui_review_new', {ownerType: ..., ownerId: ...})` with
`ui_review_url(ownerType, ownerId)`** - the route takes no id any more, so the old call fails at
render time. A page rendering the reviews itself is better off calling `ui_reviews_section()`, which
draws the list, the fold and that link at once and holds the whole of it in the blocks' own cache.
Nothing to run, and nothing to migrate: the old urls simply answer 404, which is what an address
naming a row by its id should have done all along.

**`site_email_template` gains a `locale` column, and its name is no longer unique on its own.** One e-mail is now
written once per language the site answers in, so the pair names a row where the name used to (see
`EmailTemplateRepository::findForRendering()`, which tries the recipient's language, then the site's, then any):

```sql
ALTER TABLE site_email_template ADD locale VARCHAR(5) NOT NULL DEFAULT '';
DROP INDEX UNIQ_... ON site_email_template; -- Doctrine's own name for the old unique on "name" alone
CREATE UNIQUE INDEX UNIQ_email_template_name_locale ON site_email_template (name, locale);
```

The generated migration writes the index names itself - check the one dropped is the old unique on `name` alone.
The `DEFAULT` is the same caveat as the two columns below: the table already holds rows, and a new `NOT NULL`
column without one is refused on them.

**Then run `c975l:ui:email-templates:ensure`.** The migration brings the column and never the rows: every template
a site already had comes out of it with an empty language, which is not the site's, so nothing would find them
again. The command gives them the site's own language - it never seeds a duplicate beside them, and neither does
`c975l:config:user-create`, both going through the same adoption. It is safe on every deployment, and says how
many templates it adopted.

**`site_email_template` gains a `seeded_blocks` column.** A declaration goes on growing after the sites using it
were built, and `c975l:ui:email-templates:ensure` could only ever create a template that was missing, never give
an existing one a block its bundle has since declared - so a block added to an e-mail only reached the sites
created after it. It now backfills the data blocks (slots, fields tables) a template never had, appended at its
end, and this column is what keeps that to once each:

```sql
ALTER TABLE site_email_template ADD seeded_blocks JSON NOT NULL DEFAULT '[]';
```

Same `DEFAULT` caveat as the `attachments` column below: the table already holds rows, and a new `NOT NULL`
column without one backfills them with the empty string, which is not valid JSON. Check the generated migration
says so before running it.

Without that memory a backfill has no way to tell a template that never received a block from one whose admin
took that block out, and would put it back on every deployment. The first run after the migration records what
each template already holds, so removing a block afterwards sticks. Wording is never backfilled - a sentence is
the admin's to write and has no identity to match on.

The command says how many blocks it added, PaymentBundle's own `account_invitation` being the first to travel
this way.

**`site_email_template` gains an `attachments` column.** Which documents a named e-mail travels with is now an
admin's answer, stored beside the blocks that make up its body. Generate the migration as usual:

```sql
ALTER TABLE site_email_template ADD attachments JSON NOT NULL DEFAULT '[]';
```

The `DEFAULT` matters and `doctrine:migrations:diff` writes it (the column declares it): the table already holds
rows, and a new `NOT NULL` column without one backfills them with the empty string, which is not valid JSON - the
same reason the reviews' `status` below carries one. Check the generated migration says so before running it.

Nothing is ticked by default and nothing changes on its own: an order confirmation goes out exactly as before
until somebody ticks a document on it, in **Email templates → Attachments**. Attaching the terms of sale to a
shop's order confirmation is worth doing - a link points at a page that can be rewritten, which is not the durable
medium a distance sale owes its customer (art. L221-13 du Code de la consommation, CJEU C-49/11).

**The reviews moved from SocialBundle to UiBundle.** They used to be two things in two bundles sharing
ten columns out of eleven: what a platform was asked for, and — from this release — what a visitor
writes on the site. One `Review` entity now holds both, in the same `site_review` table, `source`
telling them apart (`'site'` for a submission, the platform's own name for an import).

For a site already importing reviews:

- **The table gains five columns and loosens two.** A generated migration writes them, but `status` is
  `NOT NULL` with no default, so the existing rows have to be filled in the same statement:

  ```sql
  ALTER TABLE site_review
      ADD owner_type VARCHAR(50) DEFAULT NULL,
      ADD owner_id INT DEFAULT NULL,
      ADD status VARCHAR(20) NOT NULL DEFAULT 'published',
      ADD author_email VARCHAR(255) DEFAULT NULL,
      CHANGE external_id external_id VARCHAR(255) DEFAULT NULL,
      CHANGE rating rating SMALLINT DEFAULT NULL;
  CREATE INDEX idx_review_owner ON site_review (owner_type, owner_id);
  CREATE INDEX idx_review_status ON site_review (status);
  ```

  `'published'` is the right value for every row already there: they come from a platform that
  moderated them. Drop the `DEFAULT` afterwards if you would rather every future write said so.
- **`social-enable-reviews` became `ui-enable-reviews`.** `c975l:config:load-all` adds the new key at
  `false`; set it to what the old one held, and delete the old row — nothing reads it any more.
- **`c975L\SocialBundle\Entity\Review` is now `c975L\UiBundle\Entity\Review`**, and so are its
  repository, its CRUD controller, its collection source provider and its cache listener. The
  collection source key is `ui.collection.reviews` (was `social.collection.reviews`) and its cache tag
  `ui_reviews` (was `social_reviews`) — a page whose collection block points at the old key renders
  empty until it is pointed at the new one.
- **A platform pushing replies now implements `c975L\UiBundle\Contract\ReviewReplyPublisherInterface`.**
  SocialBundle's own `ReviewReplyPublisher` already does; a bundle of your own answering another
  platform has to declare it too, and is then found by interface with no tag.
- **The item template moved** to `@c975LUi/collection/ReviewItem.html.twig`, and its translation keys
  from the `social` catalogue to `ui`. An app overriding that template moves its copy to
  `templates/bundles/c975LUiBundle/collection/`.
- **The `--review-*` theme tokens** moved from SocialBundle's scaffolded `social.css` to UiBundle's
  `ui.css`. A site that uncommented one moves the line across; left where it is, it paints nothing.

To show a book's reviews on its page, include `@c975LUi/components/Review/List.html.twig` with the
`reviews`, `ownerType` and `ownerId` it needs — BookBundle's own display template already does. The
page it is shown on has to be resolvable by a `FavoriteItemProviderInterface`, which is how the
submission page names what is being reviewed.

**`@c975LUi/layout.html.twig` is now the only page shell.** SiteBundle's layout extends it instead of
copying it, so the `<head>` is written once: what the two had drifted apart on is settled here — the
share image states its `intrinsicWidth`/`intrinsicHeight` (the raw columns accept a css length, which
Open Graph does not read), the Matomo preconnect is gated on `site-enable-matomo`, `site-preconnect` is
honoured, and the flash labels are mapped onto the four tinted variants. The layout also grew what only
the site shell had: the `<h1>`, the `hreflang` alternates and the share band include.

Two renames for an app or a satellite bundle:

- **`{% block title %}` is the `<title>` tag; the `<h1>` is the new `{% block heading %}`.** A template
  suppressing its heading with `{% block title %}{% endblock %}` empties the browser tab instead —
  rename it. BookBundle's three display templates were doing exactly that.
- **A layout extending this one adds to the `<body>` through variables, not markup**: `bodyClasses` for
  a site-wide class (written before the `bodyClass` block a page fills), `bodyControllers` for a
  Stimulus controller next to the `password` one this layout declares, `ogImageMedia` to open the share
  image cascade, `headingDisplayed` to silence the heading.

Matomo and the cookie banner are rendered by this layout, so a site overriding its footer keeps both.
Nothing to run.

### The new `map` block, and the two settings it reads

Nothing on a running site changes until someone places a `map` block, and there is no library to install:
Leaflet is served by the bundle itself. The two new entries reach the back office the usual way:

```bash
composer update c975l/core-bundle
php bin/console c975l:config:load-all
```

`ui-map-provider` starts on `leaflet` (OpenStreetMap: no account, no key, no cookie) and
`ui-map-google-api-key` is empty; a Google map with no key stays undrawn, the block's list of places being
what a visitor reads instead.

**Name the origins in your own policy.** They are exposed as three container parameters, one per directive,
the way `c975l_ui.video.embed_origins` already is:

```yaml
# config/packages/nelmio_security.yaml
img-src:     ['self', 'data:', '%c975l_ui.map.img_origins%']
script-src:  ['self', '%c975l_ui.map.script_origins%']
connect-src: ['self', '%c975l_ui.map.connect_origins%']
```

**A site staying on OpenStreetMap only needs the first line**: the bundle serves Leaflet from `self`, so the
script and connect lists are empty for it, and the image one is just the tile server. Missing, the map is an
empty box in production and a drawn map in development.

**Before turning the provider to `google`, read this.** Beyond the billing account it requires and the
cookies it writes - which is why the block holds it behind the same consent category as `video_iframe` - its
JavaScript API injects `<style>` elements into the head. A nonce-only policy blocks them and the map renders
broken, and that is exactly the policy the c975L sites run (`style-src: ['self']`, `level1_fallback: false`).
Making it render means adding `'unsafe-inline'` to `style-src`, which gives up the hardening that policy
exists for. Leaflet has no such problem: it positions its panes through the CSSOM, which CSP does not
restrict.

The key's `sensitive` flag hides it in the back office and nothing more - a browser key is necessarily
published in the page, and what protects it is the HTTP-referrer restriction you set on it in the Google
Cloud console.

Unrelated to any of the above, the `contact_details` block's new **Build the Google Maps link** box builds
its "Directions" button from the coordinates or the address it already holds. That one is a plain Maps url:
no key, no billing account, no script loaded, nothing to declare.

## To v1.14.1

`email-debug` used to hold an email back into an in-memory stash only `FormController` knew how to read, so an email sent from anywhere else - a message handler, a command, a webhook - was neither shown nor sent, and `send()` still answered `true`. The preview now waits in the session, and the layout shows it on whichever page follows: `EmailService::send()` is the single place the mode is read, whatever dispatched the email.

Nothing to do in an app, unless it implemented the capability itself. `Contract\DebugPreviewCapableInterface` is gone, along with `SendEmailFormAction::consumeDebugPreview()`: a form action has nothing to declare any more. A theme replacing `@c975LUi/layout.html.twig` wholesale has `<twig:c975LUi:Email:DebugPreview/>` to add above its flashes, everything else inheriting it. An email sent with no session to leave a preview in - a console command - goes out for real rather than being destroyed silently.

| Before | After |
|---|---|
| `$emailService->consumeDebugPreview()` (a string or null) | `$emailService->consumeDebugPreviews()` (one string per email) |
| `class MyAction implements FormActionInterface, DebugPreviewCapableInterface` | `class MyAction implements FormActionInterface` |

## To v1.14.0

`Security\SessionNonceGenerator` is now `Security\CookieNonceGenerator`. The CSP nonce is held in a signed cookie instead of the session, which opened a connection to the session store on every request of every anonymous visitor. Nothing to change in an app: the service is registered by the bundle, and both cookie names — `csp_nonce` and, over https, `__Host-csp_nonce` — are prepended to `nelmio_security.signed_cookie.names`, along with `hash_algo: sha256`. Only an app that referenced the old class by name has an import to update.

| Before | After |
|---|---|
| `c975L\ConfigBundle\Security\SessionNonceGenerator` | `c975L\ConfigBundle\Security\CookieNonceGenerator` |

### The dashboard shortcuts come as categories, not as one flat list

`Management\ShortcutBuilder::getShortcuts()` is now `getCategories()`, returning one entry per category (`['label' => translated, 'shortcuts' => [...]]`) so the dashboard draws a titled row per category instead of a single grid. The template variable follows: `_shortcuts.html.twig` takes `categories`, and `management/index.html.twig` passes it `shortcutCategories`. **Nothing to do in a `ShortcutProviderInterface` of your own** — a provider still returns the same flat shortcuts. Only an app overriding `@c975LConfig/management/index.html.twig` or rendering the partial by hand has the variable to rename.

`ShortcutProviderInterface::CATEGORY_TOGGLE` joins the shared categories, for a tile flipping something on or off, and `'active'` now paints: a tile whose `active` is `true` (the thing is on, clicking turns it off) wears `shortcut-tile-warning`. A one-shot action that used to set `active` for information alone has to return `false`, or it shows up as a warning-colored tile — this bundle's "Update the AI crawlers" tile did, and no longer does.

| Before | After |
|---|---|
| `$shortcutBuilder->getShortcuts()` | `$shortcutBuilder->getCategories()` |
| `include('@c975LConfig/management/_shortcuts.html.twig', { shortcuts: shortcuts })` | `include('@c975LConfig/management/_shortcuts.html.twig', { categories: shortcutCategories })` |

### The wishlist adds a table

`c975L\UiBundle\Entity\Favorite` (`site_favorite` table) backs the new wishlist: run `php bin/console doctrine:migrations:diff && php bin/console doctrine:migrations:migrate`. Nothing else to do — the feature only shows where a template drops `<twig:c975LUi:Favorite:Button/>`, and a list is only readable for a kind whose bundle implements `Contract\FavoriteItemProviderInterface`.

## From `v1.12.5` to `v1.13`

### A Block collection's `data-block-*` attributes are now `data-ui-*`

Reordering is no longer the Blocks' own affair: any sortable collection naming a group exchanges its rows with
another naming the same one (`assets/js/ea-sortable.js`), and the markers say so. `data-block-collection: '1'`
becomes `data-ui-sort-group: 'block'` — the group's name, `Service\BlockMoveRowAttrBuilder::GROUP`, no longer a
flag — `data-block-move-url` / `-csrf-token` / `-failed-label` / `-close-label` and
`data-block-owner-type` / `-owner-id` become `data-ui-move-url` / `-csrf-token` / `-failed-label` /
`-close-label` / `-owner-type` / `-owner-id`, and a container's `data-block-container-id` becomes
`data-ui-move-target`.

**Nothing to do if your `blocks` field takes its `row_attr` from `Service\BlockMoveRowAttrBuilder::build()`**,
which emits the new names by itself, and nothing to do for a container's `slots`, built by `Form\BlockType`.
Three things follow for everyone else: a field marking itself by hand has to be renamed or its rows stop being
droppable; a stylesheet or a script of your own targeting `[data-block-collection]` selects nothing any more
(this bundle's own drop-zone rule is retargeted at `[data-ui-sort-group]`); and a guided-tour step or a test
naming one of those attributes has to follow — `c975l/site-bundle` and `c975l/book-bundle` both do, and follow
in their own releases.

### A rating's scale is the site's, and no longer travels with the vote

`Service\RatingService::vote()` dropped its last argument, `?int $scale`: the score is bounded by
`ui-rating-scale` and by nothing the caller sends. `Controller\RatingController` no longer reads
`scale` out of the request body and `assets/js/rating.js` no longer puts it there — the value used to be taken
as sent, so a forged `{"value": 10, "scale": 10}` stored a 10 on a site rated out of five and the public
average then read `7.3/5`.

**Nothing to do unless you call `vote()` yourself**, in which case drop the argument. The `scale` prop of
`<twig:c975LUi:Rating:Rating>` is unchanged and still decides what is *drawn*: a placement showing fewer icons
than the site's setting (the single-heart "like" on a site rated out of five) works exactly as before, while
one showing more now stores scores capped to the setting.

## From `v1.10.3` to `v1.10.4`

### Sensitive config values are now encrypted with AES-256-GCM

`VaultEncryptor` wrote `aes-256-cbc`, which authenticates nothing: a wrong key was only ever caught by the
padding OpenSSL checks on its way out, and random bytes satisfy that padding **once in 256**. Those bytes were
then written over the encrypted value as the setting itself, its `sensitive` flag dropped with them — a secret
silently destroyed on a site whose `.env.local` had been recreated or whose database came from a backup.

It now writes `aes-256-gcm`, whose tag is verified at decryption: a wrong key, or a value altered in the
database, fails outright.

**Nothing to do about the key.** `C975L_VAULT_KEY` is unchanged, and `.env.local` is not touched. This is not a
key rotation — the key stays, only the algorithm holding the value changes. Stored values keep the same
`C975L:` prefix, and both formats are read, so a site works exactly as before while still holding the old one.

Converting is one command, run **on each environment's own database** — databases are not shared, so running it
locally converts nothing in production:

```bash
php bin/console c975l:config:encrypt-sensitive
```

It is idempotent: it converts what it finds, leaves what is already converted, and writes nothing on a site
already done. The place to put it is the deployment, right after `c975l:config:load-all`:

```yaml
# .github/workflows/deploy.yml
php bin/console c975l:config:encrypt-sensitive --no-interaction --env=prod;
```

A value the environment's key cannot read is reported and left untouched, the command still exiting `0`.

Two things to know while a site is mid-conversion:

- The **SQL + secrets** export carries values still encrypted between environments sharing a
  `C975L_VAULT_KEY`. Deploy this version everywhere before pushing a database, so the target can read what the
  source hands it.
- A rollback to an earlier version cannot read a converted value. It fails loudly rather than silently, but it
  fails: convert once the version is settled.

## From `v1.9.1` to `v1.10.0`

### UiBundle's layout reads `summarySocialNetwork`, no longer `description`

The two layouts a site can run under — `@c975LUi/layout.html.twig` when only Config+Ui are installed,
`@c975LSite/layout.html.twig` as soon as SiteBundle is — are interchangeable: the scaffolded
`templates/layout.html.twig` extends whichever exists. They did not read the same variable. SiteBundle's has
read `summarySocialNetwork` since the `Page` column was renamed to it (10/07/2026); UiBundle's still asked for
`description`.

A template posing `description` therefore emitted its `<meta name="description">` and its `og:description`
under one layout and **lost both under the other, with no error and no warning** — the whole of a site's
`<meta name="description">` could be missing without anything saying so. Both now read
`summarySocialNetwork`, and nothing reads `description` any more.

On each site:

```bash
grep -rn '{% set description' templates/
```

Rename what it finds to `summarySocialNetwork`. The variable means exactly the same thing and goes to the same
two tags — only the name changes. The `description` a `Video`, an `Audio` or an `Iframe` component takes is a
caption and has nothing to do with this: leave those alone.

Nothing to re-enter anywhere: a `Page` carries its summary in its own column and is untouched.

### A listing can now say what it is, from the back office

New in this release rather than a break, but it is what the rename above opens onto: an url no entity carries —
a listing, a filtered listing, a tool page — had nowhere to state its title and its summary, so sites ended up
writing them into their templates. **Descriptions d'urls** in the back office now holds them, keyed by path, and
both layouts read a row for whatever the rendering template left unsaid. An entity still speaks first.

The table is created by the app, like `site_redirect`:

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

A site that updates without migrating keeps working — the rows simply resolve to nothing.

## From `v1.7` to `v1.8`

### A `flip_card` is no longer a `.card`

The two kinds shared `sass/_cards.scss` until now: a flip card's face *was* a `.card`, header band, body
padding and all. It is its own object from this release on — outlined, rounded, its title inside the face —
and everything it is made of lives in `UiBundle/sass/_flip-card.scss`.

On each site, two things to check:

```bash
grep -rn 'flip-card' assets/styles/ templates/
```

- **A stylesheet reaching a flip card through `.card`** (`.flip-card .card`, `.flip-card .card-header`…)
  matches nothing any more. The faces are `.flip-card-face` / `.flip-card-front` / `.flip-card-back`, the
  title is `.flip-card-title` and the content `.flip-card-body`.
- **A theme retuning a flip card through the card's tokens** does the same through its own:
  `--flip-card-radius`, `--flip-card-border-width`, `--flip-card-front-background`,
  `--flip-card-back-background`, `--flip-card-title-size`, `--flip-card-text-size` and
  `--flip-card-media-max-width`. That separation is the point — retuning a card no longer moves a flip card.

The twelve accents work exactly as before, through `flip-card--accent-*` classes of the kind's own pointing
`--flip-card-accent` at the same `--block-accent-*` tokens. Stored values are untouched: a flip card marked
"red" stays marked "red", and the accent now paints its outline and its two titles rather than a header band.
Nothing has to be re-entered.

### A `banner_title`'s height is a step, and its picture an `<img>`

The block took a **maximum height in pixels** and painted its picture as a `background-image`. Both were
per-instance values no class could carry, so the component wrote them into a `<style>` element of its own —
and a `style` element is metadata content, which the HTML spec allows nowhere but the `<head>`. Any page
holding a banner failed validation on that alone.

- **The picture is a real `<img>`**, laid over the banner and cropped exactly as the background was
  (`object-fit: cover`, centered): nothing moves. It carries the media's `alt` itself, so the `role="img"` /
  `aria-label` pair the banner used to wear is gone — **a stylesheet reaching that picture through
  `.banner-title { background-image }`** must target `.banner-title-img` instead.
- **The height is one of three steps** — small, medium, large — on top of the "automatic" default, each a
  `--banner-title-height-*` token a site retunes from its own `theme.css`. Same rule as a block's corners
  and shadow: what a banner stores is the step, never the length. It is a **floor and never a cap**: a step
  is the height the banner stands at, and a title needing more room than that gets it rather than being
  cropped, which is what a maximum height in pixels did.

**Stored pixel values are not migrated**, the field being `height` where it was `maxHeight`. A banner
holding one stands at the 200px floor the stylesheet sets, which is what a banner with no height set always
stood at. Re-pick a step on the banners that had one:

```sql
SELECT id, data FROM site_block WHERE kind = 'banner_title' AND data LIKE '%maxHeight%';
```

### The honeypot field hides itself with a class

`Service\FormBotProtection::addHoneypotField()` writes `'class' => 'ui-field-aside'` on the decoy's row and
label, where it used to write an off-screen `style=""`. A nonce-based `style-src` makes `'unsafe-inline'` a
no-op and no nonce ever authorizes an *attribute*, so on any site carrying the CSP of `v1.7` both rules were
dropped by the browser and the decoy showed up in the middle of the form, asking every visitor for a
"Department".

Nothing to do if the site's forms are built by the bundles. **A site rendering a form through its own form
theme** has to let that class reach the rendered row and label like any other — a theme hard-coding
`class="..."` on a row rather than merging `row_attr` swallows it, and the decoy becomes visible again. The
class name deliberately states nothing: it ships in the compiled stylesheet, where a telling one would be a
grep away for the very scripts the field exists to catch.

## From `v1.6` to `v1.7`

### The front layout now nonces `style-src`, so a theme's `style=""` stops being applied

`UiBundle/templates/layout.html.twig` calls `csp_nonce('style')` on every page it renders. In CSP2 and
above, a directive carrying a nonce ignores `'unsafe-inline'` altogether, so every inline style served by
a site using this layout is now dropped by the browser unless it carries that same nonce: `style=""`
attributes in the site's own templates, and inline styles written by third-party scripts.

The bundles' own front templates no longer hold a single `style=""` attribute, so nothing inside them
changes. What has to be checked is the site's own templates and any embedded widget.

On each site:

```bash
grep -rn 'style="' templates/
```

Each hit moves to a class in the site's stylesheet. Where the value is computed at render time — a
background image, a width — the pattern used by the bundles is a `<style>` element carrying the nonce:

```twig
<style nonce="{{ csp_nonce('style') }}">#{{ elementId }} { background-image: url('{{ url }}'); }</style>
```

The site's own scripts are subject to the same rule, a nonce authorizing an element and never an
attribute — so `el.style.top = …`, `el.style.cssText = …` and `el.setAttribute('style', …)` stop being
applied too:

```bash
grep -rn '\.style\.\|setAttribute(.style.' assets/
```

Each hit becomes a class the script toggles. For a value only the runtime knows — a measured position —
`UiBundle`'s `assets/js/nonced-style-element.js` builds a nonce'd `<style>` to write it into, and
`assets/js/block-edit-overlay.js` shows the pattern.

A site rendering from its own layout rather than `UiBundle`'s is unaffected until it makes the same call.

## From `v1.5` to `v1.6`

### A config whose value is a fixed list is now picked, not typed

`site_config` gains a `choices` column, and a new `choice` entry kind alongside `text`/`bool`/`json`/`font`.
An entry declaring `"kind": "choice"` plus a `"choices": [...]` list is edited as a `<select>` over exactly
those values, and refuses anything else — in the back office and through `c975l:config:set` alike.

Nothing about the values already in production changes: the column is added empty, `c975l:config:load-all`
fills it from each bundle's `configs.json` the same way it already re-syncs `label`/`kind`/`group`, and no
`value` is ever rewritten. A value that is *not* on its entry's list — set by hand before the list existed —
stays exactly as it is, stays selectable in the form so the entry can still be opened, and is only rejected
the day someone saves that entry, which is the moment to replace it.

On each site:

```bash
composer update c975l/core-bundle
php bin/console doctrine:migrations:diff && php bin/console doctrine:migrations:migrate
php bin/console c975l:config:load-all
```

Three entries become `choice` in this release, all of them settings whose wrong value used to be swallowed
silently by whatever read them:

| Config | Values | What a typo used to do |
| --- | --- | --- |
| `theme-mode` | `auto`, `light`, `dark` | read as `auto`, the site staying on the visitor's own preference |
| `ui-watermark-position` | `top-left`, `top-right`, `bottom-right`, `bottom-left` | read as `bottom-right` |
| `ui-ai-assistant-rephrase-provider` | `anthropic`, `openai`, `euria` | the AI assistant answering nothing at all |

Check those three in the back office after the upgrade: an off-list value is exactly what this change is
about, and this is where it becomes visible.

Bundles of your own declaring a config read back against a fixed list should follow — see the `choice` kind in
ConfigBundle's README.

### A footer credit is a choice of what it shows, and can show a name

`display-made-by` and `display-hosted-by` are `choice` entries now — `none`, `logo`, `name` or `logo-name` —
and two keys join the `credits` group: `site-made-by-name` and `site-hosted-by-name`, the text half of a credit
whose logo and url were already declared.

**Four keys move to this bundle**: `site-hosted-by-url`, `site-hosted-by-logo`, `display-made-by` and
`display-hosted-by`, declared by SiteBundle until now. `site-made-by-logo` and `site-made-by-url` came here in
`v1.5` and their hosted-by counterparts had no reason to stay behind. Same slugs, same `credits` group, same
`site_config` rows — only the bundle declaring them changes.

**`credits_mode()`** is the Twig function to read those two entries with (SiteBundle's `MadeBy`/`HostedBy`
components do). It always answers one of the four modes, and that is where the value of an older site is
understood: `c975l:config:load-all` never rewrites a `value` (see `ConfigService::syncMetadata`), so a row still
holding `"true"` reads as `logo` — the only thing a credit could show back then — and `"false"` as `none`. A
footer switched off stays off, which a raw `config('display-made-by')` would no longer manage: as a `choice`,
the string `"false"` is no longer cast to a boolean, and any non-empty string is truthy in Twig.

Nothing breaks untouched then, but the back office keeps offering that stale `true` as an extra entry of the
select, and refuses to save the entry while it is picked. Re-pick both values after the upgrade, or:

```sql
UPDATE site_config SET value = 'logo' WHERE slug IN ('display-made-by', 'display-hosted-by') AND value = 'true';
UPDATE site_config SET value = 'none' WHERE slug IN ('display-made-by', 'display-hosted-by') AND value = 'false';
```

### A menu no longer offers a container that can't hold its items

`BlockRegistry::isAllowedInContext()` now applies to the `menu` context the opt-in rule it already applied
inside a container's slots: **a container kind is only offered in a menu if it declared `contexts: 'menu'`
itself.** In practice that means `c975l/site-bundle`'s `menu_group` — built with the `menu_slot` slot context a
`menu_link` opts into — and no longer UiBundle's own `block_group`, which shares its form and its template but
builds its slots with the default context, where no menu link is ever allowed. A `block_group` picked in a
footer was accepted by the picker, then refused every link dropped into it (`kind_not_allowed_in_target`), with
no way for the editor to tell why. Non-container kinds are untouched: a footer takes any of them on purpose.

**A footer composed before `menu_group` existed may hold a `block_group`.** It renders exactly as it did — a
stored block's kind is never re-checked against a context — and keeps holding whatever it holds: what it never
accepted, before this release as after it, is a `menu_link`. So a footer grouping social links or an image in a
`block_group` needs nothing; one meant to group *links* wants a `menu_group` instead, the group being only a
wrapper. Nothing is migrated automatically, for that exact reason: both are legitimate.

### A refused block move is explained, in a modal

Dragging a saved block into a container it doesn't take used to end on a native `alert()` saying only that the
move failed. It now opens a Bootstrap modal carrying the reason the server gave, when it is one an editor can
act on. Three things come with it, none needing action: `assets/js/admin-modal.js`, exporting
`showAdminMessage(title, message, closeLabel)` for any admin script; a `data-block-move-close-label` attribute
added by `Service\BlockMoveRowAttrBuilder` (so a caller asserting on that method's exact output has to follow);
and the `action.close` / `flash.block_move_kind_not_allowed` translations in the `ui` domain.

### The block layer's body text now follows the page's own reading size

`c975l/site-bundle` gains `--font-size-body`, the size every text set in the body font is read at (it defaults
to `1rem`, i.e. the browser's own default, which is what a site was read at before the token existed). For that
setting to mean anything, the block layer's body-font text is now sized in `em` rather than in fixed pixels:
a `feature_bar`'s items, a `cta_band`'s paragraph, an `expertise_banner`'s text, a `process_steps` step's text,
a `portfolio_grid` card's text, a `hero`'s stat label, a `section_btn`'s label, a slider's caption and a
`blockquote`. **Titles and eyebrows are deliberately left in px** — they are the design's own marks and must not
grow with the body copy — and so is everything already read through a token of its own.

Nothing moves on a site that sets no `--font-size-body`: every converted value is the exact `em` equivalent of
the pixel length it replaces at the default `1rem`. A site that *does* raise the token sees its block text
follow, which is the point. `BlockTextScaleTest` (UiBundle) and `BodyFontSizeTest` (SiteBundle) lock the split.

One default changes unit with it: `--hero-sub-size` now falls back to `1.1875em` instead of `19px`. Same size
at the default reading size; a theme already setting that token in px is unaffected.

## From `v1.4` to `v1.5`

### The status report is now read from the site, not sent by it

`c975l:status:send` **is gone**, and so is the `site-status-url` config entry it read. A site no longer posts
its report anywhere: it serves it at `/status/report`, to a caller presenting the site's key in the
`X-Status-Key` header, and answers 404 to everyone else — including when no key is configured, which stays the
default and means "answer nobody".

Sending could only ever say what was true when the site last spoke, and could never say the site was down: a
receiver had to infer that from a silence, which takes days to become certain and reads as current data in the
meantime. Asked instead, the answer is true at the moment it is read, and no answer at all is itself an answer.

On each site:

```bash
composer update c975l/core-bundle
php bin/console c975l:config:load-all
php bin/console c975l:config:prune --force   # drops the now-undeclared site-status-url
```

Then **remove any scheduled entry or crontab line calling `c975l:status:send`** — it no longer exists, so it
would fail on every run.

Then **import ConfigBundle's controllers**, if the app does not already:

```yaml
# config/routes.yaml
c975l_config:
    resource: "@c975LConfigBundle/src/Controller/"
    type: attribute
```

An app that did not import them — it was pointless until now, the bundle having no attribute-routed controller,
everything under `Controller/Management/` being routed by EasyAdmin's dashboard — gets a 404 on
`/status/report` until this import is there, and that 404 is indistinguishable from the one a wrong key gets.

An app whose `access_control` protects more than `^/management` — a back office with a catch-all `^/` rule, say
— has to let the new route through, or its callers meet a login redirect, which says as much about the url
existing as a 404 would not:

```yaml
- { path: ^/status/report$, roles: PUBLIC_ACCESS }
```

`site-status-key` is unchanged and keeps its value; only its role moves, from signing what left the site to
authenticating who may read it. A site that had no key set stays closed, as before. It now has to be **at least
32 characters** — read online rather than merely presented in an outgoing report, a short key is guessable, so
anything shorter is treated as no key at all and the site answers nobody.

On the receiving side, whatever collected the reports has to **fetch them** instead of exposing an endpoint:

```bash
curl -H 'X-Status-Key: <that site's key>' https://example.com/status/report
```

The payload is unchanged, `version` included — a collector already reading it needs no other change.

`php bin/console c975l:status:dump` replaces `c975l:status:send --dump`: same JSON, no key and no network needed.

## From `v1.3` to `v1.4`

### The offsite `deleted/` folder is now called `previous/`

`c975l:config:backup:offsite` moves what a mirror would have overwritten or removed into a dated folder at the
destination, and that folder was named after the rclone mechanism filling it rather than after what it holds.
`deleted/` reads as a bin containing only what was removed — a file merely overwritten is in there too — and it
is the folder someone opens on the day a gallery got emptied, so it now says what it is:

```text
<target>/previous/2026-08-05/public/medias/…
```

Nothing to do on a destination that has never had a mirror overwrite anything (the folder is created on the first
one, and its absence is not an error). Where it exists, **rename it once** — left as it is, `deleted/` stops being
written to and stops being purged, so it stays offsite untouched until someone removes it by hand:

```bash
rclone --config rclone.conf moveto <target>/deleted <target>/previous
```

`site-backup-offsite-keep-days` is unchanged and now purges `previous/`.

### `privacy_embed_url` covers every declared platform, not YouTube alone

The filter (and the `video_iframe` block's "Use no-cookie version" checkbox behind it) rewrote YouTube
URLs and left everything else untouched. It now reads `Video\VideoPlatform`, UiBundle's registry, so
**Vimeo and Dailymotion are rewritten too** — to their own canonical embed URL, Vimeo's carrying its
`dnt=1` do-not-track flag. A URL belonging to no declared platform is still left exactly as it was.

Two consequences on stored blocks:

- A `video_iframe` block whose `src` is a Vimeo or Dailymotion URL **is rewritten the next time it is
  saved** with the checkbox on (`BlockVideoNoCookieListener`). Nothing rewrites the ones already stored —
  they go on rendering from the URL they hold.
- **Player parameters on an already-formed embed URL are dropped** by the rewrite (`?autoplay=1`,
  `?start=30`), only the id being read back. This was already true of the `/watch?t=42s` URLs the filter
  was written for. A block relying on such a parameter has to carry it through the block's own form
  instead — or keep its checkbox off, which leaves the URL untouched.
  Two parameters are the exception, being what makes the player play at all rather than an option:
  YouTube's `list` (a playlist, whose video id is the literal `videoseries`) and Vimeo's `h` (the access
  token of an unlisted video). Both are kept through the rewrite.

Adding a platform is now a case in `VideoPlatform`, and the origins its player needs framed are exposed
as a parameter for a site's CSP:

```yaml
# config/packages/nelmio_security.yaml
nelmio_security:
    csp:
        enforce:
            frame-src: ['self', '%c975l_ui.video.embed_origins%']
            # The level 1 fallback, for browsers that don't know frame-src
            child-src: ['self', '%c975l_ui.video.embed_origins%']
```

### A linkable route entry can stand for one row rather than for a screen

`LinkableRouteProviderInterface` returned route names only, so a route taking a parameter
(`/galerie/{category}`) could not be offered as a menu target at all. An entry may now key itself on one
row of the contributing bundle's own data and name what to build its url with — GalleryBundle lists each
of its categories that way:

```php
$routes['gallery_category.' . $category->getId()] = [
    'label' => (string) $category->getTitle(),
    // The row's own title, no key to translate
    'translation_domain' => false,
    // Optional, and shown by the back office's target select alone
    'picker_label' => 'Galerie - ' . $category->getTitle(),
    'route' => 'gallery_category',
    'params' => ['category' => (string) $category->getSlug()],
];
```

**Existing providers keep working as they are**: a key that is a parameter-less route name, with a label
and its domain, is still the common case, and `LinkableRouteRegistry` fills the two new keys in itself.

Two things to know if you read the registry yourself rather than through SiteBundle's menus:

- `get()`/`all()` hand back **normalized** entries — `route`, `params` and `translation_domain` are always
  there. Code translating `$entry['label']` on its own should call `label()` instead, which handles a
  literal label too, or `pickerLabel()` where it is building a list to choose a target from.
- Providers are walked on the **first read** rather than in the constructor, so one listing rows queries
  the database only on the pages that actually read the registry.

## From `v1.2.5` to `v1.3`

**The backup no longer archives `public/` and `private/` whole.** It archives the database and the files
each bundle *declares*, and mirrors the rest instead of tarring it. Rolling nine gigabytes of JPEG into a
monthly `tar.bz2` bought about one percent of compression for an hour of CPU against a one-hour timeout,
and produced an archive whose only use was to be extracted whole. Four things to do per site.

**1. Nothing to install.** `site-backup-offsite-target`, `site-backup-offsite-max-age-hours` and
`site-backup-offsite-keep-days` arrive on their own with `configs.json`; `site-backup-full-interval-months`
is gone and its row can be deleted. `var/BackupDateTimeFile` and `var/BackupFullDateTimeFile` are no longer
read and can go with it. The scheduled `c975l:config:backup` keeps its name, its alias and its slot.

**2. Declare your uploads.** ConfigBundle declares `.env.local`, UiBundle its `medias/site` and `medias/fonts`
folders plus the site-wide graphics at the root of `public/`. Every other folder — a gallery, a shop's
downloadable files, anything of your own on either `public/medias/<bundle>/` or `private/medias/<bundle>/` —
needs a `BackupPathProviderInterface`, in the bundle that owns it or in the app
(see [the readme](ConfigBundle/README.md#what-is-backed-up-and-what-deliberately-isnt)). Check what the
first run publishes:

```bash
php bin/console c975l:config:backup && cat var/backup/manifest.json
```

An upload folder missing from `mirror` is an upload folder nothing is saving.

**3. Choose how the files leave the server.** Set `site-backup-offsite-target` to an rclone remote to push,
or leave it empty and have your existing offsite process call `c975l:config:backup:offsite --ack` when it's
done pulling. Do one or the other: until either happens, every run warns that nothing has ever left the
machine, which is exactly what it should say.

**4. Seed the first mirror by hand.** It transfers everything and takes as long as that takes, and the
Scheduler has a single worker to block:

```bash
php bin/console c975l:config:backup:offsite
```

**If you restore from the archives with scripts of your own, they need changing.** No
`WEBSITE_-_…_-_Complete.tar.bz2` or `…_-_Partial.tar.bz2` is produced any more. The database archives are
untouched; the files split in two — a small dated `FILES_-_…tar.bz2` holding the `archive` paths, and the
mirror, which is restored by copying it back rather than by extracting a complete archive and replaying
every partial over it in order. The archives already on disk stay readable by whatever reads them today.

**Thumbnails are no longer cropped square.** `-thumb.webp` is now generated inset — the whole image, its
longest side capped at `getThumbnailSize()` — instead of outbound-cropped to a square. A portrait no longer
loses its top and bottom to the crop, but a grid that relied on every thumbnail coming out the same square
now gets mixed shapes: the files already on disk stay square, the ones generated from now on don't. If a
template sized its tiles off the file itself, size the tile in CSS instead and let the image fill it:

```css
.thumbnail { aspect-ratio: 1; object-fit: cover; }
```

Nothing regenerates the thumbnails already written; re-uploading a media rewrites its own.

## From `v1.2.3` to `v1.2.4`

**An upload is never enlarged any more.** `VichImageResizeListener` capped the highres derivative at the
original's own width but not the entity's own stored file, so a source narrower than the target width was
blown up to it — a softer, heavier file made of pixels that were never there. On a
`VichMultiSizeImageInterface` entity (GalleryBundle's photos, typically), the effect was worse than
cosmetic: a 800px original stored a 1024px "medium" next to a 800px "highres", the two resolutions
inverted, and a viewer offering to zoom showed something smaller than what it zoomed from.

Nothing to run, but **the fix only applies to what is uploaded from now on**: files already stored keep
the size they were written at. To find out whether a site is affected, compare a stored image with its
own source — or, for a gallery, a photo with its `-highres` sibling:

```bash
# From the app's public/ directory, on any photo of the gallery
identify -format "%f %wx%h\n" medias/gallery/*/*/photo-*.webp | head
```

A "medium" wider than its `-highres` sibling means that photo was upscaled on upload. There is no
regeneration command: the original is gone, and re-deriving from the stored file would upscale it a
second time. Re-upload those photos from their originals if the high resolution matters; leave them
otherwise, they are no worse than they were yesterday.

## From `v1.1.2` to `v1.2`

**`robots.txt`, `humans.txt` and `llms.txt` are generated files now.** `c975l:seo:files:create` writes the three of them into `public/` from the new `seo` config group (see [ConfigBundle's readme](ConfigBundle/README.md#robotstxt-humanstxt-and-llmstxt)). Three things to do once per site.

**1. Carry what your `robots.txt` said into the configs.** The first run replaces the file, keeping a copy at `existingFiles/public/robots.txt.old` — a file this bundle wrote carries a marker, one it didn't is backed up before being overwritten. Your own `Disallow:` lines go into `seo-robots-disallow`, anything else into `seo-robots-extra`; the `Sitemap:` line is derived from `site-url` and needs no config at all. Same for `humans.txt`, whose `From:` and `THANKS` block become `seo-humans-from` and `seo-humans-thanks`.

**2. Stop tracking them in git.** `c975l:scaffold:install` adds the three to the app's `.gitignore`, but a rule never untracks a file git already follows — they are rewritten from this environment's own configs on every deployment, so a committed copy is a merge conflict waiting to happen:

```bash
git rm --cached public/robots.txt public/humans.txt public/llms.txt
```

(`git rm --cached` on a path git doesn't track answers `did not match any files`, which is fine — it means there was nothing to untrack.)

**3. Add the command to your deployment.** Right after the sitemaps, `robots.txt` only declaring the sitemap index once that run has written one:

```diff
 echo "------> Creation des sitemaps";
 ${{ env.PHP_VERSION }} bin/console c975l:sitemaps:create --env=prod;
+echo "------> Creation des fichiers SEO (robots.txt, humans.txt, llms.txt)";
+${{ env.PHP_VERSION }} bin/console c975l:seo:files:create --env=prod;
```

Nothing else is required: the command is also scheduled nightly by `ConfigMaintenanceTaskProvider`, and a "Create the SEO files" tile sits on the dashboard. Until it has run at least once, the health check reports `robots.txt` as missing — which is exactly what it is.

**`seo-robots-block-ai` ships on**, and the generated `robots.txt` blocks the crawlers listed in `seo-robots-ai-crawlers` — never the answer engines, which keep reading the site and citing it back. A config already in the database keeps the value it holds, `c975l:config:load-all` never overwriting one: a site installed before this change stays off until it is switched on from the back-office, or with `c975l:config:set seo-robots-block-ai true`. From there the monthly `ai-crawlers` health check reports what appeared in the community list, with `c975l:seo:crawlers:update` (or its dashboard tile) to merge it in.

A site that hand-wrote its `robots.txt` before `c975l:seo:files:create` existed gets it backed up to `existingFiles/public/robots.txt.old` on the first run, and the generated file starts from the configs alone — **the paths the old file forbade are not read out of it**. Copy them into `seo-robots-disallow` (e.g. `["/*.pdf$"]`) before or after that first run, or the site silently stops forbidding what it used to.

**A site whose `robots.txt` closed everything** (`User-agent: * / Disallow: /` — a private site, an API, a staging environment) is the case to settle *before* the first run, not after: the generated file would otherwise open it to crawlers, and the nightly `ConfigMaintenanceTaskProvider` entry runs the command whether you do or not. Set `seo-robots-private` to `true` first, and the generated file closes the same way it used to.

```bash
php bin/console c975l:config:set seo-robots-private true --env=prod
php bin/console c975l:seo:files:create --env=prod
```

## From `c975l/config-bundle` and `c975l/ui-bundle` to `c975l/core-bundle`

The two packages have been merged into a single one. **The bundles themselves have not changed**: same namespaces, same service ids, same template paths, same translation domains, same `bundles.php` entries.

### What to change

```diff
 "require": {
-    "c975l/config-bundle": "^5",
-    "c975l/ui-bundle": "^1",
+    "c975l/core-bundle": "^1.0"
 }
```

That is the whole migration for a site that only consumes the two bundles. A site whose own `src/` uses `c975L\ConfigBundle\…` or `c975L\UiBundle\…` classes keeps its code untouched — the namespaces are unchanged.

### What you do not have to change

- no PHP `use` statement
- no `@c975LConfig/…` or `@c975LUi/…` template reference
- no translation key
- no `config/bundles.php` entry — both bundles are still registered separately
- no `configs.json` key

### The one dependency that changes

`nelmio/security-bundle` is a real requirement of this package, where `c975l/config-bundle` only suggested it: UiBundle's minimal layout calls `csp_nonce()` on every page it renders. A site that did not have it gets it installed — and registered by its own Flex recipe — with nothing to do. A site that already had it keeps its own configuration.

### If you forget

`c975l/core-bundle` declares `replace` for both old package names, so a satellite bundle still requiring `c975l/config-bundle` or `c975l/ui-bundle` resolves onto this package instead of installing a second copy of the same namespaces.

The replacement is declared at the exact versions this package supersedes (`config-bundle 6.0.0`, `ui-bundle 1.18.0`), not at `*`. An older constraint such as `c975l/config-bundle: ^5` therefore **fails to resolve** rather than silently receiving newer, incompatible code — read what changed in each of them below, and update the constraint.

### The old packages

`c975l/config-bundle` and `c975l/ui-bundle` are abandoned in favour of `c975l/core-bundle`. Their last published versions (`v5.17.1` and `v1.17.0`) remain installable forever; they simply receive no further releases.

---

## What changed inside the two bundles

Everything below was written as `config-bundle 6.0.0` and `ui-bundle 1.18.0`. Neither was ever published: they ship as this package's first release, and this is where their migration notes live from now on. Each bundle's own `UPGRADE.md` stops at its last published version — [ConfigBundle](ConfigBundle/UPGRADE.md) at `v5.17.1`, [UiBundle](UiBundle/UPGRADE.md) at `v1.17.0`.

### ConfigBundle

**A c975L bundle is located through the kernel now, not through `vendor/c975l/*`.** Four services guessed a bundle's directory from its Composer package name — and this package ships two bundles one directory below that guess, so `c975l:config:load-all` loaded nothing, `c975l:scaffold:install` copied nothing, `c975l:config:check-importmap` reported clean, and `c975l:deprecations:check` blamed nobody. They all ask `Service\BundleLocator` now, which reads `%kernel.bundles_metadata%` and keeps the `c975L\` namespaces. **Nothing to run**, with one consequence worth knowing: only the bundles **registered in `config/bundles.php`** are discovered, where the glob read anything sitting in `vendor/`. A bundle installed but not registered contributes nothing to the application anyway — three cases meet that description: one disabled for a while, one registered for `dev` only (`kernel.bundles_metadata` holds the current environment's bundles, no others), and one pulled in as another bundle's dependency and never enabled.

Where that matters is `c975l:config:prune` and its "Obsolete configs" page, the only two things here that delete: an entry declared by such a bundle is no longer seen as declared, and would have looked like an orphan to delete. Both now tell that case apart — they read Composer's own installed-package registry for it — and report those entries separately, never offering them for deletion. **If one of your entries shows up in that list, register its bundle rather than delete the row**: the value you typed in is still under it.

**`ImportmapProviderInterface::get*ImportmapEntries()` returns a path relative to your own bundle.** `ImportmapRegistry` prefixes it with wherever that bundle really sits, so no bundle spells out its place under `vendor/` — the very assumption this merge broke, and which would break again the next time two bundles ship together. A provider the application itself ships is left untouched: its paths are the project root's own, exactly as they appear in `importmap.php`.

```diff
 '@c975l/my-bundle/controllers-admin.js' => [
-    'path' => './vendor/c975l/my-bundle/assets/controllers-admin.js',
+    'path' => 'assets/controllers-admin.js',
     'entrypoint' => true,
 ],
```

In this ecosystem that means `c975l/site-bundle`, `c975l/gallery-bundle` and `c975l/social-bundle`, five entries between them. A satellite left unchanged writes a path prefixed twice into `importmap.php`, which AssetMapper cannot resolve — so update it in the same release that bumps its `c975l/core-bundle` requirement.

**Redirects, the site-wide health checks and the content-quality machinery moved here from SiteBundle.** None of them needed a Page: a url that changed needs a redirect whether it was a page's or a product's, a TLS certificate belongs to the host, and a shop's own urls deserve the same content checks a page gets. Namespace for namespace:

| Was, in SiteBundle | Now |
| --- | --- |
| `Entity\Redirect`, `Repository\RedirectRepository` | `c975L\ConfigBundle\*` (table `site_redirect` unchanged) |
| `EventSubscriber\RedirectSubscriber` | `c975L\ConfigBundle\EventSubscriber\RedirectSubscriber` |
| `Controller\Management\RedirectCrudController` | `c975L\ConfigBundle\Controller\Management\RedirectCrudController` |
| `Management\Redirect{Export,Import}Provider`, `RedirectChainHealthCheckProvider` | `c975L\ConfigBundle\Management\*` |
| `Management\{SslCertificate,SecurityHeaders,SeoFiles}HealthCheckProvider` | `c975L\ConfigBundle\Management\*` |
| `Service\{SslCertificate,SecurityHeaders,SeoFiles}Client` | `c975L\ConfigBundle\Service\*` |
| `Management\ContentQualityAnalyzer`, `Service\ContentQualityClient` | `c975L\ConfigBundle\*` |
| `Management\DeclaredUrlsHealthCheckProvider`, `DeclaredUrlsHealthCheckPass` | `c975L\ConfigBundle\*` |
| `Service\PageExistenceChecker` | `c975L\ConfigBundle\Service\UrlStatusChecker` |
| `Twig\CopyrightExtension` (`site_copyright()`) | `c975L\ConfigBundle\Twig\CopyrightExtension` |
| `Service\Security\SessionNonceGenerator` | `c975L\ConfigBundle\Security\SessionNonceGenerator` |

**Nothing to run**: same table, same route names, same config slugs (`site-author` and `site-first-online-date` are declared here now, matched on their existing `site_config` row), same `site_copyright()` Twig function.

Three new contracts come with it:

- **`Service\SiteUrlResolver`** — `siteRoot()` returns the one spelling of the site root (`https://example.com/`) every site-wide check groups its dashboard row under. SiteBundle's `PagePublicUrlResolver::resolveSiteRoot()` is gone; its home Page resolves to this exact string, so a site with pages and one without land on the same row.
- **`Management\ContentOffenceLocatorInterface`** (+ `ContentOffenceLocatorRegistry`) — how a bundle turns an offence the analyzer found (an image with no alt text, a broken link) back into a link to the screen that fixes it. SiteBundle registers `PageContentOffenceLocator` for its blocks; implement it and your service is auto-tagged. Without one the offence is still reported, just unlinked.
- **`Management\SelfCheckedSitemapProviderInterface`** — a `SitemapProviderInterface` implementing it gets no generic `urls-<name>` check built on top of it, having one of its own. SiteBundle's `SitePageSitemapProvider` uses it; `DeclaredUrlsHealthCheckPass` no longer names any class from another bundle.

**`security-headers` reads the site root instead of the home Page**, so it runs on a site with no pages at all. Its row label is `null` rather than the page title; same url, same dashboard row.

**`nelmio/security-bundle` is a `suggest` of this bundle now.** `SessionNonceGenerator` keeps a CSP nonce stable across a Turbo visit; it is registered only when the interface exists (`config/services_nelmio.yaml`), so an app without that bundle is unaffected.

**`HealthCheckErrorRow` replaces SiteBundle's `HealthCheckErrorRowTrait`.** The "the check itself blew up" row (network/API failure rather than a check result) is what every health check calling something over the network has to build, so it belongs next to `HealthCheckResult` and `HealthCheckProviderInterface`. Two changes on the way: it is a static class rather than a trait (a trait shared across bundles is only ever analysed against the users of its own package), and the translation domain — hardcoded to `site` — is a parameter, the summary being the calling bundle's own wording:

```diff
-$this->errorRow($url, $label, 'label.my_check_failed', $e->getMessage());
+HealthCheckErrorRow::build($this->translator, 'my-domain', $url, $label, 'label.my_check_failed', $e->getMessage());
```

**`Twig\CanonicalUrlExtension` moved here from SiteBundle.** `canonical_url()` builds the canonical url of the page being rendered from `site-url` and the current path, stripping the query string and normalizing the trailing slash — every bundle serving urls of its own needs one, not just the one serving Pages. Same function name, same behaviour.

**`url-terms-of-use` is declared here now.** SiteBundle, ShopBundle and PaymentBundle each shipped an identical declaration of it, and `c975L\PaymentBundle\Form\PaymentFormFactory` — which requires neither Site nor Shop — is what reads it. One declaration, at the ancestor the three have in common. Same slug, same `legal` group, **nothing to run**.

**The nine legal identity keys are declared here now.** `site-name`, `site-director` and `site-contact-email` already were; `site-owner`, `site-producer`, `site-hosting-provider`, `site-dpo`, `site-director-location` and `site-contact-phone` join them, from SiteBundle. UiBundle's legal models print all nine (see its own section below), and a site running a shop without page management had no way to fill six of them. Same slugs, same `legal` group, same severities, **nothing to run** — only the bundle declaring them changes.

**The email configs every bundle sends through moved here.** `c975L\UiBundle\Service\EmailService` resolves its From/To/Reply-To from `email-from`/`email-to`/`email-reply-to` and their `-name` counterparts — six keys, of which only `email-from` was declared here (and declared a second, identical time by SiteBundle). The other five lived in SiteBundle alone, so an app running Config + Ui + a satellite bundle threw `Missing email parameter(s)` on its first send, this bundle's own account-confirmation email included. All six are declared here now, and SiteBundle's duplicate `email-from` is gone. **Nothing to run**: the slugs, groups and severities are unchanged, so an existing site's rows are matched as they are.

`site-name`, `site-contact-email`, `site-director`, `site-made-by-logo` and `site-made-by-url` moved for the same reason — this bundle's `DashboardController`, `MenuProvider`, `ConfigEssentialActionProvider` and `DeploymentHealthCheckProvider` all read them, and a back-office with no title is not a site-content problem. The five `email-text-*` keys stay in SiteBundle: they are the copy of its own branded email layout.

**Sending an email from a satellite bundle no longer needs SiteBundle at all.** The whole chain is Config + Ui: seed the template with `FormSeeder::ensureEmailTemplate()`, compose it with `EmailTemplateRenderer::renderNamed()`, hand the result to `EmailService::send()` as `html:`. The wrapper comes from whichever `EmailLayoutProviderInterface` is registered — SiteBundle's branded layout when installed, UiBundle's plain shell otherwise — and the addresses from the six configs above. `EmailVerifier` is the worked example.

**The account layer moved here from SiteBundle.** Every satellite bundle (Shop, Book, Gallery, Crowdfunding, Payment, Social) requires this bundle and UiBundle, none requires SiteBundle — yet all of them relate their entities to `Contract\UserInterface`, whose only implementation, back-office and registration flow lived in SiteBundle. An app running Config + Ui + a satellite bundle therefore had accounts it could neither create nor manage. What moved, namespace for namespace:

| Was | Is now |
| --- | --- |
| `c975L\SiteBundle\Controller\Management\UserCrudController` | `c975L\ConfigBundle\Controller\Management\UserCrudController` |
| `c975L\SiteBundle\Security\Voter\UserManagementVoter` | `c975L\ConfigBundle\Security\Voter\UserManagementVoter` |
| `c975L\SiteBundle\Service\UserRegistrar` | `c975L\ConfigBundle\Service\UserRegistrar` |
| `c975L\SiteBundle\Service\EmailVerifier` | `c975L\ConfigBundle\Service\EmailVerifier` |
| `c975L\SiteBundle\Service\PasswordResetter` | `c975L\ConfigBundle\Service\PasswordResetter` |

The `user-roles-available` config, the `label.users`/`label.roles`/`label.info_user*` translations and the "Users" menu entry moved with them; the entry is now contributed by this bundle's own `MenuProvider`. **Nothing to run**: `site_user` is the app's own table, untouched, and both the config row and the translation keys keep their exact names.

**Re-scaffold the account files.** `App\Entity\User`, `App\Entity\ResetPasswordRequest`, their repositories, `App\Security\UserChecker`, `App\Form\ChangePasswordFormType`, the three controllers (`Security`, `Registration`, `ResetPassword`), the two `FormAction` services, `templates/security/login.html.twig`, `templates/reset_password/reset.html.twig` and the `validators` catalog are shipped by this bundle's scaffold now instead of SiteBundle's. They keep their exact paths in your app, so this is a re-scaffold, not a move:

```bash
php bin/console c975l:scaffold:install --dry-run
php bin/console c975l:scaffold:install
```

Your own copies land in `existingFiles/*.old`. Read them back if you had edited any — three of them changed behaviour on the way:

- **`RegistrationController` and `ResetPasswordController` redirect to `app_login`.** They used to resolve the SiteBundle `Page` carrying the matching `form` Block and fall back on `page_home`, which a Config-only app has neither of. Every outcome now lands on the login form, the one route this scaffold owns itself — the visitor isn't authenticated yet at any of those points, and logging in is where the flow was heading.
- **`login.html.twig` calls UiBundle's `form_url()`** instead of SiteBundle's `site_page_for_form_block()`. Same result on a site running SiteBundle (the real Page with its admin-editable per-locale slug, through the new `FormPageUrlProviderInterface`), the bare `ui_form_submit` route elsewhere. Both it and `reset.html.twig` extend `templates/layout.html.twig`, the name every c975L app already uses for its own shell — the error pages extend it too.
- **`templates/layout.html.twig` is scaffolded here now**, SiteBundle's scaffold no longer shipping it (nor the `base.html.twig` that only existed to alias it). One file for both worlds, since Twig takes the first template of the list that exists:

  ```twig
  {% extends ['@c975LSite/layout.html.twig', '@c975LUi/layout.html.twig'] %}
  ```

  A site running SiteBundle keeps its full layout — header, footer, navigation, SEO, theme — exactly as before; an app without it falls back on UiBundle's new minimal shell (stylesheets, importmap, flashes, `content` block). Adding or removing SiteBundle changes nothing in your app, and the file stays yours to replace outright with your own markup. `c975l:scaffold:install` will back your current one up to `existingFiles/` and hand you this one: unless you had put real markup in it, take the new version. **`templates/base.html.twig` becomes an orphan** — delete it once nothing extends it.
- **`ResetPasswordRequestFormAction` renders the `password_reset` EmailTemplate directly**, rather than the `@c975LSite/emails/reset_password_email.html.twig` file that no longer exists.

**The registration and reset-password emails are composed from their EmailTemplate, not from a Twig file.** `EmailVerifier::sendEmailConfirmation()` lost its `$template` argument and `UserRegistrar::register()` with it; both now render the admin-editable `account_validation` template through `EmailTemplateRenderer::renderNamed()`, wrapped by whichever bundle registers an `EmailLayoutProviderInterface` — SiteBundle's branded layout when it is installed, UiBundle's plain fallback otherwise. **Update your calls** if you drive either service yourself:

```diff
-$userRegistrar->register($user, $plainPassword, 'app_verify_email', $subject, '@c975LSite/emails/confirmation_email.html.twig', $email);
+$userRegistrar->register($user, $plainPassword, 'app_verify_email', $subject, $email);
```

Both return `false` without sending when the named template has been renamed or deleted from the back-office, an empty email being worse than none.

**`register` and `reset_password_request` are seeded by `UserFormSeeder` now**, not by SiteBundle's `DefaultPagesImporter` — which keeps seeding the Pages that carry them, and delegates. Idempotent as before, so an existing site's Forms and EmailTemplates are left exactly as they are.

**Added `c975l:config:user-create`**, an interactive equivalent of the account step of `c975l:site:create` for an app that has no site foundation to run that wizard on. It creates the account through the new `AdminUserCreator` (which `c975l:site:create` also calls now, so the two can't drift) and seeds the account Forms around it.

**The scaffold installer moved here too.** `c975L\SiteBundle\Service\ScaffoldInstaller` and `c975l:scaffold:install` are `c975L\ConfigBundle\Service\ScaffoldInstaller` and the same command — the tool installing every bundle's `scaffold/` has no reason to live in one of them. Same command name, same behaviour, nothing to run.

**The failed-Messenger screen, the table export and their two shortcuts moved here.** `MessengerFailedMessageService`, `MessengerAlertProvider`, `MessengerFailedController`, `SingleEnvelopeReceiver`, `MessengerCleanupCommand` and `ExportTablesCommand` are `c975L\ConfigBundle\*` now — cross-cutting infrastructure any bundle queueing a message needs, not site content. Three renames follow:

| Was | Is now |
| --- | --- |
| `c975l:site:messenger-cleanup` | `c975l:config:messenger-cleanup` |
| `c975l:site:export-tables` | `c975l:config:export-tables` |
| `management_site_messenger_failed*` routes | `management_config_messenger_failed*` |

The cleanup command is scheduled through `MaintenanceTaskProviderInterface`, so **nothing to change in a crontab** — the schedule resolves the new name by itself. The `site-messenger-cleanup-mailto` and `site-messenger-cleanup-retention-days` configs keep their slugs. The "Export tables" and "Enable/disable registration" dashboard shortcuts are contributed by `ConfigShortcutProvider` now.

**No Messenger configuration is required for any of it**: listing, purging and deleting go through Doctrine. `MessengerFailedMessageService`'s `$failureReceiver` is optional (`@?messenger.transport.failed`), so an app without `framework.messenger.failure_transport` still compiles its container — it just can't replay a failed message, `retry()` reporting it as not found. Only relevant if you instantiate the service yourself: that argument is nullable now.

**The `deployment` health check moved here**, along with `DeploymentClient` — it only ever reads `site-url` and probes the host over HTTP, which is this bundle's territory. Its `ssl-certificate` and `security-headers` neighbours stay in SiteBundle: both resolve a real `Page` to probe.

**The scaffolded `App\Scheduler\MaintenanceSchedule` is shipped by this bundle now**, SiteBundle's scaffold no longer carrying it — every maintenance task it runs is declared here. Same file, same path, so `c975l:scaffold:install` reports it as already up to date.

**`ManagementAuthenticationListener` is removed — add an `access_control` rule for `/management`.** The listener threw an `InsufficientAuthenticationException` on any `/management` request without an authenticated user, so that visitors landed on the login form rather than on a 403. It read the token from a `kernel.request` listener at priority 7, on the assumption that the firewall (priority 8) had already resolved it — which only holds when the firewall is *not* lazy. On the `lazy: true` firewall the Symfony skeleton ships, the token is resolved only when something first reads it, so `Security::getUser()` returned `null` even for a fully authenticated admin, and every back-office request was redirected to the login page.

Declare the rule instead:

```yaml
# config/packages/security.yaml
security:
    access_control:
        - { path: ^/management, roles: IS_AUTHENTICATED_FULLY }
```

Behaviour is unchanged: an anonymous visitor is still redirected to your login form, and an authenticated user without the `site-role-admin` role still gets a 403 from the controllers' `denyAccessUnlessGranted()`. Nothing else to do — no code of yours referenced the listener, which was registered through its own `#[AsEventListener]` attribute.

Note that the redirect survives even without the rule: an anonymous visitor reaching the dashboard gets an `AccessDeniedException` from the controller, and Symfony's security `ExceptionListener` turns it into the same redirect to the login form, since the token isn't fully fledged. The rule is what stops the request before the controller runs, and what keeps a lazy firewall from deferring the token past the point where the back-office needs it.

**The bundle now requires PHP 8.4 and Symfony 8.** It used to declare `"php": ">=8.0"` and `"symfony/*": "*"`, which described nothing: the code has needed PHP 8.1 since its first promoted `readonly` property, and an unbound `*` let Composer resolve Symfony against whatever PHP the application ran on - so an application on PHP 8.2 silently got Symfony 7 with a bundle only ever tested against Symfony 8. The requirements now say what is actually built and tested: `"php": ">=8.4"` and `"symfony/*": "^8.0"`.

If your application is still on Symfony 7, stay on the previous release until you migrate - `composer update c975l/config-bundle` will simply refuse to move rather than break anything. Nothing in the bundle's own code changes with it: no new syntax, no removed method.

**Your `App\Entity\User` must now implement `c975L\ConfigBundle\Contract\UserInterface`.** `Config::$user` was typed `App\Entity\User`, a class that lives in app-space and that a standalone bundle checkout cannot reference; it is now typed against this new interface, which `c975LConfigBundle::prependExtension()` maps back onto `App\Entity\User` through Doctrine's `resolve_target_entities` - so there is nothing to declare in your app's configuration, but the PHP property type rejects a user entity that doesn't implement the interface (`TypeError` on hydration, and on saving a config from the back-office):

```php
// src/Entity/User.php
use c975L\ConfigBundle\Contract\UserInterface;

class User implements UserInterface
{
    // ...
}
```

The interface extends `Symfony\Component\Security\Core\User\UserInterface` (which your `User` already implements) and adds `getId(): int|string|null` - satisfied by the getter Doctrine entities carry anyway, whether the identifier is an auto-increment integer or a uuid. Nothing else changes: no migration, the column and the join stay identical.

**`ThemePresetProviderInterface` and `ThemePresetRegistry` are removed**, along with the `c975l.theme_preset_provider` tag. The admin action applying a preset had already been removed (see the note below), leaving the interface with no consumer of its own; a site now carries one theme it owns outright rather than a catalog to switch between. Delete any provider of yours implementing it - nothing needs to replace it: a site's design tokens live in its own `assets/styles/themes/theme.css` (see `c975l/site-bundle`'s readme).

**New required Composer dependency: `symfony/messenger`**, and the **"Run health check now" button no longer runs the check in your request** - it dispatches one `RunCommandMessage` per registered kind (`c975l:health-check:run --kind=…`, the command the scheduler already runs) and returns immediately. A single provider can hold thousands of urls (`c975l/site-bundle`'s `DeclaredUrlsHealthCheckProvider` declares one per photo of a gallery), and a run that times out mid-way persists nothing at all. To actually get the asynchronous behaviour, route the message and consume the transport:

```yaml
# config/packages/messenger.yaml
framework:
    messenger:
        routing:
            Symfony\Component\Console\Messenger\RunCommandMessage: async
```

```bash
php bin/console messenger:consume async scheduler_site
```

Without the routing, Messenger handles the message synchronously and the button blocks the request exactly as before - nothing breaks, it just gains nothing. `HealthCheckController`'s constructor gained a `MessageBusInterface` argument (autowired, only relevant if you extend or instantiate it yourself), and the `flash.health_check_run_success` translation is replaced by `flash.health_check_queued` - override it again if you had overridden the old one.

The new `HealthCheckAlertProvider` raises a dashboard alert when the last run left errors (danger) or warnings only (warning), with the date of that run - which is what tells you a queued run is done. It's auto-registered like any `AlertProviderInterface`, nothing to wire; it stays silent while nothing has been checked or nothing is left to fix.

**New required Composer dependency: `symfony/ux-chartjs`** (pulled in for the Health check page's trend chart, see `HealthCheckTrendChartBuilder`). Unlike the other notes below, this one breaks the container at *compile* time, not just a missing feature - `composer update symfony/ux-chartjs` (or `composer update c975l/config-bundle`) in your app right after upgrading, so `Symfony\UX\Chartjs\Builder\ChartBuilderInterface` actually exists for autowiring. If Symfony Flex is active in your app it should also register `ChartjsBundle` in `config/bundles.php` and add its own `importmap.php`/`chart.js` entries automatically; if it doesn't (recipe declined, or an app not using Flex), add `Symfony\UX\Chartjs\ChartjsBundle::class => ['all' => true]` there by hand.

Added the `HealthCheckResult` entity (`site_health_check_result` table, see the new "Health check" dashboard page): run `php bin/console doctrine:migrations:diff && php bin/console doctrine:migrations:migrate`.

Added a "Guided tour" button on `/management`, highlighting menu items that declare a `description` (see `MenuProviderInterface`) - it's ConfigBundle's first bundle-shipped admin JS, so it needs the same one-time `importmap.php` entry as `c975l/ui-bundle`'s own `admin.js` (see the README's [JS assets loaded on the dashboard](README.md#js-assets-loaded-on-the-dashboard) section):

```php
'@c975l/config-bundle/controllers-admin.js' => [
    'path' => './vendor/c975l/config-bundle/assets/controllers-admin.js',
    'entrypoint' => true,
],
```

Without it, `/management` still works exactly as before - the button just doesn't render (`OnboardingStepBuilder::getSteps()` still runs, but no bundle contributes a `description` yet unless you add one, see the README).

`ConfigCrudController`'s constructor gained two arguments, `ConfigRepository` and `EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator` (both autowired, nothing to configure) — only relevant if your app extends or manually instantiates this controller.

The Config list's EasyAdmin index is no longer a single flat table listing every group's entries together - it now shows a "pick a group" screen first (one row per distinct group, with its entry count), then the familiar grid filtered to that group (`?group=...`). Nothing to migrate: existing config rows work as-is, this only changes the admin UX. The EasyAdmin "group" filter is removed from the grid (redundant with the new screen); if you relied on it (e.g. a saved/bookmarked filtered URL using EasyAdmin's own `filters[group][...]` query format), switch to the plain `?group=<slug>` query param instead. If you link directly to the CRUD's index (bypassing the dashboard menu), append `?group=<slug>` to land straight on a given group's grid instead of the group picker.

**`ThemeCrudController` and its "Theme" dashboard menu entry are removed.** It existed to keep the `theme` group's CSS-variable entries out of the general Config list before that list could be filtered by group - now that Config's own "pick a group" screen does exactly that, the dedicated page is redundant. Theme entries (colors, fonts, light/dark mode) are edited from **Config → theme** like any other group. Concretely:

- `/management/theme` (and any bookmarked link to it) is gone - link to Config's `theme` group instead (`?group=theme` on the Config CRUD's index route).
- **Permission changed**: theme entries were viewable/preset-applicable at `site-role-editor` and hand-editable at `ROLE_SUPER_ADMIN`; they're now gated like every other Config entry, at `site-role-admin` for both viewing and editing. A site relying on an editor-level role to manage theme colors/fonts must grant it `site-role-admin` instead (or wait for the Presets UI's eventual rework, see below).
- The "Presets" admin action (apply a vetted preset in one click) and its `applyPreset` route are removed - it was already hidden pending a rework (`// $actions->add(Crud::PAGE_INDEX, $presetsGroup);` was commented out) and had no working entry point. Both `ThemePresetProviderInterface` and `ThemePresetRegistry` have since been removed too - see the note at the top of this file.
- `label.theme` (the removed page's title) is unused but still translated - harmless, not removed.
- If your app extended `ThemeCrudController` or linked to it directly (custom dashboard menu override, etc.), update accordingly - there is no replacement class, `ConfigCrudController` handles every group generically.

### UiBundle

**This bundle now declares the `ui_form` rate limiter itself.** `FormController` takes it as `@?limiter.ui_form`, and a `Form` built in the back office has no dedicated service of its own to bind a named limiter to — so a site that never declared `ui_form` served **every public Form with no rate limiting at all**, registration and password reset included, and nothing said so. That default is prepended here from now on: `sliding_window`, 5 attempts per 10 minutes.

**`symfony/rate-limiter` moves from `require-dev` to `require`** for the same reason: the prepended limiter is worth nothing without the component, and leaving it to each site is what made the protection optional in the first place. Composer pulls it in on update, nothing to install by hand.

**Nothing to run.** A site declaring its own `ui_form` keeps deciding, its `config/packages/rate_limiter.yaml` being merged over the prepended default.

**Check yours for a dead limiter**, though: sites predating the generic Form mechanism declared `registration` and `reset_password`, which the scaffold controllers consumed by name. Those controllers are gone — if your `rate_limiter.yaml` still lists those two and nothing else, they limit nothing, and your forms were running unprotected until this release. Delete them once the site is on this package:

```diff
 framework:
     rate_limiter:
-        registration:
-            policy: sliding_window
-            limit: 5
-            interval: '10 minutes'
-        reset_password:
-            policy: sliding_window
-            limit: 5
-            interval: '10 minutes'
```

Do this **after** migrating, not before: on a site still running the old scaffold controllers, those two limiters are the ones actually in use.

**The theme, the site graphics and the cookie banner moved here from SiteBundle.** All three are what a site cannot go live without, and none of them had anything to do with having pages: an app running Config + Ui plus a shop compiled no theme at all (so every `--c975l-*` token this bundle's CSS reads was missing), had no screen to upload a favicon from, and shipped no GDPR banner.

| Was, in SiteBundle | Now |
| --- | --- |
| `Listener\ThemeVariablesCssListener` | `c975L\UiBundle\Listener\ThemeVariablesCssListener` |
| `Twig\ThemeVariablesExtension` (`theme_variables_css()`) | `c975L\UiBundle\Twig\ThemeVariablesExtension` |
| the ten `theme-*` configs | declared here |
| `Controller\Management\SiteGraphicCrudController` | `c975L\UiBundle\Controller\Management\SiteGraphicCrudController` |
| `Management\SiteGraphic{Alert,Export,Import}Provider` | `c975L\UiBundle\Management\*` |
| `Form\OgImageType` | `c975L\UiBundle\Form\OgImageType` |
| `templates/components/General/CookieConsent.html.twig` | `<twig:c975LUi:Cookie:Consent />` |
| `site-enable-cookie-consent`, `url-cookies-policy` | declared here |
| `Management\SvgFontsHealthCheckProvider` | `c975L\UiBundle\Management\SvgFontsHealthCheckProvider` |

**Nothing to run** — same slugs, same `Media` roles, same `theme_variables_css()`/`site_media()` function names, same generated `bundles/build/site-theme.css`. Four things worth knowing:

- **`bundles/build/site-theme.css` is contributed by `Service\ThemeVariablesStylesheetProvider`**, tagged at priority `0`: after every bundle's compiled defaults (100) and before the app's own `assets/styles/themes/*.css` (auto-tagged at -100). It used to ride along in SiteBundle's own provider, where its position relative to this bundle's sheets was luck rather than intent.
- **The cookie banner carries its own `site-enable-cookie-consent` guard.** A layout renders `<twig:c975LUi:Cookie:Consent />` unconditionally; drop the surrounding `{% if %}` if you had one.
- **The library files moved with it**: `bundles/c975lui/css/cookieconsent.css` and `bundles/c975lui/js/cookieconsent.umd.js` (were `c975lsite`). The Stimulus controller is registered lazily, so it only loads on a page that actually renders the banner.
- **The keys moved domain too**: the site-graphic ones (`label.favicon`, `label.logo`, `label.site_graphic*`, `label.role`…) and the cookie ones (`text.cookies_banner`, `label.cookies_*`) are in `ui` now, the `theme-*` labels in this bundle's `site_config`. Move any app-level override accordingly.

**`templates/layout.html.twig` is no longer a bare shell.** It now renders the theme mode, the site graphics (favicon, apple-touch icon, og:image, logo), the share tags, the canonical link, the robots meta, the font preloads and the cookie banner — the minimum a site running without SiteBundle has to serve. Its blocks (`head`, `meta`, `title`, `fontPreload`, `stylesheets`, `javascripts`, `importmap`, `body`, `flashes`, `content`) mirror SiteBundle's, so a template written against one extends the other unchanged.

**`EmailSendRequest` gained `bcc` and `wrapLayout`, and `EmailService` an `EmailLayoutRegistry` argument.** Both exist so a bundle can ship the *body* of its email and nothing else, the layout staying in one place:

```php
$emailService->send(new EmailSendRequest(
    subject: $subject,
    context: ['basket' => $basket],
    template: '@c975LPayment/emails/confirm_order.html.twig',  // the body alone, no {% extends %}
    wrapLayout: true,
    to: $basket->getEmail(),
    bcc: $shopArchiveAddress,
));
```

`wrapLayout: true` renders the template and wraps the result through whichever `EmailLayoutProviderInterface` is registered — SiteBundle's branded layout when installed, the bare body otherwise. It is the path for **structured** email content (a basket recap, a ticket list) that an `EmailTemplate` cannot express: block substitution is literal, with no loop, and a customer never edits a table of order lines anyway. Editable prose keeps going through `EmailTemplate`/`renderNamed()`.

`bcc` is a real blind copy, distinct from `copyToEmail` which sends a **second**, separate message with its own Reply-To stripped.

**Update your instantiation** of `EmailService` if you build it by hand rather than through the container — the registry is its fourth argument now.

**Nine shared pieces moved out of SiteBundle.** None of them had anything to do with the notion of a site, and several were being hand-duplicated by bundles that require this one and not SiteBundle. What lands here:

| Was in SiteBundle | Is now |
| --- | --- |
| `Form\VichImageOptions` | `c975L\UiBundle\Form\VichImageOptions` |
| `Controller\Management\Trait\UniqueSlugTrait` | `c975L\UiBundle\Service\UniqueSlug` (static) |
| `Controller\Management\Trait\BlockMoveRowAttrTrait` | `c975L\UiBundle\Service\BlockMoveRowAttrBuilder` (service) |
| `Management\BlockFocusUrlTrait` | `c975L\UiBundle\Service\BlockFocusUrl` (static) |
| `Listener\AbstractBlockCacheInvalidationListener` | `c975L\UiBundle\Listener\AbstractBlockCacheInvalidationListener` |
| `Management\BlockDataExporter` / `BlockDataImporter` | `c975L\UiBundle\Management\*` |
| `Controller\DownloadController` | `c975L\UiBundle\Controller\DownloadController` |

The three traits became classes: a trait shared across bundles is only ever analysed against the users living in the same package, so its callers' own properties read nowhere else look dead to PHPStan. `BlockMoveRowAttrBuilder` is a service rather than a static class because it needs a url generator, a CSRF token manager and a translator — which the trait used to borrow from whichever controller used it.

**`BlockDataImporter` no longer knows SiteBundle.** It used to take `DefaultPagesImporter` to backfill the Form/EmailTemplate a `form`-kind Block points at. It now asks `FormBlockDependencyRegistry`, and **every** provider answers in turn — SiteBundle owns `contact`, ConfigBundle owns `register`/`reset_password_request`, and a satellite can own its own. Implement `Contract\FormBlockDependencyProviderInterface` to join in; auto-discovered, nothing to tag.

**`DownloadController` was moved, not merged.** `PrivateFileResponseFactory` serves the digital items bought through ShopBundle/CrowdfundingBundle, from outside `public/` and behind its own access checks; this controller only puts a `Content-Disposition: attachment` on a file the web server already serves. Two different jobs, both here now, still separate.

**Eight config labels were translated nowhere.** `label.ai_assistant_*` (seven keys) and `label.block_showcase_url` had their `description.*` counterpart in `site_config.*.xlf` but no `label.*` entry, so those rows showed the raw key in the back-office. Added in the three locales.

**`site-form-delay` and `site-form-gdpr` moved here from SiteBundle.** This bundle's `FormBotProtection` and `FormSubmissionType` are what read them, and both already fell back to a hardcoded default when SiteBundle wasn't installed — so a Config + Ui + satellite app had a working anti-spam delay and consent checkbox, just no way to configure either. Same slugs, same group, **nothing to run**.

**The legal models moved here from SiteBundle**, along with the `legal_model` block, its customization screen and its drift health check. A site running this bundle with a shop, a book catalogue or a gallery but no page management still owes its visitors a privacy policy — and nothing in a legal document is about pages. The 18 templates are reached at `@c975LUi/models/{country}/{model}.{locale}.html.twig`, the screen at `management_ui_legal_models`, and every `label.legal_*` key moved to the `ui` domain. Blocks keep their kind and their whole `data`, so **nothing to run**; see `c975l/site-bundle`'s UPGRADE for the full before/after table. The two configs those models read on their own, `site-other-copyright` and `site-other-cookies`, are declared here now — same slugs, same `legal` group.

Two things are new around it:

- **`Contract\BlockLocationProviderInterface`** — implement it (auto-discovered, no tag) and return `['label' => …, 'url' => …, 'published' => …]` keyed by `Block::$id` for the blocks your bundle owns. That is what fills the "Legal models" screen's first column and gives the drift check the public url it tests. Not implementing it means those screens list the blocks with no location, which is what an app with no page management gets.
- **`Service\LegalModelEditUrl::build()`** — call it first in your own `BlockEditUrlProviderInterface`, before falling back on `BlockFocusUrl`: a `legal_model` block is edited on its own screen, not on its row in your form. It answers `null` for everything else.

**`twig/intl-extra` is a new requirement**, the four dated models formatting their "latest update" with `format_datetime()`. Composer pulls it in on its own.

**Fonts moved here from SiteBundle.** This bundle already owned `FontProviderInterface`, `FontRegistry` and `FontChoiceType`, and its blocks are what pick a font — the entity and its back-office were the only half living elsewhere. `Entity\Font`, `FontRepository`, `FontCrudController`, `FontBulkImportController`, `FontService`, `FontFilenameParser`, `FontCssListener`, `FontPreloadExtension`, `Font{Export,Import}Provider` and the four `font_*` templates are `c975L\UiBundle\*` now, and the `label.fonts`/`label.font_*`/`flash.font_*` translations moved to the `ui` domain with them. The `site_font` table and the compiled `bundles/build/site-fonts-uploaded.css` are untouched, so **nothing to run**.

**This bundle declares its own menu entries now.** "Media library", "Forms", "Email templates" and "Fonts" were contributed by SiteBundle's `MenuProvider` on this bundle's behalf, so an app running Config + Ui + a satellite bundle had none of those four screens in its back-office. They come from `c975L\UiBundle\Management\MenuProvider` from now on. Entries are sorted by translated label at merge time, so the sidebar is unchanged on a site running SiteBundle.

**Five generic Twig helpers moved here from SiteBundle**: `nl2br` (overriding Twig's own so it emits `<br>` and not `<br />`), `linkify`, `route_exists`, `template_exists` and `asset_exists`. Same names, same behaviour. `asset_exists` was already being called from BookBundle templates, which require this bundle and not SiteBundle — those calls only worked when a site happened to install both.

**`EmailTemplateRenderer` gained an `EmailTemplateRepository` argument** and a `renderNamed()` method: the full standalone document for a template designated by its name rather than held as an entity, which is what a bundle sending a transactional email has. It returns `null` when no template carries that name, so the caller decides what a missing template means. **Update your instantiation** if you build the service by hand rather than through the container.

**Added `Service\FormSeeder`**, the persistence half of what SiteBundle's `DefaultPagesImporter` used to do alone: `ensureForm()` and `ensureEmailTemplate()`, idempotent and backfilling, so each bundle only carries its own field and block definitions. SiteBundle keeps `contact`, ConfigBundle takes `register` and `reset_password_request`.

**Added `FormPageUrlProviderInterface` + `FormPageUrlRegistry` + the `form_url()` Twig function**, answering "where is this named Form really reachable on the front end": the richer page a bundle contributes (SiteBundle's `Page` carrying the matching `form` Block, an admin-editable per-locale slug), else this bundle's own `ui_form_submit` route. It always returns something, so a template no longer has to know which bundles are installed.

**`Contract\HasBlocksInterface` now declares `reorderBlocks(): void`.** `BlockRelocator` has always called it after detaching a block, so an entity that did not have it already fataled there; the interface now says so out loud. An entity using `Entity\Trait\HasBlocksTrait` has nothing to do — the trait implements it. One writing its own accessors has to add:

```php
public function reorderBlocks(): void
{
    $position = 0;
    foreach ($this->blocks as $block) {
        $block->setPosition($position++);
    }
}
```

**Added `Service\BuildFileWriter`**, replacing SiteBundle's `Listener\Trait\BuildFileWriterTrait` — a trait shared across bundles is only ever analysed against the users living in the same package, so its callers' own `$projectDir` looked write-only to PHPStan. Static and stateless, same behaviour. Its `ArchiveFileTrait` counterpart became `c975L\ConfigBundle\Management\ArchiveFileRegistrar` for the same reason.

**`UserRegistrar::register()` returns `void`.** Its `bool` was `$confirmationSent`, but the account is persisted before the e-mail is even attempted: a confirmation that never left made `handle()` report a failure over an account that existed, and the visitor's next attempt hit the "e-mail already taken" branch, which returns `true` without sending anything - an account nothing could unlock. **Update your `RegisterFormAction`**: call `register()` without using its result, then `return true;` - the account exists, and the visitor can ask for a new verification e-mail.

```php
$this->userRegistrar->register($user, $plainPassword, 'app_verify_email', $subject, (string) $user->getEmail());

return true;
```
