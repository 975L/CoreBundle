---
name: c975l-operations
description: "Use this skill when running, monitoring or backing up a Symfony application built on the c975L ecosystem — sitemaps and the SEO files, redirects, url metadata, the health-check dashboard, the backup and its offsite copy, the status report, scheduled maintenance tasks, the dev profile and the deprecations report. Covers which command writes what, which database it must run against, and what belongs in a static file rather than a route. Triggers on: NotFound, site_not_found, NotFoundSubscriber, NotFoundFilter, FILE_PATH_PATTERN, NotFoundCrudController, NotFoundAlertProvider, NotFoundRepository, NotFoundCleanupCommand, NotFoundRedirectListener, deleteByPath, PROBE_PATH_PATTERN, scanner, c975l:config:not-found-cleanup, site-not-found-retention-days, broken link, dead link, referer, config-not-found, c975l:sitemaps:create, c975l:seo:files:create, c975l:url-metadata:sync, c975l:health-check:run, HealthCheckResult, HealthCheckExhaustiveInterface, acknowledgedAt, setAcknowledgedAt, health_check_acknowledge, HealthCheckAlertMailer, health check alert e-mail, STATUS_SKIPPED, c975l:config:backup, site-backup-extra-databases, c975l:config:backup:offsite, c975l:config:backup:digest, c975l:status:dump, StatusReportBuilder, dependencies, issuesTruncated, checker errors, AccessibilityHealthCheckProvider, AccessibilityClient, HtmlDocument, accessibility, RGAA, RGAA_VERSION, MAX_URLS_PER_SOURCE, BATCH_SIZE, HealthCheckErrorRow, STATUS_WARNING, c975l:dev-profile:run, c975l:deprecations:check, CheckDeprecationsCommand, c975l:skills:install, SkillsInstaller, agent skills, SKILL.md, .claude/skills, easyadmin:ai:install, PACKAGE_PATTERN, deprecation log, c975l:config:sessions-cleanup, Redirect entity, STATIC_PATH_PATTERN, INTERNAL_PATH_PATTERN, RedirectSubscriber, RedirectSubscriber::PRIORITY, CACHE_TAG, config_redirects, CacheTagListener, case-insensitive redirect, config-redirect, config-messenger-failed, config-seo, UrlMetadata, UrlMetadataResolver, findIdsIndexedByPath, url_metadata tag, robots.txt, humans.txt, llms.txt, site-status-key, StatusKeyGuard, /status/reports, BackupPathProviderInterface, MaintenanceTaskProviderInterface, ExternalLinkCheckSchedule, externalLinksCheckedAt, FILTERED_STATUSES, LINK_FILTERED, HealthCheckReportBuilder, health_check_report, findLatestPerUrlAndKindIn, OffsiteState, FileCounter, trailing slash, alternates, hreflang, xhtml:link, video:video, video sitemap, VideoObject, SitemapWriter, getDeclaredUrls, IndexNow, IndexNowNotifier, IndexNowClient, seo-indexnow, indexnow-key.txt, Bing Webmaster Tools, FeedProviderInterface, FeedRenderer, FeedController, config_feed, feeds(), Atom feed, RSS, ConfigMcpProvider, RedirectTools, NotFoundTools, UrlMetadataTools, config_redirect_create, config_not_found_list, config_url_metadata_edit, findForAgents, site-rate-limit, RateLimitListener, c975l_front_request, HealthCheck::USER_AGENT, isProbe, 429, Too Many Requests, no_limit, SYMFONY_TRUSTED_PROXIES, trusted_proxies, getClientIp, rate limiting, RejectedRecipientMessageHandler, 5.7.1, rbl blacklisted, 554."
---

# c975L ConfigBundle — operating a site

> Everything a deployed c975L site writes, checks, backs up and reports: sitemaps, Atom feeds and SEO files, redirects, health checks, backups, the status report and the scheduler.

