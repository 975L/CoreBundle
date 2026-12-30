---
name: c975l-management
description: "Use this skill when a bundle or an application has to add anything to the /management dashboard of a c975L site — a menu entry, an alert, a shortcut, a widget, a page overlay, a guided project, a what's new note, an importmap entry, an admin procedure, an export or an import, a linkable route. Lists every contribution interface, the one wiring rule that makes them work, and the test that proves their targets still exist. Triggers on: ActivityLog, site_activity_log, ActivityLogListener, ActivityLogCrudController, ActivityLogIgnored, ActivityLogUnnamed, c975l:config:activity-log-cleanup, c975l:config:activity-log-record, site-activity-log-retention-days, config-activity-log, activity log, audit trail, who did what, twig:ea:Button, twig:ea:Alert, twig:ea:Badge, MenuProviderInterface, FeedProviderInterface, getMenuSection, section icon, internal link, leavesTheAdmin, AlertProviderInterface, ShortcutProviderInterface, DashboardWidgetProviderInterface, PageOverlayProviderInterface, page overlay, GuidedProjectProviderInterface, WhatsNewProviderInterface, ImportmapProviderInterface, ProcedureProviderInterface, ExportProviderInterface, ImportProviderInterface, LinkableRouteProviderInterface, LinkableRouteCacheTagsInterface, getLinkableRouteCacheTags, LinkableRouteRegistry, cacheTags, EssentialActionProviderInterface, narration, highlight selector, creatable, UnusedFeatureBuilder, guided-project parameter, EcosystemUrls, guided project film, TutorialFilmUrlProviderInterface, getFilmUrl, management_guided_projects_index, guided projects page, BackOfficeAccessVoter, TaggedInterfacePass, TableExporter, ManagementTargetsTestCase, CodeRulesTestCase, code rules test, allowed exceptions, EasyAdmin dashboard, AbstractDashboardController, configureMenuItems, DashboardController, EasyAdminActionHelper, cancel action, toIconOnly, iconOnlyDefaults, IconOnlyRowActionsExtension, trashBatchDelete, TrashBatchDeleteTrait, recycle bin batch action, whatsnew.json."
---

# c975L ConfigBundle — contributing to /management

> Every bundle adds to the shared EasyAdmin dashboard through a contribution interface. One class in a `Management/` namespace, no service tag to write, no dependency on the bundle you are adding to.

**The dashboard itself belongs to this bundle.** `src/Controller/Management/DashboardController.php` is
the one `AbstractDashboardController` of a c975L site, and its `configureMenuItems()` gathers what the
providers below declare. An application or a satellite bundle writes neither: general EasyAdmin advice
says to register every CRUD controller in the dashboard's `configureMenuItems()`, and here that entry is
a `MenuProviderInterface` instead. The CRUD controllers it points at live in a `Management/` namespace,
never in `Admin/`.

**Package:** `c975l/core-bundle` · **Bundle:** `c975L\ConfigBundle\` · **Twig namespace:** `@c975LConfig`

**Key source paths** (relative to this bundle's directory inside the package):
`src/Management/`, `src/Controller/Management/Trait/TrashBatchDeleteTrait.php`, `src/Scheduler/MaintenanceTaskProviderInterface.php`, `src/Test/ManagementTargetsTestCase.php`, `src/Test/CodeRulesTestCase.php`, `src/Test/NarrationCatalogueTestCase.php`, `src/Service/Export/TableExporter.php`, `src/Service/Export/ContentExporter.php`, `src/DependencyInjection/`, `config/whatsnew.json`

**Related skills:** `c975l-config`, `c975l-users`, `c975l-operations` in this same bundle.

## The mechanism, once

A class implementing one of the interfaces below, placed in your bundle's `Management/` namespace, is
picked up by a compiler pass (`TaggedInterfacePass`). **There is no service tag to write.**

The single thing to check: your bundle's `services.yaml` must cover `Management/` in its `src/`
resource. A class outside the scanned resource is never registered, and nothing reports it.

The pass skips **abstract** definitions: Symfony builds one per `_instanceof` rule a class matches, so
a provider also implementing an autoconfigured interface (`ResetInterface`, say) had one carrying its
own class name — tagged, it made the container refuse to build.

```php
namespace c975L\MyBundle\Management;

use c975L\ConfigBundle\Management\UrlMetadataProviderInterface;

