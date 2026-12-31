---
name: c975l-ui-assets
description: "Use this skill when a stylesheet, a script, a font or a design token is involved in a Symfony application built on the c975L ecosystem — how a bundle gets its CSS and JS onto the page without a link tag, how the theme tokens resolve, what the scaffolded theme files own, and which helpers a satellite bundle must reuse rather than rewrite. Triggers on: ui-suggest, suggest.js, ui-read-aloud, read aloud, speech.js, speechSynthesis, ui-mind-map-zoom, mind-map-zoom.js, ui-file-drawer, file-drawer.js, ui.stylesheet, ui.script, BundleStylesheetProviderInterface, BundleScriptProviderInterface, bundle_stylesheets, StylesheetCacheWarmer, site.css, site-theme.css, ThemeVariablesCssListener, theme_variables_css, tokens, --viewport-width, --card-width-compact, --card-grid-min, --card-grid-gap, picture grid, ui-defaults layer, ScaffoldThemeTest, scaffold themes, --primary-ink, PrimaryInkRoleTest, ink tokens, --input-placeholder-color, --label-color, EmailStylesheetTest, resolve_css_variables, CssVariableResolver, emails.css, text-muted, FontProviderInterface, font_preloads, FontFilenameParser, font filename, family name, variable font, importmap, handlers.js, UniqueSlug, BuildFileWriter, c975l_ui.build_dir, BuildDirPass, BlockFocusUrl, pointer-sort, sort-icon, ea-sortable, ui.collection.reordered, PositionSorter, ea-index-sort, infinite-scroll, scroll-buttons, --back-pull-size, --back-pull-opacity, --back-pull-color, backTop, pullDown, infiniteScroll, Paginator, Pagination, paginate, paginateSlice, SQL pagination, PAGE_PARAMETER, KnpPaginatorBundle, toc.js, --icon-filter, layout.html.twig, page layout, bodyClass, bodyClasses, bodyControllers, headingDisplayed, robots, alternates, hreflang, feeds(), atom+xml, summarySocialNetwork, ogImage, ogImageAlt, csp-nonce, csp_nonce, format-detection, telephone=no, preconnect, site-preconnect, analytics_provider, analytics_enabled, AnalyticsExtension, AnalyticsTracker, AnalyticsProviderInterface, MatomoProvider, analytics-provider, analytics-matomo-url, domain_verifications, DomainVerificationExtension, ui-domain-verifications, p:domain_verify, facebook-domain-verification, msvalidate.01, Analytics:Tracker, Analytics:Order, ui_can_hold_flash, flashes, block content, block container, block header, block footer, ignore_missing, Basket:Navbar, basket bar, PaymentBundle, StylesheetProvider, block-thumbs.min.css, block-picker, :has(), nested :has, display contents, block-animation, block-editable, SectionRhythmTest, blocks--tight, form--section, Dialog:Dialog, dialog, commandfor, show-modal, pwa_enabled, PwaExtension, manifest, service worker, sw.js, ui_pwa_icon, maskable, assetlinks.json, config_app_association_android, app-android-package, app-android-fingerprints, ui-pwa-description, TWA, Play Store, display-mode standalone, beforeinstallprompt, install button, app_install, AppInstallType, pwa_play_store_url, pwa_screenshots, pwa#install, pwa-ios-install, apple-touch-icon, ui-pwa-orientation, Pwa:Download, pwa-download, pwa-downloads, ui_pwa_downloads, offline download, c975l-pwa-downloads, AgeGate, AgeVerifier, AgeVerificationProviderInterface, GoCamProvider, age-gate-gocam.js, age_gate_closed, age_verification_url, age_verification_provider, age-verification-provider, age-verification-gocam-partner-id, go.cam, age verification, adult content."
---

# c975L UiBundle — stylesheets, scripts and tokens

> No bundle ever asks an app to add a `<link>` or a `<script>`. It declares, the registry collects, and one compiled stylesheet is served.