**Package:** `c975l/core-bundle` · **Bundle:** `c975L\ConfigBundle\`

**Key source paths** (relative to this bundle's directory inside the package):
`src/Command/`, `src/Controller/FeedController.php`, `templates/feeds/`, `src/Entity/Redirect.php`, `src/Mcp/ConfigMcpProvider.php`, `src/Mcp/RedirectTools.php`, `src/Mcp/NotFoundTools.php`, `src/Mcp/UrlMetadataTools.php`, `src/EventSubscriber/RedirectSubscriber.php`, `src/Listener/CacheTagListener.php`, `src/Listener/NotFoundRedirectListener.php`, `src/Service/UrlMetadataResolver.php`, `src/Entity/NotFound.php`, `src/Entity/UrlMetadata.php`, `src/Repository/NotFoundRepository.php`, `src/Management/NotFoundAlertProvider.php`, `src/EventSubscriber/`, `src/Management/`, `src/Scheduler/`, `src/Service/`, `templates/management/`

**Related skills:** `c975l-config`, `c975l-management`, `c975l-users` in this same bundle, and `c975l-media` in UiBundle beside it.

## The commands

```bash
php bin/console c975l:sitemaps:create        # one sitemap per provider, plus sitemap-index.xml
php bin/console c975l:seo:files:create       # robots.txt, humans.txt, llms.txt - run right after
php bin/console c975l:url-metadata:sync      # empty rows for the declared urls, waiting to be described
php bin/console c975l:health-check:run       # every registered provider, persisted for the dashboard
php bin/console c975l:config:backup          # dump + archive + offsite, silent unless it fails
php bin/console c975l:config:backup:offsite  # mirror the declared upload folders
php bin/console c975l:config:backup:digest   # emails a digest of the last 7 days
php bin/console c975l:status:dump            # the status report, locally
php bin/console c975l:status:dump --all      # the full health check report, as the Health check page downloads it
php bin/console c975l:config:sessions-cleanup # expired rows of the PdoSessionHandler table
php bin/console c975l:dev-profile:run        # dev only: what the toolbar would flag, on every page
php bin/console c975l:deprecations:check     # groups the logged deprecations your own code triggers
php bin/console c975l:skills:install         # links every bundle's agent skills into .claude/skills/
```

**The three backup tasks fail when not configured**: `c975l:config:backup` and `c975l:config:backup:digest`
without `site-backup-database`, `c975l:config:backup:offsite` without a usable `site-backup-offsite-target`.
A site backed up elsewhere, or whose backups an outside machine pulls, drops them from its
`MaintenanceSchedule` (`addTasks($schedule, ['c975l:config:backup:offsite'])`).

**Sitemaps and SEO files are generated static files under `public/`, not routes** — served by the web
server, they keep answering 200 during a maintenance, where a controller-rendered `robots.txt` would
503 and stop the crawl of the whole site. `robots.txt` only declares the sitemap index once that file
really exists, so the order of those two commands matters. A provider returning `[]` gets its file
removed, and `sitemap-index.xml` goes too once no provider has any url left. With `seo-robots-private`
on, every provider counts as empty: no sitemap is written, the health check expects none, and
`sitemap-robots` has nothing to compare against the closed `robots.txt`. The `config-seo` guided
project (`ROLE_SUPER_ADMIN`) walks the three dashboard tiles: sitemaps, AI crawlers, then SEO files.
`SeoFilesHealthCheckProvider` checks the sitemaps `sitemap-index.xml` declares, never `sitemap-site.xml`
on its own, and a missing index is an error only when some provider declares urls.

A `SitemapProviderInterface` url is `loc` plus the optional `lastmod`, `changefreq` and `priority`
(declared on the admin's 0-10 scale, converted to the protocol's 0.0-1.0 by `SitemapWriter`). A site
offering several languages may add **`alternates`**, a `hreflang => url` map written out as
`xhtml:link rel="alternate"`. **Include the url's own language in that map**: a group is read whole,
and a page naming only its neighbours declares a group no engine keeps. A single-language provider
declares no such key and nothing is written.
A page playing videos may add **`videos`**, the schema.org `VideoObject`s its JSON-LD carries
(`name`, `description`, `thumbnailUrl`, `embedUrl`, optional `uploadDate`), written as `video:video`;
one missing any of the first four is dropped.

**Atom feeds are the one route among them**: a `FeedProviderInterface` (`getFeedName()`,
`getFeedTitle()`, `getEntries($limit)`) is served by `FeedController` at `/feed/<name>.xml`
(`config_feed`, public, one-hour `max-age`) and announced in the layout's `<head>` through the `feeds()`
Twig function. `FeedRenderer` asks for `ENTRIES_LIMIT` (20) entries, strips the summaries to plain
text and answers 404 for a feed with no entry, or for every feed while `site-url` is empty or
`seo-robots-private` is on. The announced list is cached an hour; `getFeedTitle()` must not query.

**IndexNow**: each `c975l:sitemaps:create` run (and the "Create sitemaps" tile) submits the urls new,
changed or gone since the last accepted run, read off their declared `lastmod` against
`var/indexnow-snapshot.json` — an undated url only when new. Prod only; the key is derived from
`kernel.secret` and served as `public/indexnow-key.txt`. A refusal is a warning and the urls go again
next run. Google ignores IndexNow.

The ten `seo-*` settings driving them are `restricted`. `seo-robots-block-ai` and `seo-indexnow` are
**on by default**; `seo-robots-private` is off.

## Redirects

`Entity\Redirect` (`site_redirect`) carries `fromPath`, `toUrl`, `permanent` and `gone`, resolved on
`kernel.request` **before the router**. They live here, not in whichever bundle serves the content: a
url that changed needs a redirect whether it was a page's or a product's.

- **`gone`** answers 410 rather than redirecting — search engines drop a 410 far faster than a 404.
- **`fromPath` accepts a trailing `*`**: `/apidoc/*` covers everything below. An exact row wins over a
  prefix; among prefixes the longest wins.
- **A trailing slash is not another url**: nothing matching `/contact/`, the row written `/contact`
  answers it. Tried only once an exact and a prefix lookup both came up empty, so a row stating its
  own trailing slash still answers for itself.
- **`toUrl` accepts one too, and that pairing renames a tree**: `/character/*` → `/personnages/*`
  carries the tail over. A destination without the `*` folds the whole tree onto one url — both are
  wanted, and the `*` is what tells them apart.
- The site root is left alone by design.
- **It runs on `kernel.request` at `RedirectSubscriber::PRIORITY` (33)**, just above `RouterListener` (32): a listener
  that must see the request first declares `RedirectSubscriber::PRIORITY + 1` rather than a hard-coded number.
- **A path the web server answers itself is refused**: `Redirect::STATIC_PATH_PATTERN` rejects anything
  under `/assets` or `/bundles` carrying a file extension, and `RedirectSubscriber` returns on those
  without querying — a missing asset would otherwise turn a 404 into a database connection. Uploads
  under `/medias` stay redirectable.
- **A framework endpoint is never redirected**: a path holding a segment opening on `_` (`/fr/_components/...`,
  `/_fragment`) is skipped by `RedirectSubscriber::INTERNAL_PATH_PATTERN`, so a `/fr/*` row leaves live components alone.
- **Only a row ending on `*` is a prefix**; every other row names one url alone. **An exact `fromPath`
  matches whatever its case** (`strcasecmp()`), a prefix stays case-sensitive.
- **The rows are read through the cache, never queried per request**: `RedirectSubscriber` keeps the
  whole table in `cache.app.taggable` under `RedirectSubscriber::CACHE_TAG` (`config_redirects`) and
  filters it in PHP. `Listener\CacheTagListener` empties that tag once per flush on any `Redirect`
  written or removed through Doctrine — a row written in raw SQL is only seen after `cache:clear`.
- The `config-redirect` guided project walks a redirect written by hand, a trailing `*` included.

**Never deploy a redirecting route per old url.** A renamed tree is a handful of rows.

## Broken links

`Entity\NotFound` (`site_not_found`) is one row per dead path — `path` (unique), the `referer` that led
there, whether that referer is `internal` (this very host), a `hits` count and `firstSeen`/`lastSeen`.
It answers the question the redirects above cannot: **which** url needs one.

- **Only 404s carrying a `Referer` are recorded**, on `GET`, and never on a `410`. That header is what
  separates a link that broke from the noise a 404 otherwise attracts: a browser following a link always
  sends one, and the scanners walking `/wp-admin` do not. Monolog is deliberately not this place - its
  prod handler excludes 404 precisely because the mail would be 99% scanners, and the same noise would
  drown a table just as well. Scanners forging a referer are dropped by `NotFoundFilter`: on the shape
  of the path (`PROBE_PATH_PATTERN`: dotfiles, `wp-*`, `cgi-bin`, `graphql`, scripts, config files), on
  files no link points to (`FILE_PATH_PATTERN`: js, css, fonts, json, xml, txt, archives - images kept),
  on a referer that is such a file (`robots.txt`, a sitemap) and on a referer naming the requested url
  itself, repeated and trailing slashes and case aside. `c975l:config:not-found-cleanup` deletes first
  the rows the filter now turns down, whatever the retention, so a tightened rule cleans every site.
- **Paths the web server answers itself are skipped**, the same `Redirect::STATIC_PATH_PATTERN` the
  redirects decline: a missing asset is a deployment matter, not a published url anyone can be sent to.
- **The row is written in plain SQL on the connection**, not through the entity manager: a flush failing
  inside `kernel.exception` would close it and take the error page down with it. Every failure is
  swallowed - a site whose migration has not run yet simply takes no note, and a 404 never becomes a 500.
- **`internal` is taken on trust and only ever believed loosely.** A referer is written by whoever sent
  the request, scheme included, so anyone can file their own 404s as broken links of yours.
  `NotFoundAlertProvider` alerts on those alone: an external dead link is a redirect to make when
  convenient, not something to interrupt anyone with.
- **`NotFoundCrudController` is read-only but for deleting**, and carries a *Create the redirect* action
  opening a new `Redirect` on that very path (`RedirectCrudController::createEntity()` prefills
  `fromPath` from the query). The `config-not-found` guided project walks that whole path. Persisting
  any `Redirect` deletes the row on its `fromPath` (`NotFoundRedirectListener`, through
  `NotFoundRepository::deleteByPath()`), so a handled link never needs removing by hand.
- **`c975l:config:not-found-cleanup`** and its weekly `MaintenanceTask` delete what nothing has followed
  for `site-not-found-retention-days` - 90 by default, `0` keeping everything.

## Url metadata

`Entity\UrlMetadata` (`site_url_metadata`) holds `title`, `summarySocialNetwork` and `ogImage` for the
urls **no entity carries** — a listing, a filtered listing, a tool page. Keyed by **path, not by route
name**: one route serving twelve listings is twelve rows. A row only ever fills a silence, both
layouts reading it last for whatever the template left unset.

A bundle declares **which urls exist, never what they say** — the paths are structure and live in the
code, the sentences are content and live in the database — through `UrlMetadataProviderInterface`,
then `c975l:url-metadata:sync` creates the empty rows. It only ever creates: a row whose url no longer
appears is reported, never deleted.

**An url with no row costs no query**: `UrlMetadataResolver` caches the path ⇒ id map alone
(`UrlMetadataRepository::findIdsIndexedByPath()`) under `UrlMetadataResolver::CACHE_TAG`
(`url_metadata`), then loads the one row asked for by its id, live. `CacheTagListener` empties the tag
once per flush when an `UrlMetadata` changes, so a `{% cache %}` fragment printing `url_metadata()`
carries that same tag and needs no listener of its own. A missing table answers nothing and is not
cached.

```twig
{{ url_metadata().title }}
{{ url_metadata('/caste/guerrier').summarySocialNetwork }}
```

## The urls for an AI agent

`Mcp\ConfigMcpProvider` brings the broken links, the redirects and the url descriptions to the site's
MCP endpoint under the `config` key, each tools class (`NotFoundTools`, `RedirectTools`,
`UrlMetadataTools`) asking the role of its screen through `McpGuard`: an editor lists, adds and writes,
an administrator deletes (`destroys`). They write through the ORM, never in SQL: a row inserted by hand
leaves `config_redirects` cached and the broken link listed until someone empties the tag. A redirect
is checked whole by `McpGuard::valid()` (a path already redirected, a destination missing, a static
file); `fromPath` takes a full url as a search console gives it. An url description is never created
here, its path coming from the bundles, nor its share image set.

## Health checks

`/management/health-check` runs entirely server-side over plain HTTP calls — no Node, no headless
browser. This bundle's own kinds: `ssl-certificate`, `security-headers`, `security-misconfig`,
`seo-files`, `ai-crawlers`, `redirect-chains`, `sitemap-robots`, `deployment`, `database-load`,
`intrusion`, `accessibility`, `observatory` and `urls-<bundle>`.

`observatory` asks Mozilla's HTTP Observatory for the grade of the host, once a month and in one call: a grade that
drops is an error until it comes back or is acknowledged, an outage only a warning. `security_measure('csp')` (Twig,
`SecurityMeasures`) reads the last checks to tell whether a measure is in place: use it before a page claims one.

The page reads the **Site** and **Pages** rows by batch, warnings and errors first, each table fetching the rest
from `/management/health-check/rows` (`?site=1` for the Site section): a row that is not in the first html is not a row that is missing.

`/.well-known/security.txt` is a route (`SecurityTxtController`), written from `site-security-email`, else
`site-contact-email`, 404 without either.
Its `Policy` is the public page carrying the `france/data-security` legal model. Do not add a static file.

**`DeclaredUrlsHealthCheckProvider` is the one to know from a satellite bundle**: it runs the
content-quality analysis over the urls a bundle already declares for its sitemap, one kind per bundle.
**Nothing to implement bundle-side** — declaring the sitemap is enough. Do not write a per-bundle
content check, and do not remount in an `extra` status section what it already reports.

**`accessibility` reads the same sitemap list, for the RGAA**: `AccessibilityHealthCheckProvider`
answers the eight RGAA 4.1 criteria a page's rendered markup can settle (2.1, 5.6, 6.2, 8.3, 8.4,
9.1, 11.1, 12.6), one row per url, monthly, capped at `MAX_URLS_PER_SOURCE` (50) urls per sitemap,
fired `BATCH_SIZE` (10) requests at a time — the urls are the site's own, and the whole list opened at
once comes back as 503s from the very site being asked to answer them.
Nothing to implement bundle-side either. Each row's `details` carries the whole verdict table,
**conforming criteria included** — that half is what an accessibility statement is written from.
Contrast, focus, tab order and any judgement of relevance are **not attempted**, a browser engine
being what measures them. Criteria 1.1, 8.5 and the `<h1>` count stay with `content-quality`, which
traces the offending image back to its block: do not restate them here. `Service\AccessibilityClient`
reports what the markup holds, the provider decides which finding is a non-conformity — and both open
their documents through `Service\HtmlDocument`, the shared libxml precautions, never a bare
`DOMDocument`.

**Internal and external links are not checked on the same cadence.** The links inside the site are
checked every run, in batches of ten. The links leaving it are called **once a month**
(`ExternalLinkCheckSchedule::INTERVAL_DAYS`), the runs in between reporting back what that pass found,
so a dead external link stays on the dashboard without its host being called every week — the date of
the last real pass travels in each row's `details`, under `externalLinksCheckedAt`. When they are
called they are spread over their hosts, at most one url per host in flight at a time: a site linking
mostly to two or three merchants would otherwise fire ten requests at one of them at once, from a
single server address, which is what gets that address rate limited and then blocked. A host answering
`403`, `429` or `999` is not retried in `GET` (`ContentQualityClient::FILTERED_STATUSES`) — that
answer describes a filtered client, where the `405`/`501` a retry does resolve describes a method a
server refuses. **Everything else the `HEAD` pass did not settle is retried in `GET`, a `404`
included, and the `GET`'s verdict is the one kept**: a url routed client-side — a share intent
(`bsky.app/intent/compose`), a single-page app's route — answers `404` to a `HEAD` it serves in `200`,
which had a working share button reported as a dead link on every page carrying it.

**For the files a bundle stores rather than the urls it publishes**, UiBundle ships
`AbstractDeclaredFilesHealthCheckProvider`: extend it, yield the files your rows name, and every one
missing is reported as an error (kinds `files-ui`, `files-site`, `files-gallery`, `files-shop`,
`files-book`, `files-crowdfunding`). A row is looked for under `public/` unless it names a `directory`
of its own — which is what a file served by a controller needs, ShopBundle's digital items living
under `private/` (see `VichPrivateFileInterface`). It is
what catches a file that only ever existed on the server — a site graphic, a signature — and that no
deployment carries. Do not write a file-exists check of your own. A PDF's `.webp` thumbnail is
checked apart, by kind `pdf-thumbnail`, which a bundle holding PDFs of its own feeds through UiBundle's
`PdfDocumentSourceInterface`.

A provider whose run lists the whole of its domain — the file checks above, `pdf-thumbnail`, `svg-fonts`, `seo-files`, `sitemap-robots`, `accessibility`, `urls-<bundle>` — implements
`HealthCheckExhaustiveInterface`, and the runner then drops that kind's rows for the urls the run no
longer returns. Without it a url carrying a generated filename keeps its last error for good, the
retention purge preserving the latest row of each (url, kind). Never put it on a provider checking a
fixed set of urls: an empty run clears the kind.

A 429 on a site-wide probe comes from the hosting's front proxy, not from the site: call
`HealthCheck::rejectThrottled($statusCode)` in a client probing the site, and report the
`TooManyRequestsHttpException` it throws as a warning, or let it through from an exhaustive provider
so the runner keeps the kind's rows.

Checks run from `c975l:health-check:run` only, never from a controller, so a slow or paid API call
never blocks a request. **Run them against production's own database**: the url list comes from
whichever database is connected, while the urls always point at `site-url`.

**New errors are mailed**: each run sends `site-backup-mailto` the errors it has just turned up on the
kinds it ran (`HealthCheckAlertMailer`), each (url, kind) once while it stays in error — the mailed
ones are kept in `cache.app`, so a mail that cannot leave is retried at the next run, and a check back
to ok is mailed again on its next failure; no recipient, no mail, and a failed send is a warning of
the command, never a failure.

**Reading the dashboard**: the table opens on the warning and error rows nobody has declared dealt
with, not on every row recorded — a passing site records hundreds of `ok` ones. `skipped` is labelled
*not verifiable* and is hidden with them: it covers a target that is up and turns automated probes
down (a store answering `403` to a `HEAD`) as much as a page never reached, and neither is an editor's
to fix. Return `STATUS_SKIPPED` for those rather than an error nobody can act on.

**A call that never answered is a warning, never an error.** A provider wrapping a client call in a
`try/catch` builds its failure row with `Management\HealthCheckErrorRow::build()` — and that row is a
`STATUS_WARNING`, deliberately: an error says the page is broken, where a third-party API answering
500 says the verdict is missing. Ranking the two alike had a site whose PageSpeed quota ran out
announce five broken pages it had never looked at, and `StatusReportBuilder` mails every error out to
the console watching every site. Return the helper's row as **one entry of the list** `runChecks()`
answers (`return [HealthCheckErrorRow::build(...)];`), never bare: the runner walks what it is given
and reads a bare row's keys as rows.

**A fixed row is acknowledged, never re-run**: the ✓ button stamps `HealthCheckResult::setAcknowledgedAt()`
and the row leaves the default view and the dashboard alert on the spot. The stamp is borne by the
row, not by the (url, kind) pair — rows are appended, so the next run records a fresh unacknowledged
one and a problem that was not actually fixed comes back on its own. Do not delete a result row to
clear the dashboard: the export is an audit artefact, and the next run would recreate it anyway.

**Two exports, one run.** *Export (CSV)* is the dated audit trace — one line per (url, kind), opened
in a spreadsheet, kept. *Diagnostic report (JSON)* is the diagnosis: every row needing action, the
acknowledged ones included, carrying the checkers' own `details` payload, under the site's identity,
environment and bundle versions (`HealthCheckReportBuilder`, which is `StatusReportBuilder`'s report
plus those details). It is the file to attach to a ticket or hand to an assistant, where a screenshot
of the table says only *what* is wrong. `ok` and `skipped` rows are left out, `checks.counts` still
saying how many there were, and nothing is capped — unlike `/status/report`'s own issue list, which
travels over the network.

## Backup

Three kinds of state, three treatments — and the third decides the shape of the rest:

| State | Treatment |
| --- | --- |
| Code, templates, asset sources | **nothing** — git plus `composer install` brings it back |
| Configuration and content | the database dump, `site_config` included, plus one archive per database listed in `site-backup-extra-databases` (same `site-backup-db-*` credentials) |
| Files neither in git nor in the database | declared through `BackupPathProviderInterface` |

A declared path is in one of two modes: **`archive`** for something small wanted with a history
(`.env.local` is the case that matters — git-ignored *and* outside the database, so a server restored
with every photo and no `APP_SECRET` does not start), or **`mirror`** for something large written once
— uploads. A mirror is copied as-is, never tarred, never compressed, never dated: a photo does not
need a version history, it needs a copy.
Its third argument `uploads` (default `true`) marks a folder visitors and editors write to, the only ones the
intrusion check walks: `public/app-updates`, filled by the apps' deployment script, is declared with `false`.

Everything is configured in the `backup` config group, all of it `restricted`.

**The mirror is an exact copy, deletions included.** `c975l:config:backup:offsite` runs a plain
`rclone sync` — no `--backup-dir`, no `--max-delete`: the history is the destination's own snapshots
(automatic and read-only on a Hetzner Storage Box), which this bundle requires rather than imitates. A
deletion guard sized on the folder kept stopping the nightly run on every family of derived images
regenerated under new names. **A failed mirror is logged with rclone's reason**, the scheduler itself
logging only the exit code.

**A failed mirror reaches the backup row**, `c975l:config:backup` reading `OffsiteState` back and
raising it as a warning and a line of its report. The mirror runs on its own night, and the archives
push refreshes the timestamp the offsite status is computed from every six hours — so a mirror red for
a month sat under a row saying "offsite ok". Only the mirror is read back: the archives push is that
command's own and is reported the moment it fails.

## Status report

`/status/report` serves the site's PHP and Symfony versions, its installed bundles and its last health
check as JSON, to whoever presents `site-status-key` in an `X-Status-Key` header. **The site answers
nobody until a key is set** — an empty key, or one under 32 characters, gets every caller a 404, the
same answer a wrong key gets. The check lives in `Security\StatusKeyGuard`, which UiBundle's
`/status/reports` goes through too: a route a console reads uses it, never a copy of its own.

Two lists travel, not one: `packages` holds the installed **bundles**, `dependencies` holds
**everything** installed with its version, platform entries aside, so a receiver can look the site up
against a vulnerability database — the lookup is the receiver's, never the site's. `VERSION` is `2`
since that second list appeared: a receiver reads it to tell a site that omits the section from one
that has nothing in it.

`checks.issues` lists the rows **in error** only, capped at 20 (`issuesTruncated` says so), each as
`kind`, `url`, `summary`, `errors` and `acknowledgedAt` (an acknowledged error still counts, and in
`checks.acknowledged` too; a backup row's `errors` is always `[]`, `lastRunAt` ignores the backup rows). `HealthCheckResult::$details` stays on the site, save the
checker's own `errors` list when it keeps one (the W3C checks do): five strings at most, 200
characters each — enough for a receiver to say what to fix without opening the site. A checker whose
messages should travel stores them as a list of strings under `details['errors']`; warnings and raw
payloads never leave. A site not updated yet sends no `errors` key, so a receiver treats it as optional.

A bundle adds to its `extra` section with `StatusProviderInterface`. **The criterion is strict: a
figure calling for no action is not reported.** The report is read across a dozen sites at once; a
"number of blocks" decides nothing and buries what matters.

ConfigBundle fills three `extra` keys itself: `capabilities` (SAPI, `exec()`, the ini limits),
`registration` (whether a stranger can still create an account) and `messenger` — one count per
countable transport plus the name of the failure transport. **A stopped worker shows zero failures**:
what has failed for good sits in the failure transport, what was never tried piles up in the ordinary
ones, so a console reading only the failure count reads a dead worker as healthy. Transports that
cannot count themselves (the scheduler's) are left out rather than reported as zero.

What sits in the failure transport is replayed or dropped from `management_config_messenger_failed`,
the screen the failed-messages alert opens, also linked under the sidebar's "Avancé" submenu
(`messenger_failed` link): the `config-messenger-failed` guided project walks it, held
at `ROLE_SUPER_ADMIN` because an admin is only shown the failure there — the buttons its steps point at
carry `data-messenger-retry`, `data-messenger-delete` and `data-messenger-delete-group`, the walk
closing on the "Purge now" form.

An email refused for good because of its recipient or its Reply-To (the visitor's address on a form,
never the site's own sender) for its reputation (`5.7.1` naming the address with a keyword of `MessengerFailedMessageService::isMinor()`, such as a bot's address on a RBL)
never lands there: `RejectedRecipientMessageHandler`, decorating `mailer.messenger.message_handler`,
drops it with a warning instead of a CRITICAL. Any other SMTP failure, a relay denied included, is
still retried, then failed.

## Scheduler, dev profile and deprecations

`c975l:config:sessions-cleanup` deletes the expired rows of `PdoSessionHandler`'s `sessions` table —
the same `DELETE` its own garbage collection runs, on a cadence instead of on a dice roll: that
collection is probabilistic and on a managed host can simply never fire. Declared by
`ConfigMaintenanceTaskProvider`, so it runs nightly with nothing to add to a schedule; a site storing
its sessions in files has no such table and the command says so rather than failing.

A bundle contributes scheduled work with `MaintenanceTaskProviderInterface` rather than asking each
site to add a cron line. `DevProfilePathProviderInterface` declares the paths `c975l:dev-profile:run`
walks — it hands each path to the **local** kernel, no HTTP and no host involved, unlike the health
check and the smoke test which fetch the live site at `site-url`.

`c975l:deprecations:check` reads `var/log/{env}.deprecations.log` — so `config/packages/monolog.yaml`
has to isolate the `deprecation` channel in its own handler — groups the identical messages, and drops
the ones no file of the app's `src/` or of an installed c975L bundle matches. A hit is **ACTIONABLE**
when the file names the deprecated class the message quotes, **To be checked** when it only names its
package or parent namespace. `PACKAGE_PATTERN` reads a package as the two segments it is, bounded on
both sides: a message quoting a template's path must not hand out `templates/components` or
`-header/menu` as a package and drag in every file naming that directory.

## Rate limiting the front

`site-rate-limit` (a `restricted` entry, shipped `true`) makes `Listener\RateLimitListener` answer
**429 past 60 requests in 10 seconds** from one caller. It runs at `kernel.request` **priority 200**,
above `SessionListener`, so a refusal costs no session and no second database connection — which is
the whole point, the burst it guards against being the one that runs the connection budget out.

A bundle keeps its own signed-in pages outside `/management`, or a machine's API, out of the count by
implementing `Security\RateLimitExemptionInterface::isExempt(string $path)`, collected under
`c975l.rate_limit_exemption` (PilotBundle's `/pilot` pages and runner API, this bundle's own `/api/mcp`).

**A caller is an IP address, IPv6 counted on its `/64`** (`RateLimiterGuard::callerKey()`): a machine is routinely
handed that whole block, and counting the full address lets one scraper renumber itself through the
ceiling. The limiter (`c975l_front_request`) and its filesystem pool (`c975l.rate_limiter`) are
prepended by `c975LConfigBundle::prependExtension()`, so an install declares nothing; an application
naming either in its own config decides instead, prepended config being merged under it.

**Never counted**: `/management` (`DashboardController::isManagementPath()`), `/login`,
`/status/report`, `/_wdt`, `/_profiler`, `/_error`, `/_fragment`, `/assets/`, `/bundles/`, `/media/`,
`/images/`, and this bundle's own probes, recognised by `Service\HealthCheck::isProbe()` reading the
`User-Agent` `HealthCheck::USER_AGENT` sets. The string is published, so it names a caller without
proving one — deliberate, the limiter answering bulk traffic rather than somebody reading the source.

**Under `test` the limiter is prepended with `policy: no_limit`**: a functional suite drives its
whole run from one address and meets the sixtieth request where a visitor never would, so a site's
own tests would answer 429 to each other. The listener stays wired and still consumes — only the
refusal disappears, never the path a request runs through.

**Behind a reverse proxy, the site needs `SYMFONY_TRUSTED_PROXIES`**: without it `getClientIp()`
answers the proxy's address for every visitor, who then share a single budget. Managed hosting
usually hands the real address over untouched, and nothing has to be declared.

## Do not

- **Do not issue an HTTP call to a probed site without `HealthCheck::USER_AGENT`** — a client that
  sends none is counted by the front limiter, which turns a run into 429s the button itself caused
  and reads a probed `/.env` as exposed. `HealthCheckUserAgentTest` sweeps `src/Service/` for it.
- **Do not exempt the limiter on anything a caller controls other than that agent**, and do not read
  `X-Forwarded-For` yourself: trusting a header nothing declared is the bypass, not the guard.
- **Do not log broken links through Monolog** — its prod handler excludes 404 on purpose. The
  `Referer` guard is what keeps the table about links and not about scanners.

- **Do not serve `robots.txt`, `humans.txt`, `llms.txt` or a sitemap from a controller.**
- **Do not point Search Console at a sub-sitemap** — only at the index.
- **Do not write a feed controller or an Atom template in a bundle** — implement `FeedProviderInterface`.
- **Do not write a redirecting route** for a url that changed. Add a `Redirect` row.
- **Do not add a `Redirect` row on a path under `/assets` or `/bundles`** — the entity refuses it, and
  the subscriber never queries for one.
- **Do not store what an url says in code**, nor declare a url's sentences from a provider.
- **Do not run a health check from a controller.**
- **Do not store anything but a checker's own messages under `details['errors']`** — that list is the
  one part of a row's details `/status/report` sends over the network.
- **Do not call external links on every run**, and do not retry a `403`/`429`/`999` in `GET`.
- **Do not claim a page conforms to the RGAA from the `accessibility` rows alone** — they answer
  eight criteria of 106, and never the ones a browser engine measures.
- **Do not open a bare `DOMDocument`** to read a page's markup. Go through `HtmlDocument`.
- **Do not run the checks, the sitemap or the backup against a staging database** while `site-url`
  points at production.
- **Do not back up code, templates or asset sources.**
- **Do not tar a mirror path.**
- **Do not query `site_redirect` or `site_url_metadata` on the request path** — both are cached, and
  `CacheTagListener` empties them on a write through Doctrine. Do not add a `Redirect` row per casing
  of a path either: an exact row already matches whatever its case.
- **Do not add a `Redirect` row for the trailing-slash variant of a path** — the subscriber falls back
  to the path without it.
- **Do not report a figure in the status `extra` section that calls for no action.**
- **Do not run EasyAdmin's `easyadmin:ai:install` beside `c975l:skills:install`** — it declines to
  overwrite the link this one made, so run either, not both.