class MyUrlMetadataProvider implements UrlMetadataProviderInterface
{
    public function getUrlMetadataPaths(): array
    {
        return ['/animaux', '/caste/guerrier'];
    }
}
```

## The interfaces

| Interface | Methods | Adds |
| --- | --- | --- |
| `MenuProviderInterface` | `getMenuSection()`, `getMenus()`, `getLinks()` | sidebar sections, entries and plain-route links |
| `AlertProviderInterface` | `getAlerts()` | `danger` / `warning` / `info` alerts on the dashboard |
| `ShortcutProviderInterface` | `getShortcuts()` | quick-action tiles, one titled row per `category` — POST and CSRF token required; `'active' => true` says the thing is on and the tile turns it off, `'warning' => true` paints the tile (optional, filled from `active` when left out, set it yourself where the state to signal is the *off* one), and such a tile belongs in `CATEGORY_TOGGLE` |
| `DashboardWidgetProviderInterface` | `getDashboardWidgets()` | dashboard widgets |
| `PageOverlayProviderInterface` | `getPageOverlays()` | a template drawn over every admin page, same shape as a widget — redrawn on each page load, so its state lives in the browser |
| `EssentialActionProviderInterface` | `getEssentialActions()` | entries of the "essential actions" checklist |
| `GuidedProjectProviderInterface` | `getGuidedProjects()` | replayable guided tours of your screens |
| `TutorialFilmUrlProviderInterface` | `getFilmUrl()` | the site's own film of a guided project, in place of the ecosystem's |
| `WhatsNewProviderInterface` | `getEntries()` | user-facing release notes, read from `config/whatsnew.json` |
| `ProcedureProviderInterface` | `getProcedures()` | admin workflows for the dashboard AI assistant |
| `ImportmapProviderInterface` | `getImportmapEntries()`, `getAdminImportmapEntries()` | AssetMapper importmap entries, written on `composer update` |
| `LinkableRouteProviderInterface` | `getLinkableRoutes()` | routes offered as SiteBundle menu targets |
| `LinkableRouteCacheTagsInterface` | `getLinkableRouteCacheTags()` | beside the one above, for a provider listing one entry per row: the tags its bundle already empties when a row is saved, so its entries are cached under them |
| `UrlMetadataProviderInterface` | `getUrlMetadataPaths()` | urls that have no entity to describe themselves |
| `SitemapProviderInterface` | `getSitemapName()`, `getUrls()` | a sitemap of your own |
| `FeedProviderInterface` | `getFeedName()`, `getFeedTitle()`, `getEntries()` | an Atom feed at `/feed/<name>.xml`, announced in every page's `<head>` |
| `HealthCheckProviderInterface` | `getKind()`, `runChecks()` | health checks |
| `HealthCheckAdviceProviderInterface` | `buildAdvice()` | advice lines under a check's results |
| `MaintenanceTaskProviderInterface` | `getMaintenanceTasks()` | scheduled maintenance tasks |
| `StatusProviderInterface` | `getStatusKey()`, `getStatusData()` | an `extra` section of the status report |
| `BackupPathProviderInterface` | `getBackupPaths()` | directories the backup must carry |
| `DevProfilePathProviderInterface` | `getPaths()` | paths the dev profile walks |
| `ExportProviderInterface` | `getKind()`, `exportAll()` | your content in the **Export sync (everything)** shortcut |
| `ImportProviderInterface` | `supportsImport()`, `import()` | your content in the **Import content** screen |

`LinkableRouteProviderInterface` lives here, not in SiteBundle, **precisely so a bundle can offer a
menu target without depending on SiteBundle**. The same reasoning applies to all of them: a satellite
depends on the core and on nothing else.

Two nuances that get lost:

- Menu sections sharing the same `label` **and** `translation_domain` merge under one heading, and the
  entries are sorted alphabetically on the **translated** label, an item set `'first' => true` opening
  its section ahead of that order. Each section is drawn as a collapsible
  submenu carrying the optional `icon` of `getMenuSection()`, the shared "management" one staying open;
  `icon` and `tier` belong to whichever provider is merged first when several share a section.
- `getLinks()` is not one section: **the `target` key is what says where a link is drawn.** Naming one
  (`'_blank'`) puts it in the shared "Liens" section gathering everything leaving the back office;
  naming none makes it a back-office screen with no CRUD of its own (a health check, an import), drawn
  inside your own section among your menu entries and walked there by the guided tour. A link never
  inherits its section's `tier`, which applies to `getMenus()` alone.
- A menu entry, an alert and a guided project each take an optional `role`, a guided project's
  possibly a list of roles all required (`GuidedProjectBuilder::isGranted($slug)` answers that check
  for a project without building any). On a menu it defaults to `site-role-admin` and must be set
  to the bar the entry's own screen states, `setPermission()` being unreadable from here: too high
  and the entry goes missing from a sidebar its screen would have answered, too low and it leads to
  a 403 the guided tour walks the user to. The dashboard itself
  opens on `BackOfficeAccessVoter::ACCESS`, not on a role, so an editor stands in it and every block
  filters itself (see `c975l-users`).
- The dashboard's "Not used on this site yet" panel lists every sidebar CRUD still empty, read off the
  menus with nothing to declare (see `UnusedFeatureBuilder`). A CRUD listing what happened rather than
  what an admin makes (payments, 404s, imported reviews), or one filtering its entity down to a subset
  an alert already covers, sets `'creatable' => false` on its menu entry to stay out of it.
- A bundle's provider extends `AbstractGuidedProjectProvider` and writes each project, one per method,
  as `self::project('my_name', 11010, $role, [['key' => 'open', 'url' => …], …])` with its own
  `TRANSLATION_DOMAIN`: slug, labels, descriptions and narrations are derived
  (`label.guided_step_my_name_open`), a key set on the step wins, `null` drops it.
- A guided project starts from any `[data-guided-project-slug]` button on the page, wherever it sits:
  `guided-project.js` delegates the click on the document, so a button appended after the page loaded
  works too (UiBundle's Donovan renders one when an answer cites a parcours). The list has a page of its
  own, `management_guided_projects_index` (`/management/guided-projects`), one section per bundle named
  off the provider's namespace, the application's own under the site's name; only its buttons are
  relabelled "Start"/"Resume"/"Replay", inside their `.btn-label` span when they carry one. From outside the back office,
  `/management?guided-project=<slug>` starts it once the page has loaded.
- Each guided project carries a `film` url, `EcosystemUrls::TUTORIAL_FILM` followed by its slug,
  linked as "Watch the film" in the projects' list and beside Donovan's citation; nothing checks
  that a film exists for the slug. A `TutorialFilmUrlProviderInterface` answering `getFilmUrl($slug)`
  with a url sends the link to the site's own film instead (a public page, or a page of the back
  office for a film only it shows), null leaving the ecosystem's.
- **An application's own guided projects** (a site walking its editors through its own screens: "add a
  resistant", "create a shortcut") come from one `src/Management/GuidedProjectProvider.php` in the app,
  autoconfigured like a bundle's. Its `order` runs from 20000 up, after every bundle's block; its slugs
  start with a word naming no bundle (the site's, `resistance-resistant-creation`), which is also what
  sets its films apart from the bundles' when the site is filmed; its `role` can be a voter attribute as
  well as a role, `isGranted()` reading either, but with no subject: the voter must vote on a null one
  (as `BackOfficeAccessVoter::ACCESS` does), an entity voter abstaining and the project disappearing. An
  app with no translation catalogue of its own declares `messages` as its `translation_domain` and
  writes its labels, descriptions and narrations literally, in its language, as its `MenuProvider`
  does, the literal strings passing through untouched. Give the fields a step fills a real example as
  their placeholder (`setFormTypeOption('attr.placeholder', ...)`, taken from the site's own content):
  it guides the editor, and it is what a film of the parcours types in. Its films are published and shown by SiteBundle (skill `c975l-site-pages`, "Tutorial films");
  without SiteBundle, its film link points at the ecosystem's index, where the slug has no film.
- A guided project step's `highlight` is a raw CSS selector run through one `document.querySelector`,
  and nothing checks it against the template: prefer a `data-*` marker put on the element for that
  purpose over a structural selector (`table tbody tr:first-child a` stops matching the day a `tbody`
  per band is introduced). A field EasyAdmin draws through TomSelect (a `ChoiceField` not rendered
  native) or Trix (`TextEditorField`) hides its own `#Entity_field` input: mark its row instead, with
  `->setFormTypeOption('row_attr', ['data-guided-...' => ''])`. On an index, `tr[data-id]` is the first
  entity row EasyAdmin draws. A step highlighting an action shown conditionally must itself be added
  conditionally — an action behind a `displayIf()` leaves the step lighting up nothing, and one drawn
  on a single row of a single screen is not worth a step at all.