**Package:** `c975l/core-bundle` · **Bundle:** `c975L\UiBundle\` · **Twig namespace:** `@c975LUi`

**Key source paths** (relative to this bundle's directory inside the package):
`src/Contract/BundleStylesheetProviderInterface.php`, `src/Contract/BundleScriptProviderInterface.php`, `src/Contract/FontProviderInterface.php`, `src/Service/FontFilenameParser.php`, `src/CacheWarmer/StylesheetCacheWarmer.php`, `src/Service/BuildFileWriter.php`, `src/Service/UniqueSlug.php`, `src/Service/BlockFocusUrl.php`, `src/Service/Paginator.php`, `src/Model/Pagination.php`, `src/Listener/ThemeVariablesCssListener.php`, `src/Listener/BuildDirRestoreListener.php`, `src/Service/StylesheetProvider.php`, `sass/_tokens.scss`, `sass/_block-thumbs.scss`, `scaffold/assets/styles/themes/ui.css`, `assets/js/`, `assets/controllers.js`, `assets/controllers-admin.js`, `templates/layout.html.twig`

**Related skills:** `c975l-blocks`, `c975l-media`, `c975l-forms-emails`, `c975l-js-testing` in this same bundle, and `c975l-config` in ConfigBundle beside it.

## Getting CSS and JS onto the page

A bundle implements `BundleStylesheetProviderInterface` and tags the service `ui.stylesheet` with a
`priority` saying where its sheet belongs in the cascade. Scripts do the same with
`BundleScriptProviderInterface` / `ui.script`, and the back office has its own pair
(`BundleStylesheetManagementProviderInterface`, `BundleScriptAdminProviderInterface`) — **the
dashboard loads `@c975l/ui-bundle/admin.js`, never a site's own `app` entry**, which is what keeps a
site's front-end stylesheet out of EasyAdmin.

`bundle_stylesheets()` returns each sheet separately in debug, and in production a single
`public/bundles/build/site.css` concatenated by `StylesheetCacheWarmer`. A generated sheet under
`bundles/build/` is linked with its own mtime as `?v=`, that directory being served immutable for a
year. The directory is the `c975l_ui.build_dir` parameter (relative to `public/`, edge slashes
trimmed at compile time): a demo context sets its own so its flushes don't overwrite the site's.
`assets:install` empties it with the rest of `public/bundles/`, so `BuildDirRestoreListener` writes
it again once that command succeeds.

**An app** implements the same interface and tags nothing. The scaffolded
`App\Service\ThemeStylesheetProvider` contributes the whole `assets/styles/themes/` directory plus the
app's own `app.css`, read last, so the design keeps the final word.

This bundle's `Service\StylesheetProvider` lists what every site needs. A sheet only some pages want
is compiled but left out of it, the app adding it from its own provider: `block-thumbs.min.css`, the
block-kind silhouettes (see `c975l-blocks`), is the first — the back office gets those same rules
through `sass/management.scss` instead.

**Never import a stylesheet from `assets/app.js`**: AssetMapper addresses a CSS entry by a
`data:application/javascript,` url, which a site's CSP blocks — taking the whole entrypoint down with
it. Symfony's own recipe writes exactly that import.
The same goes for a stylesheet a recipe autoimports in `assets/controllers.json` (`live.min.css` of
`symfony/ux-live-component`): set it to `false`, `c975l:config:check-importmap` warns about one left on.

Importmap entries come from `ImportmapProviderInterface` (ConfigBundle) and are written on the first
`composer update` after installing a bundle; `c975l:config:check-importmap` reports a missing one.

A Stimulus controller of this bundle is registered in `assets/controllers.js` — front office — or in
`assets/controllers-admin.js`, which also mounts the back-office ones on `<body>` itself, EasyAdmin's
layout never writing a `data-controller`. A controller listed in that file's `LAZY_CONTROLLERS` is
imported dynamically, so **`connect()` usually runs after the page's DOMContentLoaded**: read
`document.readyState` rather than subscribing to an event already fired.

**Every barrel joins one Stimulus application per page**: `globalThis.c975lStimulusApp ??= startStimulusApp()`,
never a bare `startStimulusApp()` — each call also registers whatever `controllers.json` enables, so
several barrels starting their own built `live` once per barrel. The site's own
`assets/stimulus_bootstrap.js` takes that same line.

An icon laid on the page itself is an `<img>`, which paints its file's own black and takes no
`currentColor`: the ambience states the treatment in `--icon-filter`, `none` leaving a colored file
alone. `.btn .icon` and `.card-header .icon` carry their own inversion and weigh more.

## The page layout

`@c975LUi/layout.html.twig` is the shell every c975L site renders through, and the **single source for the
`<head>`**. SiteBundle's own layout `{% extends %}` it and adds only what having `Page`s, menus and a navbar
brings; the scaffolded `templates/layout.html.twig` extends whichever of the two is installed, so a site gains
or loses SiteBundle without a template changing. Nothing in the head is written twice. The Atom feeds the
installed bundles contribute are announced there too, from ConfigBundle's `feeds()` Twig function.

**What the template rendering a page may set** - all optional, all read with `is defined`:

| Variable | What it does |
|---|---|
| `title` | The `<h1>` the `heading` block prints, and the `<title>`/`og:title`, suffixed with the site name while the whole stays within 65 characters. Past a listing's first page (`?p=N`), the `<title>` and the description end with "– page N", the h1 staying as it is |
| `headingDisplayed` | `false` keeps the title in the tab and out of the page |
| `robots` | The `robots` meta - `index, follow` by default, `noindex, follow` on an error page. Set it on a page not worth finding |
| `summarySocialNetwork` | The `description` meta and `og:description`, reduced to plain text and cut to 160 characters on a word (`excerpt`) |
| `ogImage` / `ogImageAlt` | The share image and what it shows, when the template knows better than the media library |
| `alternates` | `hreflang => absolute url` for the same page in other languages, the group named whole |
| `bodyClass` | A **block**: the class this one page adds to `<body>` |

**A child layout hands its own values over** as top-level `{% set %}`s - `ogImageMedia`, `headingDisplayed`,
`bodyClasses`, `bodyControllers`. Twig compiles the child's body ahead of the parent's, so they are already set
when the parent reads them: that is how SiteBundle feeds the head from its entities without this bundle knowing
one of them.

**Blocks to fill:** `header` and `footer` are empty here, filled by a layout that has a navbar or footer menus.
`main` wraps `heading`, `flashes`, `container` (holding `content`) and `share` (holding `navigationBottom`);
`container` adds no wrapper of its own. In the head: `meta`, `preconnect`, `fontPreload`, `stylesheets`,
`javascripts`/`importmap`, `title`.

- **The CSP nonce is minted for `script-src` *and* `style-src`** in the same breath and printed once as
  `<meta name="csp-nonce">`: Turbo nonces the inline tags it re-executes with that value *and* its own
  progress-bar `<style>`, so both directives have to carry it. NelmioSecurityBundle mints one nonce per
  response, so two adjacent `csp_nonce()` calls hand back the same string and put it in both.
- **`format-detection` is fixed at `telephone=no`**, a tag the layout always writes: left out, iOS turns
  anything shaped like a number - a date, a reference, a price - into a tappable phone link, restyled and
  pointing nowhere useful. `FormatDetectionMetaTest` asserts it on the shipped template.
- **`bodyClasses`/`bodyClass` land on `<body>`**, not on the content: a screen laid on its own background - a
  photo gallery, a reader - paints the navbar and the footer with it too.
- **Preconnects** merge the `site-preconnect` list with the origin of the audience measurement provider in
  use (`analytics_provider().origin`): tracking off means no connection opened to a third party the site
  sends nothing to. **Audience measurement is a connector**: `analytics-provider` names the service
  (Matomo, `analytics-matomo-url`/`-id`, ships), a new one is a `Contract\AnalyticsProviderInterface`
  (auto-tagged `c975l.analytics_provider`) plus a driver in `assets/js/analytics.js` (`start(settings)`,
  `trackOrder(order)`) and its section in `templates/models/france/providers/analytics-<slug>.*.html.twig`.
  `<twig:c975LUi:Analytics:Tracker />` counts the page view, `<twig:c975LUi:Analytics:Order order="..."/>`
  a paid order in a neutral shape; **a bundle pushing a measure renders that component, never a
  service's own queue (`_paq`) nor its keys**.
- **Domain verifications are a setting, not a template edit**: `ui-domain-verifications` holds `name=value`
  pairs separated by commas, printed by the layout as one `<meta>` each through `domain_verifications()`
  (`Twig\DomainVerificationExtension`). A new service (Pinterest, Meta, Bing) is one more pair; Google is
  verified by DNS instead, which covers the whole domain.
- **The installable web app is the layout's, behind `pwa_enabled()`**: the manifest link, the `theme-color`
  and the `pwa` controller on `<body>`, which registers `/sw.js`. A site turns it on with `ui-pwa-enabled`,
  never by writing its own manifest or worker - `PwaController` builds both from the settings, cuts the
  192px, maskable and iOS 180px icons from the `app-icon` (`ui_pwa_icon`). `/.well-known/assetlinks.json`
  is ConfigBundle's, for a Play Store app once `app-android-package` and `app-android-fingerprints` are set.
  `ui-pwa-description` and the `app-screenshot` graphics feed the larger install dialog. Installed, the
  app hides the footer, the share band and the scroll buttons (`display-mode: standalone`, `sass/_pwa.scss`).
  The same controller drives an install button: any element written `hidden` as its `install` target, shown
  while the browser's `beforeinstallprompt` offer stands, `pwa#install` opening the dialog. On iOS, outside
  the installed app, it opens the layout's `pwa-ios-install` dialog explaining *Share > Add to Home Screen*.
  `ui-pwa-orientation` locks the app in `portrait` or `landscape`.