- A menu entry and a guided project step each take an optional `narration`: what the step sounds like
  when it is **spoken** rather than read, a full sentence naming where to look and what to do. It is
  read by the films of the back office and drawn nowhere; without one, the label and the description
  stand in. It resolves in a domain of its own — the item's `translation_domain` suffixed `_narration`
  (`site` reads `site_narration`) — and is written in every language the bundle speaks.
- A linkable route provider listing its own rows (`/galerie/{category}`, one entry per category) costs
  a query on every page rendering such a link, unless it also implements
  `LinkableRouteCacheTagsInterface`: `LinkableRouteRegistry` then keeps its entries in the cache, per
  provider and per language, under the tags `getLinkableRouteCacheTags()` names, and
  `LinkableRouteRegistry::cacheTags()` hands them to a menu item pointing at one — SiteBundle caching
  that item with the rest of the menu. **Name only tags your bundle already empties on that row's save**;
  a provider declaring none is read live, and `cacheTags()` answering `null` means "do not cache".
- `whatsnew.json` is a marketing thread for non-developer users — no `version`, no `bundle` field,
  describe a benefit. The developer changelog is `ChangeLog.md`.

## Exports

**Do not write an export by hand.** `Service\Export\TableExporter` takes a table name and an array of
associative rows and returns a `Response` in SQL, CSV (formulas escaped) or JSON:

```php
return $this->tableExporter->export(ExportFormat::Sql, 'my_table', $rows);
```

Its optional 4th argument is a context read by the SQL encoder alone: `primary_key` (enables
`ON DUPLICATE KEY UPDATE`), `exclude_from_update`, `insert_ignore_when`.

For content that does not fit a flat dump — nested structures, real files — `ContentExporter` produces
a zip (`manifest.json` plus the files). On the way back in, `ImportProviderInterface::import()`
receives the raw items and the directory the zip was extracted into. **Match on a natural key (slug,
name), never on a raw id**: dev and prod ids never need to match. Every file path an item names goes
through `ArchivePath::resolve($filesDir, $path)`, `null` (outside the folder, absent, not a string) meaning
the file is skipped.

## Proving the targets still exist

Every provider names a target nothing verifies: a menu entry names a CRUD class, a link or a guided
step names a route. Renaming it compiles, and **a dead sidebar link takes the whole back office
down**, not just its own entry.

`ManagementTargetsTestCase` checks all of it with **no kernel and no database** — route names are read
off the `#[AdminRoute]` / `#[Route]` attributes the controllers already carry. About twenty lines per
bundle:

```php
class ManagementTargetsTest extends ManagementTargetsTestCase
{
    protected function managementProviders(): iterable
    {
        return [new MenuProvider($this->createStub(ConfigServiceInterface::class))];
    }

    protected function controllerDirectories(): array
    {
        return [...parent::controllerDirectories(), __DIR__ . '/../../src/Controller'];
    }
}
```

It lives in `src/` because a bundle cannot autoload another bundle's test files. **If your
`services.yaml` scans `src/`, exclude any class extending `TestCase`** — PHPUnit is a dev dependency,
and the container compilation of every production site breaks otherwise.

## Narrations: NarrationCatalogueTestCase

A bundle shipping a `<domain>_narration` catalogue extends `NarrationCatalogueTestCase` once, giving
`bundleDirectory()` and `domain()`: a narration declared but not shipped in en, fr and es, or shipped
but no longer declared, fails.

## The audit's rules: CodeRulesTestCase

Every bundle also extends `CodeRulesTestCase` once in its `tests/`, giving its `src/` directory and
namespace (two methods). It fails on the defects the 11/11/2026 audit found everywhere: a string column
without a Length no longer than the column, an amount without a lower bound, a preFlush listener, a
"data" or attr "value" on a mapped form field, a text field whose setter refuses null without
"empty_data", a CRUD controller guarding delete() but not its batch delete, a basket provider
delivering in test mode or without its refund hook, a raw output not right after sanitize_html,
json_encode or trans of a key, a bulk UPDATE/DELETE that invalidates no cache.

**A legitimate case goes in allowed(), rule => [identifier => reason]**: the reason is mandatory,
and an exception matching nothing fails as stale. Never widen a rule to make a finding pass; fix the
code first. The README of ConfigBundle lists each rule's identifier.

## Do not

- **Do not add a Composer dependency on another satellite bundle** to contribute to its screens.
  Implement the interface instead.
- **Do not write a service tag** for a contribution class — the compiler pass finds it.
- **Do not leave a menu entry on the admin default** when its own screen opens to an editor.
- **Do not leave `Management/` out of the `src/` resource** in `services.yaml`.
- **Do not declare a linkable route cache tag nothing empties** — the menu would keep a renamed row's
  old title until the next `cache:clear`.
- **Do not write your own export.** Reuse `TableExporter` or `ContentExporter`.
- **Do not match on ids when importing.** Use the natural key.
- **Do not concatenate `$filesDir . '/' . $item['file']`.** A manifest naming `../../.env.local` copies the
  server's secret under `public/`: resolve it with `ArchivePath::resolve()`.