- **A page presents the app with the `app_install` block**, never a hand-written button: title, text, that same
  install button, the Play Store link (`pwa_play_store_url()`, from `app-android-package`, shown once the
  block's `playStore` box is ticked) and the `app-screenshot` graphics (`pwa_screenshots()`). It draws nothing
  while the app is off and hides itself inside the installed app.
- **Offline downloads are `<twig:c975LUi:Pwa:Download name="..." title="..."/>`** (`pwa-download` controller):
  it keeps the page, its `urls` and its loaded files in the `c975l-pwa-downloads` cache, which no deploy drops
  and the worker serves only offline. `/pwa-downloads` (`ui_pwa_downloads`, `pwa-downloads` controller) lists
  and deletes them, the offline page lists them too. A site never writes its own cache for this.
- **Flashes are read only behind `ui_can_hold_flash()`** - reading `app.flashes` is what starts a session. A
  label outside `success`/`info`/`warning`/`danger` is mapped onto its tint (`error`, `notice`) or falls back
  on `info`, rather than printing black ink on the dark page's own background.
- **An optional bundle's markup is `include`d, never called.** Twig resolves a function call at compile time
  and an include at render time, so a template calling a bundle's function answers 500 on every page of a site
  not installing it, whatever runtime guard wraps it. The share band is
  `include('@c975LSocial/shareButtons/default.html.twig', ignore_missing: true)` for exactly that reason.
- **The basket bar is placed here, once for the whole site** - PaymentBundle's `Basket:Navbar` is
  `include`d with `ignore_missing: true`, outside the `footer` block a site layout replaces, so a site
  without PaymentBundle renders nothing and no site layout has to add it. It mounts the `basket` Stimulus
  controller itself and stays hidden while the basket is empty.
- **A page of short sections rather than a composed one** (ConfigBundle's `/account`) puts `.blocks--tight`
  on its `.blocks` wrapper - the tight step between sections, the room under each title tightened from
  `--section-title-gap` to `--section-title-gap-tight`, its tables flush left - and a form standing
  inside a section takes `.form--section`, flush with the section's edge, its button sized to its label.
- **A confirmation is `<twig:c975LUi:Dialog:Dialog id="..." title="...">`**, a native `<dialog>` opened by
  `<button type="button" commandfor="<id>" command="show-modal">`: no script, the focus kept inside, Escape
  and the cross closing it, `controllers.js` closing one left open before Turbo caches the page.
- **A card that turns over is `<twig:c975LUi:FlipCard:FlipCard>`**, even with faces of your own: its
  `front` and `back` blocks replace a face's title and body (wrap them in `.flip-card-body`), `flip="true"`
  declaring a back given as a block alone, so the fold, the toggle filling the face, `inert` and the focus
  stay the component's rather than a copy of its markup.

## The token layers

Four layers, in this order:

1. **`sass/_tokens.scss`** — this bundle's default for every custom property it reads but does not
   own. They sit in `@layer ui-defaults`, and that layer is the point: a layered rule always loses to
   an unlayered one whatever the source order, so nothing has to be sequenced. An unresolved `var()`
   with no fallback invalidates its whole declaration, which is why a missing token would mean a card
   with *no* border rather than a slightly off one.
2. **Each bundle's own compiled stylesheet.**
3. **The admin's values** — the `theme-*` config entries, compiled by `ThemeVariablesCssListener` into
   `--c975l-*` properties in `bundles/build/site-theme.css`, also inlined into emails through
   `theme_variables_css()`. Colors, fonts and light/dark mode are **the admin's, not a design file's**.
4. **The app's `assets/styles/themes/*.css`**, scaffolded and owned by the app from then on.

**One theme file per bundle, named after it**, holding the tokens *that* bundle reads, every line
shipped commented out at its own default: uncomment to take it over, leave it and it keeps following
the bundle. `ScaffoldThemeTest` fails if a declared token is missing from the file, if a value shown
there is no longer the one in force, or if a line ships uncommented.

**An email rule states its color, it does not read a token mixed out of the palette.** `sass/emails/`
is inlined by `resolve_css_variables`, which substitutes the *admin's* palette and computes any
`color-mix()` right before sending — while the message keeps the plain white `emails/_base.scss` fixes.
So a token derived from `--text`/`--background` (`--label-color`, `--input-placeholder-color`) lands a
near-white grey on white for any site with a dark palette. The blanket `*` rule and `.text-muted` both
state a hex for that reason, and `EmailStylesheetTest` fails if either goes back to a themed color.

**A bundle ships its theme file the day it reads its first token, never before** — `assets` is the one
scaffold directory never overwritten once the target exists, so an empty placeholder installed today
would stay empty forever.

**Declare a token on `:root, [data-theme]`, never on `:root` alone.** A `var()` inside a custom
property's value is substituted where the declaration sits, not where the token is read: on `:root`
only, every derived token resolves once against the root palette and descends already computed, and a
scope opened below cannot repaint it.

**Write with `--primary-ink`, paint with `--primary`.** The brand color is two tokens, told apart by
what the rule does with it: `--primary` is the fill laid on the page (a button's background, a chip, a
band), `--primary-ink` that same color read against it (text, an outline, a rule, a focus ring). They
hold the same value until dark mode, where SiteBundle lightens the ink and leaves the fill its hue — so
a rule writing with `--primary` on a dark ground stays the dark brand color and vanishes into it.
A light page can part them too: a `theme-color-primary` under 4.5:1 against `theme-color-background`
gets `--c975l-color-primary-ink` from `ThemeVariablesCssListener`, the darkened shade `--primary-ink`
reads before `--primary`.
`PrimaryInkRoleTest` fails on any ink property (`color`, `outline`, `border-*`, `text-decoration-color`,
`text-emphasis-color`, `column-rule-color`, `caret-color`, `fill`, `stroke`) reading `--primary`, its
one listed exception being a label on a flat that inverts to a stated white.

**A `:has()` may not be nested inside another**, and a selector doing it is dropped without a word —
the rest of the rule goes on matching, so the sheet half-works instead of failing. A pair of branches
that would read as one `:is()` holding a `:has()` is written as the two relative selectors `:has()`
takes: `:has(+ :is(.a), + :is(.wrapper) > :is(.a))`. `SectionRhythmTest` refuses any nested `:has()`
in the compiled sheet.

**A sibling combinator reads the DOM, where the layout reads the block.** A page's blocks are rendered
inside `.block-animation` (entrance effect) and `.block-editable` (the editor's overlay), both
`display: contents` — so a rule pairing two blocks names both wrappers on **both** ends of the pair, or
it is dropped the day an editor ticks an animation.

**Read the viewport through `--viewport-width`, never as a bare `100vw`.** A `calc()` subtracting a
`var()` from a `vw` length is valid CSS that the W3C validator reports as an *error* ("The types are
incompatible") on every page of a site — read through a custom property the same expression validates,
and resolves identically in every browser. `--card-width-compact` is the one that hit it.

**A grid of pictures reads `--card-grid-min` and `--card-grid-gap`**, never a track of its own:
BookBundle's covers, ShopBundle's products and a site's own collections share one size — the phone's up to
a tablet, `215px` and a `20px` gap from `1024px`. Write `repeat(auto-fill, minmax(min(100%, var(--card-grid-min)), 1fr))`.

Stay out of a theme file: colors and fonts, the per-variant section tokens mixed inside
`.section--bg-*` rules (declaring them in `:root` collapses the three variants — retune
`--section-bg-*` instead), and the tokens JavaScript writes at runtime.

Fonts are uploaded in the back office; `FontProviderInterface` feeds the `font` config kind's select,
and `font_preloads()` returns the files the current theme really uses. An agent uploads them too:
`Mcp\FontTools` gives an editor `ui_font_list`, `ui_font_add`, `ui_font_edit` and `ui_font_delete`, the file
in base64, and `config_entry_edit` writes the family of a `theme-font-family-*` entry. The `@font-face`
rules carry no `unicode-range`: a language whose letters are missing takes a complete file in place of
the current one, never a second file of the same weight.

**The family, the weight and the style are read off the uploaded file's own name** by
`Service\FontFilenameParser`, so the face a theme references is whatever the filename declares — not a
field an editor fills. It reads several trailing segments and not the last one alone (Google puts the
style before the axis segment, `SourceSans3-Italic-VariableFont_wght.ttf`), and it splits the family on
an acronym and on a number: `IBMPlexMono` gives `IBM Plex Mono`, `SourceSans3` gives `Source Sans 3`.
A face whose family name comes out wrong answers to nothing and the browser falls back on a generic —
so a font that renders as the wrong face is a filename question first.

## Listings that grow instead of paging

No listing in the c975L bundles renders page links. A template wraps its items in
`data-controller="infiniteScroll"`, marks the list `data-infiniteScroll-target="list"` and the link to
the next page `data-infiniteScroll-target="next"` with `data-action="click->infiniteScroll#load"`; the
controller fetches that page, appends the items found there and reads that page's own link to know
where to go next. An optional `data-infiniteScroll-target="count"` is filled with the number loaded.
Nothing is hidden by it: without javascript, and for a crawler, that link is the ordinary link to the
next page it looks like, and a failed fetch leaves it clickable.

The pages it walks are cut by **`Service\Paginator`**, this bundle's own. KnpPaginatorBundle is gone,
and so is the Pagination component that rendered nothing but its links.

```php
$books = $this->paginator->paginate($repository->findPublished(), $this->paginator->getPage($request->query), 12);
```

`paginate()` takes the listing **whole**, as an array, and cuts the page out of it - for a caller
reading its rows and sorting them in php. A listing too long for that reads its page and its total in
SQL and hands both to `Paginator::paginateSlice()` (`$pageItems, $page, $perPage, $total`), `paginate()`
being only `array_slice()` in front of it. Both return a `Model\Pagination`, countable and
iterable, so `|length` and a `for` read it as an array. It answers `getCurrentPageNumber()`,
`getPageCount()`, `getTotalItemCount()`, `getItemNumberPerPage()`, `getRoute()` and `query()`:

```twig
<a href="{{ path(books.route, books.query({'p': books.getCurrentPageNumber + 1})) }}"
   data-infiniteScroll-target="next">{{ 'label.next'|trans }}</a>
```

`query()` carries the route's own parameters as well as the request's query, so a listing served under
`/serie/{slug}` keeps its slug and a search or a filter survives the jump. `getPage()` reads the number
from a query bag, `p` (`Paginator::PAGE_PARAMETER`) being the parameter every listing uses.

## Helpers a satellite must reuse

| Helper | Role |
| --- | --- |
| `Service\UniqueSlug::build()` | normalizes a slug and suffixes `-2`, `-3`… until free; the scope stays the caller's |
| `Service\BlockFocusUrl::build()` | the EasyAdmin edit url of a block's owner, jumping to that block's row |
| `Service\BlockMoveRowAttrBuilder::build()` | the `row_attr` the sortable reads to drag a saved block into a container |
| `Service\Paginator::paginate()` | cuts a listing into pages and says what the next page's url is built from - the paginator of the ecosystem, KnpPaginatorBundle being gone; `paginateSlice()` for a page and a total already read in SQL |
| `Service\BuildFileWriter::write()` | the one way to drop a generated stylesheet into `public/bundles/build/` — temp file then `rename()`, so no request ever reads half a sheet |
| `Form\VichImageOptions::default()` | the five Vich upload options |
| `Listener\AbstractBlockCacheInvalidationListener` | the Doctrine wiring of a listener reacting to one kind changing |
| `assets/js/pointer-sort.js` | the drag gesture, mouse and finger alike — reach for it rather than hand-rolling one |
| `assets/js/sort-icon.js` | the move grip both sortables mark their handle with, sized by EasyAdmin's own `.icon svg` |
| `assets/js/ea-sortable.js` | reorders a `CollectionField` whose entry carries a hidden `[position]` field, automatically; the field dispatches a bubbling `ui.collection.reordered` event at a drop, a removal and an added row, for a screen following the order |
| `Form\Util\PositionSorter::sort()` | called on `FormEvents::SUBMIT` for a sortable collection stored as a plain array (a Block's JSON data): the rows in their dragged order, `position` dropped, the submitted order kept as soon as one row has none |
| `assets/js/ea-index-sort.js` | reorders the rows of an EasyAdmin index; a CRUD opts in with `data-reorder-url`, `data-reorder-token` and an optional `data-reorder-group` on its index rows |
| `@c975l/ui-bundle/handlers.js` | the importmap entry a satellite imports the language reading and the translation helper from, rather than copying them |

They are static classes and services rather than traits **on purpose**: a trait shared across packages
is only analysed against callers in the same package, so PHPStan reports its properties as dead in
every bundle that copies it.

## Content for adults only

`<twig:c975LUi:AgeGate age="{{ item.age }}">…</twig:c975LUi:AgeGate>` holds what only an adult may
see behind an age verification: under 18, no service in use (`age-verification-provider` empty, or
naming one whose credentials are missing), or a visitor already verified, and the content renders as
is. The service is a connector (`AgeVerificationProviderInterface`, go.cam shipped as `gocam` with its
driver `assets/js/age-gate-gocam.js`): **never write a service's name, url or protocol into the gate,
a template or a satellite bundle** - a new service is a new provider and a new driver (README, "Adding
an age verification provider"). `AgeVerifier` alone decides, from the result the provider vouches for
and the session's nonce; a bundle gating a purchase or a download asks
`AgeVerifier::isGateClosed($age)` rather than reading the session itself. The gate carries the
session's nonce and the visitor's request: **never inside a cached fragment**. The site opens its
`frame-src` and its `camera`/`microphone`/`publickey-credentials-*` permissions to the service's
origin (see the README's "Age verification").

## Do not

- **Do not add a `<link>` or a `<script>` to a layout** for a bundle's assets. Declare a provider.
- **Do not import a stylesheet from `assets/app.js`.**
- **Do not load a site's `app` entry in the back office.**
- **Do not declare a token on `:root` alone**, and do not read a token without declaring its default.
- **Do not write a bare `vw` length into a `calc()` that also subtracts a `var()`** — use
  `--viewport-width`.
- **Do not nest a `:has()` inside another** — the selector is dropped silently; use the relative
  selector list `:has()` already takes.
- **Do not pair two blocks with a sibling combinator without naming `.block-animation` and
  `.block-editable`** on both ends — both are `display: contents`.
- **Do not write text, an outline or a rule with `--primary`** — that is the fill; ink is
  `--primary-ink`.
- **Do not write `#fff` or `var(--white)` on a `--primary` fill** — a primary may be pale; write
  `var(--button-color)` and invert icons with `--button-icon-invert`.
- **Do not set colors or fonts in a theme file** — they belong to the admin.
- **Do not put a second `@layer` in this bundle's stylesheets.**
- **Do not ship an empty theme file** "for later".
- **Do not share code between bundles through a trait** — use a static class or a service.
- **Do not write a generated file straight to its final path** — write and rename.
- **Do not subscribe a lazily-imported controller to DOMContentLoaded** without reading
  `document.readyState` first.
- **Do not pull KnpPaginatorBundle back in**, and do not render page links - `Paginator` cuts the pages
  and `infiniteScroll` walks them.
- **Do not hand-roll a drag gesture or a move grip** — `pointer-sort.js` and `sort-icon.js` are shared.
- **Do not restate a `<head>` tag in a child layout** — extend `@c975LUi/layout.html.twig` and set the
  variable it already reads.
- **Do not call an optional bundle's Twig function from a shared template** — `include` its fragment with
  `ignore_missing: true`. A call is resolved at compile time and 500s where that bundle is absent.
- **Do not place `Basket:Navbar` in a site layout, a page or a block** — this shell includes it once, and
  a second bar is never filled.