- **Do not put a technical changelog entry in `whatsnew.json`** — it is read by the site's owner.
- **Do not declare a GET admin route under `/config/...`** — `/config/{entityId}` of the Config CRUD
  swallows it. Pages sit at the root; only POST actions may live under `/config/`.
- **Do not point a step's `highlight` at a structure rather than at a marker**, and do not keep a step
  whose action the screen may not draw — both light up nothing, which is what a guided tour must never do.
- **Do not hand-write a back-office button, alert or badge** — use EasyAdmin's `<twig:ea:Button>`,
  `<twig:ea:Alert>` and `<twig:ea:Badge>`, and add no `btn` classes to a custom `Action`.
- **Do not rebuild a create/edit "cancel" action** — use `EasyAdminActionHelper::cancel($label)`, chaining
  `linkToUrl()` when it must lead elsewhere than the index; `toIconOnly()` turns a row action icon-only (its label becoming `title` and `aria-label`), and
  `iconOnlyDefaults($actions, $translator)` does it for EasyAdmin's own Edit and Delete of the index, skipping one the app removed or already made icon-only.
  Every inline list already gets it: `IconOnlyRowActionsExtension` runs it on Edit, Delete and Detail after each CRUD's `configureActions()`, and the dashboard shows row actions inline by default - a custom row action still needs its own `toIconOnly()`.
  On a screen holding a recycle bin, `trashBatchDelete($actions, $trash)` words EasyAdmin's batch Delete "Move to the recycle bin" (warning) on the list and
  "Delete permanently" (danger) in the bin - its confirmation is EasyAdmin's batch modal, never an `askConfirmation()` on the batch action, which EasyAdmin ignores.
  Its controller then `use`s `Controller\Management\Trait\TrashBatchDeleteTrait` (holding `$configService` and `$translator`): the bin's batch is refused below `site-role-admin` before the first row, and one flash counts what went for good.
- **Do not hard-code Bootstrap's blue in a management stylesheet** — the back office takes the site's primary colour (its dark-mode one in dark mode): `var(--bs-primary)`,
  a tint as `color-mix(in srgb, var(--bs-primary) 8%, transparent)`, never `#0d6efd` nor `--bs-primary-rgb`.
- **Do not leave an app-like custom page under EasyAdmin's prose** — a page extending `@EasyAdmin/page/content.html.twig` gets article
  margins and image sizing since EasyAdmin 5.9: put `data-ea-not-prose` on the wrapper of a grid, a calendar or cards of pictures.
- **Do not pass a colour in the `variant` of `<twig:ea:Button>` or `<twig:ea:Badge>`** — deprecated since EasyAdmin 5.9 (5.7 for a badge): `color="danger"`,
  and `variant` for the style only (`solid`, `outline`, `light`, `ghost`, `link`).
- **Do not leave a `TestCase` subclass inside a scanned `src/`.**

## Activity log

`Listener\ActivityLogListener` records who did what and when: one `Entity\ActivityLog` row (`site_activity_log`) per entity flushed by a signed-in account under `DashboardController::isManagementPath()`, any bundle's entity included. `ActivityLogCrudController` lists them, for the admin role, read-only and with no way to erase a row; the `config-activity-log` guided project walks it.

- **Field names only**, never a value, except a boolean's new state, which is what tells `site-maintenance` going on from off. `Config` booleans are read through `filter_var()`, being stored as text. An owning many-to-many counts as a field, so changing only the relation still writes an `update`.
- **The label is the entity's `__toString()`**: put `#[ActivityLogUnnamed]` on an entity whose name is a secret or personal data, and the row keeps its type and id only.
- **`modification`, `updatedAt`, `user`, `position`, `lastLogin`, `inactivityNoticeSentAt` are left out**, and a row carrying nothing else is skipped.
- **The rows go in with a plain insert from `postFlush`**, in one transaction and never `persist()`: another listener may flush from its own `postFlush`, and a failing insert only logs a warning.
- **Bulk DQL and raw SQL are invisible to it.** Write through `flush()` for an action to show up, or note what `dbal:run-sql` did on a server with `c975l:config:activity-log-record --action --type --label --by` (`ActivityLog::PATH_CONSOLE`), all four required, which keeps no statement, or with the MCP tool `config_activity_log_record`, signed by the token's account (`ActivityLog::PATH_NOTE`).
- **`#[ActivityLogIgnored]`** keeps out an entity the machine writes during a back-office request.
- **`c975l:config:activity-log-cleanup`** and its weekly `MaintenanceTask` apply `site-activity-log-retention-days`, 365 by default, `0` keeping everything.
