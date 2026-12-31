# UiBundle

Symfony bundle providing the c975L ecosystem's shared front-end foundation — dynamic blocks, media library, and reusable CSS/JS/font/form registries used by every satellite bundle.

[![GitHub](https://img.shields.io/github/license/975L/CoreBundle)](https://github.com/975L/CoreBundle/blob/main/LICENSE)
[![Packagist Version](https://img.shields.io/packagist/v/c975l/core-bundle)](https://packagist.org/packages/c975l/core-bundle)
[![PHP Version](https://img.shields.io/packagist/php-v/c975l/core-bundle)](https://packagist.org/packages/c975l/core-bundle)

> This bundle ships inside **[`c975l/core-bundle`](../README.md)**, alongside
> [ConfigBundle](../ConfigBundle/README.md) — one package, two bundles, one release. `composer
> require c975l/ui-bundle` is superseded; see the package [README](../README.md) and
> [UPGRADE.md](../UPGRADE.md). The namespace `c975L\UiBundle\` is unchanged.

## Why UiBundle

![UiBundle](../.github/images/UiBundle.svg)

The shared foundation every c975L satellite bundle builds on, alongside [ConfigBundle](../ConfigBundle/README.md): the Block system, media library, shared CSS/JS registries, Forms and Emails all live here so [SiteBundle](https://github.com/975L/SiteBundle), [ShopBundle](https://github.com/975L/ShopBundle), [BookBundle](https://github.com/975L/BookBundle), [GalleryBundle](https://github.com/975L/GalleryBundle) and [SocialBundle](https://github.com/975L/SocialBundle) don't each reinvent them. A satellite bundle adds its own block kind (`BlockRegistryPass`), stylesheet (`StylesheetRegistryPass`) or form action (`FormActionRegistry`) without ever touching UiBundle's code — just tag a service.

See it in action at [bundles.975l.com/pages/ui-bundle](https://bundles.975l.com/pages/ui-bundle), and browse every block kind live in the [block gallery](https://bundles.975l.com/pages/blocks).

---

> **TL;DR** — The Block system: any entity implementing `HasBlocksInterface` carries an ordered collection of typed blocks, each with its own form, template and render cache, edited by drag-and-drop in EasyAdmin. A satellite bundle registers its own block kinds, stylesheets and form actions by tagging a service, never by touching UiBundle. Also here: the media library, the font picker, forms with shared anti-spam, email templates, and the back-office AI assistant.

## Contents

- **Blocks** — [attaching to an entity](#attaching-blocks-to-an-entity) · [built-in kinds](#built-in-block-kinds) · [container kinds](#container-kinds-blocks-made-of-other-blocks) · [registering a custom kind](#registering-a-custom-block-kind) · [setting a block aside](#setting-a-block-aside) · [block gallery](#block-gallery) · [moving between collections](#moving-a-block-between-collections) · [anchors](#anchors-in-page-navigation) · [colored backgrounds](#colored-backgrounds) · [render cache](#block-render-cache)
- **Media** — [Media Library](#media-library) · [satellite media entities](#satellite-media-entities) · [site-wide media](#site-wide-media-favicon-logo-og-image) · [PDF thumbnails](#pdf-thumbnails) · [PDFs reserved to members](#pdfs-reserved-to-members) · [upload progress](#showing-the-progress-of-a-form-that-posts-files)
- **Page shell** — [the page layout](#the-page-layout)
- **Styling** — [automatic CSS injection](#automatic-css-injection) · [no inline styles](#no-inline-styles) · [same, for EasyAdmin pages](#automatic-css-injection-for-easyadmin-management-pages) · [fonts](#fonts) · [font picker](#font-picker) · [reusable Twig components](#reusable-twig-components) · [generic Twig filters and functions](#generic-twig-filters-and-functions)
- **Forms, emails, AI** — [Forms](#forms) · [Captcha](#captcha) · [email builder](#email-builder) · [AI Assistant](#ai-assistant)
- **Visitors** — [ratings](#visitor-ratings) · [reviews](#visitor-reviews) · [reports](#visitor-reports) · [wishlist](#wishlist)
- **Admin** — [EasyAdmin integration](#easyadmin-integration) · [drag-and-drop sortable for other collections](#drag-and-drop-sortable-for-other-collections) · [confirming a title change that rewrites a slug](#confirming-a-title-change-that-rewrites-a-slug)
- **For satellite bundles** — [shared building blocks](#shared-building-blocks-for-satellite-bundles) · [deleting an entity in two steps](#deleting-an-entity-in-two-steps) · [exporting and importing blocks](#exporting-and-importing-blocks) · [forcing a download](#forcing-a-download)
- **Demo sites** — [seeding a demo site](#seeding-a-demo-site)
- **Quality** — [checking a page's layout](#checking-a-pages-layout)
- **For coding agents** — [MCP tools](#mcp-tools) · [AI agent skills](#ai-agent-skills)

## Features

- Dynamic block system with per-kind forms and templates
- Media uploads per block via VichUploader (auto-configured)
- Multi-file upload for kinds that opt in (`slider`, `article` out of the box) - select several files at once instead of adding them one by one
- Drag-and-drop position ordering for blocks and media, at the mouse and at the finger
- One-click duplication of a block or a media row in EasyAdmin, including its files
- A block set aside in one click: kept whole in the database, rendered nowhere, brought back the same way
- Live preview of a newly picked image in EasyAdmin, before saving
- Site-wide media roles (favicon, apple-touch-icon, app-icon, og-image, logo, the two watermark signatures, error-image pool, a native app's app-opening pool) with their own admin screen, retrievable anywhere via `site_media()`
- A shared error page for every status code, showing one of the site's error images or one shipped with the bundle
- Watermarking on upload for entities that opt in, the dark or light signature picked on the luminance of the very corner it lands in
- Admin-editable theme (colors, fonts, light/dark mode) compiled to CSS custom properties, and inlinable into emails
- GDPR cookie banner (`vanilla-cookieconsent` v3, self-hosted), carrying its own enabled/disabled guard
- The page shell every c975L site renders through, and the single source for the `<head>` - SiteBundle's own layout extends it rather than restating it, so a site gains or loses SiteBundle without touching a template
- Media Library in EasyAdmin: browse every `Media` regardless of how it's attached, and see where it's used
- AJAX kind-switcher in EasyAdmin, saving in one go and carrying over what the fields both kinds share already held
- Text kinds, the `card` and the `cta_band` carry a free **Site CSS classes** field, so a site's own theme classes reach a block the bundle knows nothing about (filtered at render, opt-in per kind)
- A `card` and a `flip_card` are sized by the count they make to the row — six compact, three by default, two big — each step read off the page measure rather than written as a width
- Extensible: register your own block kinds via a service tag
- Automatic CSS injection: bundles declare their stylesheets via a service tag, rendered by `bundle_stylesheets()` in Twig
- Reusable drag-and-drop sortable scripts for any EasyAdmin `CollectionField` and for the rows of any EasyAdmin index, plus the touch-capable drag gesture behind them (`assets/js/pointer-sort.js`) on its own, for a bundle sorting something that is neither
- Font-family provider contract (`FontProviderInterface`/`FontRegistry`) plus a generic `FontChoiceType` select, reused by ConfigBundle's font-kind config fields
- Reusable building blocks for a satellite bundle's own Vich-uploaded media entity (`VichMediaTrait`, `MediaFileRemoveListener`) and for serving private files (`PrivateFileResponseFactory`), downloaded as an attachment or drawn inline in the page behind a paywall
- A PDF reserved to signed-in members in one tick: its file leaves `public/`, and `media_url()` links it through a route that sends an anonymous visitor to the login form
- Shared plumbing every satellite bundle needs without needing SiteBundle: unique slugs, block edit URLs, sortable row attributes, generated-stylesheet writing, Vich upload options, block cache invalidation, block export/import
- Visitor ratings for anything at all - a book, a photo, an article - one widget, one table, no mapping on the rated entity, and a scale of 1 turning the whole thing into a "like"
- Visitor reviews on those same terms - a written opinion held back until it is read, a score feeding the very average the stars feed, a "verified" badge a bundle has to vouch for, and the reviews a platform exports sitting beside them
- A wishlist for anything at all, on the same terms: one heart, one table, no mapping on the entity put aside, and a list started anonymously that follows the visitor to their account the moment they sign in
- Adult-only content held behind an anonymous age verification, its service a connector chosen in config (go.cam shipped): one component around it, and the site never learns who the visitor is
- Calculators built entirely in the back-office: a form whose named results are arithmetic formulas an admin types, computed server-side and kept in step as the sliders move, placed anywhere with the `form` block
- Block content translated per language on a site declaring several (`site_translation` table, one screen per language, no column and no migration on the blocks themselves), the medias' own texts included, the default language staying where it was written
- Donovan translating as well as rephrasing: the rich-text toolbar offers each declared language beside the rephrasing styles, on the same key and the same budget
- Generic Twig helpers (`nl2br`, `linkify`, `route_exists`, `template_exists`, `asset_exists`)
- Layout invariants checked without a browser (`Testing\StylesheetCascade`, shipped for the bundles depending on this one), plus `c975l:ui:layout-audit` for what only a rendered page shows
- This bundle's own javascript run in a real browser and read back (`Testing\JsCase`, shipped for the bundles depending on this one), the controllers driven through the markup they ship with rather than checked as text

---

## Requirements

- PHP >= 8.0
- Doctrine ORM
- EasyAdmin
- VichUploader Bundle
- `twig/cache-extra` and `twig/extra-bundle`, both required by the package, for Twig's `{% cache %}` tag. `TwigCachePoolPass` points the `twig.cache` pool the extra bundle declares at `cache.app.taggable`, the pool every c975L bundle empties its tags in — so a fragment tagged `shop_products` or `ui_reviews` goes stale on the very save that empties a block, with no second invalidation to write (see [Block render cache](#block-render-cache)).
- The application's `App\Entity\User` must implement `c975L\ConfigBundle\Contract\UserInterface` — `Block::$user` and `Media::$user` are typed on that contract rather than on the app's own class, which lives in app-space and a bundle cannot reference. ConfigBundle's `prependExtension()` maps the two together through Doctrine's `resolve_target_entities`, so there is nothing else to declare; but a `User` not implementing it makes both stop recording who last edited a row, silently.
- [Ghostscript](https://www.ghostscript.com/) (`gs` binary) installed on the server — required for automatic PDF thumbnail generation (see [PDF thumbnails](#pdf-thumbnails)). Optional otherwise: without it, PDF uploads still work, but no `.webp` thumbnail is generated.
- `chrome-php/chrome` and a local Chrome — only for `c975l:ui:layout-audit` (see [Checking a page's layout](#checking-a-pages-layout)), a development tool. Nothing else needs them, and the command exits cleanly saying so when they're missing.

---

## Installation

### Download

```bash
composer require c975l/core-bundle
```

### Run migrations

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

### Register Stimulus controllers

`controllers.js` (front-end) and `controllers-admin.js` (back-office: `block`, `eaSortable`, `title-confirm`, `imageZoom`, Trix editor integration) each start their own Stimulus app and are loaded as their own `<script type="module">` tag — auto-discovered and injected into the layout/dashboard, nothing to wire by hand there.

Only `animateScroll` and `menu` are imported eagerly. `blockEditOverlay`, `captcha`, `confetti`, `heroVideo`, `imageCompare`, `infiniteScroll`, `mediaPreload`, `password`, `scrollButtons`, `slider` and `videoIframe` are imported dynamically, and registered only when the current document actually contains a matching `data-controller` — AssetMapper treats a dynamic `import()` as lazy, so they get an importmap entry but no `<link rel="modulepreload">`, and a page carrying none of them downloads none of them. The check is re-run on `turbo:load`, so a page reached by Turbo navigation gets its own controllers too. Registering a new front-end controller means adding it to `LAZY_CONTROLLERS` rather than to the imports at the top of the file, unless it genuinely runs on every page.

The `confetti` controller loads its `canvas-confetti` library from the copy vendored in this bundle (`public/js/confetti.browser.min.js`) rather than from a CDN. Point it elsewhere with `data-confetti-script-value="/your/own/path.js"` on the same element. It fires as soon as it connects, `document.readyState` being what it goes by rather than a `DOMContentLoaded` a lazily-imported controller has already missed, and a visitor asking for `prefers-reduced-motion: reduce` gets nothing — not even the library's download.

The `infiniteScroll` controller grows a paginated listing as the visitor scrolls, with no route and no partial template of its own: it fetches the page the listing's own "next" link points to, appends the items found there, and reads that page's own link to know where to go next - or that there is nowhere left. A template opts in with `data-controller="infiniteScroll"` around the whole thing, `data-infiniteScroll-target="list"` on the element holding the items, and `data-infiniteScroll-target="next"` plus `data-action="click->infiniteScroll#load"` on the link to the next page; an optional `data-infiniteScroll-target="count"` is filled with the number of items loaded. Nothing is hidden by any of it: without javascript, and for a crawler, that link is the ordinary link to the next page it looks like, and a failed fetch leaves it clickable. ShopBundle's shop index and BookBundle's three listings use it, and no listing in the c975L bundles renders page links any more.

The pages it walks are cut by `Paginator`, this bundle's own: `paginate(array $items, int $page, int $perPage)` returns a `Pagination`, which holds the items of that page and answers `getCurrentPageNumber()`, `getPageCount()`, `getTotalItemCount()`, `getItemNumberPerPage()`, `getRoute()` and `query()` - what a template builds the "next" link with (`path(books.route, books.query({'p': books.getCurrentPageNumber + 1}))`). It is countable and iterable, so `|length` and a `for` read it as an array. `query()` carries the route's own parameters as well as the request's query, so a listing served under `/serie/{slug}` keeps its slug, and a search or a filter survives the jump; `getPage()` reads the page number from a query bag, `p` being the parameter every listing uses. `paginate()` is handed the listing as a plain array and cuts the page out of it, for a caller that reads its rows whole and sorts them in php. A listing too long for that reads its page and its total in SQL itself and hands both to `paginateSlice(array $pageItems, int $page, int $perPage, int $total)`, which builds the very same `Pagination` - `paginate()` being nothing but `array_slice()` in front of it. It replaced KnpPaginatorBundle, which the bundles no longer depend on.

The listing stops growing while a scroll heading for an anchor is under way: the `scrollButtons` controller below dispatches an `anchor:scroll` event on the document before scrolling, and `infiniteScroll` disconnects its observer until the visitor scrolls by themselves - a wheel, a touch or a key. Without it, the button pulling to the bottom of the page landed in the middle of a listing that kept loading under it, the bottom moving away as it was reached. Anything else scrolling to an anchor - an app's own code, another bundle - gets the same pause by dispatching that event.

The `scrollButtons` controller carries the two buttons a long page is walked with, and the scrolling of every same-page anchor with them - done here rather than by Turbo, which treats a same-page `#anchor` as a full visit. `<twig:c975LUi:Scroll:Buttons />` renders them, and the layout around it owns the two anchors they point at: `id="top"` on the `<body>`, `<span id="bottom"></span>` as its last element (this bundle's shell and SiteBundle's own layout both do). They are ordinary links, so they work with no javascript at all; the controller only adds the smooth scrolling and shows each button once there is something to go back to, or something left below. It shows them by toggling `fade-in`/`fade-out`, `sass/_scroll-buttons.scss` laying them out on those very classes - an inline style is what a nonced `style-src` drops. The corner they sit in is shared with whatever a bundle fixes to the bottom of the viewport (PaymentBundle's basket bar, placed by this shell), which publishes its height as `--bottom-bar-height` on the `<body>`: `bottom: calc(25px + var(--bottom-bar-height, 0px))` steps over it without either bundle knowing the other's classes. **Both sit in that same bottom-right corner**, the one pulling up stacked over the other, rather than one in each corner: the bottom-left is where a cookie banner and a basket bar land, and only the right side is offset by that token.

They are deliberately discreet: `--back-pull-size` (44px, the comfortable touch target) and `--back-pull-opacity` (0.7, lifted to full on hover and on keyboard focus) rule them, `--back-pull-background-color` and `--back-pull-background-color-hover` paint the disc, `--back-pull-color` the arrow. **That resting opacity is set with `filter: opacity()`, not with `opacity`**, and it has to be: the `fade-in` class the controller adds animates the opacity up to 1 and fills forwards, which beats any `opacity` declared in the stylesheet - the `0.6` this rule used to carry was never applied on a single page. **The arrow is an inline `<svg>` painted in `currentColor`**, not the two png files it used to be: an image file paints its own black whatever the theme around it, where the svg follows the token - and costs no request.

The `videoIframe` controller never injects its iframe before consent has been given, and then only once the element nears the viewport. It looks for a consent banner registered as either `cookie-consent` (what this bundle's `<twig:c975LUi:Cookie:Consent />` writes) or `cookieConsent`; with no banner in the page at all it still shows its prompt, and `consent.js` keeps the accord given there for the visit (`sessionStorage`), so a site without a banner never loads a platform unasked.

The `ui-read-aloud` controller reads a text aloud with the voice of the browser, in the language the text is marked with (its closest `lang`, the page's own `<html lang>` by default), for a young reader or one who reads with difficulty: `data-ui-read-aloud-target="text"` on each element to read, in order, and a `<button hidden>` carrying `data-ui-read-aloud-target="button"` and `data-action="ui-read-aloud#toggle"`, the words of the button given by `data-ui-read-aloud-listen-value` and `data-ui-read-aloud-stop-value`. The button shows only in a browser that speaks, a second press stops the voice, and leaving the page silences it. The voice itself is `assets/js/speech.js` (`canSpeak()`, `speak(text, done, lang)`, `silence()`), imported by name as `@c975l/ui-bundle/speech.js` by an app's own controller reading something aloud.

The `ui-mind-map-zoom` controller opens the star of a `mind_map` block over the page on a click or Enter, in a full-screen `<dialog>` where the wheel, a pinch or the buttons zoom it and a drag moves it around, a phone included. It copies the drawing in on the first opening and moves it through a rule of a nonced `<style>` element, an inline style being dropped by a nonced `style-src`. The `ui-file-drawer` controller plays the `file_drawer` game: the name typed takes its place among the other files at every key, sorted by name as a computer sorts them, and the status under the field says the first rule it still breaks (the date first, then the extension, then accents, spaces and punctuation), from the four messages the template hands it as `data-ui-file-drawer-*-value`.

The `ui-suggest` controller fills fields with what a url suggests: `data-ui-suggest-url-value` on the element holding the form, each field marked `data-ui-suggest-key="<key>"`, and a button carrying `data-action="ui-suggest#fill"` and `data-ui-suggest-key-param="<key>"` fills them with that key of the JSON the url answers. A password field filled turns to plain text so that whoever drew it reads it, and nothing changes when the url does not answer. ConfigBundle's children's profiles draw a pseudo and a password this way.

#### The `password` controller

Put `password` in the `data-controller` of any element wrapping your forms — the `<body>` is the usual place — and every `<input type="password">` under it gets a show/hide eye (the `.has-toggle` wrapper and its icon are built client-side, styled by `sass/_forms.scss`, icons served from `public/icons/`). Revealing a password sets its `autocomplete` to `off`, so no password manager writes into a field shown in clear; hiding it back restores whatever the form declared — the `new-password` a sign-up form sets to keep managers from offering the existing credentials is not clobbered.

Two optional checks run on `blur`, driven by data attributes rather than by field names, so any form can opt in:

| Attribute | On | Effect |
| --- | --- | --- |
| `data-password-pattern` | the password field | Validates against that regex. Empty value falls back to the built-in "8 chars, one upper, one lower, one digit, one special" |
| `data-password-confirm` | the confirmation field | Value is the **id** of the field it must match |
| `data-password-message` | either | Overrides the message shown. Defaults come from `assets/js/translations.js` (every language the bundle ships), read through `assets/js/handlers.js`' `translate()`, which picks the language off the document's `lang` attribute |

An invalid field gets `.error` plus an `.error-message` paragraph after it; a valid one gets `.success`. The form's submit button is disabled as long as **any** field the controller watches is in error, not just the last one blurred — a confirmation matching a password that doesn't pass its own pattern leaves the button closed. Set the attributes through your form type:

```php
->add('plainPassword', PasswordType::class, [
    'attr' => ['data-password-pattern' => ''],
])
->add('confirmPassword', PasswordType::class, [
    'attr' => ['data-password-confirm' => 'registration_form_plainPassword'],
])
```

> Until UiBundle 2.0, a form whose fields are named `registration_form_plainPassword` / `registration_form_confirmPassword` still gets both checks with no attribute at all — that pair of ids was hardcoded in SiteBundle's `basic` controller before this moved here. Opting into the attributes above disables the fallback for that field.

Their `importmap.php` entries are added automatically the first time you `composer update` after installing UiBundle — see [Contributing importmap entries from other bundles](../ConfigBundle/README.md#contributing-importmap-entries-from-other-bundles) in ConfigBundle's README, nothing to add by hand.

### Making these controllers available in EasyAdmin (blocks editor, sortable, kind-switcher)

Blocks are managed through EasyAdmin at `/management`, provided by ConfigBundle, in the same `c975l/core-bundle` package. Its dashboard does **not** load your site's main `app` AssetMapper entry — that would drag your front-end stylesheet (and unused front-end controllers) into the back-office and break EasyAdmin's own Bootstrap/AdminLTE styling. Instead, it loads a dedicated entry, `@c975l/ui-bundle/controllers-admin.js` (same automatic `importmap.php` registration as above).

That's it — `eaSortable`, `block`, and Trix are then available on every `/management` page.

Any `/management` form can also be opened straight on one of its fields by adding a `focusField=<property>` query param to its URL — the `fieldFocus` controller opens that field's own tab, scrolls to it and focuses it, instead of dropping the user at the top of a form holding dozens of fields. SiteBundle's page health check advice links this way, BookBundle's display pages from the pencil hovering each of their sections. A `CollectionField` prints neither name nor id of its own — EasyAdmin renders its label as a `<legend>` — so it is reached through the entries it holds, or through its prototype when it holds none.

---

## The page layout

`@c975LUi/layout.html.twig` is the shell every c975L site renders through, and the single source for the `<head>`. SiteBundle's own layout **extends** it and adds only what having `Page`s, menus and a navbar brings, so nothing in the head is written twice; the scaffolded `templates/layout.html.twig` extends whichever of the two is installed, which is what lets a site gain or lose SiteBundle without a template changing.

**What the template rendering a page sets.** All optional, all read with `is defined`, so a template setting none of them still renders:

| Variable | What it does |
|---|---|
| `title` | The `<h1>` the `heading` block prints, and the `<title>`/`og:title`, suffixed with the site name while the whole stays within 65 characters. Past a listing's first page (`?p=N`), the `<title>` and the description end with "– page N", the h1 staying as it is |
| `headingDisplayed` | `false` keeps the title in the tab and out of the page |
| `robots` | The `robots` meta. `index, follow` by default, `noindex, follow` on an error page (`status_code >= 400`) - set it yourself on a page not worth finding, as the review form does |
| `summarySocialNetwork` | The `description` meta and `og:description`, reduced to plain text so a rich-text column can feed it raw without publishing escaped markup |
| `ogImage` / `ogImageAlt` | The share image and what it shows, when the template knows better than the media library does |
| `alternates` | `hreflang => absolute url` for the same page in other languages. A group is read as a whole, so every page of it names all of them, itself included |
| `bodyClass` | A block, not a variable: the class this one page adds to `<body>` |

**What a child layout hands over.** A layout extending this one sets `ogImageMedia`, `headingDisplayed`, `bodyClasses` and `bodyControllers` as top-level `{% set %}`s: Twig compiles the child's body ahead of the parent's, so they are already set when this file reads them - which is how SiteBundle feeds the head from its own entities without this bundle knowing a single one of them.

**The blocks to fill.** `header` and `footer` are empty here, filled by a layout that has a navbar or footer menus. `main` wraps `heading`, `flashes`, `container` (holding `content`) and `share` (holding `navigationBottom`); `container` adds no wrapper of its own, so a layout centring its content on a grid puts one around it. In the head: `meta`, `preconnect`, `fontPreload`, `stylesheets`, `javascripts`/`importmap` and `title`.

**The basket bar.** PaymentBundle's `Basket:Navbar` is included here once for the whole site, with `ignore_missing: true`, so a site without that bundle renders nothing and a site with it never has to place the bar in its own layout. It sits outside the `footer` block - which a site layout replaces - mounts the `basket` Stimulus controller itself, and stays hidden as long as the basket is empty.

`bodyClasses` and `bodyClass` land on `<body>` rather than on the content, so a screen laid on its own background - a photo gallery, a reader - paints the navbar and the footer with it too.

**Preconnects** merge the `site-preconnect` list with the origin of the audience measurement provider in use (`analytics_provider().origin`, see [Audience measurement](#audience-measurement)): a site whose tracking is off never opens a connection to a third party it sends nothing to.

**Flashes** are read only behind `ui_can_hold_flash()`, reading `app.flashes` being what starts a session. A label outside `success`/`info`/`warning`/`danger` is mapped onto its tint (`error` becomes `danger`, `notice` becomes `info`) or falls back on `info`, rather than printing black ink on the dark page's own background, and the message keeps the line breaks it was written with.

**The CSP nonce** is minted for `script-src` and `style-src` in the same breath and printed once as `<meta name="csp-nonce">`: Turbo nonces the inline tags it re-executes with that value *and* its own progress-bar `<style>`, so it has to be carried by both directives. Nonceing `style-src` on every page and not only where an inline `<style>` is rendered is deliberate - a nonce on a directive disables `'unsafe-inline'` for it, so a rule varying page by page would break inline styles on those pages alone.

## The installable web app

Turning `ui-pwa-enabled` on makes the site installable on a phone or a computer, from the browser alone - no store, no build. `PwaController` then serves six routes. While the setting is off, everything but the worker answers 404 and `/sw.js` serves a worker that drops the caches and unregisters itself, since a browser keeps a worker whose update fails:

| Route | What it serves |
|---|---|
| `/manifest.webmanifest` (`ui_pwa_manifest`) | The manifest, built from `site-name` (or `ui-pwa-short-name` under the icon), `theme-color-primary` and `theme-color-background` (written in hexadecimal), the `app-icon` media role (512px, a dashboard alert while it is missing), and - each left out until filled - `ui-pwa-description` and the `app-screenshot` site graphics, which turn Chrome's install prompt into the larger store-like dialog |
| `/app-icon-{192\|180\|maskable}.png` (`ui_pwa_icon`) | The 192px and maskable icons Chrome requires and the opaque 180px one iOS puts on its home screen, cut on the fly from the `app-icon`, cached for a year under a url carrying its upload date |
| `/.well-known/assetlinks.json` (`config_app_association_android`, ConfigBundle) | The Digital Asset Links proving a Play Store app (a TWA) and the site share an owner, from `app-android-package` and `app-android-fingerprints`; 404 until both are set |
| `/sw.js` (`ui_pwa_service_worker`) | The service worker: pages from the network and the offline page when it fails (never for a Turbo frame or a prefetch, nor for a Turbo visit failing online, a redirection off the site, handed back to Turbo), AssetMapper's hashed files from the cache, styles, scripts, fonts and images kept for when the network is gone - 100 files at most, the cache named after the container build so each deploy starts it afresh; offline, the downloaded pages and their files, ranges answered for a recording |
| `/offline` (`ui_pwa_offline`) | The page shown in place of one the network could not bring, kept at the worker's install as an anonymous visitor sees it, the worker listing the downloaded pages in it |
| `/pwa-downloads` (`ui_pwa_downloads`) | *My downloads*: what this browser keeps for offline use, the room it takes, and a button to delete one or all |

The layout then declares the manifest, the `theme-color` and, for iOS which reads neither the manifest's short name nor its icons, `apple-mobile-web-app-title` and the 180px `apple-touch-icon`, and mounts the `pwa` Stimulus controller on `<body>`, which registers the worker; `pwa_enabled()` says whether it does. `ui-pwa-share-target` adds the site to the phone's *Share* menu: the path of a page receiving `title`, `text` and `url` as GET parameters. `ui-pwa-orientation` locks the installed app in `portrait` or `landscape`, left free while empty. Nothing changes in the CSP: the worker and the manifest are served by the site itself. Once installed, the app hides the footer, the share band and the scroll buttons (`display-mode: standalone`).

**The install button.** Chrome offers to install on its own only now and then - a bar the visitor dismisses for months - and otherwise leaves it in its menu. The `pwa` controller keeps the browser's offer (`beforeinstallprompt`) and drives any element written as its `install` target: write it `hidden`, the controller shows it while the offer stands and opens the browser's dialog on `pwa#install`, then hides it once used or once the app is installed. The offer is kept at the module's level, so a Turbo visit, which swaps the body without the browser firing it again, gets the button back. Safari fires no such event: on iOS, until the site is opened as the installed app, the button shows anyway and opens a dialog the layout writes (`pwa-ios-install`), explaining *Share > Add to Home Screen*. SiteBundle's navbar writes one beside its magnifier; a site without it writes its own:

```twig
{% if pwa_enabled() %}
    <button type="button" data-pwa-target="install" data-action="pwa#install" hidden>Install</button>
{% endif %}
```

**The `app_install` block.** Presents the app on a page of the site, composed in the back office: an optional title and text, that same install button, the Play Store link and the `app-screenshot` site graphics the manifest already lists (`pwa_screenshots()`). The link is derived from `app-android-package` (`pwa_play_store_url()`) and shown only once the block's *Show the Google Play link* box is ticked, the package being set before the listing is public. Nothing is drawn while the app is off, and the block hides itself inside the installed app. Not cached, all of it being the site's config and graphics.

**Offline downloads.** A page offers to keep itself for offline use with the `Pwa:Download` component - a story to read, a recording to listen to. The `pwa-download` controller fetches the page, the `urls` it names and the styles, scripts and images it loaded, with a progress bar, into a cache no deploy drops; the worker serves it only once the network is gone, a page online always being the server's. Nothing shows while the app is off or in a browser unable to keep files:

```twig
<twig:c975LUi:Pwa:Download name="story-12" title="{{ story.title }}" image="/cover.webp" urls="{{ ['/audio/story-12.mp3'] }}"/>
```

The `app-screenshot` pool is replaced whole from a folder of images, taken in their name order (`.webp`, `.png`, `.jpg`) and copied, the folder kept as it is so the command can be run again; an empty or missing folder leaves the current screenshots in place:

```bash
php bin/console c975l:ui:app-screenshots path/to/screenshots
```

---

## Deleting an entity in two steps

An entity that carries `TrashableInterface` and `TrashableTrait` is never lost in one click: what its
back-office **delete** writes is a flag, its row and its files staying exactly where they are until a
second, deliberate deletion.

```php
use c975L\UiBundle\Contract\TrashableInterface;
use c975L\UiBundle\Entity\Trait\TrashableTrait;

class GalleryCategory implements TrashableInterface
{
    use TrashableTrait;
}
```

Unlike `HasBlocksTrait` below, the trait carries its own `isDeleted` column mapping — a relation's
mapping differs at every use, a boolean column's never does. Generate a migration after adding it.

`CreationTrait`, `ModificationTrait` (an immutable date each) and `UserTrait` (the account behind the row,
`SET NULL` when it is deleted) carry their own mapping the same way, for any entity holding these columns.
`VichMediaTrait` already uses `UserTrait`. An entity whose column is nullable keeps its own property.

What the trait gives you is only the flag; the two steps are yours to wire, and they are always the same
three moves:

- **`deleteEntity()`** writes `setIsDeleted(true)` and flushes, instead of calling `remove()`. This is
  what spares the cascades and the file listeners — they only ever run from a real removal.
- **The read paths filter it out.** Put the `isDeleted = false` condition in the repository rather than at
  each caller: one caller forgetting it is what puts a trashed entity back on the site. Leave the
  by-slug lookup unfiltered, so the front-office can answer **410 Gone** from the row itself and an
  import can still match a slug the unique constraint holds either way.
- **The index switches** on a `?trash=1` query parameter (`createIndexQueryBuilder()`), where a
  `restore` and a `deletePermanently` action appear. Hold the second one at a higher role: it is the
  only irreversible one.

SiteBundle's `Page` and GalleryBundle's `GalleryCategory` / `GalleryMedia` all work this way, and the
method names match across the three.

## Attaching blocks to an entity

### How block attachment works

Blocks are linked to their owner via a **ManyToMany join table**. The `Block` entity itself has no FK back to any specific owner — this keeps UiBundle fully decoupled from your domain entities. Each owner entity defines its own join table, and the `BlockRemovalListener` (auto-registered by the bundle) removes detached blocks on flush.

### 1. Implement the interface and trait

```php
use c975L\UiBundle\Contract\HasBlocksInterface;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Entity\Trait\HasBlocksTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

class Page implements HasBlocksInterface
{
    use HasBlocksTrait;

    #[ORM\ManyToMany(targetEntity: Block::class, cascade: ['persist', 'remove'])]
    #[ORM\JoinTable(name: 'site_page_block')]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending])]
    private Collection $blocks;

    public function __construct()
    {
        $this->blocks = new ArrayCollection();
    }
}
```

Key points:

- Use `ManyToMany` (not `OneToMany`) — `Block` has no FK back to the owner.
- Name the join table explicitly (e.g. `site_page_block`) to avoid collisions.
- `cascade: ['persist', 'remove']` ensures blocks are saved and deleted with the owner.
- Do **not** add `orphanRemoval` — the `BlockRemovalListener` handles that automatically when you call `removeBlock()`.

### 2. Run migrations

After adding the mapping, generate and run the migration to create the join table:

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

### How block removal works

When you call `$page->removeBlock($block)`, the trait queues the block in a `pendingBlockRemovals` list instead of immediately removing it. The `BlockRemovalListener` (Doctrine `preFlush` listener) then calls `$em->remove($block)` for each queued block before the flush completes. This ensures blocks are properly deleted from the database even though the relationship is ManyToMany.

### Editable block overlay

`ROLE_EDITOR` users (and above) see a small "Edit" hover button on each rendered block, jumping straight to that block on its owning entity's EasyAdmin edit screen. Implement **`Contract\BlockEditUrlProviderInterface::getEditUrls(array $blocks): array`** (tagged automatically, picked up by `ProviderPass`) and return an edit URL keyed by `Block::$id` for every block your bundle owns (e.g. SiteBundle's `Page`) - `Registry\BlockEditUrlRegistry` merges every provider's map, and edit URLs are resolved once per `Blocks.html.twig` collection (one query), not per block. Nothing to do if you don't own blocks or don't want them editable this way.

Call `Service\LegalModelEditUrl::build()` first in your own implementation, as SiteBundle does: a `legal_model` block is edited on its own customization screen (see [Legal models](#legal-models)), not on its row in your form, and that helper answers `null` for everything else.

**An entity of your own gets the same pencil.** Wrap its public page in `<twig:c975LUi:Edit:Entity entity="{{ resistant }}">…</twig:c975LUi:Edit:Entity>`: `entity_edit_url()` finds the CRUD by name (`App\Entity\Resistant` → `App\Controller\Management\ResistantCrudController`) and answers `null` for anyone below `site-role-editor`. Put that wrapper around a render cache, never inside it — a cached fragment is served to every visitor. Inside one, mark elements neutrally instead: `data-edit-entity="<kind>:<id>"` on a card, the kind being the CRUD's route path, and `data-edit-field="<property>"` on a section of a fiche. The `edit-pencils` controller the layout mounts for editors (from `entity_edit_pattern()`) turns those marks into edit urls, a field opening its entity's form on that very field. A block's own template can mark one of its items the same way, `data-edit-item="rows.3"` (a collection property, then the entry's stored key): the pencil opens the block's form on that entry (`focusItem`), as each `comparison_table` row does.

### Where a block sits

The screens listing one kind across the whole site - the "Legal models" one - show where each block lives, which the bundle owning it is the only one to know. Implement **`Contract\BlockLocationProviderInterface::getLocations(array $blocks): array`** (auto-discovered by `ProviderPass`) and return `['label' => …, 'url' => …, 'published' => …]` keyed by `Block::$id`, `url` being the public address the block is read at and `null` when it has none. Nothing implementing it simply means those screens list the blocks with no location - which is what an app running this bundle without any page management gets.

---

## EasyAdmin integration

Add a `CollectionField` using `BlockType` as entry type. The AJAX kind-switcher and drag-and-drop are handled automatically by the Stimulus controllers registered via `@c975l/ui-bundle/controllers-admin.js` — no manual `configureAssets` call is needed:

```php
use c975L\UiBundle\Form\BlockType;

class PageCrudController extends AbstractCrudController
{
    public function configureFields(string $pageName): iterable
    {
        return [
            // ...
            CollectionField::new('blocks')
                ->setLabel(t('label.blocks', [], 'ui'))
                ->setEntryType(BlockType::class)
                ->allowAdd()
                ->allowDelete()
                ->setFormTypeOption('by_reference', false)
                ->hideOnIndex(),
        ];
    }
}
```

### Setting a block aside

Each block row of that collection carries a toolbar in its header: **move** (the drag handle), **duplicate**, **hide**, **delete**. The third one is what lets a page be seen without a block instead of deleting it to find out: it stays in the database with its fields, its medias and its slots, keeps its place in the order, and simply renders nowhere on the front. Clicking it again brings it back exactly as it was.

Nothing is written on click. The toggle drives the row's own `hidden` checkbox (`BlockType`, never shown - the toolbar button is its only control), so the state is stored by the same save as every other field and a form that is abandoned changes nothing. The row is faded in the meantime so a hidden block reads as inactive without being opened.

`BlockExtension::renderBlock()` is the single gate: a hidden block renders as an empty string, wrappers included, whether it is a page's own block, a slot of a container, or rendered by a `render_block()` call of your own. The check sits before the render cache, so toggling it changes the page with no entry to invalidate - and `Blocks.html.twig` drops hidden blocks before its card grouping counts them, a hidden `card` otherwise opening a `.cards` row with nothing to put in it. A hidden block travels through `BlockDataExporter`/`BlockDataImporter` as hidden, so an archive taken mid-redesign restores the page in the state it was exported from.

Upgrading to a UiBundle version that introduces it adds a new `hidden` column to `site_block` - re-run "Run migrations" above after `composer update`.

### Showing a block between two dates

Every block form ends with two optional dates, **Show from** and **Show until**, in the site's time: a video that appears at its release time, a seasonal notice that goes away by itself. `Block::isShownAt()` answers for the hidden flag and both dates at once, and the `block_shown` Twig test reads it at the current time (`symfony/clock`): write `block is block_shown`, never `not block.hidden`, wherever a template filters blocks before rendering them. `BlockExtension::renderBlock()` stays the single gate, out of its dates a block renders as an empty string.

No save happens when a date passes, so the render cache cannot rely on its tags alone: `BlockCacheTagResolver::resolve()` also hands back the closest date to come of the block and of everything its html holds (slots, a shared block's run), blocks out of their dates included, and the entry of `render_block()` and of `render_owned_blocks()` expires at that moment. A `BlockCacheTagProviderInterface` resolver rendering blocks it does not own (SiteBundle's `articles_slider`) declines to be cached while one of them waits for a date. The MCP tools `ui_block_add` and `ui_block_edit` take `showFrom` and `showUntil` (`"2026-12-25 08:00"`, empty to take a date off), `ui_blocks` lists them, and both travel through exports and copies.

Upgrading to the UiBundle version that introduces them adds the `show_from` and `show_until` columns to `site_block` - re-run "Run migrations" above after `composer update`.

### Choosing a block's kind

`assets/js/block-picker.js` puts a visual palette in front of each row's kind `<select>`: a grid of silhouettes and labels, grouped by the categories the select already carries, with a search box over the label, the description and the kind's own slug. It opens as a full-height sheet on a phone and as a centred dialog from a tablet up, so a page can be composed from the device it will mostly be read on. Adding a row opens it straight away (`block-collection.js`), the palette being what a new row has to answer.

The `<select>` is never removed, only hidden by CSS once the trigger is in place (`.ui-block-picker-on`): every kind-change rule of `BlockType` still reads a posted `kind`, and with no JavaScript the select is simply still there. It is not a Stimulus controller, for the same reason `icon-picker.js` isn't one - block rows are cloned into the page long after load, and delegated listeners cover those without anything having to mount them again.

Nothing to wire: `BlockType` writes `data-kind-row` on the row and `data-label`/`data-description` on each `<option>` (`choice_attr`, read off the registry), which is all the palette needs. Styling lives in `sass/management/_block-picker.scss` and `sass/_block-thumbs.scss`.

### Drawing a block kind outside the back-office

The silhouettes are markup plus CSS, no image: five `<b>` parts always written the same way, which `sass/_block-thumbs.scss` shows, hides and arranges per kind. A page listing kinds outside `/management` - a site's own public block showcase - draws them with the **`<twig:c975LUi:Blocks:Thumb kind="banner_title"/>`** component, the very markup the picker builds, and loads `bundles/c975lui/css/block-thumbs.min.css` from its own `BundleStylesheetProviderInterface`. That sheet is deliberately not in `StylesheetProvider`'s own list - a site with no showcase page has no use for it - while the back-office gets the same rules through `sass/management.scss`.

A kind the stylesheet declares no rule for still draws the generic silhouette, so a bundle adding a kind never ships a blank tile.

### Which choice fields get a search box

`Form\Extension\ChoiceAutocompleteExtension` decides, for **every choice field of every bundle**, whether it renders as a plain `<select>` or as EasyAdmin's searchable TomSelect widget — the rule being the length of the list, never which bundle declared the field. Below `AUTOCOMPLETE_THRESHOLD` (10 options) a native select is faster to use and keeps its empty "none" option selectable; at or above it, the search box. A `multiple` field always gets the widget however short, the native multi-select asking for ctrl+click.

Written once as a form type extension rather than as a `data-ea-widget` attribute repeated field by field: an attribute nobody remembers to add is what made two neighbouring selects of the same screen behave differently. Extending `ChoiceType` covers `EntityType` and EasyAdmin's own `ChoiceField`/`AssociationField` too, all three being built on it, and the attribute is inert outside the admin where no script reads it.

It therefore **overrides EasyAdmin**, which hands the widget to every non-expanded `ChoiceField` and `AssociationField` there is — a field cannot opt back into a search box below the threshold. Two cases stay exempt: an expanded field (radios and checkboxes, a layout of their own), and a list fed by an endpoint (`data-ea-autocomplete-endpoint-url`), whose length is not something this can count. A `data-ea-widget` naming a widget of *another* name is a deliberate ask and is left alone.

The searchable widget's "clear" cross is shown as soon as the field holds a value, rather than on hover/focus alone as EasyAdmin ships it: TomSelect drops the empty option from its own list, so that cross is the only way back to no value at all.

---

## Drag-and-drop sortable for other collections

Drag-and-drop reordering is handled automatically by the `eaSortable` Stimulus controller registered via `@c975l/ui-bundle/controllers-admin.js`. No `configureAssets` call is needed.

**Requirement:** each collection item must contain a hidden `position` field whose `name` ends with `[position]`. The script detects it automatically.

Expose a hidden `position` field in your collection entry type and order the collection by position on the entity side — the grip handle and drag behaviour are added automatically.

The positions are written in the order shown at a drop, at a removal, and at an added row when two rows tie or one has none; otherwise the new row simply takes the highest position plus one. Each time, the field dispatches a bubbling **`ui.collection.reordered`** event, for a screen following the order — SocialBundle's links preview reorders its own items on it.

### A collection stored as a plain array

A collection kept in an array rather than in entities — a Block's JSON `data` — has no entity to order by position: the array order is what gets rendered. Call **`Form\Util\PositionSorter::sort($rows)`** on `FormEvents::SUBMIT` and store what it returns: the rows in their dragged order, `position` dropped. As soon as one row comes without a position (nothing dragged, so nothing renumbered), the submitted order is kept as is; two rows on the same position keep the order they were submitted in.

### At the finger

Reordering works the same on a touch screen. It runs on Pointer Events, not on the native HTML5 drag and drop it used to: no touch browser can be counted on to emit `dragstart` at all, and the `draggable` attribute that was armed on `mousedown` was never even set in time — a touch emits its emulated mouse events only once the gesture is already over.

Two things differ from the mouse, both deliberate:

- **A row is picked up by its move handle**, not by anywhere on its header bar. Making the whole bar a drag zone at the finger takes `touch-action: none` over all of it, and the back-office would stop scrolling from everywhere a row header sits; the header stays a grab zone for the mouse alone. The handle is given a wider hit area on a coarse pointer in exchange (`sass/management/_block-collection.scss`).
- **The page scrolls itself** when the pointer comes within 60px of the top or bottom of the viewport — the browser did that on its own during a native drag, and a collection taller than the screen would otherwise only be sortable as far as the screen shows.

### When a drop is refused

Dragging a saved block into a container is persisted server-side (`BlockMoveController`, the form would otherwise re-create the block and lose its media), so a drop can be refused: a kind that container doesn't take, a target belonging to another entity. The row goes back where it was picked up and the reason is shown in a Bootstrap modal (`assets/js/admin-modal.js`, exporting **`showAdminMessage(title, message, closeLabel)`** for any admin script needing to say something), not in a native `alert()`. The refusal an editor can act on — the moved kind isn't allowed in that container — carries its own translated message; anything else stays a plain "the move failed". EasyAdmin's own `#modal-action-confirmation` is deliberately not borrowed for this: its button keeps whatever handler the last opened action attached to it, so a click meant to dismiss a message could run a delete.

### Reordering the rows of an index

`assets/js/ea-sortable.js` handles a `CollectionField`, whose new order the surrounding form carries. An entity living as index rows has no such form, so `assets/js/ea-index-sort.js` persists the drop on its own. It is registered and mounted on `<body>` by `@c975l/ui-bundle/controllers-admin.js` like the rest, and stays a no-op until a CRUD opts in from its own `entity_row_attributes` block:

```twig
{% block entity_row_attributes %}
    data-reorder-url="{{ ea_url().setAction('reorder') }}"
    data-reorder-token="{{ csrf_token('my_entity_reorder') }}"
{% endblock %}
```

| Attribute | Role |
| --- | --- |
| `data-reorder-url` | Where the new order is POSTed. Its absence is what leaves an index alone |
| `data-reorder-token` | CSRF token, checked by the action |
| `data-reorder-group` | Optional: scopes a drag to the rows sharing it, for an index holding several sortable sets. Left out otherwise |

The grip is prepended to the `position` cell, so the field has to be visible on the index — the rest of the row keeps working normally, EasyAdmin's own row action still opening the edit page on a plain click. The request body is `{group, ids, _token}`, `ids` being the ids in their new display order, and the action answers `{positions: {id: position}}` — what it actually persisted, which the browser cannot deduce on a paginated index reordering one slice of a table. SiteBundle's `CollectionItemCrudController` (one group at a time, renumbered from 0) and ShopBundle's `ProductCrudController` (unfiltered and paginated, the dropped rows taking back their own slots among the whole catalogue) are the two worked examples.

### Reusing the gesture elsewhere

`assets/js/pointer-sort.js` is the gesture layer on its own, and knows nothing about EasyAdmin: it exports **`addSortGesture(zone, options)`**, which arms `zone` as a place a drag can start from and hands the caller back four hooks. Where a dragged element should land, and what to do once it has, stay entirely with the caller — the shapes differ too much between a vertical list of rows, a wrapping grid of thumbnails and a table for a single answer to fit all three.

| Option | Role |
| --- | --- |
| `item` | The element to drag — an element, or a function receiving the `pointerdown` event and returning one |
| `touch` | `false` restricts the zone to the mouse (see above). Otherwise the zone gets `touch-action: none` |
| `mouse` | `false` restricts the zone to the finger and the stylus |
| `hold` | `true` makes a finger stay still `HOLD_DELAY` ms (exported, 400) before the item is lifted (`.ui-sort-held`), a quicker move scrolling the page as usual: a whole tile or line can then be a zone without the page losing its scrolling. The zone gets `.ui-sort-zone-hold` instead of `touch-action: none`, and neither the long press menu nor the tap it would end in reach it. The mouse never waits |
| `ignore` | Selector a `pointerdown` inside of never starts a drag from |
| `onStart(item)` | The gesture just became a drag — the pointer travelled past 5px. A shorter one is a click, and none of these four hooks ever fires for it |
| `onMove(item, x, y)` | The pointer moved, in viewport coordinates. The dragged element is out of hit-testing for the whole gesture, so `document.elementFromPoint(x, y)` answers with what is *under* it |
| `onDrop(item)` | Released |
| `onCancel(item)` | The browser took the gesture back (a system gesture, a context menu) — put the element back where it was picked up |

A wrapping grid of thumbnails, from its own Stimulus controller:

```js
import { addSortGesture } from '@c975l/ui-bundle/pointer-sort.js';

this.itemTargets.forEach(tile => addSortGesture(tile, {
    item: tile,
    onMove: (dragged, x, y) => {
        const over = document.elementFromPoint(x, y)?.closest('[data-media-id]');
        if (over && over !== dragged) over.before(dragged);
    },
    onDrop: () => this.save(),
}));
```

The `@c975l/ui-bundle/…` specifier is reachable from any bundle requiring `c975l/core-bundle` — the importmap entry is contributed automatically, same as the two controller entrypoints above. This is one of the few things worth importing across bundles rather than copying: a hand-rolled drag is where the touch support, the edge scrolling and the click suppression get quietly left out.

Near the edges, the nearest box of the dragged element that scrolls on its own (a dialog, a panel) scrolls, the page otherwise. The module adds `.ui-dragging` to the dragged element and swallows the click a drag would otherwise leave behind; everything else — the highlight, the drop styling, the persistence — is the caller's. `assets/js/ea-sortable.js` is the worked example, cross-collection moves included, and `assets/js/ea-index-sort.js` the shorter one. Both mark their handle with the grip `assets/js/sort-icon.js` exports.

---

## Confirming a title change that rewrites a slug

A record whose slug is built from its title has its public url changed by any rename. The `title-confirm` controller, registered by `@c975l/ui-bundle/controllers-admin.js`, asks the admin to confirm before the title field accepts a single keystroke, through EasyAdmin's own action-confirmation modal.

Mount it on the title field of your CRUD controller, with the message to show:

```php
TextField::new('title')
    ->setFormTypeOption('attr', Crud::PAGE_NEW === $pageName ? [] : [
        'data-controller' => 'title-confirm',
        'data-action' => 'focus->title-confirm#confirm click->title-confirm#confirm',
        'data-title-confirm-message-value' => $this->translator->trans('confirm.title_change', [], 'your_domain'),
    ]),
```

Leave the "new" page out, as above: the modal it reuses is only rendered on the edit/index/detail pages, and a record being created has no slug to preserve yet.

---

## Showing the progress of a form that posts files

A form carrying files holds the screen for as long as the transfer lasts, plus whatever the server then does with what it received — a batch of fifty photos to resize and watermark is minutes of a page showing nothing at all, which reads as a click that never registered and is clicked again. The `upload-progress` controller, registered by `@c975l/ui-bundle/controllers-admin.js`, sends the form over `XMLHttpRequest` instead (the only api a browser reports upload progress on) and states the two phases apart: the transfer, counted in megabytes, then the processing, which has no percentage to give and is shown as an indeterminate `<progress>`. The submit button is taken away for the whole wait and handed back if the network refuses the batch.

Arm it from the form type, through `Service\UploadProgress`:

```php
public function configureOptions(OptionsResolver $resolver): void
{
    $resolver->setDefaults([
        'attr' => $this->uploadProgress->formAttr(),
    ]);
}
```

`formAttr()` composes with what the form already declares rather than replacing it — a form carrying a controller and an action of its own (a client-side check of the selection, say) keeps both, Stimulus reading either attribute as a space-separated list:

```php
'attr' => $this->uploadProgress->formAttr([
    'data-controller' => 'gallery-upload-limits',
    'data-action' => 'change->gallery-upload-limits#check',
]),
```

Then answer the submission with the url rather than a redirect, in whichever controller receives it:

```php
// Instead of $this->redirect($url)
return $this->uploadProgress->redirect($request, $url);
```

That last line is the one thing the bar cannot do on its own: `XMLHttpRequest` follows a 302 by itself, so the arrival page would be built — and its flash message read — inside a request nobody ever sees, leaving the screen that finally loads without the "saved" it was meant to show. Sent by anything else (a browser running no JS, a plain form post), the same call redirects as before, so nothing has to be duplicated for the two cases.

Anything the server answers that is not that json is taken to be the form itself rendered again with its errors, and swapped in place of the one on screen — Stimulus watches the document, so every controller the new markup carries reconnects on its own. The panel (`<progress>` plus a `role="status"` line, styled by `sass/management/_upload-progress.scss`) is built by the controller, above the submit button that started the wait; a template wanting its own renders it and declares the `panel`, `bar` and `status` targets instead.

The controller works from a `<div>` wrapping the form as well as from the form itself, which is what an EasyAdmin CRUD screen leaves available — it renders the form as a whole, and a submit event reaches the wrapper all the same. Mounted on an element holding no form at all, it simply steps aside and the browser submits as it always did.

---

## Built-in block kinds

![UiBundle blocks](../.github/images/UiBlocks.png)

One tile per kind, captured on the showcase at [bundles.975l.com](https://bundles.975l.com/pages/blocks/Ui) - a kind with several variants shows only its first one, and a kind with no example there has no tile. Colors are the showcase's own theme, not what a site with its own theme renders.

The bundle ships the following kinds out of the box (see `config/services.yaml` for the exact service definitions):

| Kind | Category | Form type | Template |
| --- | --- | --- | --- |
| `ai_search` | Elements | `AiSearchType` | `blocks/AiSearch.html.twig` |
| `alert` | Elements | `AlertType` | `blocks/Alert.html.twig` |
| `app_install` | Elements | `AppInstallType` | `blocks/AppInstall.html.twig` |
| `article` | Elements | `ArticleType` | `blocks/Article.html.twig` |
| `audio` | Media | `AudioType` | `blocks/Audio.html.twig` |
| `banner_title` | Media | `BannerTitleType` | `blocks/BannerTitle.html.twig` |
| `block_group` | Page sections | `BlockGroupType` | `blocks/BlockGroup.html.twig` |
| `button` | Elements | `ButtonType` | `blocks/Button.html.twig` |
| `card` | Elements | `CardType` | `blocks/Card.html.twig` |
| `collection` | Page sections | `CollectionType` | `blocks/Collection.html.twig` |
| `collection_entry` | Page sections | `CollectionEntryType` | `blocks/CollectionEntry.html.twig` |
| `contact_details` | Elements | `ContactDetailsType` | `blocks/ContactDetails.html.twig` |
| `cta_band` | Page sections | `CtaBandType` | `blocks/CtaBand.html.twig` (button optional: shown only with both a label and a target) |
| `document_download` | Elements | `DocumentDownloadType` | `blocks/DocumentDownload.html.twig` |
| `expertise_banner` | Page sections | `ExpertiseBannerType` | `blocks/ExpertiseBanner.html.twig` |
| `comparison_table` | Page sections | `ComparisonTableType` | `blocks/ComparisonTable.html.twig` |
| `feature_bar` | Page sections | `FeatureBarType` | `blocks/FeatureBar.html.twig` |
| `favorite_link` | Navigation | `FavoriteLinkType` | `blocks/FavoriteLink.html.twig` |
| `file_drawer` | Page sections | `FileDrawerType` | `blocks/FileDrawer.html.twig` |
| `flip_card` | Elements | `FlipCardType` | `blocks/FlipCard.html.twig` |
| `faq` | Page sections | `FaqType` | `blocks/Faq.html.twig` |
| `form` | Forms | `FormPickerType` | `components/Form/FormBlock.html.twig` |
| `hero` | Page sections | `HeroType` | `blocks/Hero.html.twig` |
| `image` | Media | `ImageType` | `blocks/Image.html.twig` |
| `image_compare` | Media | `ImageCompareType` | `blocks/ImageCompare.html.twig` |
| `legal_model` | Legal | `LegalModelType` | `blocks/LegalModel.html.twig` |
| `map` | Media | `MapType` | `blocks/Map.html.twig` |
| `mind_map` | Page sections | `MindMapType` | `blocks/MindMap.html.twig` |
| `portfolio_grid` | Page sections | `PortfolioGridType` | `blocks/PortfolioGrid.html.twig` |
| `process_steps` | Page sections | `ProcessStepsType` | `blocks/ProcessSteps.html.twig` |
| `progress_bar` | Elements | `ProgressBarType` | `blocks/ProgressBar.html.twig` |
| `progress_tracker` | Elements | `ProgressTrackerType` | `blocks/ProgressTracker.html.twig` |
| `flex_column` | Page sections | `FlexColumnType` | `blocks/FlexColumn.html.twig` |
| `flex_columns` | Page sections | `FlexColumnsType` | `blocks/FlexColumns.html.twig` |
| `section_cards` | Page sections | `SectionCardsType` | `blocks/SectionCards.html.twig` |
| `section_features` | Page sections | `SectionFeaturesType` | `blocks/SectionFeatures.html.twig` |
| `shared_block` | Page sections | `SharedBlockPickerType` | `blocks/SharedBlock.html.twig` |
| `slider` | Media | `SliderType` | `blocks/Slider.html.twig` |
| `text_hook` | Text | `TextHookType` | `blocks/TextHook.html.twig` |
| `text_readmore` | Text | `ReadmoreType` | `blocks/TextReadmore.html.twig` |
| `text_section` | Text | `TextSectionType` | `blocks/TextSection.html.twig` |
| `video` | Media | `VideoType` | `blocks/Video.html.twig` |
| `video_grid` | Page sections | `VideoGridType` | `blocks/VideoGrid.html.twig` |
| `video_iframe` | Media | `VideoIframeType` | `blocks/VideoIframe.html.twig` |

> **Maintenance note:** update this table whenever a kind is added, renamed, or removed in `config/services.yaml`.

### The mind map (`mind_map`)

A centre, up to eight branches and up to six leaves per branch, one per line, drawn as a star by `MindMapLayout`: the branches on an inner ring, their leaves fanned out beyond them, each text leaning away from the centre and wrapped so it stays inside the drawing. Twig reads that layout through `ui_mind_map_layout(branches)` and `ui_mind_map_root_lines(root)`, so another drawing of the same map - a slide, a printed sheet - lays it out the same way.

The SVG is drawn in `currentColor`, with its fills written as attributes rather than classes so that a PDF engine applying no stylesheet to an inline SVG (WeasyPrint) still draws it; on screen `sass/_mind-map.scss` repaints it from the theme (`--text`, `--background`, `--font-family-body`, `--font-family-title`) in `--mind-map-color`, `--primary-ink` unless a site points it elsewhere. Each node carries its place in reading order in `data-order`, turned into `--order` by the stylesheet, for a site drawing the nodes one by one with an `animation-delay` of its own. A click on the star opens it over the page (`ui-mind-map-zoom`, see above).

### The drawer game (`file_drawer`)

Files already well named, one per line, a file to rename (its starting name, with its extension) and the date its new name has to start with, written `YYYY-MM-DD`. The reader types a new name and watches the file jump to its place among the others, sorted by name as a computer sorts them (`ui-file-drawer`, see above). Without javascript the drawer shows the file under its starting name, in its place.

### Contact details (`contact_details`)

One kind, two outputs: the panel a visitor reads, and the schema.org graph a search engine reads - both built from the same fields, so a phone number is typed once. **Every field is optional**, which is why the graph is published as a `<script type="application/ld+json">` rather than as microdata: a field left empty is simply dropped from it, where an `itemprop` pinned to a displayed element would have left an empty node behind, and the layout is free to change without touching the structured data. It also lets the block publish what it doesn't display - the absolute logo URL, and the GPS coordinates.

`ContactSnippetBuilder` assembles that graph (and `ContactSnippetBuilder::TYPES` holds the schema.org types the form offers, all `LocalBusiness`/`Organization` subtypes). The one field that isn't fully optional in effect is the **name**: without it no graph is published at all, a business node without a name indexing nothing, and the block renders as a plain display block.

**The business named like the site is the site's publisher.** When the block's name is the ConfigBundle `site-name`, its graph takes the `@id` of SiteBundle's publisher node (`JsonLdBuilder::publisherId()`), so a search engine merges the two into one entity instead of reading two businesses on the home page. Any other name - a partner, a second agency - stays a node of its own, and so does every block of a site whose `site-schema-type` is `Person`.

The **profiles naming that same business elsewhere** - a Google listing, a social account, a directory entry - reach the graph as its `sameAs`, the property tying the site and those profiles into one entity where `hasMap` only says a map of the place exists. They are no field of this block: the bundle holding those urls is the one that knows them, so it implements `Contract\SameAsProviderInterface::getSameAs(): array` instead (auto-discovered the same way as `BlockFixtureProviderInterface`, no tag needed - see `Registry\SameAsRegistry`/`DependencyInjection\Compiler\ProviderPass`), and every provider contributes. The registry is read at render time rather than merged at compile time, a provider reading its urls from the database, and it drops the empty ones and de-duplicates across providers - the same profile named by two bundles would otherwise be published twice, which reads as two entities. Nothing implementing it simply means no `sameAs` at all, dropped like every other empty field.

**Opening hours** are a collection of ranges, not one line per day: a business closing for lunch fills in two rows over the same days (`Monday…Friday 9:00-12:00`, then `Monday…Friday 14:00-18:00`), each becoming its own `OpeningHoursSpecification`. A day no row names is closed. Both times are native time pickers (`TimeType`, `input_format: 'H:i'`), so the value stored in the block's data is already the `HH:MM` schema.org publishes - `ContactSnippetBuilder` drops anything else rather than guessing at it, a misread `6pm` being enough to publish a closing hour before the opening one. On the display side, the `contact_week()` Twig function lays them out day by day instead: every day of the week gets its own line, its ranges side by side earliest first (`Monday 09:00 - 12:00, 14:00 - 18:00`), and a day no row names reads `Closed` rather than being left out - a visitor looks up one day, and finds it on one line.

The **website** and **map** fields are `UrlType`s with `default_protocol: 'https'`, and carry a `Url` constraint (the e-mail an `Email` one): a bare `example.com` would otherwise render as a relative `href` - resolved against SiteBundle's sitewide `<base href>`, so pointing back at the site - and reach the graph non-absolute, which schema.org takes no notice of.

**The link to the map can be built rather than pasted.** Ticking the box (stored as `googleMapsLink`, its name from when Google was the only service) has `Service\MapLinkBuilder` assemble it from what the block already holds - the coordinates first, which name one point, and failing that the postal address, which is a search whose first answer the service picks. It points at the service the site draws its maps with (`ui-map-provider`: OpenStreetMap for `leaflet`, Google Maps URLs for `google`), through `map_place_url()`: a plain link, no key, no billing account, no script loaded into the page. The **map field above still wins** when both are filled - a business with a listing of its own has an address worth more than a search built from its street. The link is resolved once in the component, so the "Directions" button and the graph's `hasMap` can never point at two different places, and a block naming neither a street nor a town builds nothing at all.

An attached image is used as the logo, shown beside the name and published as the graph's `image` - the block declares no `media_required`, so it stays optional like everything else.

The **e-mail is displayed as plain text, never as a `mailto:` link** - a linked address is the first thing a harvester follows. It is still published in the graph, which is read by consumers rather than crawled for addresses. The phone numbers keep their `tel:` links.

The panel lays its fields out on an `auto-fit` grid rather than in one label/value column, so it fills whatever width it is given: a row of fields across a full-width slot, a single column inside a `flex_column`, with no breakpoint of its own (`--contact-details-col-min`, `210px`, being the narrowest a field column gets before the grid drops one). Its colors read the `--section-*` tokens first, each with the bundle's own neutral as the fallback, so dropping it inside a colored flat inverts it along with everything else sitting there - see "Colored backgrounds" above.

Dropped straight on a page, the block has no `.section-wrap` around it to hold it on the page measure, so `sass/_contact-details.scss` gives it one of its own: it takes the room it is given and stops at `--section-wrap-max-width` / `--body-max-width` (`1440px`), gutters included, which lines its fields up with any section above or below it. Those gutters are **margins**, not the padding `.section-wrap` uses - the panel paints a border and a background, which have to stay inside them - and the measure is read through a `calc()` taking them off it. Inside a `flex_column` or a `section_cards` slot none of it applies: the panel is not a child of `.blocks` there, and goes on filling its cell. `SectionWrapMeasureTest` locks the rule.

### The map (`map`)

A list of places, each with a name, an optional text and an optional link, drawn as a map. An editor places each one **either by its address or by its GPS coordinates**, and says which: an address is what a shop or a venue has, coordinates are the only way to pin something no postal address names - a crash site, a clearing, a memorial in a field.

**The list of places is the content, the map is what the browser makes of it.** The block renders that list server-side, every entry carrying a link to the place on OpenStreetMap, and the map is drawn over it afterwards. A visitor with no JavaScript, a browser that never got the library, a Google key that was refused - all keep the addresses and their links, which is also what a crawler reads and the only version of the block a keyboard and a screen reader can work through. The list stays on screen under the drawn map for that last reason.

**A long listing can be handed to a picker instead.** The block's `list` option (`list="select"` on the component, `full` by default) renders a `<select>` of the places, hidden, which the controller reveals in the list's place as soon as the map is scheduled - so the page does not reflow when the map arrives. Picking a place brings the map onto its marker and opens its popup, a place picked before the library has loaded being found once it draws; the first option takes the map back onto every place. A map that never draws gives the written-out list back, a visitor with no JavaScript never loses it, and a printed page shows the list rather than the menu. `--ui-map-select-background` and `--ui-map-select-color` paint the control.

**Which service draws it is a site-wide setting, not a field of the block.** `ui-map-provider` picks between `leaflet` (OpenStreetMap tiles, the default), `openfreemap` (OpenFreeMap's vector tiles) and `google`, and `ui-map-google-api-key` holds the key the last one needs, flagged `sensitive`. An API key and a billing account are a decision taken once for the site, where a per-block choice would ask an editor composing a page to take it again on every map they place. The service is a connector: a `Contract\MapProviderInterface` (`Map\LeafletProvider`, `Map\OpenFreeMapProvider`, `Map\GoogleMapsProvider`), chosen through `Service\MapProviderResolver` - Leaflet when the setting names nothing known - answers whether it needs consent and is usable, the settings its driver draws with, the link to a place on its own map and the origins a policy has to allow; `ui_map_settings()` hands all of it to the component, and `assets/js/map.js` loads the provider's driver (`map-leaflet.js`, `map-openfreemap.js`, `map-google.js`) by slug, keeping its library loaded once per page.

**Adding a map provider**: a service implementing `Contract\MapProviderInterface`, auto-tagged `c975l.map_provider`; a driver beside `assets/js/map-leaflet.js`, registered in the driver map of `assets/js/map.js` under its slug (`load(settings)` resolving to its library, `draw(controller, library)` answering the map, `blocks(uri)` telling a policy violation of its own); its slug in the `choices` of `ui-map-provider`, and its paragraph in `templates/models/france/providers/map-<slug>.*.html.twig` when it hands visitors' data to a third party. The `c975l_ui.map.*_origins` parameters list the shipped providers' origins, a provider added later naming its own.

**On the OpenFreeMap option.** Free, without a key, an account nor a cookie, and never gated: its style (`liberty`) is drawn by MapLibre, served by this bundle (`public/js/maplibre-gl.js`, its worker and its stylesheet, BSD-3-Clause), sharp at every zoom and about 415 kB compressed where Leaflet takes 43. Places are named in the page's language (`<html lang>`), the style's own choice being English. **It draws with Leaflet whenever it cannot draw itself** - a browser without WebGL 2, a style that does not answer within 8 seconds, a policy refusing its host - so its settings and its origins carry Leaflet's too. The two scripts are vendored under a `.js` name, upstream's `.mjs` being a type some servers do not know, and the worker's url is handed to the library because AssetMapper versions its name.

**On the Google option.** It needs a billing account with a card on file, even to stay inside the monthly free tier, and it writes cookies of its own - so the block holds it behind the same consent contract as `video_iframe`: a banner element matching `[data-controller~="cookie-consent"]` and vanilla-cookieconsent's `content` category (see `assets/js/map.js`). No banner in the page: the block asks in place all the same, `consent.js` keeping the accord for the visit. OpenStreetMap tiles are never gated: they write no cookie, the visitor's IP being all that reaches the tile server. The `sensitive` flag on the key hides it in the back-office and nothing more - a browser key is necessarily published in the page a visitor loads, and what protects it is the HTTP-referrer restriction set on it in the Google Cloud console.

**Addresses are geocoded once, when the block is saved**, by `MapGeocoder` against Nominatim, and the coordinates it resolved are stored beside the address - so a page carrying a map never geocodes anything while a visitor waits for it, and a block saved again is not geocoded again (the stored `geocodedAddress` is what says the address has not moved). An address that resolves to nothing is reported on the field, the editor still having the coordinates to fall back on. It is Nominatim whatever the provider the site draws with: a Google key restricted by HTTP referrer is refused on a server-to-server call, so geocoding through Google would mean asking a site for a second, unrestricted key. Alias `Service\MapGeocoderInterface` to geocode against something else - a national address API, a table of places the site already holds.

**The app has nothing to install.** Leaflet is served by this bundle (`public/js/leaflet.js` and `public/css/leaflet.css`, BSD-2-Clause), appended on demand by the controller with the `asset()`-resolved urls the component passes it - the same self-hosting `cookie-consent.js` already does for its banner, and for the same two reasons: a consuming site gets a working map on the bundle's own update, and no third party receives the visitor's IP before anything is drawn. A page carrying no map downloads none of it. The stylesheet is waited for before the map is built: Leaflet reads the sizes its own rules give the panes as it builds, and a map built against an unstyled box lays its tiles out wrong.

Leaflet's own marker is deliberately not used: the pin is a `divIcon` drawn by `sass/_map.scss`, which takes `--ui-map-pin-color` and follows the site's own palette instead of the library's fixed blue. **A single place can be drawn with an image of its own** - `<twig:c975LUi:Map:Map>` reads an optional `icon` url on a point and draws that marker with it, whatever the provider, where a point naming none keeps the pin. It is for a listing whose places are of several sorts and whose map is read by telling them apart - a monument from a stele, a shop from a workshop; it is no field of the `map` block, whose editor places one sort of place at a time, but a key a bundle or an app building its own points passes through. **The three images the stylesheet itself names are vendored beside it** (`public/css/images/`), and they have to be: AssetMapper resolves a sheet's `url()` strictly, so one it cannot find fails the compilation of *every* bundle stylesheet at once - three 500s on a page, for one missing PNG. `MapControllerTest` reads the sheet's own `url()` calls back and checks each is both shipped and declared.

**Updating a vendored library** is `config/vendor-assets.json` plus one script. That manifest is the only place saying which version of Leaflet, MapLibre, `vanilla-cookieconsent` or `canvas-confetti` this bundle ships, with the url each file is fetched back from:

```bash
bin/vendor-assets.sh                 # what is shipped, against what npm has published
bin/vendor-assets.sh leaflet 1.9.5   # fetch that version and bump the manifest
```

The script goes out on the network, so it belongs where the dependencies are already being raised, never in a commit. What runs at every commit is `VendorAssetsTest`, offline. Every declared file is shipped; each library really carries the version the manifest claims - a file swapped without the number moving, or a number moved without the file, is the bundle telling its readers something untrue about what it serves; and each still carries the **api this bundle calls on it**, declared per library in the manifest (`tileLayer`, `divIcon`, `acceptedCategory`...). That last one is the guard a version bump needs: the version check passes on any file carrying the new number, working or not, and a public method renamed between two releases is what actually breaks. It checks names, not behaviour - which is what the browser layer below covers.

### The javascript, run rather than read

`Testing\JsCase` runs a bundle's javascript rather than reading it. A test hands it a fragment of markup, the controllers to start over it and a probe to read the result back:

```php
#[Group('browser')]
class ReadmoreBehaviourTest extends JsCase
{
    public function testATextTheFoldCutsIsNotMarkedComplete(): void
    {
        $this->assertFalse($this->observe(
            '<div class="readmore" data-controller="readmore">...</div>',
            ['readmore' => 'readmore'],
            'return root.firstElementChild.classList.contains("readmore--complete");',
            ['css' => self::CSS, 'settle' => 120]
        ));
    }
}
```

It ships, in `src/` rather than in `tests/`, for the same reason as `StylesheetCascade` beside it: a bundle's `tests/` is autoload-dev and never reaches the bundles depending on it. **A satellite bundle declares where its assets are and nothing more** - its controllers are then served beside this bundle's, the bare specifiers they import are rewritten towards files a browser can fetch, and its own scenarios read back what they made of the DOM:

```php
abstract class JsCase extends \c975L\UiBundle\Testing\JsCase
{
    protected function bundleRoot(): string
    {
        return \dirname(__DIR__, 2);
    }
}
```

ConfigBundle does exactly that (`ConfigBundle/tests/Assets/JsCase.php`), and so do SiteBundle, BookBundle, PaymentBundle, SocialBundle and GalleryBundle - the same eleven lines in each, and nothing else to declare.

Two of those borrow from this bundle by name rather than by path: `PaymentBundle/assets/js/handlers.js` imports `@c975l/ui-bundle/handlers.js`, and `GalleryBundle/assets/js/gallery-media-sort.js` imports `@c975l/ui-bundle/pointer-sort.js`. Those specifiers are resolved as the assets are copied, the way `importmap.php` resolves them - the name being an alias rather than a path (see `ImportmapProvider`: `pointer-sort.js` is served from `assets/js`, the two barrels from the root of `assets`), so it is looked up rather than rewritten by hand. That is also what makes the borrowing a checked contract: PaymentBundle hands this bundle's `translate` its own catalogue, and asking it for a word only that catalogue holds is what says the arrangement still works.

**A real browser and not a DOM emulated in node.** 24 of this bundle's 59 scripts call `scrollHeight`, `getBoundingClientRect`, `ResizeObserver`, `IntersectionObserver` or `matchMedia`, and an emulated DOM lays nothing out: it answers `0` to every measure without erroring. `readmore.js` compares `scrollHeight <= clientHeight + 1`, which then reads `0 <= 1`, and the suite goes green over a broken controller - green for exactly the case the controller exists to catch. Chrome is already a dev dependency here (`chrome-php/chrome`, see `LayoutAuditor`), so this adds none, and no `package.json` comes with it.

The usual cost objection runs the other way round: **one** browser and **one** page for the whole run, started in well under a second, and a scenario on that page costs about a millisecond - less than a node runner spends booting. The time the scenarios written here take all told - this bundle's scripts, ConfigBundle's and the three libraries vendored here - is mostly real animations being waited out. The satellite bundles run theirs in their own suites, at their own cost.

One page for the whole run also means one page to lose: a Chrome upgraded while the suite runs, or a renderer taken for its memory, destroys the tab, and every scenario left then answered `The session is destroyed` without ever running. A scenario meeting a destroyed tab, whether chrome-php reports it or Chrome answers `-32001` first, is given a browser and a tab of its own and run again, once - the docroot and its server being kept, since they are what the bundles already copied are served from. `tab()` hands the run's tab to a test describing the harness itself, which is how `JsCaseRecoveryTest` destroys it and asserts the next scenario still answers; `serve()`, `port()` and `openPage()` are protected for the same audience, `JsCaseGuardTest` refusing a server and then a page to assert that an attempt failing halfway publishes neither its docroot nor its page, and handing `serve()` a port another server answers on to assert it is passed over; a renderer that crashes rather than a tab that goes away reads as a timeout and is not replayed, being indistinguishable from a scenario that never settles.

The browser itself is launched through `HeadlessChrome::launch()`, as `LayoutAuditor` is, rather than `BrowserFactory::createBrowser()`: chrome-php registers its shutdown kill before starting Chrome, so a launch timing out between its connection and its browser left a kill crashing on `null` when PHP exited, and a suite whose retry had worked still ended in a fatal error.

Each bundle's assets are copied under a temporary docroot the moment a test of that bundle first asks for them, and served under a directory named after it: the server lives for the whole run, so a shared name would belong to whichever bundle's test class happened to run first. Serving over `http://127.0.0.1` rather than opening files is not a detail either: a `file://` document has no cookie jar, so vanilla-cookieconsent accepted a category and remembered nothing, and a module served from a `data:` url cannot resolve the relative import its neighbour is behind. The bare `@hotwired/stimulus` every controller imports is rewritten, as the assets are copied, towards a Stimulus vendored beside the harness in `src/Testing/` - declared in `config/vendor-assets.json` like the shipped libraries, with `"scope": "tests"` saying it reaches no site. This bundle's own assets are published under the docroot whatever the bundle under test, so a satellite's borrowed import has somewhere to point.

A shared page is a page every scenario has to be given back clean, and the resets are the interesting part of the harness:

| Left behind | Why it matters |
|---|---|
| A connected controller | Stopping a Stimulus application disconnects nothing, and detaching the root it watches produces no mutation inside that root either - the mount is emptied while the application still runs. A slider left connected goes on advancing the *next* scenario's slider |
| An armed click swallower | `pointer-sort.js` waits to eat the click that ends a drag, and would otherwise eat the next scenario's first click |
| A modal `<dialog>` | It sits in the top layer over the whole page, so every hit test answers its backdrop |
| A scroll position, a cookie, a `localStorage` accessor | A scenario standing in for a browser that refuses storage defines its own accessor over `window.localStorage`, and that refusal would be every later scenario's too |
| A global stood in for | `matchMedia`, `fetch`, `XMLHttpRequest` and `open` are snapshotted when the page opens and put back between scenarios - a share button's popup is stood in for rather than opened, a window really opening being one that would sit over every scenario that follows |

`navigator.webdriver` is denied on the page as well: vanilla-cookieconsent hides itself from bots by default, so its banner simply never rendered - the flag is what the page has to lie about, not this bundle's own configuration.

**Nothing leaves the machine.** Tile servers and Google's endpoints are pointed at `127.0.0.1:1`, which refuses the connection, and what is asserted is the DOM the library built - never a pixel, never a token minted by a third party. The whole group runs on a train.

Two of these tests were written against behaviour that turned out not to be there, which is the point of writing them: `video-iframe.js` never attached its consent listeners for a visitor who had *already* accepted, so a withdrawal from the banner left the play button on screen offering a video just refused; and `block-duplicate.js` copied a row's `[position]` field along with its values, undoing the renumbering it had run a line earlier and leaving two rows claiming the same place. Both are fixed.

**What the textual tests still hold.** The ones under `tests/Assets/` that read a script were narrowed as this layer grew, not deleted: a scenario mounts markup of its own, so it can say nothing about the component that ships - the barrel entry, the `data-controller` and the `data-*-target` a template writes, the class a stylesheet paints, the value a PHP service and a controller have to spell the same way. Those stayed, and so did every guarantee of *absence* - that the controller never measures a layout, never builds a popup from a string, never queries the document twice - which no scenario can demonstrate. What went is the assertions on lines of implementation the scenarios now prove; where one had no scenario, the scenario was written rather than the assertion dropped. The value of the half that stayed showed up immediately: the map's real identifier is `ui-map`, and the first behaviour test drove it as `map`.

It is the one group here that drives a browser, so it skips itself when `chrome-php/chrome` or the binary is absent, and `phpunit --exclude-group browser` takes the whole layer back out.


**Content-Security-Policy.** The origins the declared providers need are exposed as three container parameters, one per directive, the way `c975l_ui.video.embed_origins` already is - for the site to name in its own policy, never a policy this bundle widens on its own:

| Parameter | Directive | Holds |
|---|---|---|
| `c975l_ui.map.img_origins` | `img-src` | `https://tile.openstreetmap.org`, plus Google's tile hosts |
| `c975l_ui.map.script_origins` | `script-src` | `https://maps.googleapis.com` only |
| `c975l_ui.map.connect_origins` | `connect-src` | `https://tiles.openfreemap.org` and `https://maps.googleapis.com` |

Three lists and not one on purpose: a single blob named in a `script-src` would authorise scripts from a tile server. **A site staying on OpenStreetMap only ever names the first one** - Leaflet being served from `self`, it needs nothing of the other two. **A site on OpenFreeMap names the first and the last**, its style, its tiles and its fonts being fetched by script; its `worker-src` has to allow `'self'`. The `map-csp` health check (`MapCspHealthCheckProvider`) reads the site's policy against the origins of the provider in use, OpenStreetMap's tiles included, and names each one refused.

**Google's `style-src` costs nothing, because the nonce is passed to it.** Its JavaScript API injects `<style>` elements into the head, which a nonce-only policy blocks - and the c975L sites run exactly that (`style-src: ['self']`, `level1_fallback: false`). Google's own [Content Security Policy guide](https://developers.google.com/maps/documentation/javascript/content-security-policy) says the API takes the nonce of the first `<script>` and the first `<style>` it finds on the page and copies it onto the elements it injects, and its strict-CSP example is `style-src: 'nonce-…'` with no `'unsafe-inline'` at all. `map.js` therefore reads `<meta name="csp-nonce">`, puts it on the loader it appends and lays an empty `<style>` carrying it in front - a page with no policy answers `""` and nothing is appended. **No site has to widen `style-src` for a map.** Leaflet never had the problem: it positions its panes through the CSSOM (`el.style.left = ...`), which CSP does not restrict.

**And when it is still refused, the block says so where the map should be.** The map block is cached for everyone, so it carries no sentence of its own: the layout renders `components/Map/_diagnostic.html.twig` outside every cached block, its sentences for a user granted the back-office alone (`ui_map_diagnostic()`), and `map.js` writes the notice from them: a Google map with no key says so outright, and one whose library never loaded says why once it has failed - `map.js` listens for `securitypolicyviolation` and names the directive that refused Google's host, which is what tells a refused policy apart from a key Google turned down. A visitor's page carries no sentence, its empty notice staying hidden. The cached block carries the `ui_map_settings` tag (`MapCacheTagProvider`), invalidated by `MapSettingsCacheListener` whenever a `ui-map-` entry is saved, so a key added reaches the published maps. A map that *does* draw over a policy naming its script host and not its tiles is a grey grid nothing in the page can see, and that one stays `MapCspHealthCheckProvider`'s to raise.

What Google does still need is its hosts named, `img-src`, `script-src` and `connect-src` being fetches rather than elements - which is what the three parameters above are for. `'unsafe-eval'` and `blob:` appear in both of Google's own recommended sets; whether the narrow use this block makes of the API (a map, its markers, one info window, `fitBounds`) actually trips them is unverified here, and deliberately not written into the setting's description on the strength of a document alone - their list covers Places and Street View too. Widen from what a real site is observed to refuse, not from the maximum.

**Why not `symfony/ux-map`.** It builds exactly one renderer, named `default`, out of a compile-time DSN (`UX_MAP_DSN`), and the class holding them is marked `@internal`. A provider picked in the back-office and a key held in the database cannot reach that without decorating an internal service - and a ConfigBundle value does not exist yet when the container is built. UX Map remains the right tool for a map built in PHP from entities, where the site owns the renderer config; this block is the other case.

### The two-sided card (`flip_card`)

Same box as a `card`, with a second face behind it: a title, an image and a rich-text content, each optional, on the front *and* on the back. Both images come from the block's own medias, ordered - the first is the front's, the second the back's (`media_multi_upload`, so an editor picks both in one go). One **Title level** covers both faces: they are the same card seen from two sides, and heading them at two different depths would read as two unrelated sections to anything walking the page outline. There is no url/button pair on either face on purpose - both contents are Trix editors, which already write links.

**It is not a card.** The two kinds share the `.cards` row and its measure, and nothing else: a flip card is an object a visitor reaches for - outlined, rounded, its title inside the face - where a card is a panel to read behind a header band. Everything it is made of lives in `sass/_flip-card.scss` and is retuned from its own tokens (`--flip-card-radius`, `--flip-card-border-width`, `--flip-card-front-background`, `--flip-card-back-background`, `--flip-card-title-size`, `--flip-card-text-size`, `--flip-card-media-max-width`, `--flip-card-hint-size`, `--flip-card-hint-inset`), so retuning a card never moves a flip card and the other way round. The twelve accents work here too, through `flip-card--accent-*` classes of its own pointing `--flip-card-accent` at the same `--block-accent-*` tokens the cards share - on a flip card the accent paints the outline and the two titles, where on a card it paints the header band. A `flip_card` still joins the same auto-wrapped `.cards` row as a plain `card` when several of either are placed consecutively in the page flow, and drops into a `section_cards` slot like any other kind.

**The card is the control.** Clicking it - anywhere on it - turns it, and the block offers no other gesture. The toggle is a real `<button>` filling the whole face (`position: absolute; inset: 0`), sitting *under* the content at `z-index: 0`; the title and the body are lifted above it and made `pointer-events: none`, so a click on the image, the heading or a paragraph falls straight through to it. What takes the pointer back is what is itself a control - `a`, `button`, `input`, `summary` inside the body - so a verso offering three buttons still offers three buttons, and clicking anywhere around them turns the card back. The alternative, wrapping a face in a `<button>`, is not open: a heading and a rich text are flow content, and a `<button>` holding either is invalid. Being invisible, the toggle carries a focus ring of its own, drawn inside the face.

**Faces of your own.** Called from a template rather than placed as a block, the component also takes a `front` and a `back` block, for a face that is neither a title nor a rich text - a drawing, a date, a link to a page:

```twig
<twig:c975LUi:FlipCard:FlipCard title="Quiz: gold medal" backTitle="Quiz: gold medal" ratio="3-4" flip="true">
    <twig:block name="front"><div class="flip-card-body">…</div></twig:block>
    <twig:block name="back"><div class="flip-card-body">… <a href="…">…</a></div></twig:block>
</twig:c975LUi:FlipCard:FlipCard>
```

A block replaces its face's title and body and nothing else: the toggle filling the face stays the component's, so the card still turns from a click anywhere on it, and `title` / `backTitle` then only name the two toggles. Wrap the markup in a `.flip-card-body` to keep the layering the default faces have - the content above the toggle, letting the pointer through except on its own links and buttons. `flip="true"` says there is a back to turn to when no back prop does, a back given as a block alone being invisible to the test that otherwise renders a card with nothing behind it as the plain card it is. Left out, both blocks render the faces a `flip_card` block always had, to the character.

**Ratio** offers the list a `slider` does (`SliderType::RATIO_CHOICES`, reused rather than restated - the same reuse `c975L/SiteBundle`'s `ArticlesSliderType` already makes of it) plus one shape of its own, **Carte bancaire** (`credit-card`, `856 / 540`): the ID-1 format a bank card and a gift card share, written as its millimetres rather than rounded to `3/2`, which is a whole millimetre out over the width of a card. It lives in `FlipCardType::RATIO_CHOICES` and not in the slider's list, a run of images having no use for it - `c975L/PaymentBundle` renders a gift card with it. A ratio here is a **floor under the card's shape, not a crop**: each `.flip-card-ratio-*` class only names its own `--flip-card-ratio`, which an empty cell-mate of the two faces reads to hold the row open. A face holding more than that shape simply grows past it, so a row of cards lines up on one shape without a long content ever being clipped or pushed behind a scrollbar. **Libre** declares no class at all, and the card keeps the height of its tallest face. That is also why `--flip-card-ratio` is not in the scaffolded theme: it is set per variant, like `--card-accent`, and one value in `:root` would give every flip card on the site one shape.

Hovered, the card sways five degrees to say it can be turned - `rotateY5deg`, the very keyframes `.animation.rotate-y5deg` runs (`sass/_animations.scss`, compiled into `animations.css`, which `StylesheetProvider` loads before this sheet). It runs under the pointer only, never on its own, and stays off a card already turned: those keyframes write the whole `transform`, and would drop the back face back to the front at every cycle.

A **turn mark** comes up with it and names the gesture the sway only hints at: FontAwesome's `arrows-rotate` in the bottom-right corner of the face, faded in under the pointer and gone again at rest, so a card sitting on the page is left exactly as it was designed. It is a mask cut out of `--flip-card-accent`, not an `<img>` - masked, the shape is painted by `background-color` and follows the accent an editor picked, where a fill baked into the file would stay one color across the twelve (the star of `sass/_progress.scss` is drawn the same way). A keyboard never gets a hover, so the toggle taking focus brings it up too. Size it from `--flip-card-hint-size` (`1.5rem`), and move it from `--flip-card-hint-inset` (`auto 0.6em 0.6em auto`, top right bottom left) when the card already prints something in that corner.

**On a touch screen the mark is drawn from the start**, under `@media (hover: none) and (pointer: coarse)` - the same query that hides the slider's arrows for a swipe. A finger summons neither of the two things telling a mouse the card turns: there is no hover to fade the mark in with, and no sway either, so a phone or a tablet was left with a card saying nothing at all about its verso. The query asks the browser what the primary pointer can *do* rather than sniffing the user agent's name, which is what "mobile or tablet" actually means here - and stays right on a touch laptop and on a tablet driven by a mouse. It sits after the rest rule it undoes: a media query adds no specificity, so source order alone is what beats the `opacity: 0`. The hover and focus reveals carry that very same specificity and ask for the same `opacity: 1`, so none of the three fight.

It hangs off `.flip-card-face:has(.flip-card-toggle:not([hidden]))::after`, and both halves of that selector earn their place. The `:has()` ties the mark to the truth for free: a toggle exists only on a card that *has* a verso, and stays `hidden` until the controller unhides it - so a card that would not turn, and a page whose `flip-card.js` never arrived, show no mark at all. And it is drawn on the **face**, not on that toggle's own `::after`, because the body is painted above the toggle (`z-index: 1` against `0`) and would paint straight over it: on the face it can be lifted clear (`z-index: 2`), which is what lets the pointer summon it with nothing held open below the content on every card. Lifted over the toggle it also has to take no pointer at all, or it would swallow the click over the one corner of the face that has to keep turning the card.

That sway is also why `.flip-card-inner` takes **no pointer at all** and each `.flip-card-face` takes it back. Inside `transform-style: preserve-3d` the inner's own box - and the ratio spacer drawn on it - sit flat at `z: 0`, while a swaying front face has half of itself turned *behind* that plane; the half behind loses every hit test to the box in front of it, so the toggle filling the face stops answering over it. That half is the whole left or right of the card and it swaps four times a second under the sway, which reads as a card that ignores a click until a second or third one lands on a phase where the half clicked happens to be the one turned forward.

**The sway runs on `.flip-card-front`, never on `.flip-card-inner`** - the element whose `transform` the turn transitions. A CSS animation overrides a transition on the same property of the same element, and the pointer is on the card by definition at the moment it is clicked: a sway there swallows every turn the card is ever asked for, which snaps it to its back with no rotation at all rather than rotating it. Two elements, two transforms, no contest - and the face being inside the perspective, the sway keeps its depth. `FlipCardAccessibilityTest` locks the separation.

Four things make the fold usable by more than a mouse, all locked by `FlipCardAccessibilityTest`:

- **The fold is the stylesheet's, and `@media (scripting: none)` undoes it.** The two faces are stacked in one grid cell by `sass/_flip-card.scss` itself, so the card is painted in shape rather than collapsing into it a moment after load - which is what waiting for a class the controller adds on connect used to cost: a flash of every verso on the page. The one case that needs the fold undone is a browser running no JS at all, where the toggles below stay `hidden` and the back face would sit behind a rotation nothing can undo: the media query closing that same stylesheet puts the two faces back into normal flow, one under the other, and everything the block holds stays readable. It is last in the file on purpose - a media query adds no specificity, so source order alone is what beats the folded rules above it. The component used to write a `<style>` wrapped in a `<noscript>` instead, which no HTML validator accepts: a `style` element is metadata content and is invalid anywhere but the `<head>`, where a block rendered mid-page cannot put one. The query says the same thing from the stylesheet, with no nonce to substitute and no CSP to satisfy. That fallback covers the absence of JS, not a module that fails to load - a page running JS whose `flip-card.js` never arrives (broken importmap, network, CSP) keeps the fold with no toggle to undo it, the same as every other Stimulus-driven part of the page in that situation. The buttons that would turn nothing stay `hidden` until the controller unhides them.
- **The face turned away is `inert`.** `backface-visibility` hides it from the eye and from nothing else: its buttons and links stay in the tab order and in the accessibility tree without that.
- **Focus follows the face that just came up.** Turning the card makes the focused button inert, so a keyboard user would otherwise be dropped back to the top of the document. Landing on the revealed face's own toggle also reads its accessible name out - "Voir le recto" / "Voir le verso" say which side is up between them, which is why the block carries no `aria-expanded`/`aria-pressed` state for a screen reader to reconcile with a rotation it cannot see. The toggle shows no text of its own where the face has a title, so that name is where the wording lives, and it goes on to name the card: *"Voir le verso : Chef de projet"*.
- **The turn is dropped under `prefers-reduced-motion`.** The faces still swap, they just stop spinning to get there.

Grid, not absolute positioning, for the stack: both faces share one cell, so the card is as tall as its tallest face whatever an editor typed in either, where the fixed height absolute positioning needs would clip the longer one.

---

### The lead-in paragraph (`text_hook`)

`text_hook` holds one rich-text field and exists for a reason the editor itself creates: Trix writes no class, so a paragraph meant to read as an introduction - larger, looser, over a shorter measure - cannot be produced from inside a `text_section`'s content. The kind *is* that class. Being a block of its own, it drops anywhere a paragraph would go: under a `hero`, at the top of a `flex_column`, between two sections.

An `article`'s own **Hook phrase** field (`ArticleType::$hook`) shares that look, so it doesn't matter which of the two an editor used - but only the base of it. `sass/_text-hook.scss` holds three rules:

- `.text-hook`, worn by both: size, line height, measure and color (`--text-hook-size`, `--text-hook-line-height`, `--text-hook-max-width`, `--text-hook-color`, `--text-hook-margin-bottom`);
- `.text-hook--standalone`, worn by the block alone: the primary-colored bar down its left side (`--text-hook-bar-width`, `--text-hook-bar-gap`, `--text-hook-standalone-margin`). The block drops between two sections with nothing around it to be read against, where an article's hook already sits under a title and above a body of text - marking that one too would only over-decorate it;
- `.text-hook--article`, worn by the article's hook alone: the accent color in place of that bar (`--text-hook-article-color`, `--text-hook-article-margin`), already placed by the title above it. It also drops the base rule's own measure (`--text-hook-article-max-width`, `none` by default) so the hook is laid out on the article's, a 62ch box having otherwise left a centered hook reading off-center against the text it introduces. Set `--text-hook-article-color` on a theme whose `--primary-ink` *is* its text color, where the accent would mark out nothing.

Every one of those tokens is read with the bundle's own value as its fallback and declared nowhere, so a site setting none of them renders exactly as before. The bar follows `--section-accent` before `--primary-ink`, so it inverts along with a colored flat. `TextHookStyleTest` locks both rules in the compiled stylesheets, `TextHookMarkupTest` locks the modifier to the component.

Note that this only touches how an article renders. `c975L/SiteBundle`'s `articles_slider` reads that very same stored hook as a plain `striptags`'d excerpt, and keeps the slider's own text style.

The paragraph *answering* a hook is the other half of the same problem, and it is a `text_section`'s **Presentation** field (`tone`, `TextSectionType::TONES`): **normal** is body copy, what a section carrying the page on its own is read at, writes no class and is what every section stored before the field existed renders as; **secondary** writes `.text-section--secondary` - a step above body copy, so it still reads as a paragraph rather than as a caption, in a quieter color. It is for a section standing beside a louder one: the companion paragraph in the column next to a `text_hook`, a note beside the text it belongs to. Its three values are tokens read with a fallback, like the hook's own (`--text-section-secondary-size`, `--text-section-secondary-line-height`, `--text-section-secondary-color`, the last one following `--section-text` before `--label-color` so it inverts along with a colored flat). `TextSectionToneTest` locks the form, the adapter, the component and the stylesheet to the one value that writes a class.

---

### The folded text (`text_readmore`)

`text_readmore` - and the `<twig:c975LUi:Text:Readmore>` behind it - folds a long text to `--readmore-lines` (`5`) and opens it on a click. The fold is `sass/_readmore.scss`'s alone, a checkbox and the `~` rules keyed on it: no script has to run for the text to be folded, or for the link to open it. The checkbox is visually hidden (`sr-only`) but stays in the tab order, its focus drawn on the link, so the keyboard opens the text too.

`locale` names the language the text itself is written in - a book's page reading in French whatever language the visitor arrived in. The fold's two words then follow the text rather than the visitor; left out, they speak the visitor's own.

What the `readmore` controller adds is the one thing a stylesheet cannot ask - **whether the clamp clamped anything**. `-webkit-line-clamp` cuts at the fifth line when there is a sixth and does nothing when there isn't, and no selector tells the two apart, so the link used to sit under every folded block, including the short ones where it opened nothing. The controller measures the clamped box against its content and adds `readmore--complete` when the whole text is already on screen, which is what takes the link away.

It is written that way round on purpose - link visible in the markup, hidden after measure - so a browser reaching no JS keeps a link that costs at most a click turning nothing. Hiding it by default and showing it from the controller would fold a long text behind a link that never appears.

The measure is redone on every resize of the text box (`ResizeObserver`) and once web fonts have landed, both of which change how many lines the text takes. While the text is open the measure is skipped: the box then holds all of it, and reading that as "complete" would take the link away with no way back. `ReadmoreStyleTest` locks the rule in the compiled stylesheets.

#### Summary of a page's anchors

`<twig:c975LUi:Text:Toc entries="{{ [{anchor: 'resume', label: 'Résumé'}] }}" />` renders a page's own summary. The entries are the caller's - what actually rendered on that page - so an anchor is never offered for a section the page left out, and an empty list renders nothing at all.

Mobile first: a bar of chips coming to rest under the header (`--toc-sticky-top`, which follows `--scroll-offset`) and scrolling sideways, so nine sections cost one line rather than nine. From `1200px` on, the same list becomes a `--toc-column-width` column standing beside the text, the entry being read marked by a `--toc-marker-width` rule in the margin instead of a filled chip.

Each section the summary points at wears `toc-target`, which is what leaves `--toc-height` of room above it so the resting bar does not cover its title after a jump. That room is the stylesheet's alone: a nonced `style-src` drops any rule a script writes onto an element, so `toc.js` measures nothing. All it adds is the one thing no selector can ask - which section the reader is in - through an `IntersectionObserver` on a band across the upper third of the screen, marking the first section crossing it in the page's own order with `toc-link--current` and `aria-current`. Without a line of JS the summary is still a working list of links.

Nothing is folded that fits: a short text renders as plain body copy with no link under it, so the component can be dropped on a field whose length isn't known - a description, a lore, an editor's paragraph - without a caller having to count its characters first.

### The shared block (`shared_block`)

A section repeated on several pages - the call to action closing each of them, a banner - is written once on the **Blocs partagés** screen (`SharedBlockCrudController`) and placed on each page with a `shared_block` block. That block stores nothing but the shared block's slug (`{"slug": "contact-banner"}`) and draws its run live through `render_shared_block()`, each of its blocks through `render_block()` and its own cache entry. Editing the shared block updates every page at once: `BlockCacheTagResolver` tags the pointer with the shared block's owner tag and the tags of each of its blocks, and refuses to cache it when one of them is not cacheable (a `form` and its csrf token).

- A `SharedBlock` owns its run like a `Page` or a `Menu` (`HasBlocksInterface`), so it can hold one block or several, containers included, and its blocks are dragged and removed the same way.
- Its slug is built once from its name and never changed after: renaming a shared block keeps every page pointing at it.
- Deleting a shared block still shown somewhere is refused, the flash naming the pages that show it (`SharedBlockUsage`); the index shows how many pointers name each one, and offers the delete button only for an unused one. Batch delete is disabled, as it would bypass that guard.
- A pointer's "Edit" button opens its shared block's screen, whatever entity carries the pointer (`SharedBlockEditUrl`, laid first by `BlockEditUrlRegistry`).
- A shared block showing itself, directly or through a container, draws its run once: the pointer met again renders nothing.
- A slug no shared block answers to - deleted, not imported yet - renders nothing rather than a hole, and the pointer is refreshed the day that shared block is created (`SharedBlockCacheInvalidationListener`).
- The content export carries the shared blocks on their own (kind `site_shared_block`, matched back by slug, the run replaced as a whole), a page export holding only its pointers' slugs.
- Their texts are translated like a page's: on the edit screen's language tabs, and by `c975l:translate:content` (`SharedBlockTextProvider`).
- Limits: a shared `card` does not join a `.cards` row of the page's own cards, the grouping reading the pointer's kind; and the same shared block twice on one page writes its anchor twice.

### The grid of pictures (`portfolio_grid`)

Its **Presentation** field (`variant`) says what the grid is showing, without an app-level template override: `''` (default) draws each media as a project card - a picture in a 16/10 box, its title and its text over a ground; `'plain'` takes that chrome off, each file keeping the shape it was uploaded in; `'thumbnail'` takes it off too and counts the pictures instead of reading them one at a time, on the listing gabarit ShopBundle draws its products with, so a row of covers, of posters or of playing cards reads at one size across the site.

Its **Image zoom** field (`zoom`) has one click open the picture over the page, through `<twig:c975LUi:Image:Zoom>` and its native `<dialog>`. It only fires on a project carrying no url: a project leading somewhere is already an `<a>` and the zoom writes one of its own, which no browser can nest - the outbound link wins. A block's media has no `-highres` sibling (`Media` does not implement `VichMultiSizeImageInterface`), so the dialog opens the stored file at its own size rather than at the width of its cell - which is why a block with its zoom ticked stores its images `1600px` wide rather than the default `800px` (an image uploaded before the box was ticked keeps its size), and the link is announced as *enlarge the image* rather than as a high resolution that is not coming.

A project card can stand out from its neighbours: an `accent-<hue>` among its media's css classes, one of the twelve hues `BlockAccentChoiceType` offers, outlines the card and bands its text in that `--block-accent-*` color (`.portfolio-grid__project--accent-<hue>`). Any other value is ignored, never written into the class attribute.

---

## Printing an editor's text

Trix cleans what it shows and nothing cleans what is posted, so a rich text is never printed `|raw`: `{{ text|default('')|sanitize_html('c975l.rich') }}`, `|nl2br` after it where a bare newline matters. The filter takes a string, hence the `default('')` on a value that may be empty. The bundle prepends two sanitizers to `framework.html_sanitizer` (`c975LUiBundle::HTML_SANITIZERS`), and their names are a contract with the other bundles' templates:

- **`c975l.rich`**: the safe elements, `class` everywhere (Trix's alignment and the stylesheets), `data-legal-id` (what `legal-model-edit.js` finds a section by), links in http, https, mailto, tel or relative, medias in http, https or relative, no input ceiling. No `style`, no other `data-*`, no form, script, iframe or `<link>`. A legal page goes through it too (`legal_model()`, `legal_model_html()`, `legal_document_html()`), its links keeping their `rel`.
- **`c975l.legal`**: the same for a legal document as a PDF, and only there, which WeasyPrint reads as much as a browser does: `rel` and `srcset` dropped, no media at all. `legal/pdf.html.twig` goes through it, fed by `LegalDocument::pdf()`, which reads `LegalModelRenderer` and none of the functions above. A template handed to a PDF engine does not call them.

In this repository, a test rendering a template from a bare Twig environment gives it the real filter with `Tests\Fixtures\HtmlSanitizerKernel::register($twig)`; that class is not shipped, so another bundle's test declares a `sanitize_html` filter of its own. `RawFilterAllowlistTest` lists the `|raw` left, each with its reason.

## Addresses typed in a form

`Validator\SafeUrl` (`#[SafeUrl]`, or `new SafeUrl()` under a field's `constraints`) is what any field printed in an `href` or a `src` carries: empty passes, a scheme other than `http`, `https`, `mailto`, `tel` is refused, read as a browser reads it (case, leading spaces, control characters, tabs and newlines inside the scheme, entities). A path, a slug, `#anchor`, `?query` and a `{{ placeholder }}` name no scheme and pass, and so do the `page:12#anchor` and `route:shop_index` a link field stores. `LinkTargetType` carries it on its own. Where only an absolute address makes sense, `Assert\Url(protocols: ['http', 'https'])`. Any setting whose slug starts with `url-` or ends with `-url` is checked by `Config::validateUrlValue()`, whichever bundle declares it. What a server process writes (`Review::$sourceUrl`, `HealthCheckResult::$url`) is not concerned.

## Container kinds (blocks made of other blocks)

`flex_columns` is a **container** kind: instead of holding plain data, its "slots" are real, independently-editable `Block` rows (`Block::$slots`, a self-referencing relation - `Block::$parentBlock` on the child side), each picked through the exact same kind-picker + form + media upload as any top-level block. Use it whenever a design lays several existing blocks (a paragraph, a `document_download` card, a `progress_bar`...) side by side, instead of inventing a one-off kind per layout.

- Each of `flex_columns`' own slots is a `flex_column`, and nothing else: that context is **exclusive** (`BlockRegistry::FLEX_COLUMNS_SLOT_CONTEXT`, see "Registering a block kind" below), the column being what carries the width option - a bare block used as a slot has nowhere to store it. A column's own slots (added the same way, via its own "+ Add a slot" button) are then any pickable kind, stacked vertically inside that one column - e.g. two `document_download` cards one above the other, next to a `text_section` paragraph in the other column.
- Each column picks how wide it sits in the row (`columnWidth`), in **twelfths** - the same scale Bootstrap's grid made everyone fluent in, 12 dividing by 2, 3, 4 and 6. Leaving it empty keeps the column sharing the row evenly, exactly as before the field existed. Each unit hands back the share of the row's gutter (`--flex-columns-gap`) it doesn't need, so any set of units adding up to 12 fills the row exactly. Widths only apply from 861px up - below that every column spans the full width whatever was picked. A row whose units don't total 12 still renders, it just doesn't close: under 12 leaves the remainder empty on the right, over 12 sends the column that no longer fits onto its own line (`flex-wrap`), never overflowing the page. Nothing forbids it - the editor sees it immediately, and a row deliberately left short (a single 8-unit column) is a legitimate layout.
- The row picks how its columns sit against each other vertically (`verticalAlign`, `FlexColumnsType::VERTICAL_ALIGNMENTS`): **top** hangs them from the row's own top, which is what a row of parallel items wants and what every row stored before the field existed goes on rendering as - it writes no class at all; **middle** and **bottom** write `.flex-columns--middle`/`--bottom` (`sass/_page-sections.scss`). Middle is for a row saying one thing between its columns - a lead and the paragraph answering it - where two unequal heights read as one statement rather than as two items.
- A slot saved before that restriction existed holds a kind the picker no longer lists. It is put back in that one slot's own choices, carrying a help text telling the editor to move it into a `flex_column` - without it `ChoiceType` would render the select unselected and reject the value on submit, locking them out of a page they can still see.
- Nesting is bounded to exactly this: a `flex_columns` slot can't be another `flex_columns`, and a `flex_column` slot can't be another `flex_column` (or a `flex_columns`) - see `BlockRegistry::FLEX_COLUMNS_SLOT_CONTEXT`/`SLOT_CONTEXT`/`NESTED_SLOT_CONTEXT` and `getSlotContext()` below.
- Cacheable like any other kind (`cacheable: true`, same for `flex_column`): a container's entry holds its slots' rendered html verbatim, so `BlockCacheTagResolver` puts every slot's own `block_{id}` on it, and `BlockCacheInvalidationListener` walks back up the chain whenever one of them changes - adding, editing, removing or reordering a slot all reach the containers above it. A slot whose kind can't be cached (a `form` and its csrf token, a `twig_content` varying with the collection item being rendered) takes the whole container out of the cache with it, its html being held there verbatim - see "Block render cache" below.
- To make your own kind a container, tag it `container: true` in its `ui.block` service tag, and mirror `FlexColumnsType`/`FlexColumns.html.twig` (or `FlexColumnType`/`FlexColumn.html.twig` for a chrome-less nested one) - the "slots" field itself is added automatically by `BlockType`, not by your kind's own form. By default its slots are offered every OTHER container kind's own choices too, minus containers (`BlockRegistry::SLOT_CONTEXT`); to let your container nest one level inside another specific container instead (like `flex_column` does inside `flex_columns`), declare `contexts: 'that_containers_slot_context'` and give your own slots a distinct `slot_context: 'something_else'` so nothing can nest inside *it* in turn.
- A `contexts`-restricted kind is only hidden from pickers that actually pass a context, which every real one does (`PageCrudController` passes `'page'`, `MenuCrudController` `'menu'`, `BlockFormController` the container's own slot context) - so `flex_column` never leaks into a page's or a menu's own picker. A context-less caller would still list it: harmless, it just renders its slots with no wrapper when picked directly.

`section_cards` is a second, simpler container built the exact same way: eyebrow/title/anchor + slots, no `contexts`/`slot_context` override, so unlike a `flex_columns` row its slots stay open to every pickable kind (the shared `BlockRegistry::SLOT_CONTEXT`). Its slots are meant to be `card` blocks - each keeping its own full schema (image, link, button...) - but the difference from just using `flex_columns` for that isn't enforcement, it's rendering: `section_cards` wraps its slots in `.cards` (`sass/_cards.scss`), the same fixed-width flex row bare consecutive `card` blocks already get in the page flow (see `Blocks.html.twig`), instead of `flex_columns`' own generic flexible-width `.flex-columns__col` layout. Use it whenever a design calls for that exact "row of cards" look but with a section eyebrow/title/anchor around it, which bare consecutive `card` blocks can't have on their own.

`block_group` is the third one, and the one with no chrome at all: no eyebrow, no title, no anchor, nothing but a `.blocks-group` flex wrapper around its slots, laid out as a row (the default) or as a stack, aligned centered/left/right/spread. Same open `BlockRegistry::SLOT_CONTEXT` as `section_cards`, so it takes every pickable kind and no other container. Use it wherever the surrounding markup is itself a flex row and a set of blocks has to break out of it onto a line of its own. **Not in a menu, though**, which is what it was first reached for: a menu's own kinds (SiteBundle's `menu_link`) only opt into the slot context of the container built for them (`menu_group`, same form and same template as this one), so a `block_group` picked in a menu would be a group whose every drop is refused. A container is therefore only offered in the `menu` context if it declared that context itself - the same opt-in rule that already applies inside another container's slots. Every non-container kind stays offered there, a footer taking any of them on purpose.

Upgrading to a UiBundle version that introduces `flex_columns`/`flex_column`/`section_cards`/`block_group` (or your own container kind) adds a new `parent_block_id` column to `site_block` - re-run "Run migrations" above after `composer update`.

### Why a container's slots can't vanish any more

`Block::$slots` is `cascade: ['persist', 'remove'], orphanRemoval: true`, and the collection is `allow_delete` — so anything reading the slots as "gone" **deletes the rows**, in cascade, irreversibly. An HTML form can't represent an empty array, only an absent key, so `BlockType` used to read an absent `slots` key as "the editor removed the last slot" and prune accordingly. That's right for exactly one of the ways a key goes missing. The others — a kind just switched to a container client-side, a body PHP truncated at `max_input_vars`, a DOM something rewrote — arrive identically, and each one silently emptied the container. A live page lost the cards of a `section_cards` block that way, with nothing left in the database to say why.

Two guards close it, and `BlockSlotsGuardTest` reproduces the deletion each one prevents:

- **A marker**, `BlockType::SLOTS_RENDERED`, unmapped and rendered *beside* the collection rather than inside its rows, so deleting every row leaves it standing. Read back on submit, it is what separates "the collection was on screen and was emptied" from "this form never carried it". The submitted collection itself counts as its own proof, so an edit page opened before the marker existed goes on saving normally instead of failing as an extra field. Only **neither** is read as "never offered", and there nothing touches the collection at all.
- **A completeness check**, `Form\Util\SubmissionIntegrity::isTruncated()`. PHP stops parsing a request body at `max_input_vars` (1000 by default) and drops the rest with no warning, no error and no log entry — and it can cut between the marker and the very collection the marker vouches for, which is why the marker alone isn't enough. A whole page is one form (every block, every nested slot, every media in a single POST), so it is the form that reaches that limit first. On a short body nothing is pruned and the absent key is deliberately **left absent** — that is what makes Symfony skip add/remove handling, i.e. keep every slot, where normalizing it to `[]` would delete them all. SiteBundle's `PageCrudController` applies the same check one level up, for the page's own `blocks`, and refuses the submission outright with a message naming the limit rather than half-saving the page.

If an editor ever sees that message, the fix is on the server: raise `max_input_vars` in `php.ini`, or split the page. Nothing in PHP can recover fields it never parsed.

---

## Moving a Block between collections

Reordering (drag-and-drop, `assets/js/ea-sortable.js`) only ever rearranges rows *within one collection* (a page/menu's own top-level `blocks`, or one container's own `slots`) - a plain form resubmit has no way to reparent an existing row into a *different* collection: `CollectionType` recognizes an existing entity by its position in the form as originally built, not by an id, so a row moved to an index outside its original collection is treated as brand new (the real one gets deleted, a fresh one created with none of its media - see `BlockMoveController`'s own doc comment).

Dragging an already-saved Block onto a *different* Block-collection field (another container's slots, or back out to top-level) instead persists the move immediately, via `BlockMoveController`/`BlockRelocator`, bypassing the open edit form entirely:

- Both fields (the drag's origin and destination) must carry `row_attr`'s `data-ui-sort-group: 'block'` marker (`BlockMoveRowAttrBuilder::GROUP`) for the cross-field drop to be offered at all - every other sortable collection in this bundle (medias, form fields, email blocks...) is untouched. `BlockType::addSlotsSubForm()` already marks a container's own `slots` field this way (only once the container itself has an id - a not-yet-saved container can't be a move destination yet).
- Your own `HasBlocksInterface` owner's top-level `blocks` field needs the same marker plus `data-ui-move-owner-type`/`data-ui-move-owner-id` (a short type string of your choosing, e.g. `"page"`) and a `BlockOwnerResolverInterface` implementation resolving that type back to your entity - see `c975L\SiteBundle\Management\SiteBlockOwnerResolver`/`Controller\Management\PageCrudController`'s own "blocks" field for a full example, auto-discovered the same way as `MediaUsageProviderInterface` (no tag needed, see `ProviderPass`).
- The move itself never crosses two different owners (a Page's blocks can only move within that same Page) - `BlockMoveController` re-verifies ownership server-side regardless of what the client sends.

The same move works at the finger, from the row's move handle (see [At the finger](#at-the-finger)). The outline every eligible destination gets while a block is held matters more there than at the mouse: an empty `slots` field has no size of its own to aim at, and a finger covers what it is aiming for.

---

## Anchors (in-page navigation)

Every "Page sections" kind above (`hero`, `feature_bar`, `section_features`, `comparison_table`, `flex_columns`, `section_cards`, `expertise_banner`, `process_steps`, `faq`, `portfolio_grid`, `video_grid`, `cta_band`, `collection`) has an optional **Anchor** field, letting an editor build a one-page nav (a `menu_link` block - see `c975L/SiteBundle`'s README - pointing straight at a section of the same page).

- Typing an anchor (e.g. `Services`) slugifies it (`services`). Leaving it empty falls back to slugifying the block's own title.
- The final HTML `id` rendered on the section is always `{slug}-{block.id}` (e.g. `services-42`) - the trailing block id is added at render time, not stored, so two blocks of the same kind on the same page (or the same title reused elsewhere) never collide.
- In `SiteBundle`'s Menu admin, a `menu_link` block's target select lists every page's anchored sections alongside its pages/routes (`Home → Services`), decoded by `MenuExtension::getMenuLinkUrl()` into `/home#services-42`.
- That list is built by `c975L\UiBundle\Service\BlockAnchorCollector` (`fragment => label`), which walks a container's nested slots too (a `text_section` inside a `flex_columns` is listed just like a top-level one) and knows the two id conventions in use: an `anchor` renders as `{slug}-{block.id}`, an auto-derived `slug` (`text_section`, `article`) renders as the slug itself. `MenuExtension` labels a saved anchored target through the very same collector, so picker and menu never disagree.
- Every link field on `button`, `card`, `collection`, `cta_band`, `hero`, `portfolio_grid`, `slide` and `video_grid` (e.g. `primaryUrl`, `ctaUrl`, `linkUrl`) is a **`Form\LinkTargetType`**: the same searchable list of pages and sections a menu link offers, and an address typed by hand (`/shop`, `https://…`, `#services-42`) taken as a new entry of its own - never Symfony's `UrlType`, which refuses anything but an absolute URL. The list comes from **`Contract\LinkTargetProviderInterface::linkTargets(): array`** (`label => stored value`, e.g. `"Services → Our offer" => "page:12#offer-34"`), auto-discovered by `ProviderPass` and merged by `Registry\LinkTargetRegistry`; the bundle implementing it turns its stored values back into urls through an `InternalLinkLocalizerInterface` (see below). With none registered the list is empty and the field only takes what is typed into it. A card whose button has no label reads `label.learn_more_about` with the card's title ("Learn more about …"), or `label.learn_more` when it has none, rather than its target.

Implemented by `c975L\UiBundle\Service\BlockAnchorSlugger` (the slug logic) and `c975L\UiBundle\Form\Block\HasAnchorFieldTrait` (the reusable field + `FormEvents::SUBMIT` listener). To add the same anchor field to a new "section" kind, in any bundle (own or third-party) that requires `c975l/core-bundle`:

```php
use c975L\UiBundle\Form\Block\HasAnchorFieldTrait;
use c975L\UiBundle\Service\BlockAnchorSlugger;

class MySectionType extends AbstractType
{
    use HasAnchorFieldTrait;

    public function __construct(private readonly BlockAnchorSlugger $anchorSlugger)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $this->addAnchorField($builder, $this->anchorSlugger); // 2nd arg: title field name, defaults to "title"
        // ...your own fields...
    }
}
```

Then, in the kind's template (`{'block' => $block} + $block->getData()` is what `render_block()` passes it - see "Registering a custom block kind" below), compose the final `id` and pass it to your section's outer tag:

```twig
<section{% if anchor %} id="{{ anchor }}-{{ block.id }}"{% endif %}>...</section>
```

No `services.yaml` entry is needed for `BlockAnchorSlugger` itself: it's autowired like any other service, from any bundle whose `services.yaml` scans its own `src/` (the convention already used by every c975L bundle) - the same way `SocialBundle`'s `SocialLinkEntryType` already reuses `UiBundle\Form\IconPickerType` across bundles.

---

## Colored backgrounds

The `hero`, `feature_bar`, `text_section`, `collection`, `cta_band`, `flex_columns` and `section_cards` kinds carry an optional **Background** field, painting the section as a full-width flat: **light grey**, the site's **primary color**, or **dark**. It exists because a colored band can't be expressed as a token: a section painted with one has to invert everything it holds - title, muted text, eyebrow, dividers, translucent chips, and the primary CTA, which is itself a `--primary` flat and turns white-on-color over one.

Each variant redefines a handful of custom properties, and every section rule reads them with its own neutral value as the fallback:

| Property | Read by | Neutral fallback |
| --- | --- | --- |
| `--section-background` | the section's own background | its usual one (page background, `--surface-alt`…) |
| `--section-text` | titles, `<b>` figures, the blanket color of everything inside a flat | `--text` |
| `--section-text-soft` | subtitles, legends, muted copy | `--label-color` |
| `--section-accent` | eyebrow, emphasized word of a title, ghost button's rule | `--primary-ink` |
| `--section-border` | dividers and hairlines | `--border-color` |
| `--section-overlay` | badges and translucent chips | `--surface-accent` |

The two containers are painted the same way as the rest: a row of columns or of cards is a section too, which is what lets a design stack colored flats without wrapping the row in a section it would otherwise need. A `collection` and a `cta_band` are painted for that same reason read from the other side: a row of items pulled from a source, and a band sending the visitor elsewhere, are both full-width sections that a design commonly sets apart from the run around them - and without the field on the kind itself, that meant wrapping either in a container it had nothing else to gain from. A section used as one of those columns drops the page gutters it would otherwise read a second time inside its own column, and the flat it may carry paints that column rather than breaking out of the row.

A flat bleeds full-viewport-width past `--body-max-width`, else it paints a centered stripe between a full-width navbar and footer. That breakout is itself three tokens, each read with its own value as the fallback: `--section-flat-offset` (`50%`), `--section-flat-width` (`100vw`) and `--section-flat-margin-x` (`-50vw`) - `.hero--has-bg` reads the same three. A design framing its whole page inside `--body-max-width` (navbar and footer included, see SiteBundle's `--navbar-width`/`--footer-width`) sets them to `auto`/`auto`/`0` in its `theme.css`, and the flats paint their own box like any other section.

The block layer carries **two typographic scales**, and the font a rule is set in is what decides between them. A title (`--font-family-title`) and an eyebrow (`--font-family-accent`) are sized in `px`: they are the design's own marks, and a site opening up its body copy must not drag them along. Everything set in the body font — a `feature_bar` item's text, a `cta_band`'s paragraph, an `expertise_banner`'s text, a step's or a project card's text, a `hero`'s stat label, a `section_btn`'s label — is sized in `em`, so it follows `c975l/site-bundle`'s `--font-size-body` and one value retunes the reading of the whole page at once. A size read through a token of its own (`--hero-sub-size`, `--hero-title-size`, `--text-hook-size`, `--text-section-secondary-size`) is outside both: the length inside it is the bundle's default and the theme's own call.

The design's marks keep their own lengths, but not their own size: each is multiplied by the factor of its family, `--font-size-title-scale` or `--font-size-eyebrow-scale`, both `1` by default. A factor rather than one shared size, because those lengths are a **hierarchy** — a 66px hero title, a 42px section title, a 24px `feature_bar` item title, a 19px project card title — and one value for all of them would flatten it, where a factor moves the whole family at once and leaves every proportion inside it where the design put it. What they answer is a typeface, not a layout: a face with a small x-height reads small at the size a wider one reads right, so a site swapping its title or accent family retunes one line instead of overriding a dozen rules. SiteBundle's own `h1`-`h6` and `.lead` read the title factor too. `BlockTextScaleTest` locks all three ways — a body-font rule may not pin itself in px, a title or an eyebrow may not drift into em, and neither may drop the factor of its family.

The **vertical rhythm** is one token, `--section-space` (`clamp(48px, 8vw, 84px)`), plus `--section-space-tight` (`clamp(24px, 4vw, 48px)`) for `text_section`, which commonly opens a page right under its own `<h1>`, for `banner_title`, which commonly opens one right under the navbar, where the full step reads as a hole, and for the `form` block, which stands as body-sized content rather than as a section of its own. The rule behind it is worth stating, because every defect it replaced came from breaking it: **a section-level block declares its step on its top edge and nothing on its bottom one**, so any two blocks are parted by exactly one step whichever pair they are. Two consequences follow. A block padding its bottom too — `hero` and `cta_band` did — parts its pair by *two*, and the page's spacing stops being uniform; only a **flat** may pad its bottom edge, because it paints down to that edge and its content would otherwise sit right on the color. A flat is also the one thing that makes a block above it pad *its* bottom edge: the flat's own top step is painted inside its color, so the step parting every other pair is invisible there and the band's edge lands on the last line of the block above — that block carries the step instead, on the page's own ground, through a `:has()` rule reading the next block in the run. Two details that rule cannot do without. A **band** above a flat is left out — the flats themselves, `.hero--has-bg`, `.banner-title` and `.feature-bar` all paint or bleed to their own edge, and two of them are meant to touch. And both wrappers a block is rendered inside (`.block-animation` for its entrance effect, `.block-editable` for the editor's overlay) are `display: contents`, so a sibling combinator reads the wrapper where the layout reads the block: each is named on **both** ends of the pair, or the step is dropped the day an editor ticks an animation. It is written as two relative selectors inside one `:has()` rather than as an `:is()` holding a `:has()` — a `:has()` may not be nested inside another, and that branch is dropped without a word. `SectionRhythmTest` locks all three. And `feature_bar` carries its step as a `margin-block-start` rather than a padding: the band paints its own background between its own hairlines, so a padding would part *those* from its items instead of parting the band from the block above it — which is also why it is the one kind left out of the margin reset. `banner_title` carries its step as a margin for the same reason read the other way: its picture fills the whole block and would be painted over a padding, which then parts nothing at all — being full-bleed, it is named by no margin reset either, and `BannerTitleLayoutTest` is what locks that step. `SectionRhythmTest` locks all of it: every kind the reset names owns a step, none but a flat pads its bottom, and the value is never written out beside the token.

A page of short sections read one after the other rather than a composed page (ConfigBundle's `/account`) puts `.blocks--tight` on its `.blocks` wrapper: every section is parted by the tight step, the room under each section's title tightens from `--section-title-gap` (48px) to `--section-title-gap-tight` (16px), and its tables start at the section's edge. A form standing inside such a section takes `.form--section`, flush with that edge and its button sized to its label.

One page-level block is named by no kind: the `.cards` row `Blocks.html.twig` synthesizes around consecutive `card` blocks (`.blocks > .cards`). Its cards drop their own `margin` inside the row, so without a step of its own it sat flush against the block above it — plainly so under a colored flat, whose background ran straight into the first card, and it carries the same `--section-space` on its top edge as every other page-level block. Inside a `section_cards` container the row is not a child of `.blocks`, and the section around it owns the step instead.

Two more page-level blocks are named by no kind either, and one of them hid behind a value rather than behind nothing: the `progress_tracker`, a bare component that took no step at all, and the `text_readmore`, which carries the `1em` of body copy `sass/_readmore.scss` gives it — enough to look deliberate, not enough to be the page's step, so a fold laid under a hero started all but flush against it. Both are reached by a rule of their own (`.blocks > .tracker`, `.blocks .readmore`). The fold's is written as a **descendant** and not as a child like its two neighbours: it is one of the kinds an editor can dress in the site's own classes (see [Site CSS classes](#site-css-classes) below), and that wrapper is a real box, so it stands between the run of blocks and the fold and would break a `>`. It carries the step as a margin, the fold owning its own inner space, and a fold used as a column slot takes it back the way every section does. `SectionRhythmTest` locks the step and the fact that it is not a child selector.

The `form` kind was the last one out of the rhythm, and the only one whose wrapper carried no class at all: its templates opened on a bare `<div>` — the block never carries a heading, and a headingless `<section>` is invalid HTML — so no rule could reach it and a form sat flush against whatever stood above it. A `banner_title` above made it plain, that one declaring no gap below itself for the next block to lean on. All four renderings of the kind now open on `.ui-form-block` — the form, the calculator, and the two notices standing in for a form that is closed or already answered — and `sass/_forms.scss` gives that wrapper the tight step on its top edge, in the same three run-of-blocks contexts the calculator's own measure rule reads (`.blocks`, `.block-animation`, `.block-editable`). Contextualized and not written on the bare class, because those very templates are also rendered standalone by the `ui_form_submit` route and by a site's own `render(controller(...))`, where the surrounding template owns the spacing — and inside a container block, where the container lays its slots out. `SectionRhythmTest` locks the step, the three contexts and the class on each of the four templates.

One leak is closed alongside, a block handing the page a margin the rhythm never declared: `.flex-columns__col > :last-child` drops the theme's own bottom margin off whatever element a column ends on — a slot rendering a bare `<p>`, as the `image` kind does, would otherwise push the section below it that much lower. In the same spirit `section_cards`, `section_features` and `flex_columns` render **no row at all** rather than an empty one when they have no slot, so the heading's own bottom margin doesn't hang in the void under them.

The measure every section is laid out on is two tokens read the same way: `--section-wrap-max-width` and `--section-wrap-gutter` (`clamp(20px, 5vw, 64px)`). The first falls back to the page's own frame — `--body-max-width`, declared at `1440px` by SiteBundle and restated as the same `1440px` here for UiBundle used on its own: one measure for the whole page, a section capped narrower than the body it sits in being inset inside its own page. The same chain is read by `.section-wrap`, by the bare `.blocks > .cards` row and by a flat `.feature-bar`'s grid, neither of the last two having a wrap of its own, so the three follow the same measure whatever it is set to. The gutter is read by the first two only: an uncolored `.feature-bar`'s grid has no wrap either and spans that measure edge to edge, the flat rule just putting a colored one back on the very same geometry after its full-bleed. Its optional head is the exception, and takes a `.section-wrap` of its own: a title spanning the band edge to edge would read as a stray line, where the items are cells of a divided row and carry their own padding.

So a section with no background set renders exactly as it did before the option existed - that's what `SectionBackgroundTest` locks. Only the three backgrounds themselves are tokens (`--section-bg-muted`, `--section-bg-primary`, `--section-bg-dark`, declared in SiteBundle's `sass/_variables.scss` and restated in a site's own `theme.css`); every tone a variant derives is mixed back into whichever color is set there, so retuning one line retunes the whole variant.

The ink those two dark variants carry - and the one a `hero` opening on a background media carries over its fixed black voile - is a **stated `#fff`**, never `var(--white)`: dark mode swaps that token with `--black` (SiteBundle's `sass/_theme-dark.scss`), which is right for a surface that was white and turns dark, and wrong for text written on a ground that is dark in *both* modes - it left a `theme-mode: dark` site with a near-black hero title and near-black bands. The same goes for the white background of the primary CTA sitting on one of those flats, whose `--section-btn-color` label is picked to read on white. A design wanting another ink restates `--section-text` from its own theme file, that being what the token is for. A ground filled with `--primary` is the exception, being dark or pale depending on the site: an unaccented card's header band and the paginator's current page chip write `var(--button-color)`, the ink `ThemeVariablesCssListener` derives from that very color and swaps with it in dark mode, never `var(--white)` either. `DarkGroundInkTest` locks the five.

Note the blanket `.section--bg-primary *` rule: SiteBundle's `sass/_typography.scss` writes `color` on **every** element rather than letting it inherit, so a flat has to repaint its descendants instead of just setting its own color. The per-kind rules come later in the file and refine it on equal specificity.

That same `*` rule is why `sass/_rich-text.scss` exists: it puts `color: inherit` back on the inline formatting tags a rich text editor produces (`<b>`, `<strong>`, `<i>`, `<em>`, `<u>`, `<s>`, `<del>`, `<ins>`, `<sub>`, `<sup>`, `<small>`, `<span>`), so bolding a word inside a white hero title no longer turns it black. `<a>` is deliberately left out - a link keeps its own color. `RichTextInheritColorTest` locks those rules in the compiled stylesheets.

The same bundle's `h1`-`h6` rule centers **every** heading and paints it `--primary`, which is why every block title states its own **family, color and alignment** rather than inheriting them. Left to the theme, a section's `<h2>` comes out centered inside whatever box holds it — invisible where the head shrinks to fit its text (`portfolio_grid`'s flex head), plain to see in `.section-head`, where the title floated to the middle while the eyebrow right above it stayed left. So `.section-eyebrow`, `.section-title`, `.expertise-banner__title`, `.section-step__title`, `.portfolio-grid__project-title`, the `video`/`video_iframe`/`audio` caption titles and the card's `.card-header` band all declare `text-align: start`, and the ones that only inherited the title font (`.banner-title-text`, `.slider-title`, the two above) now read `--font-family-title` themselves.

The two lines of a head are not flush with each other though: the eyebrow holds the section's edge and the title starts one step in, `--section-head-indent` (`32px`), so the pair reads as a staircase rather than as one block of text. It is a `padding-inline-start`, not a margin: the title keeps the head's measure, and the second line of a wrapped title lands on the same step as the first — which the accidental centering it replaces never did, the offset there moving with the length of the title. Set the token to `0` to line the two up again.

A kind meaning to be **centered** — `hero`, `cta_band`, `banner_title` — says so on its own container instead (`.hero .section-wrap`, `.cta-band__inner`, `.banner-title-overlay`), which is what its title then inherits: the alignment belongs to the block, not to the theme's heading rule. `SectionHeadAlignmentTest` locks all three halves — the titles laid out flush, the containers that center, and the family every title reads.

A **legal model**'s own `<h2>`/`<h3>` are the same defect one floor down: the document's copy is capped at the reading measure and centered in the page, while the headings spanned the full width and were centered by the theme — so a title floated above a column whose left edge it never met. They now declare `text-align: start`, and the measure itself is carried by `.legal`, the document's own wrapper, rather than restated on every heading and every block inside it (`ReadingMeasureTest` locks it there). That placement is not tidiness: `ch` is read against the font of the very element the `max-width` is written on, so a heading set in `--font-family-title` at `2rem` read a `75ch` nearly twice as wide as its body copy did, fell back to `90vw`, and — laid out flush left since — started a good 300px to the left of the text it introduces. One box set in the body font, one column for the whole document. Only their **color** is deliberately left to the theme: a legal document is body prose, and its headings read like the site's other prose headings rather than like a block title.

To offer the same field on another section kind, `use HasBackgroundFieldTrait` and call `addBackgroundField($builder)` from `buildForm()`:

```php
use c975L\UiBundle\Form\Block\HasBackgroundFieldTrait;

class MySectionType extends AbstractType
{
    use HasBackgroundFieldTrait;

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $this->addBackgroundField($builder);
        // ...your own fields...
    }
}
```

Then have the component match the stored value against the known variants before turning it into a class - never interpolate it as-is, it comes from a Block's `data` column:

```twig
{% set background = background|default('') in ['muted', 'primary', 'dark'] ? ' section--bg-' ~ background : '' %}
<section class="my-section{{ background }}">...</section>
```

---

## Site CSS classes

Seven kinds — the five text ones (`text_readmore`, `text_hook`, `text_section`, `article` and `alert`) plus the `card` and the `cta_band` — carry an optional **Site CSS classes** field, free text where an editor types the classes of the consuming site's own theme, separated by spaces. It is the counterpart of `BlockClassChoiceType`, and the two answer different questions: that one is a closed list of widths *the bundle ships* and is right on a `slider`, a composition the bundle styles itself; this one is the escape hatch for a class only the site knows about — a body size, an accent color, a rule written in its own `theme.css` — which no list in the bundle could ever hold.

The `card` and the `cta_band` carry both, and the split is what the two fields answer there. The closed list is the block's shape — its width, its corner, its shadow — which the bundle draws itself; this one is its palette, a card standing for a scope the consuming site declares (a faction, a brand, a section theme) and redefining the tokens the card reads. A site with two such scopes cannot state the second one anywhere else, and a band sending the visitor to the other side of a site reads better in that side's own colors than in the ones around it.

It is offered kind by kind rather than on every block, and deliberately so: the field belongs where the block is prose the site may want to set differently, not on a closed composition whose look the bundle is answerable for. To offer it on another kind, `use HasCssClassesFieldTrait` and call `addCssClassesField($builder)` from `buildForm()`:

```php
use c975L\UiBundle\Form\Block\HasCssClassesFieldTrait;

class MyTextType extends AbstractType
{
    use HasCssClassesFieldTrait;

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $this->addCssClassesField($builder);
        // ...your own fields...
    }
}
```

Nothing is needed in the kind's template: `BlockExtension` reads the stored value back and wraps the rendered block in a `<div>` carrying it, the way it already wraps a block in its entrance effect. That wrapper is added **only** when a class was actually stored, so a kind not offering the field — and a block of one that does, left empty — renders exactly as it did before the option existed. It sits *inside* the animation wrapper, that one being `display: contents` and this one having to be the box the layout around it addresses.

The value is filtered at render time rather than validated on submit, and that placement is the point: a block's `data` also reaches the page through an import (see `BlockDataImporter`, which stores the array whole), and the render is the one gate both paths go past. Each space-separated name has to match `[A-Za-z][A-Za-z0-9_-]*` to survive — anything else is dropped rather than escaped into the attribute, so a value like `a" onclick="x` never lands there at all instead of being harmless only by virtue of the escaping. Names are de-duplicated, and the field's help text says as much to the editor. `BlockExtensionTest` locks the three halves: the wrapper carries what was given, keeps only valid names, and is absent when nothing was stored.

One consequence is worth stating before offering the field on a new kind: that wrapper is a **real box**, and has to be — it is what carries a frame, a width or a ground. Unlike `.block-animation` and `.block-editable`, which are `display: contents` precisely so they never become the flex/grid item the layout addresses, this one does become it, and it stands between a block and its parent in every `>` selector. No rule ships broken by it today — none of the five kinds is named by a child selector — but a rule reaching a kind through `.blocks > .something` stops reaching it the moment that kind offers the field and an editor fills it in. Write such a rule as a descendant, as `.blocks .readmore` is (see [the vertical rhythm](#colored-backgrounds) above), and take it back where a container has its own say, the way `.flex-columns__col .readmore` does.

A class typed here does nothing until the site's stylesheet defines it. That's the deal the field makes — it hands the site's own CSS a handle on a block, and the site is what supplies the rule.

---

## The `.cards` row

Consecutive `card` and `flip_card` blocks are wrapped in one `.cards` flex row (`Blocks.html.twig`), which is also what a `section_cards` container renders its slots into. The row lines its cards up on one top edge and one height, and both halves of that rest on rules easy to break without noticing:

- **A card only drops its own `1em` margin if the reset actually reaches it.** A block is rendered inside wrappers that are `display: contents` — `.block-animation` for its entrance effect, `.block-editable` for the editor's overlay, and both at once for an editor looking at an animated block. They generate no box, so the card stays the flex item the row addresses; but they stay *nodes in the DOM*, which is what a selector is read against. `.cards > .card` therefore missed exactly the cards carrying an animation, which kept their margin and sat a step below the row they belong to — visibly so on a row where only one card was animated. The resets are written as descendants (`.cards .card`, `.cards .flip-card`) for that reason.
- **A flip card is only painted on the box the row stretched if its inner fills that box.** `.cards` stretches its items, but `.flip-card-inner` is a block child taking its own content height, so a row was as tall as its longest card while every shorter one painted a box of its own — one card whose title wrapped to a second line and its two neighbours read as three different shapes, each hanging over empty space. `.flip-card` is a grid for that reason, which stretches the inner, and the two faces inside it, to the card's full height.

`CardRowAlignmentTest` locks both, and the `display: contents` on the two wrappers they depend on.

**How many fit on a line is the width's business, not the row's.** The row is a plain wrapping flex row of fixed-width items — three cards and their two gaps, six compact ones and their five, two big ones and their one — and that count holds because `--card-width` / `--card-width-compact` / `--card-width-big` are **read off the page measure** rather than written down (`sass/_tokens.scss`): each is the measure minus its two gutters minus the row's own gaps, divided by three, by six or by two, capped at `380px` / `190px` / `570px`, and capped again on the viewport itself: `90vw` for the plain and the big card, which are one to the line on a phone anyway, and for the compact one what the wrap leaves once its two gutters and the one gap between a pair are taken off, halved — a compact card is meant to be counted **two at a time on a phone**, and `45vw` was not that: two of them plus that gap came to more than the wrap leaves, so the row broke to one card a line, the very look the size exists to avoid. On the default `1440px` page they all resolve to exactly those caps, so nothing moves; on a site framing its content tighter — a `--section-wrap-max-width` of `1200px`, say — they narrow on a screen wide enough to hold the gutter at its `64px` cap, and the row still holds three, six and two. A hand-written `380px` did not: it was a number computed against the default measure, and every site that narrowed the wrap silently dropped a card off the line and had to recalculate the token for itself.

**What the row puts between two cards is a token too.** `--cards-gap` (`20px` by default) is declared in the token layer like every other one, read by `.cards` and read back by the three widths above, which take two of those gaps off, or five, or one. Widening it in a theme widens the row's gutters and narrows its cards in the same breath, where the two used to be a `20px` on the row and a hand-copied `40px` / `100px` / `20px` in the widths, free to drift apart.

**A grid of pictures shares one track and one gap.** `--card-grid-min` and `--card-grid-gap` are the smallest track and the gap of every picture grid — BookBundle's covers, ShopBundle's products, a site's own collections — so they all show the same size and an app's grid can match it with `repeat(auto-fill, minmax(min(100%, var(--card-grid-min)), 1fr))`. A phone and a tablet get a `12px` gap and a track keeping two to the row on the narrowest phone, capped at `150px`; from `1024px` up, `215px` and `20px`.

The three caps are one series rather than three values: `380 × 3`, `190 × 6` and `570 × 2` are the same `1140px` of cards. `CardMeasureTest` locks each one to its count, and that none of them carries a floor — a floor is what made a card overflow its own wrap under a `420px` viewport, where `90vw` is already less than it.

What is read there is the measure the *page* declares, which says nothing about the box a given row sits in — a `.cards` nested in a `flex_columns` cell, in a panel or in a modal is narrower than that. `max-width: 100%` on `.card` is what closes it: the token is what a card asks for, that is what it never exceeds. It also ends the overflow a phone under `420px` used to show, where the old `clamp()`'s `300px` floor won over its own `90vw` ceiling.

On a **flip card** that cap was read but not applied, and the phone went on scrolling sideways: both `.flip-card` and `.flip-card-inner` are grids, an `auto` track never goes under the min-content of what it holds, and a `.card` nested in a face carries `width: var(--card-width)` — a length, not a percentage, so it counts in full towards that min-content. The track held the width the card asked for whatever box it sat in, and the two faces stretched inside it followed. Both now lay out on `grid-template-columns: minmax(0, 1fr)`, the track that follows the cap back down. `CardMeasureTest` locks it on both boxes, next to the cap itself.

---

## Card size

A `card` and a `flip_card` each carry a **Taille** field (`BlockCardSizeChoiceType`) picking one of three steps: *Par défaut (trois par ligne)*, *Réduite (six par ligne)* and *Grande (deux par ligne)*. It is optional, and the default is the placeholder rather than a choice — an unset value writes no class, so every card stored before the field existed keeps its row of three.

What is stored is a count, not a measurement. Each step writes `card--compact` / `card--big` (`flip-card--compact` / `flip-card--big` on the other kind), and each class does nothing but point the card at the matching `--card-width-*` token above — computed off the measure the page declares, so a site framing its content tighter keeps its row whole, which a stored length could never do. The two kinds read the very same tokens on purpose: a row mixing them holds together only if a flip card sized *Grande* is as wide as a card sized *Grande*.

The title follows the width, the plain card's stepping to `--card-title-size-compact` / `--card-title-size-big`: `19px` reads large across `190px` and small across `570px`, and on a big card the two titles are what the visitor compares. A flip card's is left alone, drawn from its own `--flip-card-title-size`.

This is not `BlockClassChoiceType`, which sits beside it and holds the fixed pixel widths (`width-100`, `width-125`…). That one answers "how wide is this block", this one "how many of it to the row" — and the row is what makes the answer right.

---

## Card accents

A `card` can be marked with one of twelve fixed hues, which colors its header band and its own outline — red, orange, yellow, lime, green, teal, cyan, blue, indigo, violet, pink, grey (`BlockAccentChoiceType`). The field is optional and an unset value leaves the header on `--primary` and the border on `--input-border-color`, which is what every card stored before it existed shows. A card with no header still carries the accent on its outline.

They are named after colors on purpose. A free color input would put arbitrary CSS in the database, and a per-site vocabulary (`family-socle`, `promo`, `sale`…) would tie a look to a subject: the day those cards are about something else, the stored value lies. A hue names itself and stays true whatever the cards end up being about — what it *means* on a given page is that page's business, not the block's.

Each hue is a `--block-accent-*` token defaulted in `sass/_tokens.scss`, so a site retunes any of them from its own `theme.css` without a single stored value changing:

```css
:root {
    --block-accent-blue: var(--primary);
    --block-accent-indigo: color-mix(in srgb, var(--primary) 70%, var(--secondary));
}
```

The stored value is matched against those twelve in `blocks/Card.html.twig` rather than interpolated, the same rule the `background` field follows — a hand-edited database row can never write a class name of its own. Each `.card--accent-*` class does nothing but point `--card-accent` at its own token; `.card-header` reads it with `var(--card-accent, var(--primary))`, and `.card`'s `border` — plus the band's own `border-bottom`, which disappears into the band rather than cutting the outline in two — with `var(--card-accent, var(--input-border-color))`. That is what puts the accent on the band and around the card while leaving an unaccented one where it always was, the same fallback covering the `.card-header` the management accordion reuses outside any card.

The band's own ink is `var(--card-accent-color, var(--button-color))`: an unaccented band is a `--primary` fill, so it is written in the ink a primary button's label reads — derived from that very color by `ThemeVariablesCssListener` and swapped with it in dark mode — and a site with a pale primary gets dark text on it rather than white. Never `var(--white)`, for the reason given under [colored backgrounds](#colored-backgrounds): dark mode swaps that token with `--black` whatever the fill. Each of the twelve hues states its own pair instead of falling back on the primary's: orange, yellow, lime and teal are light enough that white text falls under 4.5:1 on them, so they set `--card-accent-color: #000` and `--card-accent-invert: 0`, which darkens the header's text and stops its icons being inverted to white; the eight others set `#fff` and `1`. A site retuning one of those eight towards a light hue has to restate those two:

```css
:root {
    --block-accent-blue: #7dd3fc;
}

.card--accent-blue {
    --card-accent-color: #000;
    --card-accent-invert: 0;
}
```

Another kind offers the same picker with one line, `->add('accent', BlockAccentChoiceType::class)`, plus its own `--accent-<hue>` rules and the matching list in its template.

---

## The icon a button carries

An icon is an `<img>`, so it paints the black fill of its own SVG file instead of taking the color the label beside it is written in. Every template placing one on a button used to state that color itself — `class="white"`, hardcoded in ShopBundle, PaymentBundle, CrowdfundingBundle and this bundle's own `Button` component — which held only as long as buttons were written white. A site pointing `--button-color` at a dark ink got a dark label and a white icon on the same button.

`.btn .icon` paints it instead, with the same technique as the card header's: `brightness(0)` flattens the file to black, and the inversion after is what turns that black white.

```css
.btn .icon {
    filter: brightness(0) invert(var(--button-icon-invert, 1));
}
```

The value is `1` where the button's label is written white and `0` where it is written dark, so a site writing a dark ink on its buttons carries `--button-icon-invert` along with it — the same pair as `--card-accent-color` / `--card-accent-invert` above:

```css
:root, [data-theme] {
    --button-color: var(--background);
    --button-icon-invert: 0;
}
```

The secondary button is the one variant whose label is dark by default (`--button-secondary-color: #000`), and it swaps the value the rule reads rather than restating the filter: `.btn.btn-secondary { --button-icon-invert: var(--button-secondary-icon-invert, 0); }`. A site writing that variant white sets `--button-secondary-icon-invert: 1`.

A `class="white"` left on such an icon is now dead weight rather than a bug — `.btn .icon` outweighs `img.white` — but it says something the button no longer asks the markup to say.

---

## Card surface: rounded corners and shadow

A `card` and a `flip_card` each carry two more fields shaping their own surface — **Coins arrondis** (`BlockRadiusChoiceType`) and **Ombre** (`BlockShadowChoiceType`) — on the same closed scale: *Thème*, *Aucun*, *Léger*, *Moyen*, *Prononcé*. Both are optional, and **Thème** is the placeholder rather than a choice: an unset value writes no class at all, so every block stored before the fields existed renders exactly as it did.

The two kinds share one vocabulary on purpose. A `.cards` row commonly mixes them, and one design decision — "these cards are square-cornered and flat" — has to read the same on both sides of that row. So the classes are `block-radius-*` / `block-shadow-*`, not `card-*` and `flip-card-*`, and they live in `sass/_block-surface.scss` rather than in either kind's own sheet.

They are steps, not lengths, for the reason the accents are hues rather than colors: a free value would put arbitrary CSS in the database and freeze one card's shape against every other one on the page. Each step is a `--block-radius-*` / `--block-shadow-*` token defaulted in `sass/_tokens.scss`, so a site retunes the whole scale from its own `theme.css` and every block set on that step follows, whichever kind it is:

```css
:root {
    --block-radius-large: 40px;
    --block-shadow-small: 0 1px 2px 0 rgba(0, 0, 0, 0.15);
}
```

Each class does nothing but point a generic token at its own step; **what paints is the kind**, reading that token through a default of its own — which is what lets "Thème" mean something different on each without the field knowing about it:

| | Corner on *Thème* | Shadow on *Thème* |
| --- | --- | --- |
| `card` | `var(--block-radius, var(--radius-card))` | none at all — a card is a flat panel until a step is picked |
| `flip_card` | `var(--block-radius, var(--flip-card-radius))` | `var(--block-shadow, var(--box-shadow))` — it has always been shadowed, so a step *retunes* that shadow |

Three details worth knowing before touching those rules:

- **The card's shadow is stated on two classes** (`.card:is(.block-shadow-none, …)`), not as a `var(--block-shadow, none)` on the bare `.card`. A card may also carry SiteBundle's `.box-shadow` utility from its **classes CSS** field, and both sheets are contributed at the same priority — a single-class rule here would win or lose on whichever order they happen to be concatenated in. Two classes settle it whatever that order.
- **`--block-radius` and `--block-shadow` are not in the scaffolded theme**, being set per variant like `--card-accent` and `--flip-card-ratio`. The scale behind them is what a design retunes, and that *is* offered.
- **The corner is read through a sass variable** in both sheets (`$radius`), the header band curving one pixel inside the card's own corner and a flip card's illustration and focus ring one border-width inside the face's: the values drifting apart is what shows a card's background through its top corners as a white sliver.

`BlockSurfaceTest` locks every step to a rule and both kinds to their own default.

---

## Registering a custom block kind

Run `bin/console c975l:ui:block:create` (requires `symfony/maker-bundle` in `require-dev`) to scaffold the FormType, template and test below for a new kind - it prints the `services.yaml` snippet to add once it's done. The rest of this section describes what that snippet means and the manual steps if you'd rather write them yourself.

This command runs in a **consuming app** (it needs a booted kernel with `symfony/maker-bundle` installed) and generates into that app's own `App\` namespace - it's meant for a one-off kind specific to that app, not for adding to UiBundle's own built-in catalog above. A new built-in kind (living in `c975L\UiBundle\Form\Block\`, wired into UiBundle's own `config/services.yaml`, with translations in all 3 `translations/ui.*.xlf` and a fixture entry in `BlockFixtureProvider`) is still written by hand, matching the existing kinds' conventions.

Declare a service with the `ui.block` tag in your bundle's `services.yaml`:

```yaml
services:
    ui.block.booking:
        class: stdClass
        tags:
            - name: ui.block
              kind: booking
              label: Booking
              description: A short reservation form  # optional, shown under the label in the kind picker
              category: Reservations
              form: App\Form\Block\BookingType
              template: '@App/blocks/booking.html.twig'
              pickable: true  # required - see below
              priority: 80  # optional, defaults to 0 - see below
              cacheable: true  # required - see below
              contexts: booking  # optional, comma-separated, defaults to none - see below
              translatable: 'title, content'  # optional, comma-separated, defaults to none - see below
```

Create the form type to define the `data` sub-fields, and the Twig template to render the block on the front end. The form data is stored as JSON in the `Block::$data` column. Extending `Form\Block\AbstractBlockType` sets the `data_class` (`null`) and the `translation_domain` every block form needs: redeclare its `TRANSLATION_DOMAIN` constant with your bundle's own.

Two conventions of the shared form theme (`templates/form/block_theme.html.twig`, on the `ui_block_data` block prefix) are open to any kind, so the EasyAdmin screen and the fragment the kind picker loads lay a kind's fields out identically:

- **`data-block-fieldset` on a field's `row_attr`** groups consecutive fields carrying the same value into a `<fieldset>` legended with it — a translation key, in the `ui` domain. A kind holding several faces or several sides of one thing (`flip_card`'s recto and verso) is otherwise one flat run of inputs where only the labels say which is which. A real `<fieldset>`/`<legend>`, so the group is named for a screen reader too.
- **`media_after` on the view** names the field the block's own media collection is rendered after, instead of under everything:

```php
public function buildView(FormView $view, FormInterface $form, array $options): void
{
    $view->vars['media_after'] = 'content';
}
```

On `flip_card` that puts the illustrations inside the "recto" fieldset, next to the face the first one is shown on. Leave it unset and the collection keeps its usual place at the bottom.

`pickable` and `cacheable` don't have a functional default in practice - declare both explicitly on every kind, so the behavior is readable in `services.yaml` without having to check `BlockRegistryPass`'s fallback logic.

Set `pickable: false` for a **singleton** kind: one meant to be managed through its own dedicated EasyAdmin entry (see `c975L/SocialBundle`'s `SocialLinksCrudController` for an example) and rendered wherever needed via `BlockRepository::findOneByKind()`, rather than attached per-page. This hides it from the generic per-page block picker (`BlockRegistry::groupedByCategory()`), so editors can't accidentally create independent, separately-filled copies of it on individual pages. Regular, repeatable kinds (`card`, `text_section`, `contact_form`...) should use `true`.

`priority` controls the kind's position within its category in the picker (higher shows first, same convention as the `ui.stylesheet`/`ui.script` tags); kinds sharing the same priority (default `0`) fall back to alphabetical order.

The originating bundle of a kind is derived automatically from its `template`'s `@c975LXxx/...` Twig namespace (no tag attribute to fill in) and exposed via `BlockRegistry::getBundle()`/`groupedByBundle()` - the latter mirrors `groupedByCategory()` but groups by bundle instead, for building a showcase page per bundle rather than the kind-picker's functional grouping.

`contexts` restricts a kind to one or more named contexts (e.g. `menu`) instead of it being offered everywhere `BlockType` is used — useful for a kind that only makes sense on one entity, not on every `blocks` collection in the app (e.g. SiteBundle's `menu_link`, restricted to `contexts: menu` so it doesn't show up in a `Page`'s own block picker). Leave it unset (the default) for a kind meant to be usable anywhere, like the built-in kinds above. To make a `BlockType` field filter by context, pass the `context` form option:

```php
CollectionField::new('blocks')
    ->setEntryType(BlockType::class)
    ->setFormTypeOptions(['context' => 'menu'])
    // ...
```

A `CollectionField` that doesn't set `context` (the default, `null`) sees every pickable kind regardless of its declared `contexts` — existing integrations keep working unchanged until they opt in.

`BlockRegistry::getContexts()` reads that list back. A non-empty one is what tells a kind only reachable inside a parent (a container's slots, a menu) from one offered everywhere — which is what a listing of every kind needs to say of a kind it can show nothing of on its own, rather than letting it read as an example somebody forgot to write.

A few contexts are **exclusive** (`BlockRegistry::EXCLUSIVE_CONTEXTS`, currently `MENU_NAVBAR_CONTEXT` and `FLEX_COLUMNS_SLOT_CONTEXT`): there, the default rule is reversed and only a kind that explicitly declared that context is offered — a kind with no `contexts` at all, available everywhere else, is kept out. That's what keeps a navbar a plain list of links (`menu_link` alone, which opts in with `contexts: 'menu,menu_navbar'`) while every other menu location (`MENU_CONTEXT`) keeps the full picker for a footer's text, social links, logo… and what keeps a `flex_columns` row's slots to `flex_column` alone (see "Container kinds" above).

`media_required: true` rejects saving a block of that kind when it has no attached media at all (enforced by `RequiredMediaValidator` on the `Block` entity itself, not by the form) — use it for a kind whose media isn't optional decoration but the whole point of the block (e.g. `banner_title`'s picture). Defaults to `false`; only meaningful alongside `media_types`.

`media_multi_upload: true` adds a "select several files at once" input next to the usual one-file-per-row media collection, for a kind where editors routinely add many files at a time (e.g. `slider`, `article`, `document_download`) instead of clicking "Add" repeatedly. Each selected file becomes its own media entry, appended after the existing ones - a PDF's entry named after its file, which `document_download` shows as the title of its card. Defaults to `false`; only meaningful alongside `media_types`.

`media_types` is enforced on **both** sides: it fills the upload input's `accept` attribute (a hint to the file dialog, nothing more) *and* a `File` constraint on the media's own file field (`MediaUploadType`), which is what actually turns a wrong-typed upload down — the multi-file input goes through the same constraint, its files being spliced into the media collection before mapping. The declared wildcards (`image/*`) are passed through as written; Symfony's `File` constraint matches them the same way the browser does.

That server-side check is what allows `assets/js/mobile-file-accept.js` (loaded by the admin controllers barrel) to **drop the `accept` attribute on touch devices**. Chrome on Android hands an input accepting nothing but image/video types to the system photo picker, which shows the phone's gallery and nothing else — no "Files", no Drive, no third-party storage provider (kDrive, Nextcloud…), so an editor on a phone simply cannot reach a file stored anywhere but their photos. Without the attribute, the same tap opens the document picker, where every provider installed on the phone appears. A mouse pointer is left alone, so a desktop admin keeps their images-only file dialog, and a list mixing in any other type (`application/pdf`, fonts…) is left alone too — those already open the document picker.

`translatable` lists the keys of the kind's own `data` another language may cover, read back with `BlockRegistry::getTranslatable()`. Nothing declared means nothing translatable, which is what every kind means until it says otherwise: there's **no discovery from the form type**, a text field holding a css class or an icon name having no business being offered for translation. It only ever does anything on a site declaring several languages (see "Translating a block's content" below).

A key written `cards[].title` names a **repeated text** instead: a kind holding a whole collection as json - a FAQ's questions and answers, a grid's cards, the steps of a process, the points of a map - has prose a visitor reads like any other, and `BlockRegistry::getTranslatableCollections()` reads those back as `collection => the fields of one entry`. What is translated is one field of one entry, so a translation names it by its place (`cards.0.title`), read off the data rather than declared: a card deleted in the language the site is written in has nothing left to say in any other, and its rows go with it. A card dragged elsewhere takes its translations to the place it lands, matched on its words (`BlockType`).

On a language screen such a collection is rendered with its entries and **without Add or Delete**: a page is composed once, in the language it was written in, and a card taken away there would be taken away from every language at once.

**Un-registering a kind** is safe: a `Block` row outlives the tag that declared it, and `render_block()` skips a kind that is no longer registered rather than letting the registry throw. Dropping the tag - or uninstalling the bundle that declared it - blanks those blocks out of the pages holding them instead of taking the pages down with them. The rows themselves are left alone, so re-adding the tag brings them back.

---

## Block gallery

There is no EasyAdmin block gallery anymore - it was removed entirely, not just unlinked. Its preview variants needed inline scripts for interactivity (`slider`, `image_compare`...), and a hash/nonce-based CSP (e.g. `nelmio_security`'s `csp.hash` config) can never authorize a script trapped inside an `<iframe srcdoc="...">` attribute string - that class of CSP tooling scans a response's literal `<script>`/`<style>` elements, and content inside a `srcdoc` string is invisible to that scan. Not a bug in the gallery's own templates, a structural incompatibility.

The dashboard's header instead links out to <https://bundles.975l.com/pages/blocks>, the c975L ecosystem's own canonical showcase of every bundle's block kinds - rendered inline in a normal page, no iframe, no CSP conflict. The url is ConfigBundle's `EcosystemUrls::BLOCK_SHOWCASE`, the same for every site.

Its companion `ui-showcase-demo-url` says where the showcase's **examples** lead: the rows a `GalleryShowcaseProviderInterface` stands in for (a gallery's categories, a shop's products...) exist in a demonstration site and never in the one rendering the showcase, so a link built on that site's own routes answers a 404. Pre-filled with <https://bundles.975l.com/demo>, and left empty the examples render as plain images rather than as links going nowhere - see GalleryBundle's `GalleryShowcaseProvider`, the first to read it.

The fixture/showcase machinery the old gallery used (`BlockFixtureProviderInterface`, `GalleryShowcaseProviderInterface`, `BlockFixtureMediaAttacher`...) wasn't removed - it's what powers that `/blocks` page, and is available to any consuming app wanting to build its own equivalent showcase page (a plain controller/template, not an EasyAdmin/iframe one).

Kinds whose `media_types` (see above) start with `image/`, `video/` or `audio/` automatically get a placeholder attached (two images for `image_compare`, two images plus a video for `slider`, a video plus a cover image for `video`, one otherwise) - no fixture provider needs to handle media itself. This is done by `c975L\UiBundle\Service\BlockFixtureMediaAttacher`, a public service that any consuming app can reuse for its own showcase page - see e.g. bundles.975l.com's public `/blocks`, which calls `attach(Block $block, string $kind)` the same way instead of maintaining its own app-specific media mapping. Images are drawn in rotation from the declared pool rather than repeating a single one, so consecutive kinds on the same page don't all show the same photo - call `reset()` at the start of a request/loop building several blocks so the rotation restarts at the same photo every time. A kind with no fixture at all should show a "no example yet" placeholder instead of crashing, same as the old gallery did.

**The bundle ships none of those files itself** - they are only ever needed by the site actually hosting a showcase, and shipping them made every app installing UiBundle download 13 MB for a page it never renders. Declare your own by implementing `Contract\PlaceholderMediaProviderInterface` (auto-discovered the same way as `BlockFixtureProviderInterface`, no tag needed - see `Registry\PlaceholderMediaRegistry`/`DependencyInjection\Compiler\ProviderPass`), from wherever your app keeps them:

```php
use c975L\UiBundle\Contract\PlaceholderMediaProviderInterface;

class ShowcasePlaceholderMediaProvider implements PlaceholderMediaProviderInterface
{
    public function getPlaceholderMedia(): array
    {
        return [
            'images' => ['medias/showcase/photo-1.webp', 'medias/showcase/photo-2.webp'],
            'keyed_images' => ['shop/table-basse-chene' => ['medias/showcase/table-1.webp', 'medias/showcase/table-2.webp']],
            'video' => 'medias/showcase/clip.mp4',
            'video_embed' => 'medias/showcase/clip-embed.html',
            'audio' => 'medias/showcase/loop.mp3',
            'document' => 'medias/showcase/brochure.pdf',
        ];
    }
}
```

Paths are web paths from the site root, no leading `/` - the same shape `Media::$filename` holds. Each media's mimetype follows its own extension, so a `.webm` video or an `.ogg` clip is fine. Every key is optional: leave one out, or empty, and that media is simply never attached, so a provider may cover only what it actually carries. With no provider registered at all, `attach()` adds nothing and `nextPlaceholderImage()` returns `null` - a block rendered without media rather than one pointing at files that aren't there.

`keyed_images` is the other half of `images`: where the latter is a pool a showcase draws from when anything will do, the former holds the photographs of one **named** thing, in the order they are to be attached - "shop/table-basse-chene" being that product's own pictures, which no rotation through a generic pool can stand in for. `PlaceholderMediaRegistry::getImagesFor('shop/table-basse-chene')` reads the paths back, and `Service\BlockFixtureMediaAttacher::placeholderImagesFor('shop/table-basse-chene', 'Table basse')` the `Media` themselves, in the declared order - the sibling of `nextPlaceholderImage()` for a showcase leafing through one named thing rather than rotating the pool. Both are empty for anything the site has none of, which is what every site starts as, each caller falling back on its own. Keys are namespaced by the bundle the slug belongs to, two bundles being free to name a row alike, and the key is merged one named thing at a time so a provider declaring a single product's pictures doesn't take away every other provider's.

### Providing sample data for your own kinds

Implement `BlockFixtureProviderInterface` (auto-discovered the same way as `BundleWhatsNewProviderInterface` - no tag needed, just register the service). Each kind maps to one or more named **variants** - use `''` as the only key when a single example is enough, or several labelled keys to show every visual style side by side (see `alert`'s info/success/warning/danger or `button`'s primary/secondary/success/danger/link in UiBundle's own `BlockFixtureProvider`):

```php
use c975L\UiBundle\Contract\BlockFixtureProviderInterface;

class BookingBlockFixtureProvider implements BlockFixtureProviderInterface
{
    public function getFixtures(): array
    {
        return [
            'booking' => [
                '' => ['title' => 'Réserver une table'],
            ],
        ];
    }
}
```

A kind with no registered fixture (empty array, or not returned at all) simply shows the "no example yet" placeholder - the gallery never breaks when a bundle hasn't caught up yet.

### Showcasing content that isn't a block kind

Some content is worth showing in the gallery but doesn't fit `BlockFixtureProviderInterface`, typically because rendering it through the real block/kind never reflects the fixture's own data anyway (e.g. SocialBundle's `social_links_display` always renders the site-wide singleton regardless of its own data, and `share_buttons()` isn't a block kind at all) or because the real template only renders something once resolved against live data this provider can't fabricate (e.g. a kind resolved against a real `Page`/route, or against an external source `CollectionSourceProviderInterface` supplies). For these, implement `GalleryShowcaseProviderInterface` instead (same auto-discovery, no tag needed) and render the underlying component/Twig function directly with made-up sample data, bypassing whatever real lookup it would otherwise do:

```php
use c975L\UiBundle\Contract\GalleryShowcaseProviderInterface;
use Twig\Environment;

class BookingGalleryShowcaseProvider implements GalleryShowcaseProviderInterface
{
    public function __construct(private Environment $twig) {}

    public function getShowcases(): array
    {
        return [
            'Booking widget' => [
                'description' => 'Available layouts for the standalone booking widget.',
                // "kind" ties this to "booking"'s own category and suppresses its own regular preview
                // card (which would otherwise show up empty right next to this one) - use null if there's
                // no real block kind at all (e.g. share_buttons()). "category" overrides the category
                // directly instead (no suppression) - for a kind-less showcase that still belongs next
                // to a related one, e.g. reusing a sibling kind's own category key.
                'kind' => 'booking',
                'variants' => [
                    'Compact' => $this->twig->render('@App/booking/widget.html.twig', ['layout' => 'compact']),
                    'Full' => $this->twig->render('@App/booking/widget.html.twig', ['layout' => 'full']),
                ],
            ],
        ];
    }
}
```

Each variant is already-rendered HTML (a plain string) rather than a `Block` - the gallery wraps it in the same isolated `<iframe>` a block preview gets. `'wide' => true` originally rendered a showcase's card wider, for a component whose real styles only apply above a CSS breakpoint (e.g. `share_buttons()` hides itself entirely below 768px). The gallery now renders every item full-width by default, so this flag is currently a no-op there - it's kept in the interface so an existing provider that sets it (e.g. SocialBundle's `share_buttons()`) doesn't break. See UiBundle's own `BlockFixtureProvider`'s class comment, and SocialBundle's `GalleryShowcaseProvider` for a real example.

UiBundle ships one of its own, `Service\GalleryShowcaseProvider`, covering the built-in kinds no fixture can express: `flex_columns`, `section_cards`, `block_group` and `video_grid` hold their content in `Block::$slots` (never-persisted children, rendered through `BlockExtension::renderBlock()`), and `collection` pulls its items live from a `CollectionSourceRegistry` a showcase has no reason to have (rendered instead straight through the `Collection:Grid` component, with never-persisted `collection_item` blocks). Each declares its own `kind`, so the showcase draws one card per kind rather than an empty one next to it.

---

## Seeding a demo site

The showcase above never touches the database: its fixtures are rendered and thrown away. A **demo site** is the other half - a real site, browsable and clickable, whose catalog, galleries and pages are made up. `Contract\DemoFixtureProviderInterface` is what a bundle implements to hand such a site the data it stands behind (auto-discovered the same way as `BlockFixtureProviderInterface`, no tag needed - see `Registry\DemoFixtureRegistry`/`DependencyInjection\Compiler\ProviderPass`):

```php
use c975L\UiBundle\Contract\DemoFixtureProviderInterface;

class BookingDemoFixtureProvider implements DemoFixtureProviderInterface
{
    public function getDemoFixtures(): iterable
    {
        $room = new Room();
        $room->setName('Salle des Alpes');
        yield $room;

        yield new Booking()->setRoom($room)->setStartsAt(new \DateTimeImmutable('+2 days'));
    }
}
```

A bundle declares only what it owns, so a demo instance is seeded by the bundles it installs and by nothing else - which is what lets a demo be run one bundle at a time. A bundle offering both a showcase and a dataset is expected to build its entities once and hand them to the two.

**This package ships no command to load that dataset, and no table to track it.** Loading it means emptying and rewriting rows in a real database, which is a demo site's business alone - so it lives in the demo application, next to the placeholder media only that site holds. Every other site installing this bundle gets the contract, the registry and nothing that writes.

**`Service\DemoFixtureTranslator` seeds that dataset in every language the site declares**, taken from the very catalogues it was seeded from: a sample catalog holds translation keys rather than prose, and the same key read in another language is that row's translation - already written, proofread and shipped with the bundle. A provider calls `stage($entity, $ownerType, $domain, $keys)` as it builds each row, naming which catalogue key each translatable field was written from, then yields `translations()` through `DemoFixtureLinkerInterface` once the loader's first flush has given those rows their identifiers. A catalogue saying nothing in a language writes nothing, an untranslated row being what a reader already sees. The service is **not shared**: what one bundle stages is never yielded by another's linker, which would record those rows under the wrong bundle and take them back with it at the next `--bundle=xxx --unload`.

A demo application reads `Registry\DemoFixtureRegistry` and does the rest its own way. The one thing worth copying from ours: **never empty a table.** A demo site keeps its own content - its pages, its menus, the showcase itself - in the very tables the dataset lands in, so record each row as it is persisted and take back only those.

Two things worth knowing before writing a provider:

- **Hand VichUploader a temporary copy of a media file, never the bundle's own placeholder.** The upload *moves* the file it is given, and the placeholder would be gone after the first load. `Service\DemoFixtureMediaCopier::copy('medias/showcase/table-1.webp')` makes that copy from the site's `public/` directory, as the `ReplacingFile` Vich does not silently ignore, null when the file is no longer there, and deletes at the end of the request or command whatever copy a failed load left behind.
- **Yield only what a demo is meant to be able to take back.** Whatever rides an ORM cascade off an entity leaves with it, its removal listener taking the uploaded files off the disk.

---

## Forms

A generic, shared "form definition" system (`Entity\Form`/`Entity\FormField`, tables `site_form`/`site_form_field`, plus `Entity\FormOutput`/`site_form_output` for a form that computes rather than submits - see [Calculators](#calculators-a-form-that-computes-instead-of-submitting)) - any bundle can manage its own named row (e.g. ContactFormBundle's `"contact"`) in one place instead of keeping a private fields table, and an editor can also build a form entirely through the admin, with no bundle/code involved at all.

- **`Controller\Management\FormCrudController`** (menu entry under SiteBundle's "Forms", if installed) lists/creates/edits every `Form`. Each row's `fields` collection is a drag-and-drop `CollectionField` of `FormFieldType` entries (`text`/`textarea`/`email`/`checkbox`/`password`/`password_repeated`/`url`/`tel`/`number`/`date`/`range`/`choice`/`image`), reordered the same way `slider`/`article` media already are (see `assets/js/ea-sortable.js`). A field's programmatic `name` (the HTML input name, the notification email key) is derived automatically from its `label` by `Service\FormFieldNamer` on save, scoped unique within the owning `Form` - skipped for an already-named `restricted` field, so relabelling it doesn't change the stable key other code looks it up by.
- **`FormField::$url`** (any field type, not just `url`-typed ones) links the field's label: the words put in brackets become the link - a `checkbox` field's "I accept the [terms of use]", the last pair being the one read - and a label without brackets gets a translated "(read)" link after it. `FormSubmissionType::buildLabel()` renders a real, escaped `<a target="_blank">`, the rest of the label staying plain so clicking it still toggles the field. Brackets are only read on a field that has a url, so a "Width [cm]" stays as typed; the notification e-mail lists the label without its brackets (`FormSubmissionType::plainLabel()`).
- **`Entity\FormFieldTemplate`** (table `site_form_field_template`, managed by **`Controller\Management\FormFieldTemplateCrudController`**, linked from `FormCrudController`'s own toolbar) is a reusable catalog of ready-made fields (name, email, phone, subject, message, company, website, cgu, newsletter...) picked from a select right next to a `Form`'s `fields` collection instead of composing every field by hand - seed the defaults with `php bin/console c975l:ui:form-field-template:import-defaults`. Same `$restricted` principle as `FormField` locks a seeded template's name/deletion, every other property stays editable.
- **An `image` field** (`FormField::TYPE_IMAGE`) takes JPEG, PNG or WebP photos (`IMAGE_MIME_TYPES`, each under `IMAGE_MAX_SIZE`), as many as its `maxValue` says (`getMaxFiles()`, one when unset). The action receives the `UploadedFile`s and owns their storage - this bundle keeps none; `SendEmailFormAction` names them in its table and attaches them to the email.
- **`FormField::$restricted`**/**`Form::$restricted`**: a field or a whole form seeded by its owning bundle (e.g. register's `email`/`plainPassword` fields, or ContactFormBundle's `"contact"` form itself) keeps its core identity locked (field type + deletion, or the form's own `name`) while staying reorderable/relabellable - enforced server-side, not just hidden by CSS: a restricted field a submission leaves out is put back before the collection drops it, and a restricted `Form`, `EmailTemplate` or `FormFieldTemplate` is left in place by `deleteEntity()` with a warning, which EasyAdmin's batch delete calls without asking `displayIf()` - the rest of the batch still deleted.
- **`Form::$enabled`** (default `true`) lets an admin pause a form without unpublishing its page or clearing `action` - `FormController` renders `components/Form/FormDisabled.html.twig` instead of the actual form/submission handling while it's off.
- **The `form` block kind** (`Form\Block\FormPickerType`, template `components/Form/FormBlock.html.twig`) embeds any `Form` by name, anywhere a block can go. Rendering and submission handling is done by **`Controller\FormController`** (routes `ui_form_submit`/`ui_form_fragment`), not the block itself. Served on its own, `ui_form_submit` draws the form in a `<div class="block-section ui-form-page">`, so it keeps the page's step under the navbar.
- **`Contract\FormActionInterface`**/**`Registry\FormActionRegistry`** let a bundle process a `Form`'s submission (tagged provider, one `getKey()` per implementation) without UiBundle knowing what that action actually does - `Form::$action` stores which key handles a given form, `Form::$actionConfig` (raw JSON, editable straight from `FormCrudController`) is free-shape config read only by that action. An app's action wins over a bundle's of the same key, which is how one is replaced.
- **Where a successful submission leads**: back to the page the visitor came from, with a success flash, unless something names a page of its own - then the visitor is redirected there and the flash is left out. Two ways, the first winning: an action implementing **`Contract\SuccessUrlFormActionInterface`** answers `getSuccessUrl()` right after a `handle()` that returned `true` (the page of what the submission just created - it keeps that url from `handle()`, hence `ResetInterface`, autoconfigured into `kernel.reset`); then the `successUrl` key of `Form::$actionConfig`, set by an editor for any action (a thank-you page). A failed action never leads to either.
- **`Service\SendEmailFormAction`** (key `send_email`) is the built-in provider: it lets a form built purely through the admin still notify someone by email, configured via `actionConfig`'s `to`/`from`/`replyTo`/`subject`/`template`/`senderEmailField`/`offerReceiveCopy` (all optional - unset ones fall back to the site-wide `email-*` config keys/a default template, and an unset `subject` to the translated "New message via *form name*", i.e. the same sentence the seeded notification `EmailTemplate` opens with), or `emailTemplate` (an `EmailTemplate` name, see "Email builder" below) to send a compiled `EmailTemplate` instead of `template`. It's backed by a generic **`Service\EmailService`** (`Model\EmailSendRequest` in, bool out, `getLastError()`/`consumeDebugPreviews()` for the `ROLE_SUPER_ADMIN` + `email-debug` previews instead of a silent real send). A request may also carry `headers` (name => value, e.g. a reminder's `List-Unsubscribe`), set on the message but not on its copy, a name the service sets itself or a value spanning lines being dropped. A request carries exactly one body — `template` (a Twig path rendered with `context`, optionally wrapped in the site's layout via `wrapLayout`), `html` (already-rendered markup) or `text` (plain text, no template, what a system email written by a console command needs - sent with its HTML twin in the site's layout when one is registered, an address alone on its line becoming a button and any other a link) — anything else is refused rather than sent as whichever the chain tested first. Nothing to implement anywhere for the debug preview: `EmailService::send()` is the only place the mode is read, so an email dispatched from a message handler or a console command is held back the same way, its preview waiting in the session until the layout's `<twig:c975LUi:Email:DebugPreview/>` shows it on whichever page follows. That debug mode is turned on and off from a dashboard tile of its own (**"Enable/disable the email debug"**, `ROLE_SUPER_ADMIN`, on the "Enable / Disable" row): `Controller\Management\EmailDebugShortcutController` flips the `email-debug` config, which is a restricted key an admin would otherwise have to find on the Config screen. The tile is warning-colored for as long as the mode is on — while it is, a `ROLE_SUPER_ADMIN` sees a preview and **nothing is actually sent**, which is worth seeing at a glance from the dashboard rather than discovering from a customer. `offerReceiveCopy` shows a "receive an acknowledgement of receipt" box (`label.receive_copy`), the most any visitor is sure to get: the whole copy goes to the address of the account signed in (`Service\CurrentAccountAddress`), and any other, which proves nothing, only gets a fixed acknowledgement (`label.form_acknowledgement_subject`, `text.form_acknowledgement`) carrying nothing the visitor typed, so the site never relays a visitor's text to a third party. One address is sent three acknowledgements a day at most, whoever types it (`limiter.ui_form_acknowledgement`, prepended by this bundle, keyed on the sha256 of the lowercased address): past that the message still reaches the site, only the acknowledgement is skipped. A date field reads in the email as a long date in the visitor's language.
- **Protection**, shared with every other c975L public form (contact/register/reset): a rotating honeypot + submission-timing + denied sender check (`Service\FormBotProtection`, merges what used to be separate SiteBundle/ContactFormBundle implementations; a controller calls `isUntimed()` then `isSuspicious()` before `handleRequest()` and `startTimer()` right before rendering, so a form corrected after a validation error is timed from that display, a POST that no display armed (a second tab, an expired session, a bot) is shown back filled with `text.form_resend` and never run, and the honeypot field keeps its name for the whole session), site-wide GDPR checkbox and the captcha (`Service\CaptchaVerifier`/`Form\CaptchaType`, a no-op unless `captcha-provider` names a service whose keys are filled in - see [Captcha](#captcha)), and a shared rate limiter (`Service\RateLimiterGuard` consuming `limiter.ui_form`, which this bundle prepends itself - `sliding_window`, 5 attempts per 10 minutes - so every public Form is limited with nothing to configure; a site declaring its own `ui_form` in `config/packages/rate_limiter.yaml` still decides, its config being merged over that default). That limiter counts a caller rather than an address (`isAcceptedForIp()`): an IPv4 address is counted whole, an IPv6 one by its /64, the block a subscriber holds otherwise opening as many fresh buckets as it holds addresses, and a request with no client address at all shares one `no-ip` bucket rather than going unlimited. **Under `test`, none of the limiters this bundle prepends refuses anything** (`ui_form`, `ui_rating`, `ui_favorite`, `ui_ai_search`, `ui_ai_search_site`, `ui_review` and `ui_form_acknowledgement` are prepended with `policy: no_limit` there, as ConfigBundle's front limiter is): a functional suite drives its whole run from one address, and three reviews an hour is a ceiling a site's own scenario reaches before a visitor ever does. The numbers stay declared and the guard stays wired — only the refusal disappears. Every `email`-typed field also gets a live MX/A DNS check (`Validator\Constraints\DnsEmail`) on top of format/`Assert\Email` validation, and every required `checkbox`-typed field uses `IsTrue` (an unchecked box isn't `NotBlank`). A `password_repeated` field answers to `Validator\Constraints\PasswordPolicy` — 8 characters at least with a lowercase letter, an uppercase letter, a digit and a sign, 25 at most, and not found in a public breach — the same compound constraint ConfigBundle puts on every new password. `Form\Extension\PasswordPolicyHelpExtension` shows that rule under every `PasswordType` field carrying the constraint, a form written by the site included, unless the field has a `help` of its own.
- **The submit button's wording** is "Send" unless the `submitLabel` key of `Form::$actionConfig` says otherwise - one text, or one per language (`{"fr": "Je raccourcis", "en": "Shorten"}`), a language it misses falling back on "Send" (see `Form::getSubmitLabel()`).
- **`Form::$links`** (`Form\FormLinkType`, its own label/url collection on `FormCrudController`) are the links shown right under a form's submit button - typically the way out of a dead end (register's "already have an account, sign in", a reset-password form's way back). They live on the `Form` itself, inside `actionConfig` rather than in a column of their own, so they follow it everywhere it's rendered: through the `form` block, through the bare route, and through the standalone re-render a failed submission goes through. Their labels are said again on the form's language screen, under the owner `ui_form` (`links.0.label`...) through `FormTranslator::getLinks()` and the `ui_form_links(form)` Twig function, a link nobody translated keeping its own label and one moved, rewritten or removed on the composing screen taking its translations along or losing them (`FormTranslator::followMovedLinks()`); their urls are left as typed, the block rendering the form localising them as every other internal link (see `InternalLinkLocalizerInterface`). `FormSeeder` writes the other languages' labels of the links it seeds on a form it creates.
- **`Service\FormPrefillHelper`** lets app code pre-fill (and lock) a `Form`'s field(s) from session right before redirecting a visitor to it (e.g. a listing page's "Contact us about this" link setting the `subject` field) - no query string needed, cleared automatically once the submission succeeds.
- **`Service\FormSeeder`** is how a bundle gets its own `Form`/`EmailTemplate` rows in place out of the box: `ensureForm(name, coreFieldsByLocale, action, actionConfig, linksByLocale)` and `ensureEmailTemplate(name, blocksByLocale)`, both idempotent, both seeding `restricted` rows. A `Form` seeded by an earlier version is backfilled in place rather than left stale, and a field's `url` - like the form's own `links` - is only ever written while it's still unset, so an admin's edit is never overwritten. `ensureEmailTemplate()` backfills the same way and returns how many data blocks it added (see "A declaration that grows after the sites were built"). Neither method flushes - the caller decides when, so a batch of seeds stays one transaction.
- **`Contract\FormPageUrlProviderInterface`**/**`Registry\FormPageUrlRegistry`** and the **`form_url(name)`** Twig function answer where a named `Form` is actually reachable on the front end. A bundle displaying that form on something richer than this bundle's bare `ui_form_submit` route contributes its URL (SiteBundle answers with the `Page` carrying the matching `form` block, an admin-editable per-locale slug); the first provider with an answer wins, and with none the bare route is used - so a template linking to a form never has to know which bundles are installed.
- **`Contract\PageSectionProviderInterface`** (autoconfigured) adds a section of your own to a display page another bundle owns - a book, a product, a campaign: thing by thing, a `Model\PageSection` gives its key, name, anchor, the section it comes right after, the fragment it prints with its variables, whether the page's opening offers it and whether the page may cache it, and a thing with nothing to show gets no section. The bundle owning the page reads them from **`Registry\PageSectionRegistry::sectionsFor(page, subject, locale)`** and lays them among its own (BookBundle on its book page, kind `book`). A page holding no keyed list of its own names slots instead with **`ui_page_sections(page, subject, after)`**: each call prints the sections coming after that slot, and a closing call without `after`, placed last, prints those after nothing or after a slot the page never named (ShopBundle on a product, kind `shop_product`; CrowdfundingBundle on a campaign, kind `crowdfunding`). The fragment receives `subject`, `section` and the section's own variables; `@c975LUi/page_section/section.html.twig` draws its anchor, name and sentence around it.
- **`Contract\BlockPageUrlProviderInterface`** (autoconfigured) and the **`block_page_url(kind)`** Twig function answer where the site shows a block of some kind - SiteBundle with the published `Page` carrying it, anchor included - so a bundle links to its own block (PurchaseCreditsBundle's packs, from the member's page) without knowing the page; null when none does, and the caller links nowhere.
- **ConfigBundle keys** drive the shared protections, under the *form* group: `site-form-delay` (seconds a submission must take at minimum, the timing half of `FormBotProtection`). A form may set its own minimum in the `minDelay` key of its `actionConfig` - a form holding a single pasted field is filled in well under the site-wide delay. It lives here rather than in SiteBundle, this bundle's form layer being what reads it. Two more keys of the same group refuse sender domains: `form-sender-denylist`, a JSON array of the site's own (`["my.id"]` seeded, a domain also refusing its subdomains), and `form-sender-denylist-source`, the community list of throwaway domains ([disposable-email-domains](https://github.com/disposable-email-domains/disposable-email-domains) by default) that `c975l:ui:sender-denylist:update` downloads nightly into `var/SenderDenylist.txt` — a file rather than a config row or the cache, ten thousand domains being no setting and a deploy clearing the cache; a failed download keeps the previous file, and `none` keeps the site's own list alone. The check runs on submission only, a lookup in that list, never a call to the source: `FormBotProtection::isSuspicious()` drops a submission carrying an address of a denied domain (or a subdomain of one) like a filled honeypot, silently, so the sender is never told to try another address. The password reset request is exempted (`checkSender: false`), its address being an existing account's. The GDPR information line rendered under every form reads `url-privacy-policy` instead, declared by ConfigBundle among the other legal urls.

### Calculators (a form that computes instead of submitting)

A `Form` owning at least one **`Entity\FormOutput`** (table `site_form_output`) is a **calculator**: it computes and displays, and submits only when it is also given an action (see [A calculator that is also sent](#a-calculator-that-is-also-sent) below). `Form::isCalculator()` is what every path branches on, and that single fact replaces a mode, an action key and a second block kind - the `form` block embeds it exactly like any other form, and the two admin screens are the ones already there.

The fuel-savings simulators sold with an E85 conversion box are the shape this was built against: a handful of sliders, six or seven named results derived from one another, nothing stored, nothing e-mailed.

- **`Entity\FormOutput`** carries `label`, `expression`, `format` (`number`/`currency`/`percent`), `decimals`, `unit`, `visible`, `hiddenWhenZero`, `highlighted` and `position`, edited as a drag-and-drop `CollectionField` of `Form\FormOutputType` right under the `fields` one. **Order matters**: an expression only ever sees the outputs declared *above* it, which is what stops two formulas from waiting on each other. An **invisible** output is an intermediate step - "litres consumed per year" feeding both budgets - computed like any other and simply never shown, which is why there is no separate table of constants: a business coefficient is a literal inside the formula, an editable price is a field with a default, and a reused sub-total is an invisible output.
- **The variables an expression names** are the `FormField`s of type `number`, `range` or `choice`, plus the outputs above it. A variable is the row's `name` with its dashes turned into underscores (a dash being a subtraction to any parser) and prefixed with `f_` when the slug starts with a digit - so `Prix de l'essence` is read as `prix_de_l_essence`. Never type them from memory: `FormCrudController` hands the current ones to `assets/js/formula-variables.js`, which turns them into buttons above the `outputs` collection inserting a name at the cursor, and still spells them out in the collection's help text for a browser running no JS. Fields and outputs share **one** namespace, `Service\FormFieldNamer` naming both in the same pass.
- **`Service\ExpressionEvaluator`** is the only place a formula becomes a number, and `Service\CalculatorExpressionLanguage` is what it evaluates with: `registerFunctions()` is overridden *without* calling the parent, which drops Symfony's built-in `constant()` and `enum()` - the only two able to reach outside the values handed over - and registers `abs`, `ceil`, `floor`, `max`, `min` and `round` instead. Variables are floats and nothing else, so no admin-typed formula has an object to call a method on. On top of the parser, a character allowlist refuses anything but digits, identifiers, `+ - * /`, parentheses, the decimal point and the argument comma, and a decimal comma (`1,15`, which a French keyboard writes and the parser reads as two arguments) is refused by name.
- **Every formula is checked on save**, by `Validator\ValidExpressions` on the `Form` itself - and on *every* save, not only when an expression was edited: `FormFieldNamer` re-derives each name from its label, so merely relabelling a field renames the variable the formulas read. That surfaces as an error on the formula that lost its variable rather than as a calculator quietly showing dashes. `FormCrudController` names its rows in a `POST_SUBMIT` listener at priority 10, ahead of Symfony's own validation listener, so the check runs against the names the save is about to write.
- **A rejected formula says what to fix**, in the language the admin is working in: `ExpressionEvaluator::lint()` counts the brackets itself and says which way they fail to match, names a variable that does not exist with the closest declared one beside it (a Levenshtein distance of at most a third of the name's length), and falls back to its own wording with the parser's message kept behind it - which is the only one able to name a position.
- **The rendering is right before any JavaScript runs.** `FormController::fragment()` renders `components/Form/Calculator.html.twig` with the results the fields' own `defaultValue`s already give, so a browser running no JS reads real numbers - frozen on those defaults. The `ui-calculator` Stimulus controller (`assets/js/calculator.js`) only keeps them in step: it debounces 200 ms, aborts the answer to a value already typed over, and prints what the server formatted. **No expression is ever evaluated in the browser** - one formula, one implementation. A hand-written JS evaluator would be a legitimate optimization later, which is exactly why the grammar is kept this small.
- **Which column is read first** is the admin's, from the `outputs first` switch on the `Form` (`Form::isOutputsFirst()`, column `site_form.outputs_first`): the numbers above the controls that move them on a phone, in the left column once the two sit side by side. Neither collection's own ordering could say it, an output's position being the calculation's own. The template carries it as a class and `sass/_calculator.scss` reorders the same DOM, so nothing focusable is ever reached out of the order it is read in.
- **`Controller\CalculatorController`** (route `ui_form_compute`, `GET /form/{name}/compute/{_locale}`) answers the recomputation as JSON. The page's own language rides the url, the template passing `app.request.locale`: the recomputation is a main request of its own, which `LocaleListener` would otherwise answer in the language kept in session or asked by the browser, a French page read with an English browser then printing `1,620 €` at the first keystroke. A route attribute, which that listener leaves alone, rather than `?_locale=`, which it would keep in session as the visitor's choice; optional, so a template overriding this one without it keeps working. Deliberately apart from `FormController`: this is a read, with no CSRF token, no session and **outside** `limiter.ui_form` - a dragged slider would exhaust that limiter in seconds. It answers `Cache-Control: private, no-store`, the numbers being whoever typed them. An output that cannot be evaluated - a slider at zero making a division by zero, a half-typed formula - degrades to `—` for that output alone, never a 500, and the outputs after it still compute.
- **None of the three protections apply** to a calculator given no action: `FormSubmissionType`'s `protections` option is `false` for it, so there is no honeypot trapping a submission that never happens, no captcha scoring a visitor who only moved a slider, and no acknowledgement box with no e-mail to answer. `fragment()` also skips `startTimer()`, which writes to the session - every visitor of a cached page would otherwise pay a session cookie for nothing.
- **The two field types it takes**: `range` (a slider) and `choice` (a list whose **value** is what the expression sees, the label only what the visitor reads - `Véhicule léger|1.15`, one option per line in the `optionsText` textarea, two options never sharing a value - `FormField::validateOptionValues()` refuses `Autre|1` next to `2 mois|1`, Symfony numbering such options 0, 1, 2... instead). Both come with `minValue`/`maxValue`/`stepValue`/`defaultValue` on `FormField`, which are HTML attributes on the input rather than constraints - a slider with no bounds goes nowhere. Those four are useful well beyond a calculator: a bounded `number`, a `select` in a contact form. A `checkbox` is a yes/no switch reading `1` ticked and `0` otherwise — its default only when nothing was sent at all, so an unticked box never falls back to a ticked default — and is drawn inside a calculator as the back office's switch.
- **A priced field**: `FormField::$price` (column `site_form_field.price`, in cents like every amount of the c975L bundles, typed in euros through a `MoneyType` and read in euros by `getPriceAmount()`) is typed once on the field, shown after its label on the page and in the email ("Création du logo (400 €)"), and multiplied into the value a formula reads - a ticked box reads its price, a number its quantity times its price. A priced `choice` shows value × price after each option instead (`PriceFormatter::optionLabel()`), a price of 1 for options whose values already are prices, an option worth 0 left bare. A field without one reads as before. An export carries it in cents under `priceCents`; an archive exported before carries `price` in euros, still imported as such.
- **Currency**: `Service\PriceFormatter` writes both an output's amount and a field's price; a `currency`-formatted output prints the currency the request locale names, falling back to the euro - a plain `fr` locale (no region, which is what a c975L site runs on) answers `XXX`, the code for "no currency". A calculator quoting anything else states a plain `number` with its own `unit`, printed after the figure and set off from it by a non-breaking space the admin never types - the field trims one away, so `t` comes out as `1,52 t`.
- **Where the line is.** A `FormOutput` computes and displays, full stop. Anything needing real business logic - conditions in cascade, a third-party API, a database lookup, the vehicle-eligibility test those same sites also carry - stays a coded `Contract\FormActionInterface` in the app. The expression language does not replace that escape hatch; it saves opening it for three multiplications.

#### A calculator that is also sent

A calculator **given an action** (`send_email`, or any `FormActionInterface`) is sent like any other `Form`: a quote simulator where the visitor reads their estimate, then adds a name, an email and a message and asks for the real quote — one form, nothing typed twice. The discriminant is the action, not the outputs: `FormController::isComputeOnly()` is `isCalculator() && null === getAction()`, and only that case keeps the compute-only behaviour described above.

- **It is protected like a form**: honeypot, captcha, CSRF token, bot timer, rate limiter and flash, exactly as `Form.html.twig` gets them.
- **It is still rendered as a calculator**: `Calculator.html.twig` wraps the same two columns in a `<form class="ui-calculator-form">`, which `sass/_calculator.scss` sets to `display: contents` so the fields and the results remain the grid's two items, and puts the button and its notes under both (`.ui-calculator-submit`). The button, the admin's links, the required note and the GDPR line are the `_submit.html.twig` partial `Form.html.twig` includes as well, the flashes `_flashes.html.twig`. A failed validation re-renders the calculator with the results of what the visitor typed, not of the defaults.
- **An estimate is shared by its link**: `calculator.js` writes the controls moved away from their default into the page's query string by their field name (`?type-de-site=3000&logo=1`), and sets them back when that link is opened before recomputing — a value no option offers is ignored. A *Reset* link beside the estimate note (`.ui-calculator-reset`, the `reset` target) shows once a control has left its default and puts every control back, the address included. The same controls carry `autocomplete="off"`, so a reload never restores them behind the results' back; a name or an email keeps its autofill.
- **Only the controls a formula reads are sent to `ui_form_compute`**: `assets/js/calculator.js` reads `input[type=number]`, `input[type=range]`, `input[type=checkbox]` and `select` alone (`COMPUTED`), a checkbox by its state and sent even unticked, so a name, an email or a message never rides the query string of a GET into the server logs, and typing them sends no request.
- **The email says what the visitor read**: `SendEmailFormAction` writes a `choice` by the label of its option ("A4", not the "1.6" the formula reads) and a `checkbox` as a translated yes/no — for every form, calculator or not — and appends each **visible** output of a calculator, formatted as the page showed it, after the fields. An output ticked `hiddenWhenZero` - a line of a detailed quote reading one priced field - is left out of the email while it is worth nothing, as the page hides it until its option is chosen. The `ExpressionEvaluator` it computes them with is an optional constructor argument, so a subclass wiring the action by hand keeps working and simply sends no results.

A calculator **travels between environments**: it is built and checked on one and read by visitors on another, and its formulas are the one kind of content no deployment carries. `Management\FormExportProvider`/`Management\FormImportProvider` (kind `site_form`) plug Forms into ConfigBundle's **Export sync (everything)** shortcut and **Import content** screen, and the Form index gains an "Export selection" batch action, `site-role-admin`-gated like the rest of the screen. A `Form` is matched by its `name`, its fields and its outputs by theirs - the column each table keeps unique and the one every expression reads them by - so ids never have to line up and a relabelled row travels without being rebuilt. A row the payload no longer carries is dropped, except a **restricted** field, which its own bundle seeded and the application reads by name; `restricted` itself is only ever applied to a row the import creates, so a dev database can never unmark what production's seeder maintains.

Styling lives in `sass/_calculator.scss` (`.ui-calculator`, the panel its results are read in and the card the highlighted one becomes), on `--calculator-panel-*`, `--calculator-highlight-*` and `--calculator-slider-color`, which default to the site's own `--surface-alt`/`--surface-accent`/`--border-accent`/`--primary` tokens - a calculator wears the site's theme with nothing to retune, and is retuned on its own when it needs to be (a site whose brand colour is a near-black mixes a highlight indistinguishable from the panel around it).

### Captcha

The public forms (contact, register, reset, every admin-built `Form`) are scored by an anti-bot service on top of the honeypot and timing checks. The service is a connector, chosen in `captcha-provider`, the way PaymentBundle picks its payment gateway: Google reCAPTCHA v3 (`recaptcha`) ships with this bundle, another one is added without touching the forms (see [Adding a captcha provider](#adding-a-captcha-provider)).

| Piece | Role |
| --- | --- |
| `Contract\CaptchaProviderInterface` | One service: its slug and name, whether its keys are set, the public key its script loads with, and whether a token proves a human |
| `Captcha\RecaptchaProvider` | reCAPTCHA v3 (`recaptcha`), reading `captcha-recaptcha-site-key`, `captcha-recaptcha-secret-key` and `captcha-recaptcha-score-threshold` (`0.05` when emptied, `0` accepting everything): POSTs the token to `siteverify` and compares its score. It replaces `karser/karser-recaptcha3-bundle`, of which this one call was all the ecosystem used |
| `Service\CaptchaVerifier` | The provider in use, if registered and configured, never enabled in `dev`; hands it the token and the client IP. Fails closed: no provider or no token rejects |
| `Form\CaptchaType` | The hidden field itself (`getParent()` is `HiddenType`), unmapped, unlabelled, carrying a `Validator\Constraints\Captcha` |
| `Validator\Constraints\Captcha`/`CaptchaValidator` | Server-side check. Silent when no provider is enabled - nothing was rendered to solve |
| `templates/form/captcha_theme.html.twig` | The widget, registered app-wide from `c975LUiBundle::prependExtension()`, carrying the provider's slug and public key |
| `assets/js/captcha.js` | The `captcha` Stimulus controller, generic: its `DRIVERS` map loads the provider's script by slug |
| `assets/js/captcha-recaptcha.js` | reCAPTCHA's driver: `load(siteKey)` injects `api.js`, `token(siteKey, action)` mints one |
| `templates/models/france/providers/captcha-recaptcha.*.html.twig` | The privacy policy's paragraph on reCAPTCHA; a provider without one gets the generic `captcha.*.html.twig`, naming it |

With no provider in use (an empty choice, or its keys missing), `CaptchaType` renders a bare hidden input, the validator stays silent and nothing is ever requested from any service. **The same holds in the `dev` environment**, keys or not: its database is a copy of production's, whose keys only accept the site's own domain and would refuse every form sent from localhost. What the privacy policy reads is `captcha_provider()` (`CaptchaVerifier::getProvider()`) instead, whatever the environment, so its text doesn't change with where it is previewed; `captcha_configured()` still answers whether one is in use.

**The provider's script is only fetched once the visitor actually interacts with the form**, and the token is only requested on submit. Loading reCAPTCHA's `api.js` upfront cost ~765 KB and ~1.5 s of main thread on every page carrying a form, and dropped a `_GRECAPTCHA` third-party cookie on visitors who never submitted anything. Asking for the token at submit time also means it is always fresh. If the service is blocked or unreachable, the form is submitted anyway with an empty token and the server decides - a visitor is never left on a page that silently refuses to submit.

Because nothing inline is emitted, the widget needs no CSP nonce. Under a strict CSP, reCAPTCHA needs `www.google.com` and `www.gstatic.com` in `script-src`, and `www.google.com` in `frame-src`.

Adding it to your own form type:

```php
use c975L\UiBundle\Form\CaptchaType;

$builder->add('captcha', CaptchaType::class, [
    // Reported to the provider alongside the token, so its console can break scores down per form
    'action_name' => 'contact',
]);
```

#### Adding a captcha provider

1. A service implementing `Contract\CaptchaProviderInterface`, auto-tagged `c975l.captcha_provider`: its slug, its name, `isConfigured()` from its own `configs.json` entries (named `captcha-<slug>-*`), `getSiteKey()` and `verify(token, clientIp)`, failing closed.
2. A driver beside `assets/js/captcha-recaptcha.js`, registered in the `DRIVERS` map of `assets/js/captcha.js` under the same slug: `load(siteKey)` resolving once it can mint, `token(siteKey, action)` resolving to the token.
3. Its slug added to the `choices` of `captcha-provider`, and its paragraph in `templates/models/france/providers/captcha-<slug>.<locale>.html.twig` (a site can add one under `templates/bundles/c975LUiBundle/`).

### Age verification

What a site sells or shows to adults only waits behind an age verification - double anonymity, as the French Arcom framework asks: the service estimates the visitor's age on their own device, and the site only ever learns "of age", never who they are. The gate is agnostic: the service is a connector, chosen in `age-verification-provider`, the way PaymentBundle picks its payment gateway. [go.cam](https://go.cam) ships with this bundle; another one is added without touching the gate (see [Adding an age verification provider](#adding-an-age-verification-provider)).

| Piece | Role |
| --- | --- |
| `Contract\AgeVerificationProviderInterface` | One service: its slug and name, whether its credentials are set, the url its frame opens with the nonce, and the nonce a genuine, recent success carries |
| `AgeVerification\GoCamProvider` | go.cam (`gocam`), its protocol recoded rather than vendored (their hosted SDK ships with no licence): the request sealed with the partner's keys, the result believed only when signed - never go.cam's own `isPayloadValid`, nor its postback, which carries no signature |
| `Service\AgeVerifier` | The gate's decisions, whatever the service: the provider in use, the nonce drawn once into the session and spent on success, the session flag and the signed `ui_age_verified` cookie (30 days) |
| `Controller\AgeVerificationController` | `ui_age_verification_confirm`, where the gate posts the result |
| `<twig:c975LUi:AgeGate age="...">` | The gate itself, in place of its content, naming the service to the visitor |
| `assets/js/age-gate.js` | The `age-gate` Stimulus controller: loads the provider's driver and its frame unseen, lays it over the page on the click (busy until the service is ready, the visitor told after 15 seconds of silence or with no driver), posts the result, reloads the page |
| `assets/js/age-gate-gocam.js` | go.cam's driver: its origin, the permissions its frame needs, and what its messages mean |

`age-verification-provider`, under the *legal* group, names the service (`gocam` by default, which closes nothing until its own entries are filled in); left empty, or naming one whose credentials are missing, `age_gate_closed()` answers false and every gate renders its content: a site selling nothing for adults never sees one. go.cam reads three more entries, from the "Standard implementation" page of its partner area: `age-verification-gocam-partner-id`, `age-verification-gocam-cipher-key` and `age-verification-gocam-hmac-key`.

```twig
<twig:c975LUi:AgeGate age="{{ item.age }}">
    {# What only an adult may see #}
</twig:c975LUi:AgeGate>
```

A bundle gating a purchase or a download asks `AgeVerifier::isGateClosed($age)`, never the session or the cookie (PaymentBundle's checkout and ShopBundle's downloads do). The nonce the result has to bring back makes a result obtained by someone else useless here, and two tabs share it. The url also seals the visitor's request, so a gate never sits inside a cached fragment, and the page holding one opens a session. Several gates on a page share one frame, loaded once.

The site's own headers have to let the service's frame in, the app owning its policy (see `config/packages/nelmio_security.yaml`) - for go.cam:

```yaml
nelmio_security:
    permissions_policy:
        policies:
            camera: ['self', 'https://go.cam']
            microphone: ['self', 'https://go.cam']
            publickey_credentials_get: ['self', 'https://go.cam']
            publickey_credentials_create: ['self', 'https://go.cam']
    csp:
        enforce:
            frame-src:
                - 'https://go.cam'
```

#### Adding an age verification provider

1. A class implementing `AgeVerificationProviderInterface` (auto-tagged `c975l.age_verification_provider`): `getSlug()` is what `age-verification-provider` names, `getName()` what the visitor is told, `isConfigured()` reads its own config entries (`age-verification-<slug>-*`, declared in a `configs.json`), `getFrameUrl()` builds the frame's url carrying the nonce, and `readVerifiedNonce()` returns the nonce of a result it can prove genuine, recent and successful - null for anything else.
2. A driver beside `assets/js/age-gate-gocam.js`, registered in the `DRIVERS` map of `assets/js/age-gate.js` under the same slug: `origin`, `permissions`, `start(post)` once the frame loaded, and `read(message, post)` answering `{type: "ready"}`, `{type: "close"}` or `{type: "result", payload}`.
3. The slug added to the `choices` of `age-verification-provider`, its labels in every `site_config` xlf, and a line on the headers it needs.

---

## Visitor ratings

A visitor scores something and sees what everyone else scored. The thing rated is **named, not related**: `Entity\Rating` carries an `ownerType` string and an `ownerId`, the same vocabulary `Contract\BlockOwnerResolverInterface` already round-trips. So a bundle gets ratings without mapping a collection on its entity, and this bundle never hears about the entity - a catalog card can print the average with a plain query, which a rating hung off a block could not.

Drop the widget where the score belongs:

```twig
<twig:c975LUi:Rating:Rating ownerType="book" ownerId="{{ book.id }}"/>
```

`scale` and `icon` may be passed to override the site's own settings for one placement — for what is *drawn*: a vote is recorded against `ui-rating-scale` whatever the placement shows, the scale never travelling in the request. So a placement asking for more icons than the site is rated out of stores scores capped to the setting, where one asking for fewer (the single-heart "like" on a site rated out of five) works as it reads. To print a tally without offering a vote, `<twig:c975LUi:Progress:Rating value="4"/>` is the read-only row the widget is built on.

**What the site chooses** — two `config/configs.json` entries, both in the *general* group:

| Slug | What it does |
|---|---|
| `ui-rating-icon` | `star`, `heart`, `thumbs-up` or `face-smile` — the glyph the whole scale is drawn with, painted in the color that sign carries everywhere else — golden for a star, red for a heart, blue for a thumb (`sass/_rating.scss` holds both) |
| `ui-rating-scale` | 1 to 10. **1 turns the rating into a "like"**: one icon, clicking it again takes the vote back, and the tally prints how many voted instead of an average |

**The color rides with the glyph.** A lit icon is painted in the color of its own sign rather than in the
site's accent, so a heart and a star are no longer the same mark drawn twice. The four colors live in
`sass/_rating.scss` and no theme retunes them one by one — they belong to the sign, not to the site. A site
wanting one accent back on all four sets **`--rating-on`**, which wins over every glyph; `--rating-off`
still paints the rest of the row.

**One vote each, without a login.** An authenticated visitor is keyed on their account (`u<id>`), so their vote follows them to another browser and cannot be renewed. Anyone else is keyed on a random 32-hex token their own browser mints **on the click** and keeps in `localStorage` — best-effort by construction (clearing the browser's storage buys another vote) but it needs no cookie banner, nothing being stored for someone who merely reads the page, and no address of theirs is kept anywhere. Both end up in the same `voter` column, under one unique constraint on `(owner_type, owner_id, voter)`.

**A vote on what is not public is a 404.** When a `FavoriteItemProviderInterface` answers for the kind rated, an id it has nothing to show for (a draft, an unknown id) is refused; a kind no provider resolves stays votable.

**Why the vote goes through its own route.** The rated page is usually cached and shared (a book's is public for an hour), so nothing about the visitor's own vote may travel in its HTML: the server renders the average, `assets/js/rating.js` paints their own score over it from their browser, and `POST /rating/{ownerType}/{ownerId}` answers `no-store`. That route takes **no CSRF token** — a token would make the server open a session, and a `Set-Cookie` is exactly what the shared cache would keep and hand to the next visitor. In its place: a JSON body (which sends any cross-origin caller through a CORS preflight nothing answers), an `Origin`/`Referer` that is this site's own, and the `ui_rating` rate limiter this bundle prepends for you. A vote that limiter turns down is told apart from every other failure: the tally reads `label.rating_throttled` ("come back in a few minutes") rather than `label.rating_error`, a visitor rating a whole catalog reaching that ceiling in the ordinary course of browsing.

**On a listing** — two more props turn the widget into what a catalog card has room for:

```twig
{% set ratings = ui_ratings('book', books|map(b => b.id)) %}
{% for book in books %}
    <twig:c975LUi:Rating:Rating ownerType="book" ownerId="{{ book.id }}" compact="true" :aggregate="ratings[book.id]"/>
{% endfor %}
```

`compact` prints the score and nothing else — the "37 avis" a product page spells out is dropped, and a thing nobody voted on says nothing at all rather than "pas encore noté", the empty row of icons saying it already. Except on a scale of 1, where the count *is* the reading and there is no average to drop it for. `aggregate` hands the widget the tally the listing already read, so thirty cards run **no query of their own**; leave it out and each one reads its own.

Only a listing rendered **outside the block cache** should ask for it: the html of a cached block is shared by every visitor, and its averages would be frozen with it. That is why `Book:Books`, `Strip:Cards` and ShopBundle's `Product:Products` all take the widget as an opt-in prop, which only the index pages pass.

**Caching a fragment that prints an average** is possible all the same, with the tag a vote empties. `RatingCacheListener` invalidates two tags on every vote cast, changed or withdrawn — a published review's score included, once per flush — and two Twig functions name them: `ui_rating_cache_tag(ownerType, ownerId)` for a fragment showing one owner's tally (a product sheet, a rich result's `aggregateRating`), `ui_rating_type_cache_tag(ownerType)` for one showing several owners of a type, whose ids are only known once it is drawn (a grid of cards):

```twig
{% cache 'book_rating_' ~ book.id ~ '_' ~ app.request.locale tags([ui_rating_cache_tag('book', book.id)]) %}
    <twig:c975LUi:Rating:Rating ownerType="book" ownerId="{{ book.id }}"/>
{% endcache %}
```

What such a fragment freezes is the average and the count, never the visitor's own score, which `assets/js/rating.js` paints from their browser over whatever the server rendered.

`locale` names the language the rated thing is written in - a book's page reading in French whatever language the visitor arrived in. It carries both the words of the tally rendered here and the ones handed to `assets/js/rating.js`, so a vote cast reads in the language of the page it was cast on; left out, the widget speaks the visitor's own.

**Reading the tallies yourself** — `ui_rating(ownerType, ownerId)` returns `{average, count, scale, icon}`, and `ui_ratings(ownerType, ids)` returns one tally per id **in a single query**, which is what a listing needs to avoid an N+1.

**Publishing the tally to a search engine.** `Service\RatingSnippetBuilder` returns the schema.org `AggregateRating` node built from that same tally - `build('book', $id)`, or `buildFromAggregate($aggregate)` when the listing already read it. A *fragment*, not a graph: schema.org reads an aggregate rating as a property of the thing rated, so the bundle owning that thing nests the node in its own (see ShopBundle's `ProductSnippetBuilder`), and an owner nobody voted on returns `[]` rather than a zeroed node Google rejects the whole rich result for.

**Cleaning up after a deletion.** `ownerType` is a name and not a relation, so nothing cascades. Whichever service deletes the rated row for good calls `RatingRepository::deleteForOwner('book', $id)` — on the permanent delete only, never when the row is merely trashed: a restored book must find its notes where it left them (see BookBundle's `BookTrashManager`).

---

## Visitor reviews

A visitor writes a few words about something the site presents, and nothing shows until somebody has read it. Same terms as [ratings](#visitor-ratings) above: the thing is **named, not related** - `Entity\Review` carries an `ownerType` string and an `ownerId` - so no bundle maps a collection it never reads. Its public side - the form, the published reviews, the collection source - is turned on by the **`ui-enable-reviews`** config — flipped from the dashboard's own toggle row as well as from the Config screen (`Controller\Management\ReviewShortcutController`, `site-role-admin`, a switch that central being looked for on the dashboard rather than in a list of a hundred settings) — and every visitor-facing query filters on `ReviewStatus::Published`, so nothing else is ever served.

**Leaving one.** `GET|POST /review/{token}` (`ui_review_new`, `Form\ReviewType`) serves the **`review` Form**, seeded by `c975l:ui:email-templates:ensure` (`Service\ReviewFormSeeder`) and edited on the Forms screen like the contact form: its `authorName`, `authorEmail` and `comment` are read by name, every field an administrator adds goes to the site in the notification and is never published, and `ReviewType` adds the optional score out of five above them, drawn as the very stars the published review will carry. The honeypot and the site's captcha come with it like every other public form, and no account is needed. It has no action, so neither the form block nor `/form/review` serve it; switched off or deleted, the reviews stay shown but nobody can write one. The route names what is reviewed through a token `Service\ReviewTokenSigner` signs with the app secret, never through its id — a public url prints no database id, and `/review/book/1..n` walks nothing. **Build the link with `ui_review_url(ownerType, ownerId)`**, `path()` having no id to be given any more. The `ui_review` rate limiter allows three an hour per caller.

**Where the form opens.** Under the reviewed thing, in a `<details>` fold whose panel is fetched on the first open (`assets/js/review-form.js`): the same route serves the form alone to an XHR and the whole page to a plain visit, so the sheet around it stays a page a shared cache may hold — no session, no CSRF token, no `Set-Cookie` — and a visitor with javascript off follows the summary's plain link to that same url. `Service\ReviewNotifier` then tells the site's own `email-to` address that something was written, in the site's locale and never in the visitor's, its result ignored: a review is stored whatever the mailer answers. `Management\ReviewAlertProvider` says on the dashboard how many are waiting, `ui-enable-reviews` on or off.

**Moderating.** `Controller\Management\ReviewCrudController` publishes, rejects and deletes a review written on the site; an imported one is answered and shown or hidden, never edited nor deleted. A **Displayed** switch on every row of the list (`Review::isDisplayed()`/`setDisplayed()`, a virtual property over the status: `Published` or `Rejected`) toggles any review in one click, imported ones included - a sync never touches the status of a review it already holds, so a hidden one stays hidden - and goes through `updateEntity()`, which brings the average in line. Publishing and rejecting are one-click actions too, from the list as well as from the review itself, each carrying the CSRF token its route checks; a **view on site** action opens the page the review is about, and the list names that page rather than printing `book 24`. Deleting sits on the review itself and not on the list — turning a text down is the moderator's everyday gesture, erasing it is not. `ReviewStatus` is `Pending`, `Published` or `Rejected` - a submission is held back, an import is born published. The screen, its menu entry and its guided project stay whatever `ui-enable-reviews` says, imported or pending reviews needing a moderator all the same: while it is off, the index warns that nothing reaches visitors, with the switch's edit link for `site-role-admin`.

**The score.** A review is scored out of `Review::SCALE` (5), whatever `ui-rating-scale` says for the ratings widget. Publishing a scored review records it in `Rating`, under a key derived from the author's e-mail for a verified review and from the review's own id for any other, so typing someone's address reaches nobody's score, and it counts in the very average the clicked stars feed — **converted to the site's own scale on the way in**, a 5/5 otherwise entering the average as a 5/10 on a site set to ten; rejecting it takes it back out (`ReviewService::syncRating()`). Scores published before v1.85.0 stood under the address for every review: `php bin/console c975l:ui:review-ratings-rekey` (`--dry-run` to see how many), once per site, moves them.

**A signed-in visitor finds their address prefilled.** `CurrentAccountAddress::address()`, read by `ReviewController` on a page no shared cache keeps.

**The "verified" badge is earned, never assumed.** It is only asked for the address of the account signing the review, an address typed by a visitor proving nothing (see `Service\CurrentAccountAddress`). Implement `Contract\ReviewVerifierInterface` - `supports(ownerType)`, `hasObtained(ownerType, ownerId, email)`, auto-discovered by interface with no tag - and the bundle that sells, lends or serves that kind of thing answers for it, every other kind staying unverified. `ReviewService::submit()` settles it once, at submission, and never recomputes it: an order archived years later must not un-verify a review. `label.review_form_moderation_notice` states the site's own check, which art. L111-7-2 asks it to.

**Answering an imported review** carries the answer back to the platform it came from: implement `Contract\ReviewReplyPublisherInterface` (`supports(Review)`, `publish(Review)`, same auto-discovery). With no publisher registered, `ReviewService::canReply()` answers `false` on every review rather than the screen meeting a missing service.

**Showing them.** `ui_reviews_section(ownerType, ownerId)` renders the whole section — the published reviews and the fold the form opens in — and holds it in the same tagged cache the page's blocks are in, so what used to be a query per display is a query per change; it answers an empty string while the feature is off. `ui_reviews(ownerType, ownerId, limit)`, `ui_reviews_enabled()` and `<twig:c975LUi:Review:List>` stay for a page laying the section out its own way, the caching then being its own to do. For the site-wide "what people say about us" wall, `Service\ReviewCollectionSourceProvider` offers every published review to the generic `collection` block - an editor picks **Avis** as its source for a wall mixing every source, and both draws share `collection/ReviewItem.html.twig` so they never drift apart. The imported Google reviews have a block of their own in SocialBundle (`google_reviews`, a carousel with their average and the mention of where they come from), drawing its cards from that same template. `Listener\ReviewCacheInvalidationListener` empties the `ui_reviews` cache tag once per flush rather than once per row, so a moderator publishing one and a sync importing five hundred both cost the same single invalidation; `ui-enable-reviews` switched on or off empties it too, and the section and the random walls also carry `blocks_all`, which the *Empty the blocks cache* tile clears.

## Visitor reports

A visitor tells the site that something is wrong on one thing it shows - a page, a book, a step of a film - through a discreet **Report a problem** link under it, set at the end of its line while the opened form takes the whole width. The thing is **named, not related**, as for reviews: `Entity\Report` carries an `ownerType`, an `ownerKey` (an id or a slug, a film being named by its slug) and a `step` (0 for the whole thing), and copies at the time what the thing was called, where it was shown and which step was meant, so a report still reads right once the thing is renamed or gone.

**Offering a kind of thing.** The bundle owning it implements `Contract\ReportTargetProviderInterface`, picked up by autoconfiguration: `getReportTypes()` names its kinds (`['page' => t('label.page', [], 'site')]`), `isReportedByDefault(type)` says whether a kind is open while no administrator has set it (`true` for film steps, `false` for books or products, which a public bundle's every site may not want), `resolveReportTarget(type, key, step)` answers a `Model\ReportTarget` (label, url - absolute or from the site's root - and step label) read from its own data, or `null` for anything a visitor may not see - unknown, draft, trashed, a step out of range. Nothing of what a report is about is ever read from the form.

**Drawing the link.** `{{ ui_report('page', page.id) }}`, or `{{ ui_report('tutorial', slug, loop.index) }}` under a step: a `<details>` fold whose form is fetched on the first open (the `ui-report-form` controller, the review form's own module), so the page around it stays a page a shared cache may hold; javascript off, the summary is a plain link to the same url. It draws nothing where reports are closed, nor for a type, a key or a step the route refuses (`ReportController::TYPE_PATTERN`, `KEY_PATTERN`, `MAX_STEP`: a slug outside `[A-Za-z0-9._-]` gets no link), and `ui_report_enabled(type, key)` answers the same question for a template laying out its own link. A template caching what it draws tags it with `ReportPolicy::CACHE_TAG`.

**Three levels.** `Service\ReportPolicy` reads them, each taking the one above unless it says otherwise: the site's **`ui-enable-reports`** switch (off by default), then a kind of thing (its bundle's default until set), then the thing itself, both set on the **Report settings** screen (`Controller\Management\ReportSettingCrudController`, `site-role-admin`) as a row of `Entity\ReportSetting` - an empty key standing for the whole kind, no row meaning "as above". They are read where the link is drawn and **again where a report is taken in**, so neither a cached page nor a forged post outlives a switch; `Listener\ReportCacheInvalidationListener` empties `ui_report` and `blocks_all` when a level changes. The bundle offering a kind also puts the thing's own level on its edit screen: `Field\ReportStateField::new('book')` (`->keyedBy('slug')` when the template keys the link by slug) adds an "as the general setting / offered / not offered" choice, written as the thing's `ReportSetting` once EasyAdmin has stored it (`Service\ReportStateQueue`, `Listener\ReportStateListener`), a draft included.

**Taking one in.** `GET|POST /report/{type}/{key}/{step}` (`ui_report_new`) serves the **`report` Form**, seeded by `c975l:ui:email-templates:ensure` (`Service\ReportFormSeeder`) and edited on the Forms screen like the contact form: its `message` (what is wrong) and its optional `email` (for an answer) are read by name, every field an administrator adds is stored after the message under its label, and its wording, button and links are theirs in every language. It has no action, so neither the form block nor `/form/report` serve it; switched off or deleted, the site offers no report at all. The honeypot and the site's captcha come with it like every other public form, then the `ui_report` rate limiter (five an hour per caller). `Service\ReportNotifier` then tells the site's `email-to` address in plain text, the visitor's address as the reply-to only - the site itself never writes to it. Reports are listed on the **Reports** screen (`Controller\Management\ReportCrudController`, `site-role-editor`, read and delete only) and deleted after a year by `c975l:ui:report:purge`, scheduled nightly.

**Handing them to a ticketing.** `/status/reports?after=<id>` (`ui_report_feed`) serves the reports written after a console's cursor, oldest first, fifty at a time, behind the very key and header the status report checks (`ConfigBundle\Security\StatusKeyGuard`): the console asks, nothing leaves on its own, and this site knows nothing of where a report goes next. The visitor's address never leaves the site - only whether they left one (`answerable`), the e-mail the site received carrying it as its reply-to - and the message is a visitor's text: whatever reads it treats it as data.

**From an agent.** `ui_report_list` (editor), `ui_report_settings` and `ui_report_setting_edit` (administrator, `on`, `off` or `inherit` for a kind or one thing); the site's switch is written with `config_entry_edit`.

---

## Wishlist

A visitor puts a thing aside and finds it back on a page of their own. Same terms as [ratings](#visitor-ratings) above: the thing is **named, not related** - `Entity\Favorite` carries an `ownerType` string and an `ownerId`, the vocabulary `Contract\BlockOwnerResolverInterface` already round-trips - so no bundle maps a collection it never reads, and this one never hears about what the list holds.

Drop the heart where the thing is shown:

```twig
<twig:c975LUi:Favorite:Button ownerType="shop_product" ownerId="{{ product.id }}"/>
```

**Turning the rows back into cards.** A `Favorite` stores a name and an id and nothing else, so a list is unreadable until whoever owns that name resolves it. Implement `Contract\FavoriteItemProviderInterface` in the bundle owning the thing (auto-discovered, no tag needed - see `DependencyInjection\Compiler\ProviderPass`):

```php
class ProductFavoriteItemProvider implements FavoriteItemProviderInterface
{
    public function supports(string $ownerType): bool
    {
        return 'shop_product' === $ownerType;
    }

    // The whole page at once - a list of thirty entries must not run thirty queries
    public function getItems(string $ownerType, array $ownerIds): array
    {
        $items = [];
        foreach ($this->productRepository->findBy(['id' => $ownerIds, 'published' => true]) as $product) {
            $items[$product->getId()] = new CollectionItem(...);
        }

        return $items;
    }
}
```

The items come back as the very `Model\CollectionItem` the `collection` block hands its own over as, so a wishlist looks like every other listing without a card of its own. Leaving out what the visitor may no longer see - a draft, something trashed, something withdrawn from sale - is the provider's own call, being the only one that knows what "published" means for its kind of thing. A kind **nobody** implements simply does not show: an entry pointing at a bundle the site has since removed is dropped rather than drawn empty, and stays in the table for the day it comes back.

**Whose list it is.** An authenticated visitor is keyed on their account (`u<id>`), so their list follows them to another browser. Anyone else is keyed on a random 32-hex token their own browser mints **on the click** and keeps in `localStorage` - its own store, not the rating one, so clearing one feature does not lose the other. Both end up in the same `holder` column, under one unique constraint on `(owner_type, owner_id, holder)`, which is what lets a list started anonymously be **handed over to the account** the moment the visitor signs in: every request carrying a token while authenticated merges it, so a list built in one tab reaches an account signed in in another.

**Why it goes through its own routes.** Same reading as the vote's - the page carrying a heart is served public and shared, so what one visitor put aside never travels in its html:

| Route | Method | What it answers |
| --- | --- | --- |
| `ui_favorite_page` (`/favorites`) | GET | The empty shell, cacheable like any other page - `assets/js/favorites.js` fetches what is personal into it |
| `ui_favorite_toggle` (`/favorite/{ownerType}/{ownerId}`) | POST | `{favorited, count}`, `no-store` - the server decides, the browser never assumes; 404 for a thing no provider resolves, which is put aside by no one |
| `ui_favorite_list` (`/favorites/list`) | POST | The rendered cards, plus the `keys` every heart of the site repaints itself from. POST and not GET because of the token, which must not reach a url |

Those routes take **no CSRF token**, for the reason the vote's does not: a token would make the server open a session, and a `Set-Cookie` is exactly what the shared cache would keep and hand to the next visitor. In its place, a JSON body, an `Origin`/`Referer` that is this site's own, and the `ui_favorite` rate limiter this bundle prepends for you. One bucket per caller covers the toggle and the listing alike, so both say `label.favorite_throttled` rather than announcing a breakdown. The button reads it on a `role="status"` line of its own under the heart (`.favorite-status`, `data-ui-favorite-target="status"`), the heart itself carrying no visible text and sitting in no live region - **a template overriding `components/Favorite/Button.html.twig` has to keep that element**, the controller emptying it on every click.

**Reacting to a click.** The button dispatches `ui-favorite:changed` with `{count}`, bubbling - what a navbar icon printing "3" listens to, rather than being handed a reference to the controller. `assets/js/favorite-count.js` is that listener: it paints `data-ui-favorite-count-target="count"` from the browser's own store on connect, then from the event, binding it with `@window` since the heart announcing it sits far from the navbar. The wishlist page dispatches it too, so a browser whose storage was behind corrects itself on that visit.

**Reaching the page.** Two ways, both offered from here rather than added to whoever builds the menus:

- `Management\LinkableRouteProvider` offers `ui_favorite_page` as a menu target, so "Ma liste" is pickable in a navbar or a footer from the back office - the page being backed by no `Page`, nothing else could ever point at it. A plain menu link, text only.
- the `favorite_link` block: the same link with the heart in front of the label and, after it, how many things this browser holds put aside. Its own kind rather than a generic link aimed at that route, neither the heart nor the count having a place on one. It declares the `menu`, `menu_navbar` and `menu_slot` contexts, so a navbar offers it too, and is not cacheable - its "active" state depends on the current request path. Its only field is an optional `label`, overriding this bundle's own wording. It writes the `.menu-item`/`.menu-link`/`.menu-label` shape a menu publishes, and is painted by that bundle's own stylesheet - the heart and the count sitting inside the label so they follow its type and color, wherever it is read.

**Styling.** Three tokens, all optional and all in `scaffold/assets/styles/themes/ui.css`: `--favorite-on` (the filled heart, the same red the rating heart is read in), `--favorite-off` and `--favorite-size`.

**Cleaning up after a deletion.** Nothing cascades here either: `FavoriteRepository::deleteForOwner('shop_product', $id)` - or `deleteForOwners()` for a set - on the permanent delete only, never when the row is merely trashed.

**From the site's mobile app.** The routes above only answer a page of this site, so an app has its own under `/app/api/`, in `Controller\AppLibraryController` - a JSON body carrying the device's `token`, the same `ui_favorite` limiter, and a `no-store` answer of `{favorites, plays, connected}`:

| Route | Method | What it does |
| --- | --- | --- |
| `ui_app_library` (`/app/api/library`) | POST | Everything the holder put aside and played, after taking in the `favorites` and `plays` an app used before it was connected sends along - only things this site can show, a play count raised to what is said and never added to, so the same handover sent twice changes nothing; at most 500 plays a thing and 200 in all per handover, the rest dropped. Taken in by an account only, a device's token alone writing nothing |
| `ui_app_favorite` (`/app/api/favorite/{ownerType}/{ownerId}`) | POST | Puts a thing aside or takes it out, as `favorited` says - sent twice, the same order changes nothing |
| `ui_app_play` (`/app/api/play/{ownerType}/{ownerId}`) | POST | One more time a thing was played to its end, one `Entity\Play` row each (`site_play`, **needs db update**). Sent with no account and no token, it is counted in the apps' own count alone and answers 204 |

Every play on a ticket also adds one to `Entity\PlayTotal` (`site_play_total`, **needs db update**): how many times each thing was played, by anyone, read by `PlayService::totals()`. What an app reports carries no proof, so it goes under an owner type of its own: `PlayService::totals('app:book', $ids)` reads it, and it never reaches the public total. It is kept apart from `site_play` because those rows are handed over to an account when the app connects, which would count the same listens twice. The site's own pages count theirs through `ui_play` (`/play/{ownerType}/{ownerId}`, POST, same-origin json like the favorites): under the account or the token the browser already holds for its favorites, and in the total alone otherwise - no token is ever made up for a listener. `assets/js/play-count.js` sends it: put `data-controller="ui-play-count"` and `data-ui-play-count-url-value="{{ path('ui_play', {ownerType: 'book', ownerId: book.id}) }}"` on the element holding the `<audio>` or `<video>` (the `<audio>` wins when both are there), plus `data-ui-play-count-start-url-value="{{ path('ui_play_start', {ownerType: 'book', ownerId: book.id}) }}"`. It asks `ui_play_start` for a ticket as the media starts, and hands it back to `ui_play` once the part set by `ui-play-ratio` (70% by default) is reached: `Service\PlayTicket` counts it once, and only if that much time really went by on the server's clock, so jumping to the end counts nothing. The length comes from a `Contract\PlayDurationProviderInterface` (BookBundle answers for `book`); a kind no provider supports, or a thing whose length cannot be read, counts on the ticket alone. Once counted, the controller dispatches `ui-play-count:counted` with the ticket in its detail: a site giving something for a play checks it with `PlayTicket::isHeard()`. The app's `ui_app_play` takes no ticket, an app counting the listens it made offline too: which is why it stays out of the total.

An account deleted or anonymized loses its list and its plays: `Listener\HolderAnonymizedListener` erases the `Favorite` and `Play` rows held under its key (`FavoriteService::holderOf()`) on ConfigBundle's `UserAnonymizedEvent`, no foreign key tying them to the account. The totals stay, naming nobody.

They sit behind the stateless `app_api` firewall ConfigBundle's readme declares: once the app is connected to an account, its holder becomes `u<id>` and what the device held, favorites and plays, is handed over to it on the next call.

---

## Selling another bundle's catalog in the shop

`Contract\ProductCatalogWriterInterface` lets a bundle holding sellable files hand them to the shop without either bundle knowing the other: the catalog (BookBundle, each book's files) builds a `Model\CatalogProduct` holding its `Model\CatalogProductItem`s and calls `write()`, the shop (ShopBundle) implements it. The catalog asks for the interface as an optional dependency, so nothing is written when no shop is installed. `key` is the catalog's own stable name for a product or an item: `write()` finds what it wrote under it, or creates it, and an item no longer listed is hidden rather than deleted, orders pointing at it. Files are copied, never shared. An item may carry a `description` by locale, what its sheet says of the file (an EPUB read aloud): the shop writes its default locale on the row and the others as translations, a new item falling back on its title and an existing one keeping the editor's text in a language the catalog leaves out. An item may also carry a `gtin`, the barcode number of what is sold (an ISBN-13 for a book), `null` leaving the shop's own untouched. A product may likewise carry a `language`, the ISO 639-1 code of the language it is written in, `null` leaving the shop's own as it is. And an `availableAt`, the day it comes out (a book's release day): before it the shop shows only that day and sells nothing, `null` leaving the shop's own date as it is. `itemsWithFile()` and `setKeys()` exist for a one-shot import matching what the shop already holds.

## Font picker

**`Form\FontChoiceType`** is a generic font-family `<select>` (`getParent()` is `ChoiceType`), not tied to any other system here - any bundle/app form can `add('font', FontChoiceType::class)` to offer a select built from whatever **`Registry\FontRegistry`** knows about, instead of a plain text field. Implement `Contract\FontProviderInterface::getFonts(): array` (auto-discovered the same way as `BlockFixtureProviderInterface`, no tag needed - see `DependencyInjection\Compiler\ProviderPass`) in a bundle/app declaring `@font-face` font-family names of its own (this bundle's own `Service\FontService` answers with every uploaded family, see [Fonts](#fonts) below); every registered provider contributes, the registry returning their deduplicated, alphabetically sorted union - font families add up rather than replace each other, so an app declaring `@font-face` families of its own gets them alongside the uploaded ones instead of masking them. An empty array (no provider installed) is a valid fallback a caller can handle its own way. ConfigBundle's `ConfigCrudController` is the first consumer: it uses `FontChoiceType` for its `font`-kind config rows (e.g. `theme-font-family-title`), merging in whatever raw value is already stored so a font removed from `@font-face` since stays selectable instead of silently disappearing.

---

## Fonts

An admin uploads their own font files straight from the dashboard (`Controller\Management\FontCrudController`, TTF/WOFF/WOFF2, 5 MB max) — no dev/deploy needed. Each upload is one `Entity\Font` row (name/weight/style + the file, stored under `public/medias/fonts`); `Listener\FontCssListener` (Doctrine listener + `CacheWarmerInterface`) compiles every row into `public/bundles/build/site-fonts-uploaded.css`, one `@font-face` block per row, contributed by this bundle's own `StylesheetProvider`. No format conversion happens server-side (WOFF2 encoding needs Brotli + glyph-table transforms that plain PHP can't do without a system binary) — an admin wanting broad browser fallback just uploads the same font in more than one format, producing several `@font-face` rules with identical `font-family`/weight/style that the browser picks between.

The Font list's "Bulk import" toolbar action (`Controller\Management\FontBulkImportController`) uploads several font files at once instead of one row at a time: each file's name/weight/style is guessed from its filename (`Service\FontFilenameParser`, following the `FamilyName-WeightStyle.ext` convention used by Google Fonts and most foundries, eg. `OpenSans-Bold.ttf`), then goes through the same `Font`/`FontCssListener` pipeline as a single upload. A wrong guess is fixed afterward on that row's own edit screen.

An agent does the same through the `ui_font_*` tools of the MCP endpoint, and `config_entry_edit` (administrator) writes the family in `theme-font-family-title`, `-body` or `-accent`. The compiled `@font-face` rules carry no `unicode-range`: a language whose letters a file lacks (Polish `ł`, `ę`...) takes a file holding every letter, put in place of the current one, not a second file beside it.

`Service\FontService` is this bundle's own `FontProviderInterface` implementation, so every uploaded family shows up in the `FontChoiceType` select above — which is what the `theme-font-family-*` configs of `c975l/site-bundle` are rendered with. Selected fonts can be exported the same way as any other content: an "Export selection" batch action, `site-role-admin`-gated, producing a zip re-importable via ConfigBundle's **Import content** screen (`Management\FontImportProvider`). `Management\FontExportProvider` also plugs Fonts into ConfigBundle's **Export sync (everything)** dashboard shortcut.

`Twig\FontPreloadExtension` exposes **`font_preloads()`**: the admin-uploaded font files the current theme actually uses (2 at most, `path` + MIME `type` each), to emit as `<link rel="preload">` in the `<head>` — the `@font-face` rules live inside the compiled stylesheet, so without it the browser only discovers the files after downloading *and* parsing it. Cached, refreshed on any font or theme-font change.

---

## Email builder

A separate, email-safe (table layout, inline CSS, no JS) block-based system for composing email bodies (`Entity\EmailTemplate`/`EmailBlock`, tables `site_email_template`/`site_email_block`) - deliberately **not** a reuse of the page `Block` system: an email-safe vocabulary has to stay closed (no arbitrary markup can survive Outlook/Gmail), so `EmailBlock::$type` resolves through a plain `match()` in `Service\EmailTemplateRenderer` instead of a DI-tagged registry, and every kind shares one flat set of columns (same principle as `FormField`, see its own docblock) instead of a per-kind dynamic sub-form.

- **`Controller\Management\EmailTemplateCrudController`** (the "Email templates" menu entry this bundle contributes) lists/creates/edits every `EmailTemplate`. Its `blocks` collection is a drag-and-drop `CollectionField` of `Form\EmailBlockType` entries, same sortable mechanism as `Form`'s own `fields`. A "Preview" action renders the compiled HTML in a new tab (admin-only, placeholder variables left untouched). Both this index and `FormCrudController`'s own show a GDPR guidance note linking straight to the `url-privacy-policy` config row, via `Twig\ConfigLinkExtension`'s **`config_edit_url(slug)`** function (falls back to the plain Config list when that slug hasn't been loaded into DB yet).
- **Block kinds** (`EmailBlock::TYPE_*`): `heading` (h1/h2), `text` (plain text, split into `<p>` paragraphs on blank lines, everything escaped), `html` (markup the admin wrote, kept as written - for the wording that needs a link or a bold word, a bare newline becoming a `<br>`; placeholder values are still escaped, so a site name holding a `<` cannot open a tag nobody typed), `button` (bulletproof table-based button), `image` (a plain URL for now, not a Media picker - see below), `divider`, `spacer`, and `fields_table` (renders a `variables['fields']` label ⇒ value array as a table, e.g. a `Form` submission's answers - see `SendEmailFormAction` below; an optional `variables['field_urls']` label ⇒ absolute url array turns those labels into links).
- **`image`'s url** can be just a path (e.g. `/medias/logo.webp`) instead of a full absolute URL - `EmailTemplateRenderer` resolves it against the single `site-url` ConfigBundle parameter (same one `fullLayout.html.twig` itself already builds the logo's `src` from), so the domain lives in one place instead of being hand-typed into every image block and going stale the day it changes. An already-absolute url (`http(s)://`, an external/CDN image) is left as-is.
- **Placeholders**: any `heading`/`content`/`label`/`url`/`alt` field may contain a `{{ variable_name }}` token, resolved by `EmailTemplateRenderer` via a literal `strtr()` against the `$variables` array passed to `render()`/`renderBody()` - **not** real Twig evaluation (an `EmailBlock`'s text is admin-authored data, not code; handing it to `Twig::createTemplate()` would open a server-side template injection hole).
- **`EmailTemplateRenderer::render()`** returns one standalone `<html>` document. When an `EmailLayoutProviderInterface` is registered (e.g. SiteBundle, bringing its own branded header/footer), the compiled body is wrapped through it - so the admin **preview** action and a real `EmailTemplate`-based send (e.g. `SendEmailFormAction`) both render the same way a recipient would actually see it. With no provider registered (e.g. an app with no SiteBundle), it falls back to its own bare, un-branded shell (`templates/emails/blocks/_wrapper.html.twig`). Implement `Contract\EmailLayoutProviderInterface::wrap(string $bodyHtml, ?string $locale = null): string` (auto-discovered the same way as `BlockFixtureProviderInterface`, no tag needed - see `Registry\EmailLayoutRegistry`/`DependencyInjection\Compiler\ProviderPass`) to provide your own; `$locale` is the locale the body was resolved in, so the layout's own wording follows the recipient rather than whichever version the database returns first. Only the first registered provider is used. **`renderBody()`** returns just the compiled `<table>` fragment, with no document/layout of its own - meant to be embedded inside a real `.html.twig` template via the **`email_template_body(name, variables)`** Twig function (`Twig\EmailTemplateExtension`, `is_safe: html`), the same way for every email that's actually sent. **`renderNamed(name, variables)`** is `render()` for a template designated by its name rather than held as an entity - what a bundle sending a transactional email has, instead of a per-app Twig path it would have to know. It returns `null` when no template carries that name, so the caller decides what a missing template means; ConfigBundle uses it for the `account_validation`/`password_reset` emails, which therefore have no `.html.twig` file of their own at all. A template that does want a file around it - `c975l/site-bundle`'s `templates/emails/contact_notification.html.twig` - plainly `{% extends "@c975LSite/emails/layout.html.twig" %}` and calls `email_template_body('contact_notification', {...})` in its `content` block, an explicit, ordinary Twig `extends`, not a bundle-template-override. `email_template_body()` silently renders nothing if `name` isn't found, so a missing/renamed `EmailTemplate` never breaks the email it's embedded into.
- **The shared email stylesheet** (`sass/emails.scss` and its `sass/emails/` partials, compiled to `public/css/emails.min.css`) is the base every c975L bundle sending mail renders against - six of them do (Ui, Site, Shop, Payment, Social, Crowdfunding) and only one can count on SiteBundle being installed, which is why it lives here. It is deliberately not `styles.scss` with overrides: an email is laid out in tables and read by clients that ignore most of a page stylesheet, so the page's layout layer (sections, flats, grids, flex) has no counterpart in it. Reach it from your own email layout through the **`@c975LUiCss`** Twig namespace, before adding your branding:

```twig
<style>{{ source('@c975LUiCss/emails.min.css')|resolve_css_variables }}</style>
```

- **`resolve_css_variables`** (`Twig\CssVariableExtension`, backed by `Service\CssVariableResolver`) replaces every `var()` and `color-mix()` by the value it resolves to, from the `:root` declarations of the stylesheet it is given. No mail client resolves a custom property, and a CSS inliner copies declarations verbatim into `style=""` attributes - so without it an email reaches Gmail, Outlook and most mobile clients with all its colored declarations dropped. Apply it to the whole `<style>` **before** inlining. `EmailStylesheetTest` fails if an email rule reads a token the stylesheet doesn't declare. It resolves against the **admin's** palette, which is why an email rule states its color rather than reading a token mixed out of `--text`/`--background` (`--label-color`, `--input-placeholder-color`): a message keeps the plain white `emails/_base.scss` fixes, so on a site with a dark palette such a mix lands a near-white grey on white. The blanket `*` rule and `.text-muted` state a hex for that reason, and `EmailStylesheetTest` fails if either goes back to a themed color.

- **One row per language.** `EmailTemplate::$name` is unique **with** its `locale`, not on its own: one e-mail is one name, written once per language the site answers in. `renderNamed(name, variables, locale)` takes the **recipient's** language - not the request's and not the site's, since a reminder goes out from a nightly command and a shipping notice from the shopkeeper's own click - and `EmailTemplateRepository::findForRendering()` tries it, then the site's own, then whichever version exists: a customer who ordered in a language the shop has since stopped writing that e-mail in still gets the e-mail. `FormSeeder::ensureEmailTemplate()` seeds one row per enabled locale, and the site's own language always gets one even when the declaring bundle ships no wording for it - an empty template is one an admin can fill, whereas no template at all is an e-mail that silently never leaves.
- **`slot` blocks** are the one kind whose content the code supplies rather than the admin: a fragment the sending bundle rendered - an order's lines, its delivery address, its download links - named by the block's `label` and handed over in the `slots` key of `$variables`. It is written out raw, deliberately kept away from `substitute()` and from the escaping every other block goes through, which is safe **only** because that markup comes from a bundle's own Twig and never from anything typed in the back-office. A slot holding nothing renders nothing at all, so an order carrying no gift card shows no empty row where one would have been. `c975l/payment-bundle` composes its six order e-mails this way.
- **Declaring an email** rather than seeding it on the spot: implement `Contract\EmailTemplateProviderInterface::getEmailTemplates(): array` (auto-discovered, no tag) and return `name => locale => blocks`. One declaration, four readers - **`c975l:ui:email-templates:ensure`** seeds what a site is missing and touches nothing else (safe on every deployment, **put it in your `deploy.yml`**: it is the only thing that reaches a site built before your bundle gained that e-mail), **`EmailTemplateRenderer::renderNamed()`** renders the declaration itself when the site has no row for it, **`Management\EmailTemplateHealthCheckProvider`** reports on the dashboard the e-mails whose wording no admin can edit yet and the ones that would go out empty, and anything else that needs to know which e-mails a site is supposed to be able to send reads the same registry. A bundle that seeded its templates from inside its own installer is invisible to the other three, which is how a site ends up silently unable to send a password reset.
- **Data blocks move, they are never deleted.** `slot` and `fields_table` are the two kinds the code fills in, and they are what an e-mail is *for*: an order confirmation without the order's lines confirms nothing, a contact notification without the submitted fields says only that somebody wrote. On a **restricted** template - one a bundle declared and `ensure` seeded - `EmailTemplateCrudController` puts back any data block a submission dropped, and `EmailBlockType` locks a saved one's kind and slot name (retyping a `slot` into a `text` is a deletion by another road). Reordering, and every sentence around them, stay the admin's. An admin's *own* template is theirs entirely - the same line the locked name and the hidden delete action already draw. The button is taken out of the page by `email-data-block.js`, but the page is only the courtesy: the guarantee is server-side, a row removed in the browser reaching the server as nothing more than an absence.
- **A declaration that grows after the sites were built.** `ensure` used to only ever create a template that was missing, so a block added to an e-mail reached the sites created after it and no others. It now **backfills the data blocks a template never had**, appended at its end - the order of a composed template being the admin's, there is no telling where a new block belongs among blocks they have moved around. `EmailTemplate::$seededBlocks` records what each template has been offered, which is the whole difference between one that never received a block and one whose admin took it out: without it, a backfill would put back on every deployment what somebody removed on purpose. Wording is never backfilled - a sentence is the admin's to write and has no identity to match on. The command says how many blocks it added, a block appearing in an e-mail a site already sends being something its admin should read there rather than discover.
- **Upgrading a site that already had templates** needs nothing by hand. The `locale` column arrives through a generated migration, which carries the ALTER and no row update - `doctrine:migrations:diff` compares schemas, not data - so every existing template lands with an empty locale. `c975l:ui:email-templates:ensure` adopts those rows into the site's own language before it seeds anything, which is what keeps it from writing a second `password_reset` beside the admin's own. Run it after the migration (it already sits in `deploy.yml`, right after `c975l:config:load-all`).
- **Do not ship a Twig body beside a declared e-mail.** It reads like a safety net and is really a second copy of the same sentences: `c975l/payment-bundle` shipped both for one release and they had already drifted. `renderNamed()` falling back on the declaration gives the same protection - a row deleted in the back-office still sends - from the single source the row was seeded from. Keep a Twig body only for what no provider declares, the way `SendEmailFormAction` does for an admin-built Form.
- **Where the default wording lives.** Put the sentences in your translation catalogue and have the provider read them (`PaymentEmailTemplateProvider` is the worked example), rather than writing them into the PHP: the same string then serves the seeded row, the fallback render and any language a translator adds later. Map catalogue parameters onto block placeholders as you go - `trans('label.x', ['%days%' => '{{ days }}'], ...)` - the two syntaxes having to meet somewhere, and `{{ days }}` being the one the back-office editor documents. Take the locales from ConfigBundle's `CatalogueLocalesInterface::shipping('your-domain')`, never from a list of your own: iterating `kernel.enabled_locales` and calling `trans()` blindly seeds a Spanish row full of English, the translator answering every locale by falling back.
- **`SendEmailFormAction`** resolves the email body from `Form::$actionConfig`'s `template` (a Twig path, e.g. one that itself calls `email_template_body()` - see above, the default `send_email` config), falling back to the legacy `@c975LUi/emails/form_submission.html.twig` when unset, a body wrapped in the site's layout. An `emailTemplate` key, naming an `EmailTemplate` directly, is also available and takes over instead when set and found (rendered standalone via `render()`, no layout) - handy for a Form built purely through the admin in an app with no dedicated Twig template of its own to point `template` at.

---

## AI Assistant

Two independent, optional features sharing one display name (hardcoded `"Donovan"`, see `AiRephraseExtension::assistantName()`), both disabled by default and config-driven through ConfigBundle (`c975l:config:load-all` loads their default rows from `config/configs.json`). **This bundle makes no assumption about what's behind either feature - bring your own backend.** No default endpoint, no default API key, no bundled AI provider: every value below starts `null`/`false`, and each feature stays entirely inert until a consuming app fills the rest in.

The sidebar link reads `"Donovan (AI Agent)"` - the `"(AI Agent)"` half is translated (`label.ai_assistant_menu_suffix`), composed once in `MenuProvider::getLinks()` rather than left as a translation key, since `MenuBuilder` only ever calls `trans()` on the whole label as one string.

### Dashboard assistant ("what block should I use?")

A free-text question box (`AiAssistantController::index()`/`ask()`). **`ROLE_SUPER_ADMIN` only** - stricter than the rest of the page (`"site-role-admin"`, see below): this calls a backend that's typically a shared/mutualized resource paid for by whoever operates it - one endpoint answering every site of an agency rather than a key per site - so who can spend against it is deliberately kept narrow rather than opened to every editor, even though answering "which block should I use" would otherwise suit editors best. The dashboard section of the AI Assistant page is hidden entirely for a viewer without that role, not just disabled.

The same question box also opens from a panel drawn over every admin page (`Management\DonovanWidgetProvider`, implementing ConfigBundle's `PageOverlayProviderInterface`) - under the exact same conditions as the page's own dashboard section above (`isEnabled()` + `ROLE_SUPER_ADMIN`), so it never shows a "not set up yet" state itself. It is a drawer over the right of the page, opened from a trigger `ai-assistant.js` moves into EasyAdmin's top bar beside the user menu, or with Ctrl/Cmd+K (`ai-assistant.js` is also importable as `@c975l/ui-bundle/ai-assistant.js`: PilotBundle draws the same panel on its own shell, its markup carrying the same data attributes, its sources opened in the same tab with `data-ai-assistant-link-target-value="_self"`); its fold button and Escape (from inside the drawer only) close it. The panel keeps its conversation and its open state in `sessionStorage` (last 20 entries, under a per-account key from ConfigBundle's `GuidedProjectKeyGenerator`, so the next admin in the same tab starts blank), so an answer stays in sight while the reader follows it through the menu; it sits beside ConfigBundle's guided-project panel rather than under it. The `ui-donovan-ask` guided project walks it, offered under the same conditions.

| Config slug | Purpose |
| --- | --- |
| `ui-ai-assistant-dashboard-endpoint` | Plain HTTP URL the question is POSTed to (`{"question": "..."}`) |
| `ui-ai-assistant-dashboard-token` (sensitive) | Bearer token sent with the request |

Both filled is the switch, as for the rephrasing and the site search: until then, the page's dashboard section lists the missing ones with a link to each in Config instead of the question box.

The actual call is made by `AiAssistantClient`, the default implementation of `Contract\AiAssistantClientInterface::ask(string $question, ?string $locale = null): ?array{answer: string, sources: array{label: string, url: string}[]}`. It only knows how to POST to a URL and parse `{"answer": "...", "sources": [{"label": "...", "url": "..."}]}` back - it has no idea what's on the other end, what data backs the answer, or whether that endpoint mutualizes questions across several sites. `sources` is always present (defaults to `[]` if a backend omits it) - a plain `{label, url}` pair per citation, never a bare identifier a frontend would have to resolve into a URL itself, since this bundle makes no assumption about what URL scheme a backend's citations resolve to. The one exception is a citation carrying `project`, a guided project's slug: it names something *this* site holds, so it arrives with no url and is resolved here rather than trusted as sent - `GuidedProjectBuilder::getProject()` answers null both for a bundle this site doesn't install and for a role this user doesn't hold, and the source is simply dropped in either case. The label comes back from that lookup too, translated in the reader's own locale rather than the backend's, and the citation renders as a button starting the parcours where the answer is being read (see "Contributing guided projects" in ConfigBundle's Readme). `$locale` is the reader's language (the request's), sent along as `locale` so an English back office gets an English answer, left out when null. Override the service (standard Symfony service decoration/alias) to swap in a different transport - e.g. a purely local implementation with no network call at all.

**Self-hosting your own backend instead of a shared/mutualized one.** Nothing here requires any particular operator's endpoint - any consuming app can point `ui-ai-assistant-dashboard-endpoint`/`-token` at a controller of its own, as long as it honors the contract above. Minimal shape:

- A route accepting `POST` with `Authorization: Bearer <token>` (check it yourself, no Symfony Security expected - `AiAssistantClient` sends a plain bearer header) and a `question` field (JSON or form-encoded, your choice) - plus an optional `locale`, the reader's language to answer in - returning the `{answer, sources}` shape above.
- To actually answer "which block should I use", the endpoint needs context about *your* block system: build a prompt from `BlockRegistry::all()` (kind, `getLabel()`, `getDescription()`, `getCategory()` per entry) so the LLM only ever cites real kinds instead of hallucinating one - the `sources` you return should point wherever your own block gallery/showcase lives (see "Gallery Showcase Providers" below), not a fixed URL this bundle can't know.
- To answer "how do I do this" rather than "which block", add the guided projects to that same prompt - every `GuidedProjectProviderInterface` your backend installs, with each project's slug, label, description and step labels - and have the model cite one as `tour:<slug>`. Read the providers directly (`#[AutowireIterator('c975l.guided_project_provider')]`) rather than through `GuidedProjectBuilder`: that one filters by the current user's role, and a token-authenticated API call has no user at all. Return such a citation as `{label, url: '', project: '<slug>'}` and the asking site turns it into a button starting that parcours, with the parcours' film linked beside it - a parcours the reader cannot start (no role, a public page) comes back as a plain link to that film instead, and a slug the site doesn't know is dropped, which is what makes one backend answerable for sites installing different bundles.
- Same provider choice as the rephrase feature below (Anthropic native, or any OpenAI-compatible API like Euria/Infomaniak) - nothing here forces reusing `AiRephraseClient`'s config namespace, a self-hosted endpoint is free to read its own config slugs for its own key/provider/model.
- This is exactly the shape of the `AiHelpController`/`AiHelpService` pair the ecosystem's own shared backend runs (not shipped in this bundle - it's app-specific, not a bundle concern), answering every client site of one agency so they don't each need their own key.

That reference implementation also layers two caching tiers in front of the LLM call, worth knowing about once your own self-hosted backend's question volume grows past a handful of one-off questions - both entirely optional, a backend answering every question fresh from the LLM with no caching at all is a perfectly valid starting point (see the maker below):

- **Exact cache**: a SHA-256 hash of the normalized question text. A hit skips the LLM entirely - the cheapest tier, but only ever matches a byte-for-byte repeat of a question already asked.
- **Semantic cache**: on an exact-hash miss, the question is vectorized (an embedding call - a model distinct from the chat one, chat models aren't usable as embedding models) and compared by cosine similarity against every previously-answered question still valid for the current context version. A close-enough match (a configurable similarity threshold) reuses that answer instead of triggering a fresh LLM call, so a rephrasing ("how do I add a page?" vs "how do I create a page?") is recognized as the same question. The vectors are stored as MariaDB's native `VECTOR(n)` type (11.7+, `VEC_DISTANCE_COSINE()` computes the similarity directly in SQL) - `Doctrine\VectorType`, shipped in this bundle (not app-specific, unlike the rest of this backend), maps a PHP `float[]` to it (pack/unpack as raw little-endian float32 bytes, the same bytes `VEC_FromText()`/`VEC_ToText()` convert to/from; bind it as `ParameterType::BINARY`, not the default `STRING`, or the client charset conversion silently corrupts the bytes). On an older MariaDB/MySQL without native vector support, a plain JSON column plus an in-PHP cosine similarity comparison is a perfectly viable fallback at the scale a single backend's question corpus is ever likely to reach - no approximate-nearest-neighbor index needed either way at that scale.

Since this is several files, not one: `php bin/console c975l:ui:donovan-qa:create` (needs `symfony/maker-bundle`, dev-only, see "Registering a custom block kind" above for the same dev-dependency note) scaffolds a working skeleton matching the shape above - a controller (`App\Controller\Api\DonovanQaController`, route `POST /api/donovan-qa/ask`), an LLM client (`App\Service\DonovanQaLlmClient`, same Anthropic/Euria dispatch as `AiRephraseClient`), a context builder (`App\Service\DonovanQaContextBuilder`, wraps `BlockRegistry` and the guided-project providers, one prompt section per block kind and per parcours), a status/setup-guide Twig extension + template override for this same page (so a "Donovan (Q&A)" section appears here too, matching the two sections above), and test skeletons for the LLM client and the context builder. It prints the `config/configs.json` snippet for the 6 needed config slugs (`donovan-qa-llm-enabled`, `donovan-qa-llm-provider`/`-api-key`/`-model`/`-base-uri`, `donovan-qa-authorized-tokens`) to paste rather than writing it - same reasoning as `c975l:ui:block:create` not touching `services.yaml`: creating/loading app-level config entries is app-specific (`ConfigCrudController` disables manual `Config` creation on purpose, so an app needs its own `loadDefaultConfig()`-calling command if it doesn't have one yet, fifteen lines being enough). `sources[].url` for a *block* in the generated context builder is a placeholder (`''`) - fill in wherever your own block gallery/showcase lives, this bundle can't guess it. A cited parcours needs nothing filled in: it comes back as a `project` slug the asking site resolves itself.

The maker asks one interactive question - *"Add a semantic cache ... on top of the exact-hash cache?"* - defaulting to **no** (`--no-interaction` skips it and keeps the minimal exact-hash-only shape above, no prompt hanging a scripted install). Answering yes additionally generates: `App\Entity\DonovanQaAnswer` (the cache row - hash, text, contextVersion, sources, hit/token counters, and a nullable embedding column), `App\Repository\DonovanQaAnswerRepository` (`findOneByQuestionHash()` plus `findBestSemanticMatch()`, the raw `VEC_DISTANCE_COSINE()` query - table/column names resolved from Doctrine's own metadata rather than hardcoded, so it doesn't assume your app's naming strategy), `App\Service\DonovanQaEmbeddingClient` (the embedding call), `App\Service\DonovanQaService` (the cache-or-call orchestration the controller delegates to instead of calling the LLM client directly - `DonovanQaContextBuilder` gets no context-version scheme of its own here, a `TODO` in the generated service flags where to add one once that matters for you - the fixed `'v2'` it ships with is what retires the answers cached before parcours were part of the context), and test skeletons for the new client and service. It then prints the 3 additional config slugs (`donovan-qa-embedding-model`, `donovan-qa-semantic-cache-enabled`, `donovan-qa-semantic-cache-threshold`), the `doctrine.yaml` snippet registering `c975L\UiBundle\Doctrine\VectorType` as the `vector` type (`dbal.types` + `dbal.mapping_types`, both needed - the former for reading/writing values, the latter so `doctrine:schema:validate`/`make:migration` recognize a `VECTOR(n)` column as this type from introspection instead of trying to alter it away), and a reminder to run `make:migration` (needs MariaDB 11.7+/MySQL 9+ for the native `VECTOR` type the generated entity uses - on an older version, adapt the generated entity/repository to the JSON-column fallback described above instead, the maker doesn't generate that variant).

This bundle also implements ConfigBundle's `Management\ProcedureProviderInterface` itself (`Management\ProcedureProvider`, auto-tagged like `MenuProviderInterface`, no service config needed), contributing its own admin procedures (e.g. "create a form", "create an email template") from `config/procedures.json` - each entry a `slug`/translated `title`/translated `body` triple, merged with every other bundle's via ConfigBundle's `ProcedureBuilder` for the consuming app's dashboard assistant/`DonovanQaContextBuilder` to draw on, same reasoning as `BlockRegistry` for block kinds above.

It also implements ConfigBundle's `Management\GuidedProjectProviderInterface` (`Management\UiGuidedProjectProvider`, auto-tagged the same way), contributing replayable exercises to the "Guided projects" page (`management_guided_projects_index`, one section per bundle) - `UiGuidedProjectProvider` holds the list.

They open on the media library, the one screen of this bundle the sidebar keeps `essential`, then the three a site puts in place as it opens (its graphics, its legal documents, the key its rephrasing runs on), the three occasional ones last. They continue the order sequence after ConfigBundle (10-40) and SiteBundle (50-80), running **90-110** — the range SocialBundle and GalleryBundle both state as this bundle's, SocialBundle's own opening at 120. Seven projects in it means a step of **3**, not the 10 the earlier bundles use: two projects sharing an `order` would not fail — `GuidedProjectBuilder` sorts with `usort` — they would simply fall back on the order their providers happen to be registered in, which is exactly what `order` exists to decide. The step leaves the range's last two values free, so the next project slots in without renumbering the lot again.

Each project states the `role` its own screen is gated by — `site-role-editor` for the media library, the site graphics, the legal documents and the fonts, `site-role-admin` for the rephrasing, the forms and the e-mail templates, whose controllers set that bar. `GuidedProjectBuilder` drops a project whose role the current user lacks, so a parcours is never offered to someone its very first step would turn away with a 403. Only the opening step of each carries an `url`: from there the panel walks the screen the user has been sent to, highlighting the button or the field they are meant to use next (`.action-new`, `#Media_alt`, `[data-form-field-template-catalog-url]`…). A collection field is pointed at through its row marker rather than an id: EasyAdmin's `collection_widget` replaces `form_widget_compound` entirely, so no `id` is rendered on it and its label is a `<legend>` with no `for`.

### Rephrase button (content editing)

A "rephrase" action calling the editor's own AI provider directly - no intermediary, and **the rephrased content itself is never persisted or logged**, the request/response round-trip is otherwise stateless (`AiAssistantController::rephrase()` / `AiRephraseClient`). **`"site-role-editor"`** - the bar sits under every text field an editor writes in (blocks, pages, review answers, url metadata…), so the route lets them through; the key and budget stay the site's own, configured by an admin on the AI Assistant page. The only thing that outlives the request is an aggregate token count (see below) - a number reveals nothing about what was rephrased. The button only appears when the feature `isEnabled()` - no permanently-visible-but-disabled state, matching the dashboard assistant's own page. Works on plain text: rich formatting (bold, links, lists...) is not preserved across a rephrase, a deliberate scope limit rather than an oversight.

The result is never a straight replacement - `ai-rephrase.js` appends it after the original, separated by `\n\n---\n\n`, so both stay directly editable in the same field. An editor keeps, deletes or merges either side by hand, rather than losing the original the moment a rephrase comes back or needing a separate "apply" step. The one exception is a **language screen** (see "Translating a block's content"), where the field holds the prompt that screen offered rather than an editor's own text: there the suggestion replaces it, anything kept beside it being stored as part of the translation.

Two independent selects are sent with the request: a style (`AiRephraseClient::getStyles()` - `neutral`/`professional`/`friendly`/`concise`/`persuasive`/`simple`/`enthusiastic`/`expanded`) and a length (`AiRephraseClient::getLengths()` - `same`/`shorter`/`longer`, defaulting to `same`). Both index a closed `const` map on the server side - an unexpected/tampered value falls back to its default rather than being forwarded to the LLM, so neither can be used to inject arbitrary prompt instructions.

Every Trix-edited field gets it automatically (`block_theme.html.twig`'s `trix_editor_widget`, no per-field wiring needed). A **plain** textarea does not, by default: the same block also renders technical/structured values dashboard-wide (e.g. ConfigBundle's Config CRUD renders its `json`-kind values through a plain textarea too), so showing the button unconditionally there would be actively wrong. A plain-text content field opts in explicitly:

```php
TextareaField::new('summary')
    ->setFormTypeOption('attr', ['data-ai-rephrase' => 'true']),
```

(see SiteBundle's `PageCrudController::configureFields()`, `summarySocialNetwork`, for a real example - this bundle's own plain-text fields opt in the same way: a review's reply, a media's description, an e-mail block's content, the text fields of the map, progress tracker and features blocks, and ConfigBundle's url metadata summary). A **disabled** textarea gets no toolbar, its value never being submitted.

A third, field-independent spot: once enabled, the AI Assistant page itself shows a free-standing textarea wired to the same `_ai_rephrase.html.twig` partial and `ai-rephrase.js` controller - useful for rephrasing arbitrary text that isn't tied to any CMS field at all (a draft, something pasted in from elsewhere...).

| Config slug | Purpose |
| --- | --- |
| `ui-ai-assistant-writer-provider` | `anthropic`, `openai` or `euria` |
| `ui-ai-assistant-writer-api-key` (sensitive) | The editor's own key for that provider - billed to whoever owns it |
| `ui-ai-assistant-writer-base-uri` | **Required**, whatever the provider: the full messages endpoint for `anthropic` (`https://api.anthropic.com/v1/messages`), the product base for an OpenAI-compatible API (`https://api.openai.com/v1`, or Euria's `https://api.infomaniak.com/2/ai/<product>/openai/v1`) |
| `ui-ai-assistant-writer-model` | **Required**, whatever the provider - no model is hardcoded here, so `isEnabled()` stays `false` until this is filled in rather than calling one nobody chose. Recommended on Euria: `mistralai/Mistral-Small-4-119B-2603` |

The API is a connector: `AbstractAiProviderClient` hands the prompt and the feature's own key, base URI and model to the `Contract\AiProviderInterface` the provider entry names. `Ai\AnthropicProvider` (`anthropic`) calls Anthropic's native API, `Ai\OpenAiProvider` (`openai`) and `Ai\EuriaProvider` (`euria`) an OpenAI-compatible one, `/chat/completions` being appended to the base URI. Nothing is defaulted in PHP: an entry carries its value, and an empty entry or an unknown provider means the feature is off, not that a hidden one takes over.

**Adding an AI provider**: a service implementing `Contract\AiProviderInterface`, auto-tagged `c975l.ai_provider` - its slug, and `complete()` returning the text and the tokens billed, throwing on a transport or HTTP failure - then its slug added to the `choices` of each feature's `-provider` entry. Every feature receives the tagged providers through `setProviders()`, whatever its constructor passes on, a tagged provider replacing a shipped one of the same slug.

A style selector (`neutral`/`professional`/`friendly`/`concise`) sits next to the button, backed by `AiRephraseClient::rephrase(string $text, string $style = 'neutral')` - each style maps to a fixed prompt fragment server-side (`AiRephraseClient::STYLES`), a closed list the request's raw `style` value is only ever used to *index*, never interpolated into the prompt itself, so a tampered value can't inject arbitrary instructions. `getStyles(): array` is the whole surface a custom UI needs to build its own selector.

**Donovan translates as well as rephrasing.** On a site declaring several languages, the toolbar offers each of them beside the rephrasing styles, and `AiRephraseClient::translate(string $text, string $locale)` answers on the same endpoint, the same key and the same budget - only the prompt differs. The `ai_translatable_locales` Twig function is what the toolbar builds its list from, and the locale is checked against what the site declares rather than passed through, a request parameter being written by whoever wants. On a language screen the toolbar becomes a single "Translate into <language>" button, pinned to the language being written. Style and length say nothing about a translation and are hidden while one is selected.

### Rephrase spend tracking

Every provider response already includes its own token usage - `AiRephraseClient` reads it and hands it to `AiUsageTracker`, which rolls it up into one `AiUsage` row per calendar month (`inputTokens`/`outputTokens`/`requestCount`), not one row per request: a per-request log would tie a token count to a timestamp close enough to correlate with a specific edit, which the "nothing is persisted" promise above is precisely there to avoid. `AiUsageTracker::getCurrentMonth()` is the read side - shown on the AI Assistant page when the rephrase feature is enabled.

A failed call (bad/revoked key, provider outage...) is recorded on the same row instead of silently swallowed, and cleared automatically on the next successful call. While a failure is recorded, `AiAlertProvider` (implementing ConfigBundle's `AlertProviderInterface`) surfaces a dashboard-wide **warning** - so a broken key doesn't go unnoticed until an editor happens to report it. No proactive key validation on save: an invalid key is a normal runtime failure (a cheap, immediate 401 - no tokens billed, nothing resembling abuse to a provider), not something worth a dedicated "test connection" flow - the rephrase button itself just surfaces a plain error message on failure, same reasoning.

`AiAlertProvider` also surfaces two low-key **info** alerts (not warnings - being off is the normal, intended state for a site not using either feature) whenever the dashboard assistant or the rephrase feature isn't fully configured yet (missing/false `*-enabled`, endpoint, token, provider or key) - a discovery nudge on top of the Config screen's own label/description, for an app operator actively rolling either feature out across several sites.

Every one of these three alerts links to the AI Assistant page itself (`management_ui_ai_assistant_index`), not straight to the Config screen: the page is the actual "what do I do" landing spot. Each missing setup step links directly to *that* config row's edit page (`AiAssistantController::configLinks()`, one `AdminUrlGenerator` lookup per slug via `ConfigRepository`) rather than the raw config list - and for the rephrase key specifically, a short "where to get one" note per provider (Anthropic/OpenAI/Euria), same three-part structure for each (site → what to click → billing note), since the dashboard's own endpoint/token aren't self-service at all - they're whatever the backend's operator hands out, so that step just says to ask them instead.

### Site search (`ai_search` block)

A visitor asks a question in the `ai_search` block and the site answers **from its own pages**, with links to the ones it read - the retrieval-augmented shape every site-search assistant has, built on what MariaDB already has rather than on a `VECTOR` type a site's server may not offer yet.

1. **Index** - `AiSearchIndexer` takes the urls every `SitemapProviderInterface` declares *with a title* (the same curated set `llms.txt` is built from, so a gallery's thousand photos stay out), fetches each over http **as an anonymous visitor**, and `AiSearchPageReader` keeps the text of its `<main>`, cut into passages of about 1,200 characters in `site_ai_search_chunk`. Menus, header, footer, forms, scripts and anything marked `data-ai-search-ignore` are left out; a `noindex` page is skipped. Nothing a visitor couldn't read - a members-only PDF, a draft, a back-office screen - can reach the index. The whole index is swapped in one transaction, and only when what the pages say changed.
2. **Retrieve** - a question is matched against a `FULLTEXT` index on the passages (`MATCH ... AGAINST` in boolean mode), narrowed to the locale of the page the question was asked on (sent by the block, checked against the site's locales) when the index holds any passage in it. MariaDB stems nothing, so `booleanQuery()` does it roughly: each word of four letters or more, stopwords aside, is cut to its first five letters and matched as a prefix - "contacter" finds "Contact", "pneu" finds "pneus".
3. **Answer** - the six closest passages go to the site's own LLM (`AiSiteSearchClient`), told to answer from them alone, in three short sentences, as JSON naming the passages it used. The links shown are those passages' urls: a number naming no passage is dropped, so **no url the model writes ever reaches the page**. That reading is `Service\AiExcerptReply::parse()`, public for a bundle answering from excerpts of its own (PilotBundle's questions to Donovan). A question the index has nothing close to is answered "not found" without calling the model.
4. **Remember** - `site_ai_search_answer` keeps each question (hashed with its locale), its answer, its sources and whether anything was found. The same question against the same index is served from there for free; a new index asks it again. No ip, no session, no account is stored, and a question nobody asked again within `ui-ai-assistant-site-retention-days` is purged.

**The block** takes an optional title, a placeholder and up to four suggested questions (one per line), asked with a click - a visitor facing an empty box rarely knows what it can be asked. The answer shows in a card, its pages as links carrying their path; a "not found" is muted. Everything is painted with the theme's own tokens (`--primary`, `--primary-ink`, `--surface-alt`, `--radius-*`), so there is no token of its own to set.

**What was asked** is listed in the back office (`AiSearchAnswerCrudController`, in the sidebar once the search is configured, `site-role-editor`): filter on *Found* = no to see what the site doesn't cover yet - the content to write. **The privacy policy model** gains a "site search" section (`data-legal-id="site-search"`) as soon as the search is configured, stating that questions are sent to the provider with excerpts of public pages, kept without anything identifying the visitor, and deleted after the retention - `ui-ai-assistant-site-retention-days` being one of its `legal_var()` values, printed as the purge reads it (`AiSiteSearch::retentionDays()`). The four entries switching the search on are watched by `LegalPlaceholderCacheListener` like `site-has-accounts` is. Two guided projects walk it: `ui-ai-search-setup` (the settings) and `ui-ai-search-answers` (the questions, once the search is configured).

**Nothing to place**: once the search is configured, the layout writes it in a `<dialog>` on every page (`<twig:c975LUi:AiSearch:Dialog/>`), opened by anything marked `data-ai-search-open` - the magnifier `<twig:c975LUi:AiSearch:Trigger [class="..."]/>`, which SiteBundle's navbar carries - or by Ctrl/Cmd+K. Both write nothing while the search is off. The block stays for a page that wants the search in its content, with a title and suggestions of its own. **A page answering its own questions** hands the dialog its route instead: its controller calls `new AiSearchScope($url, $placeholder, $suggestions)->applyTo($request)` (`Model\AiSearchScope`), and on that page Ctrl/Cmd+K and the magnifier ask `$url`, drawn even while the site search is off - a lab answering from its own steps, a book from its chapters. The route answers in the shape below (`{answer, sources: [{url, title}], found, cards}`) and keeps its own guards: `SameOriginRequest::isSameOriginJson()`, its access rules and a limiter of its own. `ai_search_scope()` reads it in a template. Whether the index holds anything is asked several times per page (the trigger in the navbar, the one in the footer, the dialog), so `AiSearchChunkRepository::currentVersion()` is read once per request and kept in the cache with no expiry, an empty string standing for "never indexed"; `replaceAll()` deletes it once a new index is swapped in, so a page costs no query on the index table.

**A source can be drawn as a card** by the bundle owning it: implement `Contract\AiSearchCardProviderInterface` (auto-discovered, no tag) and return, for the urls you own, the html of your own card - ShopBundle draws a product with its price and its basket button. `AiSearchController` renders them on each answer, never stores them (price and stock are read when the answer is), and takes those urls out of the plain links. The front injects that html as is - it comes from the site's own templates - then dispatches `c975l:content-loaded`, on which `controllers.js` registers the lazy controllers the cards carry.

`c975l:ui:ai-search:index` purges the questions past their retention whatever the state, then does step 1, scheduled nightly by `UiMaintenanceTaskProvider` once the sitemaps are written - indexing nothing on a site whose search isn't configured. Run it once by hand after filling in the entries below: the block only draws its field once the index holds something.

| Config slug | Purpose |
| --- | --- |
| `ui-ai-assistant-site-provider` | `anthropic`, `openai` or `euria` |
| `ui-ai-assistant-site-api-key` (sensitive) | The site's own key, billed to whoever owns it |
| `ui-ai-assistant-site-base-uri` | **Required**, same shape as the rephrase's |
| `ui-ai-assistant-site-model` | **Required**, no model hardcoded |
| `ui-ai-assistant-site-retention-days` | Days a question nobody asked again is kept, 90 when empty or not positive |
| `ui-ai-assistant-site-label` | The assistant's name on the badge, always followed by the `(AI)` mention; `Donovan` when empty - a client's site names its own assistant |

**Nothing is shared between sites.** Each one indexes itself, holds its own passages and answers, and calls its provider directly with its own key - never through the shared dashboard backend. `AbstractAiProviderClient` is the one provider call the rephrase and the search share, each reading its own config prefix and counting its spend on its own `AiUsage` row (`feature`), so a failing search raises its own warning and never the rephrase's. Its protected `send()` also takes `$images`, base64 data URIs (`data:image/jpeg;base64,...`) read along with the prompt, for a site's own feature written around a model that sees: each provider receives them in the shape it expects, with a 60-second timeout instead of 20.

**The route** is `POST /ai-search` (`AiSearchController`): same-origin json only and no session (see `SameOriginRequest`), a question of 3 to 300 characters with the page's `locale`, answered `no-store, private`. Two limiters bound what a question can cost: `ui_ai_search` per caller (10 in 10 minutes) and `ui_ai_search_site` for the whole site (300 a day), the one a crowd of addresses can't walk through. Both are prepended by this bundle; a site expecting more traffic raises them in its own `framework.rate_limiter` config. The block tells the visitor the answer is written by an AI and that their question is kept.

### On cost and abuse

Every key is the consuming app's own, entered as `sensitive` config (encrypted at rest by ConfigBundle's `VaultEncryptor`) - this bundle has no billing relationship with any provider. An app centralizing the dashboard endpoint across several of its own sites (one shared backend, one shared token) is responsible for its own rate limiting on that backend - a leaked token can otherwise be called from anywhere, same as any bearer-token API.

---

## Translating a block's content

Only on a site declaring several languages (`framework.enabled_locales`, see ConfigBundle) - everywhere else none of this runs, no row is written and nothing changes.

`Entity\Translation` (`site_translation`) holds **one field of one thing said in one other language**, keyed by `ownerType`/`ownerId`/`field`/`locale`. It names its owner (`ui_block`) rather than pointing at it, like `Favorite` and `Rating` before it - so there's no foreign key and no mapping on `Block`, and `TranslationPurgeListener` is what takes a block's rows away with the block. The **default language is never stored**: it stays in `Block::$data` and plays the part of the msgid, so a single-language site holds not one row here and a block gains a language without gaining a column.

`Service\ContentTranslator` is the one service reading and writing them, for a page's own fields as much as a block's. `BlockExtension` lays what it returns *over* the stored data rather than in its place, so a field nobody translated keeps the text it was written in and the block templates never hear about any of this. A block's whole tree is read ahead in one query, and `Blocks:Blocks` announces its whole run through `defer_block_translations()`, so the first block missing the cache reads the run's translations at once and a fully cached run reads none.

**The language screen** is `BlockType` given a `translation_locale`: the same fields, rendered unmapped, filled with what that language says - or the source text between brackets where it says nothing yet - and narrowed to the kind's own `translatable` list. The kind is locked on the one the block holds and the entrance animation left out, neither saying anything a language could change and both applying to every language at once. A container's slots inherit the language; the media rows themselves aren't rendered, only the texts hanging from them (see below).

What such a form writes is **staged rather than stored**: a form's POST_SUBMIT fires before the root form is validated, so `ContentTranslator::stage()` keeps it until `TranslationWriteListener` writes it on the flush that saves the block - a refused submission never reaching one. A field handed back still holding the bracketed source is stored as nothing, compared on its words so a rich text editor's re-serialisation doesn't slip it through.

**A media's own texts are translated too**, under the `ui_media` owner rather than the block's: the caption under a picture, the title and the text of a portfolio card, the alternative a screen reader announces. They live on the `Media` row and not in `Block::$data`, so the block hanging them cannot translate them for it - `Service\MediaTranslator` is what reads and writes them, on the same `Translation` table and the same staging. Its link target, its credits and its dimensions are the same in every language, and are never offered.

**An image or a video can have a file per language too**, for a picture carrying words of its own (a screenshot, a banner) or a spoken film. A video, MP4 or WebM, takes one of its own type alone (`MediaTranslator::fileMimeTypes()`), the player announcing the type of the original; its poster is an image, translated on its own. The language screen offers it an upload and, once one is there, a box to go back to the original. `MediaTranslator::stageFile()` names the file after the media's own with the language and a hash of its content added (`block-hero-12-ab-en-1a2b3c4d.webp`), beside it, so a replaced file gets a new URL no cache still holds, and stages the path as a `filename` translation. `Listener\MediaTranslationFileListener` writes the file once the flush saving the block goes through, and deletes it with the media, when the media is given a new picture, or when another one replaces it, unless another media still shows it (a duplicated page carries the path). `Media::getFilename()` reads the overlay, so `vich_uploader_asset()` serves the right file with no template change. The Sync export carries these files in its archive (`translatedFiles`), leaving out the path of a file gone from the disk, and the import puts them back where their translation says, only under a name `MediaTranslator::isTranslatedFilePath()` recognises - an image or a video named after the media's own, with a language and a hash - and never outside `public/`: an archive naming anything else writes nothing and stores no path.

**A video can be another video in a language.** A `video_iframe` translates its `src`: a language given a link of its own plays that video, and its poster follows - `VideoPosterImporter::importTranslated()`, called from the language screen and from `ui_block_translate`, copies that video's still as the poster's file in that language (see above), only when the link changes and never over a file uploaded by hand in the same submission; a language set back on the source link loses its still. The screen offers a link as it is rather than between brackets, a url field refusing it so (`ContentTranslator::prompt()`), the link sent back unchanged storing nothing, and `c975l:translate:content` leaves links out (`ContentTranslator::isLink()`, a web link only, protocol-relative too); `ui_block_translate` refuses anything but a web link for a word whose source is one. The link is stored as typed, `VideoIframe.html.twig` giving it the nocookie address when the block asks for one.

On the language screen each media the block hangs gets a sub-form of its own (`Form\MediaTranslationType`, one per row rather than a collection, since nothing is added or removed there), carrying `data-media-translation` for a guided step to point at. A screen offering it elsewhere hands what it sent to `MediaTranslator::stageSubmitted()`, texts and file at once; a share image's field passes `og_image: true`, accepting only JPEG, PNG or WebP under 2 MB (`MediaTranslationType::OG_IMAGE_MIME_TYPES`), since that file is never converted. A media saying nothing in any of the three is left off the screen, unless it is an image or a video, which can still be given a file of its own. On the front, `MediaTranslator::apply()` lays what the language says over the row through `Media::setTranslated()` - unmapped, read by the getters alone, so the twenty-odd templates saying `media.label` never hear about any of this, and Doctrine's changeset never writes the overlay back. A page reads its blocks, their slots and all their medias in two queries.

**A bundle's own entities are translated through `Service\AbstractRowTranslator`.** The entity implements `Contract\TranslatedRowInterface` (`getId()`, `setTranslated()`, `getUntranslated()`), and the bundle's translator extends the base with two methods: `owner()`, the owner type its translations are stored under, and `fields()`, the translatable fields, the first one being the name that makes the row exist in a language. Reading ahead, laying the language over a listing (`apply()`), the language screen's values (`promptValues()`) and staging (`stage()`) come with it. Deleting the translations with the row stays the bundle's own listener.

**A block's own links follow the language being read.** A card's target, a call to action, a word linked inside a rich text, a portfolio card's own url: the html a block renders is offered to `Registry\InternalLinkLocalizerRegistry`, which chains the registered `Contract\InternalLinkLocalizerInterface` - each bundle rewriting the paths it owns and giving everything else back untouched. Offered the rendered html rather than the keys named "url", a link being as often a word inside a rich text as a field of its own, and outside the render cache like the nonce: where a link leads depends on what another page says in that language and on the url the visitor asked for, neither of which a block's entry is keyed or tagged on. A site with none registered - one declaring a single language, above all - leaves every link exactly as it was stored.

```php
use c975L\UiBundle\Contract\InternalLinkLocalizerInterface;

class PageLinkLocalizer implements InternalLinkLocalizerInterface
{
    // Auto-discovered, no tag to write (see ProviderPass)
    public function localize(string $value): string
    {
        // "/pages/nos-ateliers" read in English becomes "/en/pages/nos-ateliers"; anything this bundle doesn't recognise comes back as it came
    }
}
```

The registry is chained rather than first-wins, a rich text holding links of several bundles at once. A link a template *generates* for a route of its own is ConfigBundle's `localized_path()`, see its readme.

**The whole site can be translated in one go**: `php bin/console c975l:translate:content --locale=en` writes every text still missing in that language through the back office's own AI key (Donovan's `AiRephraseClient`), one field per call and stored as it goes, so an interrupted run resumes where it stopped. A text reading the same in every language (no letter, as `✓` or `12 €`, or a domain name such as `run.as`) is kept without a call, and a table row's ` | `-separated cells are asked for one by one. `--dry-run` lists what is left without calling anything, `--force` translates again what is already written, `--owner=site_page` keeps one kind of text alone, `--limit` and `--pause` pace a provider selling its api by the minute. What it translates is handed over by each bundle through `Contract\TranslatableTextProviderInterface` (auto-discovered): this bundle hands the form fields and the labels of their links (`FormTextProvider`), SiteBundle its pages, menus and collection items, ConfigBundle the settings written in words (`ConfigTranslator`), a set of blocks being read by `Service\BlockTextCollector`. Only what the site itself says belongs there - a book or a product is written in its own language and keeps it.

The render cache is already keyed by locale, and `BlockCacheInvalidationListener` watches `Translation` too - a row of another table otherwise touching no block, whose render in that language would go on being served as it stands. A media's translation names the media rather than the block, so the listener reads the media back to find the block whose entry went stale; `TranslationPurgeListener` takes a media's rows away with the media, orphan-removed from its block's collection the same way a form field is.

---

## Block render cache

`BlockExtension::renderBlock()` (called by the `render_block()` Twig function, itself used by the `<twig:c975LUi:Blocks:Block>` component) caches each block's rendered HTML in `cache.app` (via `TagAwareCacheInterface`), keyed by `block_render_{id}_{locale}` with an infinite TTL - no re-render, no DB round trip for the block's own data, on every subsequent hit across every visitor. `BlockCacheInvalidationListener` (`src/Listener/`) invalidates it automatically: it listens to `postUpdate`/`preRemove` on both `Block` and `Media` (an image/audio/video swap doesn't touch the parent `Block`'s own fields, so it has to be watched too) and calls `$cache->invalidateTags(['block_{id}'])`. This fires for *any* origin - EasyAdmin, an importer, another bundle - since it's a Doctrine listener on the entity class itself, not tied to a specific controller.

Locale is part of the cache key because a kind's template can render different content per `app.request.locale` even though `Block::$data` didn't change (e.g. `legal_model`, which includes a different legal-text template per locale).

The key carries **no template version**, so a release that only changes a Twig template invalidates nothing on its own — every page would keep serving the markup built by the previous release. `BlockCacheClearer` (`src/Service/`) covers that: it implements Symfony's `CacheClearerInterface`, so `bin/console cache:clear` invalidates the whole `blocks_all` tag. Any deployment already running `cache:clear` therefore picks up template changes with no step of its own, and nothing needs to be repeated in each site's deploy script. The dashboard's own "clear cache" shortcut (`BlockShortcutController`) stays available for clearing it by hand between deployments.

**Set `cacheable: false` on a kind whenever its rendered output isn't a pure function of `(Block::$id, Block::$data, locale)`** - i.e. whenever caching it under its own block id could serve stale or wrong-visitor content:

- **Embeds a per-request form** (CSRF token, session state): `ContactFormBundle`'s `contact_form` is the current example. A cached form would hand every visitor the same CSRF token.
- **Reads another Block's data**: SocialBundle's `social_links_display` is a data-less "pointer" kind that always renders the site-wide `social_links` singleton found via `BlockRepository::findOneByKind()`. Caching it under *its own* id would never see updates to the singleton it points at.
- **Queries unrelated entities live**: BookBundle's `book_series`/`book_books`/`book_to_be_published`/`book_serie_strips` list `Book`/`Serie`/`Strip` records via `BookBlockExtension`'s Twig functions - entities `BlockCacheInvalidationListener` doesn't watch, so a newly published book wouldn't ever invalidate the cache.

When in doubt, default to `cacheable: false`: the cost is one avoidable render per hit, not a correctness bug.

### Keeping a kind cacheable despite reading outside data

A kind that reads live data `BlockCacheInvalidationListener` doesn't watch would normally have to fall back to `cacheable: false` (see above) - implement `BlockCacheTagProviderInterface` instead (auto-discovered the same way as `BlockFixtureProviderInterface`, no tag needed) to keep it cacheable while adding your own extra cache tag(s) on top of the default `block_{id}`/`blocks_all` ones, then invalidate that tag yourself wherever the outside data actually changes:

```php
use c975L\UiBundle\Contract\BlockCacheTagProviderInterface;
use c975L\UiBundle\Entity\Block;

class ArticlesSliderCacheTagProvider implements BlockCacheTagProviderInterface
{
    public function getCacheTagResolvers(): array
    {
        return [
            'articles_slider' => fn (Block $block): array => ['articles_slider_' . $block->getData()['pageId']],
        ];
    }
}
```

SiteBundle's own `ArticlesSliderCacheTagProvider` is a real example: `articles_slider` resolves another `Page`'s own `article` blocks live at render time, so its listener tags the render with `articles_slider_{pageId}` and invalidates that tag whenever one of that page's articles changes.

A resolver may also return **`null`**, which means "don't cache *this* block at all". `cacheable` is declared once per kind, while the answer sometimes belongs to the instance: `CollectionBlockCacheTagProvider` returns null for a `collection` whose source declared no cache tag, for one configured with a `detailPage`, and for one drawing its items at random. The veto propagates upwards - a container holding such a block as one of its slots isn't cached either, since its own html would hold that block's.

### Containers, and how their tags are built

`BlockCacheTagResolver` is what composes the whole decision: the kind's `cacheable`, the per-kind resolver above (tags, or the veto), and - for a `container: true` kind - a walk through its slots, whose rendered html its entry holds verbatim. Each slot contributes its own `block_{id}` plus whatever its kind added, recursively for a nested container; any slot that can't be cached (an uncacheable kind, an instance veto, a row not flushed yet and therefore without an id) takes the container down with it.

The other half is in `BlockCacheInvalidationListener`, which walks the other way: a changed block invalidates its own `block_{id}` **and** every container above it (`Block::$parentBlock`, falling back to the unit-of-work snapshot when the PHP-side relation was already nulled by `Block::removeSlot()`). Adding a slot is what makes that necessary rather than merely tidy - the new row's id was never a tag of its container's entry, so nothing else would ever reach it.

### An owner's whole run as one entry

`render_block()` keeps one entry per block, which still leaves a page reading its blocks, their medias and their slots before the first hit. **`render_owned_blocks(owner)`** (`Twig\OwnedBlocksExtension`) keeps the whole run of an owner — a page, a product sheet, any `HasBlocksInterface` — as a single entry, keyed on the owner and the locale:

```twig
{{ render_owned_blocks(product) }}
```

It renders exactly what `<twig:c975LUi:Blocks:Blocks blocks="{{ product.blocks }}"/>` renders (`components/Blocks/_owned.html.twig`), so a hit reads nothing but the owner's own row. The entry is tagged with every block's `block_{id}` and whatever its kind adds, `blocks_all`, and the owner's own tag, `OwnedBlocksExtension::ownerTag()` (`owned_blocks_<short class name>_<id>`, so any owner has one without declaring it):

- **A block edited in place** reaches the entry through its own `block_{id}`, as it reaches its own entry.
- **A block added, removed or moved** only writes the join table, which neither the owner nor the `Block` reports. `Listener\OwnedBlocksCacheListener` reads it off the unit of work — the owner's blocks collection scheduled for update is the one trace of it — and empties the owner's tag once the flush is written; the owner itself saved empties it too.
- **One block refusing the cache** — an uncacheable kind, an instance veto (a form and its CSRF token) — stores nothing for the run, which then falls back on `render_block()`'s own entries, block by block.
- **Rendered live** for an editor (`site-role-editor`), whose run carries the edit overlay and its urls, while `BlockRenderContext` has the cache disabled, and outside any request — the same cases a single block stores nothing for.

On a miss, `BlockRepository::preloadTree()` reads the run with its medias, then its slots level by level, in one query per level rather than one per block. `BlockExtension::renderNested()` opens the render as one more level, so each block hands back raw html fit to be stored, and lays the CSP nonce and the localized links on the run once, on the hit as on the miss.

### An app's own fragments

Twig's `{% cache %}` (`twig/cache-extra`) writes into the `twig.cache` pool `twig/extra-bundle` declares, which would never hear any of the tags this bundle and its satellites empty in `cache.app.taggable`. `DependencyInjection\Compiler\TwigCachePoolPass` removes that pool and aliases `twig.cache` to `cache.app.taggable`, so **one invalidation reaches the blocks and an app's fragments alike**: tag a fragment with the tag the entity behind it already empties, and there is no listener of your own to write.

```twig
{% cache 'book_card_' ~ book.id ~ '_' ~ app.request.locale tags(['book_books']) %}
    <twig:Book:Card book="{{ book }}"/>
{% endcache %}
```

The tags worth knowing: a source's `cacheTags` (see [Letting a source be cached](#letting-a-source-be-cached)), `ui_rating_cache_tag()` / `ui_rating_type_cache_tag()` for an average (see [Visitor ratings](#visitor-ratings)), ConfigBundle's `url_metadata` for what `url_metadata()` prints, and `blocks_all` for a fragment that has to go on a release too.

### Emptying a cache of your own along with the blocks

The dashboard's **"Clear the render cache"** tile, a legal model being customized, and every `bin/console cache:clear` all funnel through `BlockCacheInvalidator::invalidateAll()`. An app or a satellite bundle plugs its own caches into that one gesture by implementing `CacheInvalidatorInterface` — auto-discovered like every other provider here, no tag needed:

```php
use c975L\UiBundle\Contract\CacheInvalidatorInterface;

class SheetCacheInvalidator implements CacheInvalidatorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function invalidate(): void
    {
        $this->entityManager->getConfiguration()->getResultCache()?->clear();
    }
}
```

What belongs here is any cache holding rendered output or query results whose key carries **no version of the code that produced it** — a Doctrine result cache on the lists an index shows, a pool of your own. Those go stale on a release that changed nothing in the database, which is exactly what the tile and `cache:clear` exist to settle. Per-entity invalidation is a different job and stays where it belongs, on the Doctrine events.

A Twig `{% cache %}` fragment needs no invalidator: `twig.cache` **is** `cache.app.taggable` (see [An app's own fragments](#an-apps-own-fragments) below), so a fragment tagged `blocks_all` (`BlockCacheInvalidator::CACHE_TAG_ALL`) is emptied by the tile and by `cache:clear` with the blocks. Never `clear()` that pool from an invalidator — it would empty every entry of the application, not the fragments alone.

The blocks are emptied first, so the tile does what it is named after even if a satellite's invalidator throws; the failures are collected and raised once every invalidator has had its turn. An implementation must not reach back into `BlockCacheInvalidator`, which is the service calling it.

### Skipping the cache for a whole render

`BlockRenderContext` is a request-scoped flag: call `disableCache()` and nothing rendered afterwards is read from, or written to, the cache. SiteBundle's `PageController::preview()` arms it - an editor's preview has to show what was just saved, and its own html is not the public one (a `collection` block there builds its items' links against the preview route, which would otherwise be served to every later visitor).

---

## Legal models

Pre-built legal templates are available for **France**, in French (`fr`), the language they are written in, and
translated into Danish, Dutch, English, Finnish, German, Italian, Norwegian, Polish, Portuguese, Spanish and Swedish.
A translated model opens on a notice saying that the French version prevails, on a site offering French (page, PDF and
e-mail attachments alike).
They live here rather than in SiteBundle so a site running Ui with a satellite bundle (shop, book…) and no page
management at all still has its terms of sales and its privacy policy.
Templates live under `templates/models/{country}/{model}.{locale}.html.twig` — the country is a directory,
the locale a filename suffix:

| Model | Path |
| --- | --- |
| Cookies policy | `@c975LUi/models/france/cookies.{locale}.html.twig` |
| Copyright | `@c975LUi/models/france/copyright.{locale}.html.twig` |
| Data security | `@c975LUi/models/france/data-security.{locale}.html.twig` |
| Legal notice | `@c975LUi/models/france/legal-notice.{locale}.html.twig` |
| Photographs licence | `@c975LUi/models/france/photo-licence.{locale}.html.twig` |
| Privacy policy | `@c975LUi/models/france/privacy-policy.{locale}.html.twig` |
| Terms of sales | `@c975LUi/models/france/terms-of-sales.{locale}.html.twig` |
| Terms of use | `@c975LUi/models/france/terms-of-use.{locale}.html.twig` |

They pull the site's own data from ConfigBundle as they render, and a few sections only appear once the
matching config value is filled in — `site-owner` adds the "Owner" one. The services some features hand data to
are each described by their own paragraph in `templates/models/france/providers/` (`captcha-<slug>` in the privacy
policy, `analytics-<slug>` in the cookies policy), included only for the provider in use, a generic one naming any
provider shipping none. The terms of sales also include PurchaseCreditsBundle's credits section and
PaymentBundle's in-app purchases section, each only when that bundle is installed and ships it. Anything the site has to say beyond the model is written as an **added
section**, on the legal models screen where the rest of the document is written: it belongs to the model rather
than to the site, and it is translated, which a config entry is not.

One config works the other way round: **`site-has-accounts`** (bool, `true` by default, *legal* group) drops
the privacy policy's account, password and login-identifier passages on a site holding no accounts — a document
describing processing that does not exist is worse than a shorter one. It is a setting rather than a check on a
route or a form, none of which would answer: the login page exists everywhere for the administrator, the
register form is seeded everywhere by `c975l:user:create`, and accounts outlive a closed registration. Only the
`User` entity would really answer, and it lives in the site's own scaffold, out of a bundle's reach.

The privacy policy also describes the sign-in by fingerprint or face (`data-legal-id="passkeys"`) as soon as
`login-passkeys` is on, and says nothing of it otherwise.

**The data security page only states what is seen in place.** Its sections on https, the content policy, the backups,
their offsite copy and the independent scan each appear when `security_measure()` (ConfigBundle) finds them in the last
health checks, and the passwords one with `site-has-accounts`. The grade, date and report of the last Mozilla Observatory
scan come as the `observatory-grade`, `observatory-date` and `observatory-report` placeholders, a dash standing for a
scan that never ran. **One section rests on the way you work and not on a check**: "Updates" says that the software is
compared to the published flaws before each release, which is true when `composer audit --locked` blocks your
deployments. Hide it on the legal models screen otherwise. The privacy policy links to the page once it is public.

A rendered model is cached like any block, so `LegalPlaceholderCacheListener` drops it whenever an entry it reads changes: the placeholders, `site-has-accounts`, `site-url`, the site search entries, and every entry of the connectors the policies name (`captcha-*`, `analytics-*`, `age-verification-*`, `ui-map-*`, `login-*`). The data security page also carries the health checks' own tag, and is written again when one is recorded. The legal notice lists the public legal pages only (`site_legal_pages()` filtered on `membersOnly`), whoever renders it first.

**Feel free to contribute translations or add templates for other countries.**

### Rendering a model

The normal way is the `legal_model` block: pick a model and, optionally, a "latest update" date from the
back-office. SiteBundle's `c975l:site:pages:import-defaults` already creates one such page per model, on a site running it. The block renders the model for the *current request locale*, so a page
served in `en` picks `legal-notice.en.html.twig` on its own — no per-locale page needed.

The five models that carry a date (legal notice, privacy policy, data security, terms of sales, terms of use) display the
**later** of two values: the model's own revision date, hardcoded at the top of the template, and the
`latestUpdate` set on the block. A model revised upstream therefore can never display a date older than its
own content. The cookies policy and the copyright notice display no date at all.

To render a model with no block anywhere — an app holding no page management, or one serving its terms of
sales from its own controller — `legal_model_html()` renders the same finished document, `%config%` markers
resolved and all:

```twig
{{ legal_model_html('france/terms-of-sales', '2026-01-01') }}
```

Its third and fourth arguments are the customization delta and the locale, both optional: passing none renders
the bundle's own text in the request's locale. There is no customization screen behind that call - a delta
handed to it is the caller's own.

The plain `{% include %}` works too, for a page wanting the template and nothing else, without the notice a
translated model opens on:

```twig
{% extends 'layout.html.twig' %}

{% trans_default_domain 'ui' %}
{% set title = 'label.terms_of_sales'|trans %}

{% block content %}
    {% include '@c975LUi/models/france/terms-of-sales.fr.html.twig' with {latestUpdate: '2026-01-01'} %}
{% endblock %}
```

Always pass `latestUpdate` there, even as `null` — the five dated models read it unguarded, so omitting it
entirely throws under `strict_variables`. Passing `null` falls back on the model's own revision date.

The models are plain markup, with no Twig `{% block %}` of their own: there is nothing to `{% embed %}`. To
rework a model wholesale as a developer, override the template in the app
(`templates/bundles/c975LUiBundle/models/france/…`) — Symfony's usual bundle template override. To let the
site's own owner adjust it from the back-office, see below.

### Customizing a model, unit by unit

**Management → Legal models** (in the sidebar's collapsed "Advanced" submenu) lists every `legal_model` block
of the site and opens a screen where the site's owner can, section by section:

- **hide** a section that doesn't apply (a showcase site with no terms of sales),
- **rewrite** its wording, and retitle it,
- **move** it, by dragging its card,
- **add** sections of their own, at the top level or nested under one of the model's, and remove them again.

An agent does the same through the MCP tools `ui_legal_models`, `ui_legal_model_get` and `ui_legal_model_customize` (`Mcp\LegalModelTools`), which can also place a top-level section of the site's own ahead of the model's (a negative `positions` entry, kept when the screen is saved again) - an "About us" naming who "we" are, as some platforms reviewing an app ask the terms to open with.

Its first column says where each document sits, which only the bundle owning the block can tell: implement
`BlockLocationProviderInterface` (SiteBundle does, for its pages) and the column fills in, along with the
public url the drift check below tests. Nothing implementing it means a screen listing the documents with no
location, which is exactly what an app with no page management gets.

The screen shows the bundle's own text, editable in place - not empty "override me" fields. Each card has a
"back to the bundle's text" button, which is also how a section is put back on the updatable path. Reordering
reuses the same drag and drop as the block collections (`ea-sortable`), scoped per level: a sub-section is
dragged inside its own section and never climbs out of it.

The screen is also reachable from the page itself: browsing a legal page while logged in as `site-role-editor`,
UiBundle's hover **Edit** button — which points at the block's row in the Page form for any other block — opens
this screen instead (`LegalModelEditUrl`, called by whichever bundle owns the block - SiteBundle's `SiteBlockEditUrlProvider` for a Page), and hovering one section of the document rather than the
document as a whole lands straight on that section's own card (`focusUnit`, read by the `legal-model`
controller). The per-section URLs are built client-side by the `legal-model-edit` controller, from the one URL
the block's wrapper carries: a rendered `legal_model` block is cached and served to every visitor alike, so no
editor-only URL is ever rendered into it.

What makes this different from copying the model into the page: **only what was explicitly changed is
stored**. What comes back from the editor is compared against the bundle's own wording, so opening the screen
and saving it untouched stores nothing at all. The comparison ignores the `class`/`style` attributes, because
Trix re-serializes whatever it is handed and drops them - taking that for a rewrite would freeze every section
of the document on its first save. The delta lives in the block's `data` under `customization`, keyed by the `data-legal-id` each
`<section>` and `<h3>` of the templates carries — identifiers slugified from the English headings, so they
mean the same thing in every locale and a delta survives a locale switch. Everything untouched keeps
being rendered from the bundle's own template, which means **it keeps arriving with every `composer update`**.
A block with no delta at all skips the DOM pass entirely and renders exactly what it rendered before this
existed — nothing to migrate, on any existing site.

**Wording is per language, structure is not.** The screen shows the back-office's language - switch it to
write another one. Hiding and moving a section apply in every language; a rewrite is stored under
`customization.overrides.{locale}.{id}`, and an added section keeps one `title` and one `content` per locale
(`{"fr": …, "en": …}`), shown in the French one where a language has none yet rather than dropped. Saving a
language whose added section was shown that fallback text untouched stores no translation for it. A delta
written before v1.72.0 is read as it was meant: an override under the `baseLocale` it carries, an added section's
plain text as French (`LegalModelRenderer::forLocale()`, the one place either is read).

The granularity is the `<section>` and, inside it, the `<h3>`: a section's own body is what sits between its
heading and its first sub-section, so rewriting a section leaves its sub-sections alone, and vice versa.

### `%config%` markers

The models read the site's own data through `legal_var()` rather than `config()`: `site-name`, `site-owner`,
`site-address`, `site-director`, `site-director-location`, `site-contact-email`, `site-contact-phone`,
`site-security-email` (`site-contact-email` while it is empty), `site-producer`, `site-hosting-provider`, `site-dpo`
and `site-consumer-mediator` - all twelve declared by
ConfigBundle, so they are there whatever else the site installs. The last one is the consumer mediator a seller
must name (L612-1 of the French consumer code): the terms of sale state it in their disputes clause, and point to
the ministry's list of mediators as long as it is empty. It resolves on the spot, so a model rendered any way at all — a
`legal_model` block, or the plain `{% include %}` shown above — reads as finished text, with nothing to
post-process. On a site read in several languages, the ones written in sentences (`site-owner`, `site-producer`,
`site-hosting-provider`, `site-consumer-mediator`, see ConfigBundle's `ConfigTranslator::TRANSLATABLE`) are read in
the language of the document being drawn, as written on that setting's language screen, the typed value otherwise.

The customization screen is the one place that sees them as `%site-name%` markers instead, and what the client
writes there is stored carrying those markers. `LegalModelRenderer` substitutes whatever is left over the
finished document.

That's what keeps a rewritten section alive: a client who retypes the liability clause can still write
`%site-name%` in it, and renaming the site later still updates their text. Only the slugs of `LegalModelPlaceholders::VARS` substitute;
anything else stays inert text, so no back-office field can read a config value the models never showed. The
markers are listed on the customization screen itself.

Note that a `legal_model` block is cached per (block, locale) like any other. Saving the customization flushes
it, and so does changing a ConfigBundle value the models read (`LegalPlaceholderCacheListener`, see above).

### When the bundle reworks a text you had rewritten

Each override stores a fingerprint of the bundle wording it replaced. When a later release rewords that same
passage, the `legal_model` health check provider reports it on ConfigBundle's **Health check** page — as an
`ok` row, never a warning: it feeds neither the dashboard alerts nor the digest email. The customization
screen then shows the new wording next to the section, and nothing else happens. Merging two versions of a
legal text is not something a bundle gets to decide: the page is the site owner's responsibility, and the
update is offered, never applied.

A site that never customized anything reports nothing at all — it simply keeps receiving the updates. Each row carries an advice line (`LegalModelDriftHealthCheckAdviceProvider`) saying that much: the decision is the reader's, and a row left alone stays as it is.

---

## Generic Twig filters and functions

Eleven general-purpose helpers, none of them tied to blocks or media - they live here rather than in SiteBundle (where they started) so an app running on ConfigBundle + UiBundle alone still has them.

| Helper | Role |
| --- | --- |
| `\|nl2br` | Overrides Twig's native filter to emit `<br>` rather than its XHTML `<br />`, which the W3C validator flags. Keeps the native `pre_escape`, so `{{ value\|nl2br }}` still escapes its input and only an explicit `{{ value\|raw\|nl2br }}` passes markup through |
| `\|linkify` | Turns bare `http(s)://` URLs in a plain string into real `<a target="_blank" rel="noopener noreferrer">` links. Splits the raw string first and escapes each part separately, so a quote right after a URL still stops the match; trailing sentence punctuation stays out of the href |
| `\|absolute_urls(baseUrl)` | Rewrites the root-relative `src` and `href` of a rendered email against the site's own address. A mailbox has no page to resolve `/medias/…` against, so a single-slash path is a broken picture and a dead link the moment the message leaves. Applied to the whole layout rather than template by template - `//host/…` and `data-src` are left alone, and an empty address leaves the html untouched |
| `route_exists(name)` | Whether a route of that name is declared - what a shared template needs before linking to a route only some installs declare |
| `template_exists(path)` | Whether `templates/<path>` exists in the app, for an override a bundle offers but doesn't ship |
| `asset_exists(path)` | Whether `public/<path>` or `assets/<path>` exists, same idea for an optional image/stylesheet |
| `\|language_name` | A language named in its own words the way a menu entry or a tab names it - `'es'\|language_name` gives "Español". Twig's own `locale_name` gives what Intl holds ("español", lowercase, which is how the word reads inside a sentence and reads as a mistake standing alone on a tab); only the first letter is touched, so "English" is untouched and a script without case comes back as it came |
| `json_ld(graph)` | The `<script type="application/ld+json">` payload of a graph assembled in Twig, encoded the one way every bundle's structured data is (`Service\JsonLdBuilder::encode()`: a typed `</script>` can't close the tag, a stray byte can't empty the graph), empty when there is nothing to publish |
| `breadcrumb_json_ld(trail)` | The same, for a `BreadcrumbList` built from `{name, url}` levels, the page's own last - nothing for a trail of one level. `JsonLdBuilder::itemList()` builds a listing's `ItemList` the same way, from PHP |
| `\|json_ld_text` | One line of plain text out of a rich field, as a graph carries it |
| `ui_can_hold_flash()` | Whether this visitor can hold a flash at all - reading `app.flashes` starts the session and carries no guard of its own, so a template printing flashes wraps that reading in this one (the bundle's own `layout.html.twig` and `Form` component do) |

## Reusable Twig components

Block templates are thin adapters around a set of Symfony UX Twig components living in `templates/components/`, callable directly in your own templates as `<twig:c975LUi:Group:Name .../>`.

| Component | Purpose |
| --- | --- |
| `<twig:c975LUi:Alert:AgeWarning>` | The sentence going with an age restriction, from `site-age-warning`. Takes the `age` the item declares and the `locale` it is read in, a book sheet rendering in the book's own rather than in the visitor's. **Carries its own guard**: an item declaring no age, and a site leaving that setting empty, render nothing, so a calling template needs no `if` of its own. Called with no `age` at all, it reads the setting as it always did |
| `<twig:c975LUi:AgeGate>` | What only an adult may see, held behind an age verification: takes the `age` the item declares and renders its content as is for an item under 18, on a site with no provider in use, and for a visitor already verified - the gate in its place otherwise, never next to it. **Never inside a cached fragment** (see [Age verification](#age-verification)) |
| `<twig:c975LUi:Alert:Alert>` | Alert box marked by a colored left edge (`--alert-{type}-accent`), its type named above the text by a small uppercase word (`--alert-{type}-label`, keys `label.alert_{type}` of the `ui` domain); `label="false"` drops the word |
| `<twig:c975LUi:Article:Article>` | Single article (title/content/media) |
| `<twig:c975LUi:Article:Articles>` | Loops `Article` over a collection |
| `<twig:c975LUi:Audio:Audio>` | HTML5 audio player, `sticky="true"` making it a bar resting against the bottom of the screen |
| `<twig:c975LUi:Blocks:Block>` | Renders one `Block` entity via its registered kind template |
| `<twig:c975LUi:Blocks:Blocks>` | Loops `Block` over a collection, auto-wraps consecutive `card` blocks in a `.cards` flex row |
| `<twig:c975LUi:Blocks:Thumb>` | The silhouette of a block kind, drawn in CSS - what the back-office picker shows, for a page listing kinds outside it |
| `<twig:c975LUi:Button:Button>` | Styled button/link |
| `<twig:c975LUi:Card:Card>` | Bootstrap card |
| `<twig:c975LUi:Card:Cards>` | Loops `Card` over an externally-supplied collection (no `Block` involved) |
| `<twig:c975LUi:Collection:Grid>` | Section title, followed by a grid of already-rendered items (see the `collection` block below) |
| `<twig:c975LUi:Contact:Details>` | Contact details panel, publishing the same fields as a schema.org JSON-LD graph |
| `<twig:c975LUi:Cta:Band>` | Centered call-to-action panel (title/text/button) |
| `<twig:c975LUi:Expertise:Banner>` | Dark panel with text and a list of tags |
| `<twig:c975LUi:Dialog:Dialog>` | A native `<dialog>` (`id`, `title`, content as the body) opened by `<button type="button" commandfor="<id>" command="show-modal">`, with no script: focus kept inside, Escape and the cross close it. A dialog still open when Turbo leaves the page is closed (`controllers.js`), so the way back can open it again |
| `<twig:c975LUi:Facts:Facts>` | A few facts about one thing (`facts`: a list of `{label, value}`), each label above its value, a fact with an empty value left out |
| `<twig:c975LUi:Favorite:Button>` | The heart a visitor puts a thing aside with, repainted from their own browser |
| `<twig:c975LUi:Feature:Bar>` | Row of short arguments (title + caption) |
| `<twig:c975LUi:Hero:Hero>` | Header banner with title, subtitle, optional CTA buttons and image or background video |
| `<twig:c975LUi:Image:Icon>` | Small icon image |
| `<twig:c975LUi:Image:Image>` | Responsive image |
| `<twig:c975LUi:Image:Link>` | Image wrapped in a link |
| `<twig:c975LUi:Image:Zoom>` | Image whose high resolution opens over the page, falling back on the shown file when the `-highres.webp` is missing on disk; `:highresExists="true"` skips that check for a file served by a route; `linkClass` adds a class to its link |
| `<twig:c975LUi:Portfolio:Grid>` | Grid of project cards sourced from a block's own medias |
| `<twig:c975LUi:Process:Steps>` | Section title followed by numbered steps |
| `<twig:c975LUi:Progress:Bar>` | Progress bar |
| `<twig:c975LUi:Progress:Rating>` | Score read as a row of stars |
| `<twig:c975LUi:Progress:Tracker>` | Segmented count of items obtained out of a total |
| `<twig:c975LUi:Search:Busy>` | The sign a live search gives while it is fetching, dropped inside the component whose field it watches |
| `<twig:c975LUi:Section:Cards>` | Section title followed by a stack of full Card blocks (`.cards` row) |
| `<twig:c975LUi:Section:Features>` | Section title followed by a grid of features (icon/title/text) |
| `<twig:c975LUi:Slider:Slider>` | Image/media slider, dispatching `slider:changed` (`detail.page` counted from 1) on every slide change; `zoom="true"` opens the clicked image over the page through `Image:Zoom`'s dialog. Its `slider` controller also drives markup of your own (`.slider-list > .slider-item`, `.slider-prev`/`.slider-next`, `.slider-dot`): in the freeflow layout, slides styled `scroll-snap-align: start` are brought to the row's left edge rather than centred, and "next" starts over once the last ones are in view - a row of several cards, as SocialBundle's `google_reviews` block lays it out. Such a carousel draws the same arrows, play/pause and dots with `include('@c975LUi/components/Slider/_controls.html.twig', {count: items|length, duration: duration}, with_context = false)` |
| `<twig:c975LUi:Text:Hook>` | Lead-in paragraph, set apart from the text it introduces |
| `<twig:c975LUi:Text:Readmore>` | Collapsible "read more" text block |
| `<twig:c975LUi:Text:Section>` | Text section with optional image |
| `<twig:c975LUi:Text:Toc>` | Summary of a page's anchors, sticky bar then column |
| `<twig:c975LUi:Video:Iframe>` | Embedded video iframe (YouTube etc.) |
| `<twig:c975LUi:Video:Video>` | HTML5 video player |

Props match the Twig variables used inside each template — see `templates/components/<Group>/<Name>.html.twig` for the exact list.

Whatever you nest inside a component is rendered from **that component's** context, props included: a prop the call leaves out is its own default taking the place of your variable of the same name, silently. So a block adapter nesting its data inside `<twig:c975LUi:Card:Card>` reads that data under a name of its own (`{% set blockContent = content|default('') %}`) rather than under `content`, which the card declares itself — otherwise the card comes out with nothing in it. `BlockAdapterNestedContextTest` locks that for every adapter in `templates/blocks/`.

Three filters go with them, all from `Twig\TrixExtension`: **`trix_inline`** drops Trix's block-level `<div>` wrappers where only phrasing content is allowed, joining the lines with `<br>`; **`plain_text`** reduces editor HTML to the text a caption, an `aria-label` or a `<meta>` can hold. `plain_text` decodes the entities `striptags` leaves behind — without that a `&amp;` reaches the page as `&amp;amp;`, Twig having escaped it a second time. `Image:Link` uses it for its fallback accessible name. **`excerpt(length = 160)`** cuts a plain text on a word boundary, the ellipsis counted in the length - the layout's `description` and `og:description` metas go through `plain_text|excerpt(160)`.

> **Maintenance note:** update this table whenever a component is added, renamed, or removed in `templates/components/`.

### Cards: a grid of teaser cards

Two independent ways to get a row of image + title + description + button cards, matching two
different sources:

**1. Entered by hand in EasyAdmin — several `card` blocks.** The `card` block kind carries its own
`vich_uploader`-managed image (`media_types: 'image/*'`, same mechanism as `article` — the media
belongs to that one block, no pairing with anything else) plus optional `url`/`target`/`buttonLabel`
fields. When a media and/or a `url` is set, `blocks/Card.html.twig` renders an image + button teaser
instead of the plain content box. There is no dedicated kind for **manually entered** cards: a
"collection of cards" editors fill in by hand is just several `card` blocks placed next to each other —
`<twig:c975LUi:Blocks:Blocks>` automatically wraps consecutive `card`-kind blocks in a `.cards` flex row
(see `templates/components/Blocks/Blocks.html.twig`), the same way several `article` blocks form a list
of articles. (For a grid pulled live from another bundle's own entities instead, see the `collection`
kind below.)

Both that adapter and the `collection` one wrap the tail of a card — its description and its button — in
a `.card-data`, and `sass/_cards.scss` pins that tail to the bottom of the card body. So a row of cards
carrying images of unequal heights and texts of unequal lengths still lines every button up on one line,
with nothing to set per card. It takes a four-rule chain, each link useless without the others: `.cards`
stretches the cards to a common height, `.card` is the column handing that height down, `.card-body`
takes what the header leaves (`flex: 1`), and `.card-data` sits at its bottom (`margin-top: auto`, its
1em of spacing written as padding since the margin is now the pinning). The column is put on the body
through `:has(> .card-data)` rather than on every body: a card whose body is free content stays in plain
block flow, where adjacent margins still collapse. `CardTailAlignmentTest` locks the four rules in the
compiled stylesheets.

**2. Any bundle calling `<twig:c975LUi:Card:Cards>` directly — no `Block` entity involved.** The
component doesn't know or care where `items` comes from; each entry must expose:

| Key | Required | Notes |
| --- | --- | --- |
| `id` | no | HTML `id` of the `.card` element |
| `title` | no | Card header |
| `description` | no | Plain text, shown under the image |
| `image` | no | Full URL or path resolvable by `asset()` |
| `url` | no | Link target for the image and the button |
| `target` | no | `''` (default, same window) or `_blank` |
| `buttonLabel` | no | Defaults to `url` when empty |

```twig
{# e.g. from BookBundle, mapping its own query result #}
<twig:c975LUi:Card:Cards items="{{ books|map(book => {
    id: 'book-' ~ book.slug,
    title: book.title,
    description: book.summary,
    image: book.coverUrl,
    url: path('book_show', {slug: book.slug}),
}) }}" />
```

### The stat card

`Card:Card` takes four more props — `src` (plus `alt`/`width`/`height`), `eyebrow`, `rating` and
`stats` — and any one of them opens its **stat variant**: a picture kept square, then a qualifying line,
a score read as a row of stars (`Progress:Rating`) and a two-column row of key figures, whatever is
nested coming after them. A card given none of the four is exactly the card it always was, so there is
no `variant` string to keep in step with the props.

```twig
<twig:c975LUi:Card:Card title="Nom" titleUrl="{{ path('character_show', {slug: character.slug}) }}"
    src="{{ character.image }}" eyebrow="Chaos" rating="{{ character.stars }}"
    stats="{{ [{label: 'Int.', value: 900}, {label: 'Chance', value: 40}] }}" />
```

Every prop the card reads is declared in its `{% props %}` block, so anything else a caller writes lands
in `attributes` and is rendered on the card's own element — `data-theme` first of all, which opens a
second color ambiance on that one card (see "Token defaults" below). `CardAttributesTest` locks it.

A `rating` of `0` is a real score — the field left empty is what means "not rated". The picture is
linked to the card's own `titleUrl` when it has one, so it is not a dead zone in the middle of a
clickable card.

The figures sit two per line and meet in the middle, the column being written on each cell by the
component — no selector can tell which column a cell falls in. One entry marked `wide: true` takes the
whole line and restarts the columns behind it, for a value spelled out in words that half a column
would break under its own label. A figure with no neighbour to share its line — the last one of an odd
count, or the one a `wide` entry follows — takes the line whole as well, rather than flushing right
against a neighbour it does not have and reading off-center under an otherwise centered card.

Passing `class="card--compact"` gives the same card at the width of a thumbnail (`--card-width-compact`,
read off the page measure so six line up where three do — see "The `.cards` row" above), with its title
stepped down to match — for what a
set of cards shows in the background, an accessory beside its bearer, where the full width would have
every item read as a subject of its own. `class="card--big"` goes the other way, two to the row
(`--card-width-big`) with the title stepped up — for the two-way choice a page puts to its visitor,
one door against another, where three to the row reads as a list and not as a decision.

`class="card--pricing"` turns the card into one offer among several — a plan, a pack of credits: no
colored band, its name in the accent ink and centered, the price inside grown through PaymentBundle's
`--price-size` (`--card-pricing-price-size`, `--card-pricing-title-size`). A `<ul class="card-features">`
lists what it includes, each line ticked in the accent, and `card--featured` outlines the offer a page
puts forward, a `card-ribbon` badge straddling its top border.

`titleAside` puts a second mention at the end of the header band, on the title's own line — a date, a
price, a count. The band then lays its two parts out in flex, the title at the start and the mention at
the end, written a step smaller and a shade lighter (`--card-header-aside-size`,
`--card-header-aside-opacity`): it reads as what qualifies the title, not as a title of its own. Only
then — the rule is written on `:has(.card-header__aside)` rather than on every band, because `flex`
changes how a long title wraps in it, and because a card given no mention keeps exactly the markup it
always had, its title or its link still a direct child of the band. That is what the sites styling
`.card-header > a` are written against; a card *with* a mention wraps that link in a
`.card-header__title` span. `CardTitleAsideTest` locks both shapes, `CardHeaderAsideTest` the rules in
the compiled stylesheets.

```twig
<twig:c975LUi:Card:Card title="Nom" titleUrl="{{ path('book_show', {slug: book.slug}) }}"
    titleAside="{{ book.publishedAt|date('d/m/Y') }}" />
```

`tag` says which element the card is drawn as — `'article'` for a card standing for one self-contained
thing (a book, a lot of a lottery, an item pulled from a source), `'section'` for one part of the page
holding it (a book's "Listen" panel), `'div'` — the default — for a panel that is neither. It is set by
the **calling template** and by nothing else: no form offers it and no editor sees it, the component
being handed a title and some content, which says nothing of what its card stands for. The value is
matched against those three and falls back on `div`, the same rule as `background` and `variant`:
nothing must be able to write a tag name into the markup. `.card` and every rule under it are written
on the class, so the look does not move — `CardStatVariantTest` locks both the prop and the fallback.

```twig
<twig:c975LUi:Card:Card tag="article" title="{{ book.title }}" lang="{{ book.language }}" />
```

### Collection: a live grid sourced from another bundle

The `collection` kind lets an editor drop a section on a page that always shows the latest N items
from **another bundle's own entities** (books, products, projects...) — unlike `card`, no item data is
entered on the block itself, only which source to pull from (`source`), how many to show (`limit`), in
which order (`order`) and the surrounding section heading/link. Each item is resolved live at render
time and rendered through
`collection_item`, a `card`-based kind reserved for this use (never offered in the block picker - see
`pickable: false` in `config/services.yaml`), so it looks the same as a manually placed `card`.
Cacheable, but only as far as its source lets it be: its content depends on another bundle's own
entities, which `BlockCacheInvalidationListener` knows nothing about, so the **source** declares the
cache tags its items are stored under (`cacheTags`, see below) and its own bundle invalidates them.
A source declaring none is rendered live on every request, exactly as this whole kind used to be.
Two things are cached, on the same tags:

- **each item**, keyed by its source and its own slug rather than by the block listing it — so one
  character's card is a single entry, hit by the `collection` block on one page *and* by the one on
  another, whichever block was rendered first having filled it;
- **the block itself**, unless it was given a `detailPage`: its items then carry links built from the
  page currently being rendered (`CollectionRuntime::buildDetailUrl()`), and one entry per block would
  freeze one page's links into another's html. The items stay cached either way, their own key holding
  the detail url they were built with — all that is given up is the grid wrapper around them.

**Display order** (`order`) is the source's own by default — whatever its `items` callable hands back.
Set it to **random** and the block draws its items over the *whole* source before applying `limit`, so
a page putting three of twenty characters forward shows a different three on each visit rather than the
same three forever. The draw is made at render time, which means the block itself is no longer cached
(a cached entry would freeze one single draw until the source changed). What is cached instead is the
**whole source, rendered once**: `CollectionRuntime` keeps the html of every item as a list under the
source's own `cacheTags` — keyed on the source, the detail page, the variant, the heading level, the
language and the page being rendered — and shuffles that list in PHP at each render before applying
`limit`, so a hit reads neither the source nor a single item's entry.

The section head — eyebrow, title and the "see all" link (`linkLabel`/`linkUrl`) — is rendered the same
way in every presentation (`variant`), the portfolio one only borrowing `portfolio-grid`'s markup so it
matches a real `portfolio_grid` sitting on the same page.

A bundle exposes its entities to this block by implementing `CollectionSourceProviderInterface`
(auto-discovered the same way as `BlockFixtureProviderInterface` — no tag needed):

```php
use c975L\UiBundle\Contract\CollectionSourceProviderInterface;
use c975L\UiBundle\Model\CollectionItem;

class BookCollectionSourceProvider implements CollectionSourceProviderInterface
{
    public function __construct(private BookRepository $books) {}

    public function getSources(): array
    {
        return [
            'book.collection.books' => [
                'label' => 'Books',
                'items' => function (?int $limit): iterable {
                    foreach ($this->books->findLatest($limit) as $book) {
                        yield new CollectionItem(
                            title: $book->getTitle(),
                            description: $book->getSummary(),
                            imageUrl: $book->getCoverUrl(),
                            url: $book->getUrl(),
                        );
                    }
                },
            ],
        ];
    }
}
```

`imageUrl` is an already-resolved URL string, not a `Media`/entity reference — each provider is
responsible for resolving its own image storage before handing it back. A source removed since a
`collection` block was configured (e.g. its owning bundle uninstalled) doesn't break the page it's
still referenced from, it just renders an empty grid.

#### Letting a source be cached

Add `cacheTags` to a source and everything built from it is cached until you say otherwise:

```php
'book.collection.books' => [
    'label' => 'Books',
    'items' => function (?int $limit): iterable { /* ... */ },
    'cacheTags' => ['book_books'],
],
```

Then invalidate that tag wherever the entities behind the source actually change — a Doctrine listener
on `Book`, exactly like `BlockCacheInvalidationListener` does for `Block`/`Media`:

```php
#[AsDoctrineListener(event: Events::postPersist)]
#[AsDoctrineListener(event: Events::postUpdate)]
#[AsDoctrineListener(event: Events::preRemove)]
class BookCacheInvalidationListener extends AbstractBlockCacheInvalidationListener
{
    public function __construct(private readonly TagAwareCacheInterface $cache) {}

    protected function invalidate(object $entity): void
    {
        if ($entity instanceof Book) {
            $this->cache->invalidateTags(['book_books']);
        }
    }
}
```

Declaring **no** `cacheTags` is not a failure — it is a source saying it cannot tell when its items
change, and it is then rendered live on every request, which is the safe reading of "no way to
invalidate". Nothing forbids several sources sharing one tag, and sources cut out of the same entity
normally should: a "books" source and a "books of one series" source go stale on the same edit.

Reuse that tag for anything else your app renders from the same entity — a Twig `{% cache %}` around
your own card component, keyed by the entity and tagged the same way, makes one listener invalidate
both the site's own cards and the ones this block draws. There is one pool to empty, not two:
`TwigCachePoolPass` points the `twig.cache` pool `{% cache %}` writes to at the very
`cache.app.taggable` this bundle uses (see [An app's own fragments](#an-apps-own-fragments)).

`CollectionItem` also takes `buttonLabel` (defaults to the raw `url` when empty) and `buttonIcon` (a
`c975L\UiBundle\Image\Icon` component `src`, e.g. an icon path from `social_link_icon()`) — both flow
straight into the transient `collection_item` Block's own teaser button, so a collection item's
call-to-action reads the same as a manually placed `card`'s.

The `collection` block's own **Presentation** field (`variant`) switches every item's markup at once,
without an app-level template override: `''` (default) renders each item as a `card`, `'compact'`
renders the same card at a thumbnail's width (`.card--compact`), `'portrait'` stands each item's
picture over its name and its text, everything centered (`.card--portrait` — a team, a cast, a board),
and `'portfolio'` reuses `portfolio_grid`'s own markup/CSS instead (see `CollectionItem.html.twig`).

A `collection` item in the `portfolio` presentation is a container carrying two links — the picture's
and the title's — and not one anchor around the whole tile: an item's description is the editor's own
markup and may hold a link, which nested in the tile's would close it early and leave the rest of the
card unclickable. The `portfolio_grid` block's own cards are unaffected, their description being a
plain string the component writes itself.

A source shipping an item template of its own (`itemTemplate`) is handed the same `variant` and decides
what it means for its own card — `c975L/BookBundle`'s `BookItem.html.twig` drops the book's summary
under `'compact'`, three lines of prose across 190px not being read.

Its **Items title level** field (`level`) says which heading each item's own title is drawn with — the
block's head staying the `<h2>` of the section it opens. Left on **Automatic**, it follows that head:
`<h3>` under a block carrying a title (or an eyebrow standing as its heading), `<h2>` under a block with
no head at all, which is what a page's `<h1>` is directly followed by. Pick a level by hand for a
collection sitting deeper — under a section already carrying its own `<h2>` — where the automatic
reading has no way to know how far down the page it is. It reaches both markups the same way, the
`card` items through the `Card` component's own `level` prop and the `portfolio` ones through their
`.portfolio-grid__project-title`, and it enters the items' cache key, so two blocks pulling the same
source at two levels never serve each other's html.

#### Richer items

Anything else a source has to say about an item goes into `data`, merged into the transient
`collection_item` Block's own data exactly as a stored Block carries its editor's input — which is what
keeps this model from growing one property per prop the underlying `card` accepts:

```php
yield new CollectionItem(
    title: $character->getName(),
    imageUrl: $character->getThumbnailUrl(),
    slug: $character->getSlug(),
    data: [
        'eyebrow' => 'Seigneur · Guerrier',
        'rating' => 5,
        'stats' => [['label' => 'Force', 'value' => '1 000'], ['label' => 'Int.', 'value' => '900']],
        'class' => 'faction-guilde',
    ],
);
```

Those four keys are the ones `CollectionItem.html.twig` already knows: any of them opens the `card`
component's own **stat variant** (portrait, qualifying line, score, row of key figures — see
`Card/Card.html.twig`), so an item drawn from a source reads exactly like the card an app renders itself
when it holds the entity rather than a collection item. Other keys are simply carried, for an app that
overrides the template. The fixed constructor arguments always win over a `data` key of the same name,
so a source can't take the place of the `title`, `detailUrl` or `variant` the runtime computes.

#### Telling how many there are

A source may also declare `count`, its own total, asked for without building a single item:

```php
'book.all' => [
    'label' => 'Books',
    'count' => fn (): int => $this->books->count([]),
    'items' => function (?int $limit): iterable { /* ... */ },
],
```

It is read once, when the block's form is opened, and lands in the help under the **Limit** field:
"leave empty to show everything" then says how many that is. A source declaring none keeps the plain
wording — the field itself works the same either way.

#### Items a card cannot draw

Some items are not cards at all: a comic album with its cover in portrait beside its text and two
buttons, a panel of its own. A source says so by naming the template that draws its items, and hands its
entity over in `data` for that template to read:

```php
'guild.albums' => [
    'label' => 'Albums',
    'items' => fn (?int $limit): iterable => /* ... */ yield new CollectionItem(
        title: $album->getTitle(),
        slug: $album->getSlug(),
        data: ['album' => $album],
    ),
    'itemTemplate' => 'components/Album/AlbumCard.html.twig',
],
```

The template is included with the item's whole data (its own `data` keys first, then
`title`/`content`/`url`/`imageUrl`/`detailUrl`/`variant`), so the example above renders
`<twig:Album:AlbumCard album="…">` — a component of the app that owns both the entity and its markup,
which is what lets a back-office page hold a rendering this bundle knows nothing about. Declaring no
`itemTemplate` keeps the `collection_item` card every source has always been drawn by.

Its items go through the per-item cache entry like any other: `CollectionItem.html.twig` includes the
named template in place of the built-in card, and the entry's key holds the template too, so the same
item drawn by two templates never serves one's html for the other. Only the html is stored, never the
entity the template reads. A source naming a template therefore declares the `cacheTags` its entity
empties, like any source; one declaring none is rendered live. An item carrying no slug — a review,
which has no page of its own — is keyed on its `data['id']` instead, and one with neither is rendered live.

#### One item rather than a listing

The `collection_entry` kind is the singular of `collection`: same sources, same rendering (the built-in
card, or the source's own `itemTemplate`), but a single item — an album put forward on a home page, a
member of the month. Its `pick` field names which one: `first`, `last` (both read the source's own
order, so a source ordered by date puts its latest at one end) or `slug`, which names one item and holds
whatever the source may reorder afterwards. Nothing answering — an empty source, a slug matching none —
renders nothing at all rather than a heading standing over a hole.

#### Item detail pages

A source can optionally expose a 3rd key, `detail`, alongside `label`/`items`:

```php
'items' => function (?int $limit): iterable { /* ... */ },
'detail' => fn (string $slug): ?array => $this->books->findOneBySlug($slug)?->toDetailData(),
```

`callable(string $slug): ?array` — given an item's own slug, return a plain array of template variables
(by convention always including `title`, used for that URL's `<title>`), or `null` if the slug doesn't
resolve to anything (the caller falls through to a 404). This lets every item in the source get its own
detail URL — `/pages/{page}/{slug}` for a `Page` carrying this `collection` block — with **no Page/Block
row persisted per item**: the data is rebuilt from the source on every request. Pair it with the
`collection` block's own `detailPage` field (the slug of a **real, separate `Page`** whose own blocks
render as this item's detail view, a `collectionItem` Twig global carrying the current item's data to
whichever of them needs it) — see SiteBundle's README ("Item detail pages", under "Collection entries")
for the full recipe and `PageController::resolveCollectionDetail()` for the resolution logic itself.

To also make each item's own **title** a link to its detail page, `CollectionItem` needs the same slug
the `detail` callable expects:

```php
yield new CollectionItem(
    title: $book->getTitle(),
    // ...
    slug: $book->getSlug(),
);
```

`CollectionExtension::renderItems()` builds that link itself (`/pages/{currentPage}/{item->slug}`) once
both the block's `detailPage` and the item's `slug` are set — nothing to do on the template side. Either
one missing (no `detailPage` configured, or a source whose items carry no `slug`) just renders the title
as plain text, same as today.

### Video and audio blocks: driven by the uploaded file

The `video` and `audio` kinds carry no file path and no format field of their own: both are read back from the uploaded `Media` (its stored `mimeType`). `video` accepts `video/mp4,video/webm,video/ogg` plus an optional `image/*` used as the player's cover, told apart by mimetype in `blocks/Video.html.twig`; `audio` accepts `audio/mpeg,audio/ogg,audio/wav`. `VideoType` keeps only the player's own display fields — `options` (`autoplay`/`muted`/`loop`) plus the same `title`/`description`/`width`/`height`/`class` as `VideoIframeType`, and `AudioType` the same `title`/`description`/`class` (no `width`/`height`, an `<audio>` element has no such attributes). All three kinds render the same `<figure>` / `<h3 …-title>` / `<figcaption …-description>` structure, on a `video-`, `video-iframe-` or `audio-` class prefix sharing one set of sass rules (see `sass/_images.scss`).

**A framed player.** The `<video>` of `Video:Video`, the `<iframe>` of `Video:Iframe` and its consent placeholder are centred, drawn with `--video-border` and capped at `--video-max-width` (960px) and at the width of their cell, a width typed in the back office kept under that ceiling, so a picture of the page's own colour still shows its edge and a player in a wide section stays a comfortable size. A theme overrides either token in its `theme.css`.

**Nothing is downloaded with the page.** `<twig:c975LUi:Video:Video>` always sets `preload="none"`: `preload="metadata"` up front still pulled megabytes of a fragmented mp4, or of a small preview with no poster. A video with no poster, and every `Audio` player, mounts the `mediaPreload` controller, which raises it to `metadata` once the player is on screen, so it still shows its first frame; `VideoPreloadTest` locks both. With `priority`, a poster is also preloaded with `fetchpriority="high"`, a `<video>` taking no `fetchpriority` of its own. `autoplay` is never written as the attribute, which would fetch the whole file with the page: it mounts the `heroVideo` controller, which plays the video only while on screen and never under `prefers-reduced-motion`.

**Dropped straight in a page, the figure measures itself.** A bare `video`, `video_iframe` or `audio` block hangs under `.blocks` with no `.section-wrap` around it, so it ran the full width of the screen while every section above and below it stopped at the shared measure — and its title sat against that screen's edge, at a browser's default heading size, right under the 42px `.section-title` of the section before it. `sass/_images.scss` gives the figure that measure itself (`--section-wrap-max-width` / `--body-max-width`, `--section-wrap-gutter`, and one `--section-space` of room on its top edge only, so any two blocks are parted by exactly one step) and draws its title on `.section-title`'s own scale and `--section-head-indent` staircase. Scoped to `:is(.blocks, .block-animation, .block-editable) > …`, so **a slot is untouched**: inside a `video_grid` cell, a `flex_column` or a `section_cards` slot the figure is not a child of `.blocks`, and goes on filling the cell it was placed in with the quieter title that cell has room for. Same answer, and the same reasons, as `.blocks > .contact-details` above; `MediaFigureMeasureTest` locks the rules.

**A `video_iframe`'s width and height are optional.** `sass/_iframe.scss` draws a bare `<iframe>` at `width: 95vw; max-width: 400px`, which is right for a frame dropped anywhere in a page and wrong for a player: a `video_iframe` with no size typed in the back-office came out as wide as the viewport, behind a grey consent box just as wide. The player fills the figure that measures it now, so leaving both fields empty is the sensible default rather than the broken one. Typing a **Width** — or a **Height**, the other being derived at 16:9 — still caps it: `video-iframe.js` writes an `#id`-scoped `max-width` on the whole component, cover and player alike, and an id beats a class.

`<twig:c975LUi:Audio:Audio>` takes one more prop the `audio` block does not offer: `sticky="true"`, which adds `audio-figure--sticky` and makes the player come to rest against the bottom of the screen, following the reader down a long page the way `.toc` rests against its top. It is `position: sticky` and not `fixed`, so the player takes its own room at the end of the flow and hides nothing under it — which is also why it has to be a **direct child of the column it accompanies**: a sticky element never leaves its own containing block, and one nested in a card would stick to that card's few hundred pixels. The ground it writes on is `--audio-sticky-background`, which cannot be transparent.

**Both players publish a `VideoObject`**, but only with the three things Google requires - a title, a cover and the day the video went online - never a date made up. A missing description is filled with the title, Search Console flagging a `VideoObject` without one. A `video` block is dated by its file's own `updatedAt`. A `video_iframe` is dated by its platform, in a `uploadDate` field the editor may type and `php bin/console c975l:ui:video-upload-dates` fills in for every block still without one, asking YouTube, Vimeo or Dailymotion (`Service\VideoUploadDateFetcher`); its `embedUrl` is the player's own url (`privacy_embed_url`), not the one pasted.

> **Breaking:** blocks of these kinds saved before this change stored a raw `src`/`type` (and `poster`) in their data with no media attached, and render nothing now. Re-upload the file on each one — there is no automatic migration.

### Video:Iframe: consent-gated third-party embeds

`<twig:c975LUi:Video:Iframe>` (the `video_iframe` block) can rewrite a pasted URL to its platform's
privacy-first embed URL (opt-in per block, via its "Use no-cookie version" checkbox — see
[Video platforms](#video-platforms) for what that means per platform), and defers creating the real
`<iframe>` client-side until cookie consent is given — the block's own HTML never changes with consent
state, so it stays cacheable.

Its `caption` prop (`true` by default) turns the figure's own heading and legend off, for a page that
lays out its own around it — the `title` still reaches the iframe, which is where a screen reader looks
for the player's name.

It has **no composer dependency on any consent-banner bundle**: it asks `assets/js/consent.js`, the
consent connector the `map` block shares, which answers whether the page carries a banner (if not, the
placeholder asks in place and the accord is kept for the visit),
whether the `content` category is accepted, accepts it from the placeholder's button, and calls back
when the choice is known or changes, so the placeholder upgrades to the real iframe live. A banner whose
script never answers (an ad blocker, a failed load) leaves the button working: the accord is then kept
in memory, for the page only, and the banner has the last word as soon as it answers.

Its default adapter speaks [`vanilla-cookieconsent`](https://cookieconsent.orestbida.com/) v3, which
this bundle's own `<twig:c975LUi:Cookie:Consent />` runs (see [Cookie banner](#cookie-banner)): a
`[data-controller~="cookie-consent"]` (or `cookieConsent`) element, the `window.CookieConsent` global
and its `cc:onConsent`/`cc:onChange` events. **A site running another banner sets
`window.c975lConsentAdapter`** before the embeds connect, with whatever differs: `present()`, `ready()`,
`accepted(category)`, `accept(category)` and `events` (the window events it fires). Never ask a banner's
global from an embed: ask `consent.js`.

#### Posters, and why they are imported rather than hotlinked

A `video_iframe` takes one optional media, the player's **poster**. `youtube-nocookie.com` serves no
image at all (only the embed player), so a still can only come from `i.ytimg.com` — and while that host
sets no cookie, requesting it from a visitor's browser still hands the platform their IP and referrer.
So the still is **copied server-side into the site's own files, once**, and served from there: nothing to
open in the CSP's `img-src`, no third-party request before consent, and nothing about the poster to
consent to.

That copy is an explicit editor action, never a silent one. `VideoIframeType`'s **"Import thumbnail"**
checkbox is a one-shot: `VideoPosterImporter` clears it as soon as the import is done (successful or
not), so an imported still can be replaced by hand afterwards, and a still that changed on the platform
is refreshed by ticking the box again. A flag re-fetching on every save would silently undo that manual
replacement instead.

`VideoPlatform::posterUrls($id)` is where a platform's stills live, best first — `maxresdefault`
(1280×720, missing on plenty of videos) then `hqdefault` (480×360, always there but letterboxed around
16:9 content). The importer takes the first that answers, and the bars are cropped off by the tile's own
`object-fit: cover` rather than server-side. **YouTube only:** TikTok, Vimeo and Dailymotion hand their
stills out through an API call, so they return no candidate rather than a guessed one.

A poster also changes *when* the player loads. Without one, the iframe is injected as the figure nears
the viewport, as before. With one, it waits for a **click** on the poster — each player is ~1 MB of
third-party JavaScript, and a grid of six would otherwise pull all six as they scroll past. Consent
still comes first: while it is undecided the consent prompt is what sits over the poster, never a bare
play button, so accepting third-party cookies can't be mistaken for pressing play.

### FAQ (`faq`)

A page section like the other kinds, its optional title drawn by the shared section head over a list of questions, each unfolding under its own summary. It is built on
`<details>`/`<summary>` rather than on a script: the accordion works before any JavaScript loads, a
printed page shows every answer, and the browser's own "find in page" opens the section holding the
match. Opening a question folds the one already open, the questions of a block sharing one `name`
scoped by its anchor, so two FAQ blocks of a page leave each other alone. **Open first** unfolds the first answer for the question everybody asks; **Columns** lays the
list over two from 1024px up.

Laid in **one** column, the block also publishes a `FAQPage` JSON-LD payload built from the very
questions above it — which is what puts the answers straight in Google's results. It is deliberately
not published in two columns: schema.org reads a `FAQPage` as one ordered list, and a two-column
layout says the page is not one. Answers are stripped of their markup before going into the payload, and a question with no answer yet is shown but left out of it. Every `faq` block of a page publishes under the same `@id` (the page's url plus `#faq`), so several blocks are merged into one `FAQPage` rather than read as several.

---

### Video grid (`video_grid`)

A section head — eyebrow, title, and an optional "see it all elsewhere" link beside it (a channel, a
playlist) — over a 1→2→3 column grid, sharing `portfolio_grid`'s own head and grid rules
(`sass/_page-sections.scss`).

It is a **container**: each cell holds a whole nested block, `video_iframe` or `video` being what it is
for, and renders it exactly as it would render bare in the page. That is the point of the design — a
grid of platform players has to carry the entire consent dance (no-cookie rewrite, banner contract,
click-to-play, poster import), all of which `video_iframe` already carries alone. A media collection of
its own would have been a second implementation of the one thing on the page that must not be got wrong.
Like `section_cards` it declares no `slot_context`, so any kind can fill a cell.

---

## Video platforms

`Video\VideoPlatform` is the one place the ecosystem knows a video platform from — which URLs belong to
it, how its embed URL is built, what shape its player is, and which origin a Content-Security-Policy has
to allow for it. Adding a platform is **adding a case**: nothing else here, and nothing at all in the
bundles reading it (`c975l/gallery-bundle` stores a case's value as its media type).

| Platform | Embed URL | Watch URL | Shape |
| --- | --- | --- | --- |
| `youtube` | `www.youtube-nocookie.com/embed/{id}` | `www.youtube.com/watch?v={id}` | 16 / 9 |
| `tiktok` | `www.tiktok.com/embed/v2/{id}` | `m.tiktok.com/v/{id}.html` | 9 / 16 |
| `vimeo` | `player.vimeo.com/video/{id}?dnt=1` | `vimeo.com/{id}` | 16 / 9 |
| `dailymotion` | `www.dailymotion.com/embed/video/{id}` | `www.dailymotion.com/video/{id}` | 16 / 9 |

`VideoPlatform::resolve($url)` reads a platform and an id off **whatever an editor actually pasted** — the
address bar of the page they were watching (`/watch?v=`, `/@user/video/`), a share link (`youtu.be`,
`dai.ly`), or an embed URL already. It returns `null` for anything it can't identify, which is what keeps
a platform nobody declared from being framed on the strength of a pattern that happened to match: callers
either leave such an URL untouched (the `privacy_embed_url` filter) or store it as pasted
(`c975l/gallery-bundle`'s `embed` type).

**The watch URL is the other side of it** — where the video is played on the platform rather than inside your page, for a link out to the channel, the comments or the full screen. `VideoPlatform::watchUrl()`, and the `video_watch_url` filter over it, read whatever was stored (an embed URL as readily as a share link) and, like `privacy_embed_url`, leave an URL belonging to no declared platform exactly as it was. It carries the same params the embed URL does: a YouTube playlist opens at `/playlist?list=` rather than on a video called `videoseries`, and an unlisted Vimeo keeps its access token. TikTok is the one addressed by its legacy mobile permalink, its own page needing an author handle nothing here stores.

What it produces is always the **privacy-first** URL — `youtube-nocookie.com` rather than `youtube.com`,
Vimeo's `dnt=1`. Neither replaces consent: both are third-party frames all the same, which is what
`Video:Iframe` above gates.

Player parameters on an already-formed embed URL (`?autoplay=1`, `?start=30`) do not survive the rewrite,
only the id being read back. An embed's options belong to the block's own form rather than to an URL
pasted into it.

**The CSP origins come from here too**, as a container parameter, so a site's policy follows the registry
instead of a list copied out of this README:

```yaml
# config/packages/nelmio_security.yaml
nelmio_security:
    csp:
        enforce:
            frame-src: ['self', '%c975l_ui.video.embed_origins%']
            # The level 1 fallback, for browsers that don't know frame-src
            child-src: ['self', '%c975l_ui.video.embed_origins%']
```

A bundle widening someone's `frame-src` on their behalf is exactly what a security header exists to
prevent — hence a parameter the app opts into, not a prepended config.

---

## Generating PDFs

`Contract\PdfGeneratorInterface` turns a Twig template - or markup already rendered - into the bytes of a PDF, so
a page a site publishes can also be handed over as a file. `c975l/payment-bundle` prints a gift card with it and
`c975l/shop-bundle` its terms of sales, which is what the law calls a durable medium.

```php
$pdf = $this->pdfGenerator->render('@c975LShop/shop/terms_of_sales_pdf.html.twig', ['issuedOn' => new \DateTime()]);
$pdf = $this->pdfGenerator->render('@app/card.html.twig', ['card' => $card], ['paper' => [85.6, 54]]);
```

`options` takes `paper` (a named size, or `[width, height]` **in millimetres** for a document that is an object
rather than a page - a card, a ticket, a label), `orientation`, `basePath` (the directory a relative image path
is resolved against, `public/` by default), and `footer` (a line centred at the bottom of every page, `{page}` and
`{pages}` replaced by the page number and count, `{logo}` by the site's logo - the `logo` graphic of the library -
or by nothing on a site without one). What follows `{logo}` leads to `site-url`: with Dompdf the logo and the text
after it, with WeasyPrint the whole line, as its margin boxes hold one link at most.

### Two engines, and one setting that picks

**The engine is a question about the server, not about this bundle**, so two ship and a setting decides:

| Engine | Needs | Draws |
| --- | --- | --- |
| `Service\DompdfGenerator` | nothing - pure PHP, `dompdf/dompdf` is a `require` | CSS 2.1: no flexbox, no grid, no custom properties |
| `Service\WeasyPrintGenerator` | the `weasyprint` command on the server | modern CSS, `@page`, real typography |

**`ui-pdf-engine`** takes `auto` (the default), `dompdf` or `weasyprint`:

- **`auto`** asks the binary, not the configuration: WeasyPrint where it answers (or is only too slow to), Dompdf everywhere else. One
  codebase deployed across a fleet then renders as well as each server allows, **with nothing to wire site by
  site** - which is the whole reason the setting exists.
- **`dompdf`** pins the engine this bundle ships, so every environment draws the same document, a developer's
  laptop included.
- **`weasyprint`** pins the other with no fallback: a server that loses the binary says so loudly rather than
  quietly going back to an engine the document was never proofread against.

**`ui-pdf-weasyprint-path`** is empty when `weasyprint` is found as it stands; on managed hosting it commonly
lives in a Python environment of its own, and its full path goes here. `Management\PdfEngineHealthCheckProvider`
prints which engine a site actually landed on, and turns red only on the one case worth it - `weasyprint` pinned
where the binary does not answer.

Nothing shipping `WeasyPrintGenerator` costs anybody anything: it shells out to a binary through
`symfony/process`, exactly as the PDF thumbnails below shell out to Ghostscript. **No Composer dependency, and a
site without the binary never reaches the class.**

### Writing a print template

Write against the **weaker** of the two, always: a template is shipped to sites running either. That means
absolute positioning, stated lengths, millimetres, and no stylesheet shared with the screen.

Two guards on the default engine, deliberately off and to be left off: it fetches **nothing remote** (a document
is drawn out of markup an admin typed, and an engine allowed to fetch a url of that markup's choosing is an
SSRF), and it is penned under `public/` (a template naming `../../.env` reads nothing). **WeasyPrint's command
line offers neither**, which is the reason the engine that can say no stays the default - a site turning the
other on is trusting the markup it prints. Print templates in this ecosystem name no remote url.

The page size is an argument to one engine and CSS to the other: pass `paper` and both are handled
(`WeasyPrintGenerator` writes the `@page { size: … }` rule into the document itself).

### Attaching a document to an email

`Model\EmailAttachment` + `EmailSendRequest::$attachments`:

```php
new EmailSendRequest(
    subject: $subject, context: [], template: $template, to: $email,
    attachments: [new EmailAttachment('conditions-generales-de-vente.pdf', $pdf)],
);
```

The bytes and not a path: what is attached is commonly a document drawn for that very message and written nowhere.
A copy sent to `copyToEmail` carries the same files - it is the same message, sent to a second address. In debug
mode the preview **names** the attached files and never carries them: the preview lives in the session.

That is the low-level path, for a caller holding the file already. **Which documents a named e-mail carries is an
admin's answer, not a bundle's**, and it is stored beside the blocks that make up its body:

- Implement **`Contract\EmailAttachmentProviderInterface`** (auto-discovered, no tag - see
  `Registry\EmailAttachmentRegistry` / `DependencyInjection\Compiler\ProviderPass`) and return
  `kind => how the builder names it` from `getAttachmentKinds()`. The label is a `TranslatableInterface` carrying
  its own domain, so a document a shop offers is named in that bundle's catalogue and not in this one's. Namespace
  your kinds (`legal:`, `shop:`) - a kind is stored as it is in the template's row, so it is renamed the way a
  column is: never in place.
- `createAttachment(kind, context)` draws it, or returns **null** when there is nothing to attach - a kind another
  provider owns, an order holding no gift card, an invoice not drawn yet. An e-mail that leaves without one of its
  files beats an order that is never confirmed at all, so a provider unable to draw its document says so rather
  than throwing.
- The admin ticks them per template, in **Email templates → Attachments** (`EmailTemplate::$attachments`, a JSON
  column of kinds). Nothing is ticked by default: whether an order confirmation travels with the terms of sale is a
  shopkeeper's decision about their own shop.
- The sender asks **`EmailTemplateRenderer::attachmentsFor(name, context, locale)`** and passes the result to
  `EmailSendRequest::$attachments`. `c975l/payment-bundle`'s `BasketEmailFactory` is the worked example: it hands
  over the order and the language it was placed in, and every basket e-mail gains the feature at once.
- Read off the site's own row only. An e-mail falling back on the wording a bundle declares (a row deleted in the
  back-office, see `renderNamed()`) goes out on its own until `c975l:ui:email-templates:ensure` seeds the row again.

**`Service\LegalDocumentAttachmentProvider`** ships one such provider: every model of `LegalModelCatalog`, as
`legal:france/terms-of-sales` and so on, drawn through `Service\LegalDocument` - so the file a customer keeps and
the page they can go back to are the same document, and the PDF is redrawn the moment its text changes - written
aside then renamed, so a confirmation sent meanwhile never attaches half a file. The document is the oldest visible
`legal_model` block of a published page (hidden blocks and pages unpublished or in the trash skipped, see
`BlockLocationProviderInterface`), else the model as shipped. The file is
named in the recipient's language (`conditions-generales-de-vente.pdf`, not `france-terms-of-sales.pdf`).

Why attach rather than link, where the law asks for a **durable medium**: a link points at a page that can be
rewritten afterwards, which is exactly what the requirement excludes (art. L221-13 of the Code de la consommation,
and CJEU C-49/11 on the hyperlink). A file in the customer's mailbox is one.

## QR codes

**`Service\QrCodeGenerator`** draws a QR code once and reads it back from the cache (`cache.app.taggable`) afterwards. A code is derived data - rebuilt at will from what it encodes and how it is drawn, both part of its key - so it is never written to a file of its own: nothing to store, back up or purge.

```php
use c975L\UiBundle\Model\QrCodeOptions;

$image = $qrCodeGenerator->generate($url, new QrCodeOptions(size: 400, logoPath: $logo, label: 'example.com/abc'), tags: ['page_' . $page->getId()]);

return $qrCodeGenerator->response($image, $request, public: true); // or $image->getDataUri() in a page or a PDF
```

- **`Model\QrCodeOptions`** holds plain values (format `png`/`svg`, size, margin, colors in hexadecimal, logo, label and its font), so a caller never depends on the drawing library. An SVG carries its label too, drawn below the code as a PNG lays it out and measured with the same font, in the code's color. The space under the label grows with its font, so the tail of a "g" or a "q" is never cut.
- **Tags**: every code carries `QrCodeGenerator::CACHE_TAG`, plus the ones its owner hands over - invalidate those when the url a code encodes changes (a renamed slug, a deleted entity).
- **`cached: false`** draws the code without keeping it - for options a visitor picks freely (colors from a query string), each of which would otherwise leave a cache entry behind.
- **`response()`** sends it with an `ETag` and a one-day `max-age`, answering `304` to a browser that already holds it - `public: true` only for a code a proxy may keep too, never one drawn in the back office.

## PDF thumbnails

When a `.pdf` file is uploaded through VichUploader on **any entity** (no interface required), the bundle automatically generates a `.webp` thumbnail of the first page next to it (`document.pdf` → `document.webp` - the extension is replaced whatever its case, not appended), via Ghostscript + Imagine/GD.

- **Requires Ghostscript** (`gs`) installed on the server. If missing, the thumbnail generation silently fails — the PDF upload itself is unaffected.
- **Renders at a resolution fitted to the page** — twice the thumbnail's width, capped at 300 dpi and 25 Mpx, so a poster-sized page no longer runs GD out of memory. The page size is read by `pdfinfo` (poppler-utils); without it, the page is rendered at 72 dpi.
- **Requires `exec()`** to be enabled. On hosts where it's disabled, thumbnail generation is skipped the same way — the PDF upload itself is unaffected.
- **Skipped for private files** — entities implementing `VichPrivateFileInterface` (e.g. a paid download in a shop) are not thumbnailed, since there's no public preview use case for them.
- **Kept private for a document reserved to members** — a `Media` whose `membersOnly` box is ticked gets its thumbnail next to it under `private/`, never under `public/`, where its first page would be readable by anyone (see [PDFs reserved to members](#pdfs-reserved-to-members)). The listener runs at priority `-10`, after `VichImageResizeListener` has moved the PDF there.
- **Thumbnail width** defaults to `400px`, or reuses `getImageWidth()` if the entity also implements `VichImageResizableInterface`.

No configuration needed — handled by `VichPdfThumbnailListener`, auto-registered like the rest of the bundle's services.

Because that failure is silent by design — the upload succeeds, the document downloads fine, and the block falls back to a placeholder — `Management\PdfThumbnailHealthCheckProvider` (kind `pdf-thumbnail`, on ConfigBundle's **Health check** page) lists the PDF medias whose `.webp` is missing, each row linking to that media's own edit screen. It says *why*, not just how many: whether `exec()` can be called and whether Ghostscript answers are read per run (see ConfigBundle's `Service\EnvironmentProbe`), which is what turns "this document has no thumbnail" into either "re-save it" or "this server cannot make one for any document, and no amount of re-saving will help". A site holding no PDF at all reports nothing — a server that couldn't have made a thumbnail isn't a defect until something needs one. `UiMediaNamer` names a re-uploaded PDF anew, so the green row lands on a url of its own: the provider declares itself exhaustive (see ConfigBundle's `HealthCheckExhaustiveInterface`) and the warning it replaces is dropped rather than left standing on the dashboard for good.

That check only ever sees this bundle's own `Media` library, so a satellite bundle holding its documents in a table of its own (BookBundle's `book_media`, say) stays invisible to it - a whole catalog can lose every thumbnail without a single row saying so. Implement `Contract\PdfDocumentSourceInterface` to hand it yours (auto-discovered the same way as `MediaUsageProviderInterface`, no tag needed - see `Registry\PdfDocumentRegistry`/`DependencyInjection\Compiler\ProviderPass`):

```php
use c975L\UiBundle\Contract\PdfDocumentSourceInterface;

class BookPdfDocumentSource implements PdfDocumentSourceInterface
{
    public function getPdfDocuments(): array
    {
        return [
            ['filename' => 'medias/book/books/presse.pdf', 'label' => 'Dossier de presse', 'editUrl' => $this->adminUrlGenerator->setController(BookMediaCrudController::class)->setAction(Action::EDIT)->setEntityId(12)->generateUrl()],
        ];
    }
}
```

`filename` is the path the file is served under, relative to `public/` and exactly as the row stores it - the same string the `.webp` is derived from, so a source reporting anything else has the check look at a file the site never asks for. `label` names the document on the dashboard, empty falling back to the filename, and `editUrl` is `null` for a document no back-office screen opens. The rows are read at run time, once per check, and land beside the library's own under the same `pdf-thumbnail` kind.

By default an uploaded PDF is stored under an auto-generated name (`block-{kind}-{id}-{uniqid}.pdf`). Filling in the **File name** field (`Media::$name`, shown for `application/pdf` uploads) overrides this: `UiMediaNamer` slugifies it into the stored filename instead (e.g. "Rapport annuel" → `rapport-annuel-xxx.pdf`). It's distinct from **Caption** (`Media::$label`, a display string), which isn't filesystem-safe.

## PDFs reserved to members

Ticking **Signed-in members only** (`Media::$membersOnly`, offered beside **File name** on a PDF upload and on the media screen) takes a document out of the web server's reach: its file moves from `public/` to `private/` (`Media::MEMBERS_ONLY_DIRECTORY`), and `Controller\MediaController` serves it inline on `/media/{id}` (route `ui_media_file`) once `Security\Voter\MediaVoter` (`MediaVoter::VIEW`) has let the visitor through.

- **Any signed-in visitor**, no role asked: a family site hands one shared account around. An anonymous one is refused, which the site's `main` firewall turns into its login form, bringing the visitor back once signed in - nothing to add to `access_control`.
- **Link it with `media_url()`**, never `vich_uploader_asset()`, which names a file `public/` no longer holds - the `document_download` block already does. A public media answers 404 on that route, its one address being the web server's own.
- **Ticked or unticked without a new upload**, `Listener\MediaMembersOnlyListener` moves the stored file and its thumbnail across on `postFlush`, so a flush that throws leaves them where the row still says they are; an upload lands where the flag says on its own.
- **Its thumbnail**, on `/media/{id}/thumbnail` (route `ui_media_thumbnail`, `MediaController::THUMBNAIL_ROUTE`): the `.webp` to a visitor `MediaVoter` lets through, `public/images/document-locked.svg` to anybody else, never refused - an `<img>` sent to the login form shows a broken picture. The lock is sent `no-store` with no `Last-Modified`, the same url answering with the thumbnail once signed in. Name it with `document_thumbnail_url()`, which the `document_download` block and the media library call: the public address of a public document's thumbnail, that route for a reserved one, `null` when there is none on disk. Only the disk is read, never the visitor, so a cached block stays right for everyone - keep `/media` out of `access_control`.
- **A PDF only**: `Media::isMembersOnly()` ignores the flag on an image, whose `-thumb`/`-highres` siblings a move would leave behind in `public/`.
- `Storage\PrivateDirectory::resolve()` is what every listener moving, deleting or thumbnailing a file asks, and where `MediaFilesHealthCheckProvider` looks the file up - a paid download (`VichPrivateFileInterface`) and a reserved media answering the same way.

---

## Satellite media entities

A satellite bundle needing its own Vich-uploaded media entity (e.g. ShopBundle's or CrowdfundingBundle's own `Media`) doesn't need to duplicate the usual id/position/name/size/file/updatedAt/user fields, nor relate to UiBundle's own `Media` entity: `Entity\Trait\VichMediaTrait` provides them as a plain trait, so each bundle keeps its own abstract class, its own `SINGLE_TABLE` inheritance and its own table, with no Doctrine relation - and therefore no composer dependency - between bundles that both need one.

Implement `Contract\VichMediaNamableInterface::getVichMediaPath(): string` on that entity (the trait doesn't do this for you, since the path depends on your own storage layout) to get two things for free:

- `UiMediaNamer` (Vich's naming strategy) already requires it for any entity going through it. The extension it stores under `public/` comes from `Validator\AllowedUploadExtension::EXTENSIONS`, an extension off the list is read from the file's bytes and anything else becomes `.bin`, whatever produced it. A `Contract\VichPrivateFileInterface` class, which never leaves `private/`, keeps its own. Put that constraint on an upload field (`VichImageOptions::default()` does) to tell the editor instead. It also refuses a file whose bytes are of a type in `AllowedUploadExtension::REFUSED_MIME_TYPES` (an avif), whatever its name, which the imports ask through `AllowedUploadExtensionValidator::hasRefusedType()`: an avif already stored is served as before. **Every uploaded SVG is sanitized** by `Listener\SvgSanitizeListener` (`enshrined/svg-sanitize`, on `vich_uploader.post_upload` ahead of the other listeners, so every Vich upload of every bundle, form or import, goes through it, a file given to a language, which Vich never sees, going through its `copy()`): scripts, event handlers and remote references are stripped and the stored file rewritten, an SVG by its `.svg` name or by its bytes (an icon role's file). An SVG that cannot be parsed is refused at the door by `AllowedUploadExtension` (`label.upload_svg_unreadable`), and removed with an exception by the listener on a path that reaches no form. The SVGs stored before this are cleaned the same way by `php bin/console c975l:ui:media-sanitize-svg [--dry-run]`, run once after the update: it goes through every file under `public/medias`, an SVG by its name or by its bytes, rewrites the ones carrying anything to strip, and lists those that do not parse without removing them; re-running it leaves the files already clean alone.
- `Listener\MediaFileRemoveListener` deletes the underlying file from `public/` whenever such an entity is removed - a generic Doctrine listener, auto-registered, that needs no per-entity listener of your own. On an entity that is also `Contract\VichPrivateFileInterface`, it takes the replacement path too: the file having been moved out of `public/`, Vich's own `delete_on_update` looks for it where the mapping says and finds nothing, so the one a new upload replaces would otherwise stay on disk for good. Deletions happen on `postFlush`, so a flush that throws never removes a file its row still points at.

### Handing it to the components

The `Vich*` contracts above say how a file is stored, named and resized. **`Contract\DrawableMediaInterface` says what a component reads off it to draw it**, so an entity of your own can be passed straight to `<twig:c975LUi:Slider:Slider media="{{ book.images }}"/>`, `<twig:c975LUi:ImageCompare:ImageCompare>` or `<twig:c975LUi:Text:Section>` instead of the templates being read to find out what they expect:

| Method | What the component does with it |
| --- | --- |
| `getAlt(): ?string` | what the image is described as to whoever cannot see it - a component naming a `fallbackAlt` of its own uses that one when this is null |
| `getMimeType(): ?string` | tells an image from a video on one list of media; a null one is drawn as an image |
| `getLabel(): ?string` | the caption drawn under the media |
| `getWidth(): ?string` / `getHeight(): ?string` | written into the tag's attributes, so the page reserves the room before the file arrives |
| `getCssClasses(): array` | the classes the site's own stylesheet styles this media with |
| `isAbove(): bool` | loaded eagerly and fetched first rather than lazily |
| `getCredits(): ?string` | who the media is credited to, drawn over it - a single media as well as a slide |
| `isRightsReserved(): ?bool` | whether an "all rights reserved" mention is drawn over it, the same way |

**Every value is optional**: a media answering `null`, `[]` and `false` to all of them still draws - the alternative text falls back on the caller's, the sizes are left to the stylesheet, the caption and the classes are simply not written. Implementing this says the entity *can* be drawn, not that it carries anything in particular, so an entity with nothing but a file to show declares the getters and returns null from them. UiBundle's own `Media` implements it, and `DrawableMediaInterfaceTest` reads those three components back to check that what they name is what the interface declares, in both directions - a property a component starts reading without it being here is guesswork again, and one declared here and read nowhere is an entity made to answer for nothing.

For a **private** download (e.g. a paid file in a shop) instead of a public one, also implement `Contract\VichPrivateFileInterface` (see [PDF thumbnails](#pdf-thumbnails) above) and use `Service\PrivateFileResponseFactory::createDownloadResponse(string $absoluteFilePath, string $downloadFilename): ?BinaryFileResponse` from your own controller to build the attachment response (`null` if the file is missing) - it only builds the response, access control (checking the current user actually purchased/owns the file) stays your controller's job.

For a private file the visitor is meant to **look at in the page** rather than save - a paywalled photo, video or PDF - use `createInlineResponse(string $absoluteFilePath, ?string $filename = null): ?BinaryFileResponse` from the same service. It sets an inline disposition (the file's own name when none is given), marks the response `private` so no shared cache keeps a copy of what one visitor paid for, adds `X-Content-Type-Options: nosniff`, and leaves `BinaryFileResponse` free to answer `Range` requests - without those a video plays from its start and cannot be moved through. Access control stays your controller's job here too: PaymentBundle's `BasketRepository::hasPaidFor()` answers "has this buyer paid for this item" if that is what gates it.

### Three sizes of one image

An entity showing the same image in a grid, on a page and in a zoom implements `Contract\VichMultiSizeImageInterface` (which extends `VichImageResizableInterface`), declaring three widths and nothing else:

| Method | File | Purpose |
| --- | --- | --- |
| `getImageWidth()` | the entity's own stored file | what a page displays - the upload is downscaled to it in place |
| `getThumbnailSize()` | `-thumb.webp`, next to it | grids |
| `getHighresWidth()` | `-highres.webp`, next to it | zoom |

`Listener\VichImageResizeListener` generates the two siblings on `vich_uploader.post_upload`, both from the untouched original rather than from the already-downscaled stored file, and neither is ever upscaled past it. The entity reads their names back from its own stored filename (`preg_replace` on the extension - see GalleryBundle's `GalleryMedia::getThumbnailFilename()`); nothing is stored in the database for them. `MediaFileRemoveListener` removes both with the stored file, on a delete as on a replacing upload; a kept original stays the consuming bundle's own business (see GalleryBundle's `GalleryMediaDerivativeCleanupListener`).

**The thumbnail keeps the image's proportions**, `getThumbnailSize()` capping its longest side: it is only square for a square original. A grid wanting square tiles gets them with `object-fit: cover` over a square box, which is a display decision that stays reversible - a file cropped square here could never give the cut pixels back.

**`UiMediaNamer` promises `.webp` only to an entity this pipeline converts** (`VichImageResizableInterface`): any other keeps its own extension, rather than jpeg or png bytes under a name that lies about them. Files stored before an entity opted in, or copied by an import going around the pipeline, are brought back in line by:

```bash
php bin/console c975l:ui:media-optimize [--dry-run]
```

It goes through every concrete entity implementing `VichImageResizableInterface`, whatever its bundle, and calls `VichImageResizeListener::optimizeStoredImage()`: converted to webp and resized to `getImageWidth()`, a multi-size entity resized without touching its derivatives, a watermarked one only converted, a fixed icon left alone. The file keeps its name, so no row or link changes, and the block cache is invalidated afterwards. `--dry-run` lists the files without touching them; re-running it leaves the files already in line alone.

### Keeping the untouched upload

`processImage()` overwrites the uploaded file **in place** with its own downscaled webp conversion, so the original only exists between Vich moving it into place and that overwrite. An entity that wants it kept implements `Contract\VichOriginalKeepableInterface`:

| Method | Purpose |
| --- | --- |
| `getOriginalDirectory(): ?string` | directory relative to the project root (e.g. `"private"`), `null` to keep nothing - decided per entity, so an upload screen is free to offer the choice |
| `setOriginalFilename(?string $filename): void` | called back with the path written to, relative to that directory |

Unlike `VichPrivateFileInterface`, which *moves* the stored file out of `public/` and leaves nothing behind, this **copies**: the served derivatives stay where they are, the original joins them under a root of the entity's choosing, with the same base name and the same directory structure.

The extension is the one part of that path not derived from internal values. The stored file's own is forced to `webp` by `UiMediaNamer`, so it cannot be reused, and the only other source - the name the browser sent - is client input that would land on disk as a path. It is therefore decided on the **mime type read off the file's own bytes**, against an allow-list (`jpg`, `png`, `gif`, `webp`, `tif`); a type off that list is not kept at all rather than copied under a guessed extension.

Nothing serves or removes the copy: like the `-thumb`/`-highres` siblings, it is a plain file Vich knows nothing about, so the consuming bundle owns its lifecycle (see GalleryBundle's `GalleryMediaDerivativeCleanupListener`). And it weighs what the camera wrote — an entity keeping originals in a backed-up root is one whose backup grows by the full upload size, which is worth deciding on rather than defaulting to.

### Signing a photo

An entity whose uploads should carry the site's signature implements `Contract\VichWatermarkableInterface` (which extends `VichImageResizableInterface`), answering two questions and nothing more:

| Method | Purpose |
| --- | --- |
| `wantsWatermark(): bool` | `false` leaves every derivative untouched — a screenshot or a press photo is nobody's to sign, so this is decided per row rather than per entity class |
| `getWatermarkPosition(): ?string` | one of `POSITION_TOP_LEFT`/`TOP_RIGHT`/`BOTTOM_RIGHT`/`BOTTOM_LEFT`, or `null` to take the corner set site-wide |

The signature itself is a site graphic, not an entity's business: it is uploaded once for the whole site, under **two** roles — `Media::ROLE_WATERMARK_ON_LIGHT` and `Media::ROLE_WATERMARK_ON_DARK`, named after the background they are meant to be read against. `Service\ImageWatermarker` measures the average luminance of the very corner the logo is about to occupy and picks the one that will still be visible there: a dark signature disappears into a night sky and a white one into a snowfield, and a gallery holds both shots. A site that uploaded only one of the two gets it on every photo — readable or not, which is exactly what the [`files-ui` health check](#a-file-the-database-declares-and-the-server-no-longer-has) is there to catch when the second signature was never deployed.

Three configs of the `general` group govern the rest, all three expressed as a percentage of the image's own width, so a 600px thumbnail and a 2048px export carry the same signature at the same relative size:

| Config | Default | Purpose |
| --- | --- | --- |
| `ui-watermark-position` | `bottom-right` | the corner, for any entity not naming its own |
| `ui-watermark-width` | `13.75` | the logo's width (13.75% reproduces a 330px signature on a 2400px image) |
| `ui-watermark-margin` | `0.42` | the gap to the two edges its corner touches — `0` lays it flush |

The stamping happens **once per upload**, on the highres derivative, every smaller size then being cut from that already-signed image (see [Three sizes of one image](#three-sizes-of-one-image)): no size can end up carrying a different signature than its siblings, and a logo laid twice over the same pixels is impossible by construction. An entity with no derivatives of its own is stamped on its stored file instead. Nothing is ever stamped on the kept original (see [Keeping the untouched upload](#keeping-the-untouched-upload)), which stays re-processable.

**A photo is straightened before any of this.** GD decodes a jpeg exactly as stored and ignores the EXIF orientation tag entirely, so a photo shot upright comes out lying on its side — and its watermark stamped in a corner nobody asked for. `VichImageResizeListener` applies that tag itself, once, before measuring anything: everything the pipeline writes is webp, a format it saves without EXIF at all, so no downstream reader can rotate it a second time. `ext-exif` is a suggestion, not a requirement — without it, files are stored as GD read them.

---

## Site-wide media (favicon, logo, og-image)

A `Media` row isn't necessarily attached to a `Block` — it can instead hold one of a fixed set of site-wide graphics, identified by a `role`:

```php
use c975L\UiBundle\Entity\Media;

Media::ROLE_FAVICON;          // 'favicon'
Media::ROLE_APPLE_TOUCH_ICON; // 'apple-touch-icon'
Media::ROLE_APP_ICON;         // 'app-icon'
Media::ROLE_OG_IMAGE;         // 'og-image'
Media::ROLE_LOGO;             // 'logo'
Media::ROLE_LOGO_ON_DARK;     // 'logo-on-dark'
Media::ROLE_WATERMARK_ON_LIGHT; // 'watermark-on-light'
Media::ROLE_WATERMARK_ON_DARK;  // 'watermark-on-dark'
Media::ROLE_ERROR_IMAGE;        // 'error-image', repeatable
Media::ROLE_APP_SCREENSHOT;     // 'app-screenshot', repeatable
Media::ROLE_APP_OPENING;        // 'app-opening', repeatable
```

`app-opening` holds the pictures a native app shows full screen as it opens, stored 1600px wide for a tablet in portrait. Nothing here reads them: the API handing out the app's content does (BookBundle's listening JSON, as `openings`). A pool rather than a singleton, so changing the picture is uploading another and deleting the old one, each upload getting its own url that no app cache mistakes for the previous one.

`logo-on-dark` is the same logo drawn for a dark page, and the one role of the set a site is expected to leave empty: a logo whose lettering is black disappears into a dark navbar, and no filter lightens it without flattening the colours around that lettering. It is resized to the same 600px as `logo` and read through `site_media('logo-on-dark')`; a consumer falls back to `logo` when none was uploaded (see SiteBundle's navbar, which paints one or the other by theme).

`role` is unique per value, so there is at most one `Media` for each. Create/replace one the same way as any other `Media` (e.g. from your own app's settings form or a fixture), setting `setRole(Media::ROLE_FAVICON)` — `UiMediaNamer` then stores it under a fixed, predictable filename at the root of `public/` instead of the usual per-block path.

**Reading them costs no query per call.** `site_media(role)` answers the singleton roles from one preload kept in the cache under `MediaExtension::MEDIA_SINGLETONS_CACHE_TAG` (`media_singletons`). `site_random_media(role)` draws one row of a repeatable role (`error-image`): the ids of the role are cached under `MediaExtension::MEDIA_ROLES_CACHE_TAG` (`media_roles`, filled by `MediaRepository::findIdsByRole()`), the draw is made in PHP on every call so each render still gets a fresh pick, and only the row drawn is loaded, by its id. `BlockCacheInvalidationListener` empties **both** tags on any `Media` written or removed, whatever its role — a media leaving a role is as stale as one entering it, and the role it had is gone from it by the time the listener runs.

`favicon`, `apple-touch-icon` and `app-icon` are the three roles with a *fixed* spec (48×48 `.ico`, 114×114 `.png`, 512×512 `.png`, see `Media::FIXED_ICON_SPECS`): whatever is uploaded is fitted whole inside that exact size, never cropped, converted to that format, and stored under the role's own filename. A non-square upload is centered on padding, transparent on the `.ico` and opaque white on the `.png`, whose transparency iOS paints black on a home screen. Both accept an **SVG** on top of the usual PNG/JPG/GIF/WEBP, `Service\SvgRasterizer` rendering it to a 512px PNG the pipeline then downscales — a vector source giving a visibly cleaner icon than a small raster one blown up.

`og-image` accepts an SVG the same way, since no social network reads one: it is rendered at the og-image's own width (600px) and stored as `og-image.webp`, like a raster upload. So is the share image a Page or a URL owns alone (`Form\OgImageType`, which marks its `Media` with `markAsOgImage()`, as SiteBundle's and ConfigBundle's import providers do): same 600px width, same conversion, same refusal below. `logo` keeps its SVG as uploaded. A site-graphics import runs that same check (`SiteGraphicImportProvider`), skipping a file the conversion can't handle rather than storing it.

That rasterizing goes through `ext-imagick`, a Composer **suggest** rather than a requirement. Without the extension the two icon roles and the og-image simply keep accepting raster images only: `Validator\FixedIconFormat` refuses the SVG at upload time, listing the formats it does accept, rather than storing markup under an `.ico` or `.webp` name no browser can read. The same refusal covers an SVG ImageMagick can't render (its own internal renderer, used when the librsvg delegate isn't installed, chokes on a fair share of real-world markup) — so an icon is never silently broken, it is either converted or turned down.

A bundle needing the PNG of an SVG without touching the file (SocialBundle's network copies) calls `SvgRasterizer::rasterize($path, $width)`, which answers the PNG at that width, or null for anything that is not an SVG it can render.

### SVG text that isn't vectorized

An SVG served through an `<img>` is rendered as an isolated document: it reaches neither the page's `@font-face` rules nor its stylesheet. So an `<svg>` still drawing its text with a `<text>` element needs that font on the **visitor's own machine**, and falls back to whatever the renderer picks otherwise — the same story server-side, where `SvgRasterizer` flattens an icon role with the fonts the server happens to carry. Self-hosting the font on the site changes nothing; converting the text to paths (Inkscape: *Path > Object to Path*) is the fix, or embedding the font in the SVG itself as a `data:` url `@font-face`, which travels with the file and is no longer reported — as long as each `<text>` names that family itself, in its `font-family` attribute or its own `style` (matched without case, a `local()` source before the `data:` one being fine): text styled through a class, or naming no family at all, is still reported.

It is the one defect an author cannot see, their own machine being the one that has the font, so `Service\SvgTextDetector` looks for it and `Listener\SvgTextWarningListener` flashes a warning on the upload itself — hooked on `vich_uploader.post_upload` rather than on a CRUD controller, so a site graphic, a block's media and a gallery photo are all covered at once. A **flash, not a validation error**: the file is perfectly storable, it just won't look the same to everyone. The detector decides on content and never on the name (an icon role's stored file already carries the role's `.ico`/`.png` while still holding the uploaded markup), names the families each `<text>` depends on and the file does not embed, and is what the `svg-fonts` health check reuses to report the files already in place. Each of those rows carries its way out as advice (`SvgFontsHealthCheckAdviceProvider`): the menu entry that vectorizes the text, and why an SVG served as an image is worse off than the row says.

Retrieve it anywhere in Twig with the `site_media()` function, which returns `null` if none was uploaded yet:

```twig
{% set favicon = site_media('favicon') %}
{% if favicon %}
    <link rel="icon" href="{{ vich_uploader_asset(favicon) }}">
{% endif %}
```

---

## Site graphics

The favicon, Apple touch icon, logo, its dark-background twin, default Open Graph image, the two watermark signatures and the error-image, app-screenshot and app-opening pools are `Media` rows carrying a `role` (see [Site-wide media](#site-wide-media-favicon-logo-og-image) above for the roles themselves and how they are stored). `Controller\Management\SiteGraphicCrudController` is the screen that fills them, under *Management → Advanced → Site graphics*, gated by `site-role-editor`.

The index shows one button per graphic still missing: each opens the upload form with the role already picked and the choice frozen, so only the file is left to choose. `SiteGraphicAlertProvider` raises the same thing as a dashboard alert, for the four a site can't do without, plus the `app-icon` while `ui-pwa-enabled` is on — the dark logo and the two watermark signatures are offered as buttons but never nagged about, a site signing nothing, or drawing a logo that reads on both grounds, being a perfectly finished site. The buttons disappear once the eight singleton graphics exist — `error-image` is a pool, added through the plain "new" action, and so are `app-screenshot`, the screens the installed app's install dialog shows (see [The installable web app](#the-installable-web-app)), and `app-opening`, a native app's opening pictures.

**The error page draws from the pool.** `templates/bundles/TwigBundle/Exception/error.html.twig` is registered as TwigBundle's own error template, so every site shows the same page: the message of its status code (`error.text_<code>` in the `ui` domain, `error.text` otherwise) and one `error-image` drawn by `site_random_media()`, else one of the six `images/error-*.webp` shipped here. It extends the site's `layout.html.twig`, and a site's own `templates/bundles/TwigBundle/Exception/` is still searched first.

`SiteGraphicExportProvider`/`SiteGraphicImportProvider` plug them into ConfigBundle's **Export sync (everything)** shortcut and **Import content** screen: a singleton role matches by its own role on import, while the repeatable `error-image` pool is replaced wholesale (no natural key of its own to match against). `SiteGraphicMediaUsageProvider` is what makes the Media library say "this one is the favicon".

The `og-image` role is the one graphic offered an **alternative text** on that screen, the others being decoration a share never carries. `@c975LUi/layout.html.twig` writes it as `og:image:alt`, alongside the `og:image:width`/`og:image:height` the media library already holds as columns — stated only when known, a network reading them reserving the thumbnail's room before it loads. A template setting `ogImage` itself is the only one knowing what that image shows, so it says it next to it, in `ogImageAlt`.

`Form\OgImageType` embeds a single `Media` upload and its alternative text, for an entity of your own carrying a share image (SiteBundle's `Page`, ConfigBundle's `UrlMetadata`).

`Field\OgImageField` is the EasyAdmin field drawing that form type, `OgImageField::new('ogImage')` being all a CRUD controller writes: the widget, `required` false and the write screens only come with it. A field of its own rather than one of EasyAdmin's, an untyped field resolving to an `AssociationField` off the Doctrine mapping and a `TextField` refusing the `Media` outright ("can't be converted into a string", thrown on every page as soon as an image is set).

### A file the database declares and the server no longer has

A site graphic is uploaded on the server it serves from — it is not in the site's repository, so no deployment carries it. The day one is missing there, nothing says so: the row still declares it, the Site graphics screen still lists it, every export still carries it, and only whoever loads the page it belongs to sees the hole. A watermark signature missing in production had two days of photographs signed with the other one, silently, `ImageWatermarker` falling back rather than refusing to sign.

`Management\MediaFilesHealthCheckProvider` (kind `files-ui`, on ConfigBundle's **Health check** page) is what answers that: one row per file a `Media` or a `Font` row names, **error** when it is not under `public/`, ok when it is. Only the seven singleton roles keep a stable filename, so the ok row is what takes them back to green; everywhere else `UiMediaNamer` names the re-uploaded file anew, and the old url is retired instead — the provider declares itself exhaustive (see ConfigBundle's `HealthCheckExhaustiveInterface`), so a url a run no longer returns has its rows dropped rather than left standing in red. A media carrying a role links to the Site graphics screen, one without to the media library, and a font to its own — the screen the file is re-uploaded from, never merely the one it is listed on.

The check itself lives in `Management\AbstractDeclaredFilesHealthCheckProvider`, so a bundle covering its own uploads writes nothing but what declares a file:

```php
class GalleryFilesHealthCheckProvider extends AbstractDeclaredFilesHealthCheckProvider
{
    public function getKind(): string
    {
        return 'files-gallery';
    }

    protected function declaredFiles(): iterable
    {
        foreach ($this->galleryMediaRepository->findWithFilename() as $media) {
            yield ['filename' => (string) $media->getFilename(), 'label' => $media->getTitle(), 'editUrl' => $this->editUrl($media)];
        }
    }
}
```

A row may also name the **directory** its file hangs off, `public` being what it means when it says nothing:

```php
yield [
    'filename' => (string) $file->getName(),
    'label' => $product->getTitle(),
    'editUrl' => $this->editUrl($product),
    // Moved out of public/ once uploaded, its row still naming the path it had there
    'directory' => $file->getPrivateDirectory(),
];
```

That is what a file served by a controller rather than by the web server needs (see `Contract\VichPrivateFileInterface`): ShopBundle's digital items are moved to `private/` after upload, and looking for them under `public/` would report every one of them missing. This bundle's own `Media` rows yield `PrivateDirectory::resolve()` there, for a [PDF reserved to members](#pdfs-reserved-to-members). The row's identity stays the public url whatever directory holds the file — it is what the exhaustive purge retires a row by, and a private file has no address of its own to show instead.

Only the file a row *names* is looked for, never one derived from it: a thumbnail is rebuilt from the stored image (see [Three sizes of one image](#three-sizes-of-one-image)), where a named file gone is one nothing can bring back. SiteBundle covers its collection items this way, GalleryBundle its photographs and their self-hosted videos, ShopBundle its product pictures and digital items, BookBundle its covers and press files, CrowdfundingBundle its campaigns.

---

## Theme

The site's colors, fonts and light/dark mode are admin-editable config keys of the `theme` group, declared here because the `--c975l-*` custom properties they compile to are the ones this bundle's own CSS reads: `theme-color-primary`, `theme-color-secondary`, their two `-dark-mode` counterparts, `theme-color-background`, `theme-color-text`, `theme-font-family-title`/`-body`/`-accent` and `theme-mode` (`auto`/`light`/`dark`). `theme-color-primary` is also the back office's primary colour (see ConfigBundle's [Look](https://github.com/975L/CoreBundle/blob/main/ConfigBundle/README.md#look)).

The four base colors and the three families are **loaded with the very value SiteBundle's stylesheet falls
back on** — `#0a2d6b`, `#0a7ba3`, `#fbfcff`, `#04122c`, then `sans-serif`, `sans-serif` and `monospace` — so
the back office states the site's palette and type rather than showing seven empty fields (see ConfigBundle's
[seeded defaults](https://github.com/975L/CoreBundle/blob/main/ConfigBundle/README.md#seeded-defaults)).
A generic family matches no uploaded font, so it is written to `site-theme.css` as it stands and preloads
nothing. The two `-dark-mode` keys stay empty on purpose: their fallback is not a color but the light key
beside them (`var(--c975l-color-primary, …)`), so a site that sets no dark accent keeps its own, which a
value written in would freeze.

`Listener\ThemeVariablesCssListener` compiles them into `public/bundles/build/site-theme.css` on every change — a Doctrine listener on the `Config` entity, and a `CacheWarmerInterface` too, so a fresh file exists after a deploy even without an admin re-saving anything. The mapping is mechanical (`theme-color-primary` → `--c975l-color-primary`), so a new key needs no lookup table; a bare custom font name is quoted and gets a generic fallback appended (`"Cormorant Garamond latin 400", serif`) in case the `@font-face` fails to load, a value already holding a comma being a full stack the admin wrote and left alone. The quoting is what makes an uploaded family usable at all: unquoted, a name carrying a digit is not a valid `<custom-ident>` sequence, so every `font-family` reading that token is invalid at computed-value time and the text silently falls back to the browser's default.

What it compiles is every config whose **slug** starts with `theme-`, whatever its group (`ConfigRepository::findBySlugPrefix()`) — `theme-mode` excepted, being a choice rather than a CSS value. A satellite bundle declaring colors of its own therefore keeps them in its own back-office group next to its other settings, rather than scattering them into the site's `theme` screen: `c975l/gallery-bundle` ships its eleven `theme-color-gallery-*` in its `gallery` group, and each of its tokens reads the compiled `--c975l-color-gallery-*` with the bundle's own default as fallback. ConfigBundle's `theme-color-*` validation (a plausible CSS color, so a value cannot break out of its declaration) keys on the same prefix, group-independent too.

`Service\ThemeVariablesStylesheetProvider` contributes that file at **priority `0`**: after every bundle's compiled defaults (tagged 100) and before an app's own `assets/styles/themes/*.css` (auto-tagged at -100). That is what makes the admin's values win over the bundles and lose to a token the site took back.

`theme_variables_css()` returns the same compiled CSS as a string, for inlining where a `<link>` isn't possible — emails, chiefly.

---

## Cookie banner

```twig
<twig:c975LUi:Cookie:Consent />
```

Wraps [`vanilla-cookieconsent`](https://cookieconsent.orestbida.com/) v3 (MIT), served from this bundle (`public/js/cookieconsent.umd.js` + `public/css/cookieconsent.css`) rather than from a CDN: a third party must not receive the visitor's IP before any consent is given, and it keeps the CSP free of an external `script-src`/`style-src` host. Its Stimulus controller is registered lazily, so it only loads on a page that actually renders the component.

**The component carries its own guard**: it renders nothing unless `site-enable-cookie-consent` is on, so a layout includes it unconditionally. `url-cookies-policy` (optional) links the banner to your cookies page.

Deliberately binary — one non-essential category (`content`), two buttons (accept/reject), no preferences panel to build or maintain. That single category is what the [`video_iframe`](#videoiframe-consent-gated-third-party-embeds) block waits on before creating its real iframe.

---

## Audience measurement

```twig
<twig:c975LUi:Analytics:Tracker />
<twig:c975LUi:Analytics:Order order="{{ order }}" />
```

The service is a connector, chosen in `analytics-provider`: [Matomo](https://matomo.org/) (`matomo`) ships with this bundle, another one is added without touching the components (see [Adding an audience measurement provider](#adding-an-audience-measurement-provider)).

| Piece | Role |
| --- | --- |
| `Contract\AnalyticsProviderInterface` | One service: its slug and name, whether it is configured, the settings its driver starts with, the origin its script comes from |
| `Analytics\MatomoProvider` | Matomo (`matomo`), from `analytics-matomo-url` and `analytics-matomo-id`: both filled is what turns it on, there being no separate switch |
| `Service\AnalyticsTracker` | The provider in use, if registered and configured - the one place every measure asks |
| `Twig\AnalyticsExtension` | `analytics_enabled()`, `analytics_provider()`, and `matomo_enabled()` kept for c975l/payment-bundle up to v6.25 |
| `components/Analytics/Tracker.html.twig` | The page view, rendered by this bundle's layout |
| `components/Analytics/Order.html.twig` | A paid order, `{id, grandTotal, subTotal, tax, shipping, discount, items: [{sku, name, category, price, quantity}]}` in units, rendered by the page a buyer lands on |
| `assets/js/analytics.js`, `analytics-order.js` | The `analytics` and `analytics-order` controllers, generic: their driver map loads the provider's driver by slug |
| `assets/js/analytics-matomo.js` | Matomo's driver: `start(settings)` queues the page view and loads `matomo.js`, `trackOrder(order)` its e-commerce calls |

**Both components carry their own guard**: nothing is rendered unless a provider is in use, so a layout includes them unconditionally and nothing is ever sent to a tracker that never loads. Their controllers are registered lazily, and this bundle's own layout preconnects the provider's origin — a third-party host whose DNS lookup and TLS handshake would otherwise only start once that JS runs.

**Deliberately outside the cookie banner.** Matomo is meant for a CNIL-exempt setup — self-hosted, anonymized IP, no cross-site tracking, cookie under 13 months, Do Not Track honored — which is exactly what this bundle's cookies model tells the visitor, offering Matomo's opt-out link. If your instance, or another provider, isn't configured that way, gate the components yourself before filling its settings.

### Adding an audience measurement provider

1. A service implementing `Contract\AnalyticsProviderInterface`, auto-tagged `c975l.analytics_provider`: its slug, its name, `isConfigured()` and `getSettings()` from its own `configs.json` entries (named `analytics-<slug>-*`), `getOrigin()`.
2. A driver beside `assets/js/analytics-matomo.js`, registered in the driver map of `assets/js/analytics.js` under the same slug: `start(settings)` and `trackOrder(order)`.
3. Its slug added to the `choices` of `analytics-provider`, and its section in `templates/models/france/providers/analytics-<slug>.<locale>.html.twig` (a site can add one under `templates/bundles/c975LUiBundle/`).

## Domain verifications

The proofs of ownership third-party services ask for - Pinterest's `p:domain_verify`, Meta's `facebook-domain-verification`, Bing's `msvalidate.01` - go in **`ui-domain-verifications`**, as `name=value` pairs separated by commas: this bundle's layout prints one `<meta name="…" content="…">` per pair on every page (`domain_verifications()`, `Twig\DomainVerificationExtension`), an entry missing either side being skipped. A new service needs no code, only one more pair. Google Search Console is better verified through a DNS TXT record: it opens a *Domain* property, covering every subdomain and both protocols, where a meta tag only proves one URL prefix.

---

## Media Library

A `Media` row can be attached in several ways depending on the consuming bundle: to a `Block`, directly to another entity (e.g. a Page's og-image), or as a site-wide `role`. `MediaCrudController` provides a single EasyAdmin gallery browsing every `Media` regardless of how it's attached, with a click-through to edit its metadata (alt, caption, credits, CSS classes...). Site-wide role graphics stay read-only there — they keep being managed by `SiteGraphicCrudController` (this bundle's own, alongside the roles themselves), and their thumbnail links straight to that screen rather than to the library's own edit form, for a user holding the `site-role-editor` permission it gates itself with. Without it the thumbnail is no longer a link at all. Detail is disabled: every thumbnail opens a form, the only page rendering the file itself.

The library itself is gated by **`site-role-editor`**, the same dynamic role as every other c975L CRUD — browsing it and fixing an alt text is editing content. It used to hardcode `ROLE_ADMIN` on the grounds that UiBundle must stay standalone, but `index()` already read `site-role-editor` off `ConfigServiceInterface` for its own gallery, so that argument had stopped holding. Creating a new `Media` directly from this library (with no `Block` yet) takes the same role, so an editor adds an image straight from here — the `ui-media-add` guided project walks it.

**Deletion is bounded by usage**, the counterpart of opening it to the editor: a `Media` still attached to a block, to a page or to a site-wide graphic is not removed whoever asks, the flash naming it instead. What blocks it is `MediaUsageRegistry` — the very registry feeding the "used in" list of the edit form (`Form\MediaUsagesType`), so what an editor reads there is exactly what refuses the deletion here. The refusal is held in `deleteEntity()` too, and the library has no batch delete: EasyAdmin's would reach `deleteEntity()` without the explanation.

The gallery shows 20 thumbnails and offers **20 · 50 · 100** under its paginator, like every other back-office list: `Management\PaginatorPageSize` reads the size from a `pageSize` query parameter (validated against those three before it reaches a `LIMIT`) and `templates/management/paginator.html.twig` offers them as links, both wired for every CRUD at once in ConfigBundle's `DashboardController::configureCrud()` — EasyAdmin's own paginator only knows one fixed size. The sizes offered come from the `page_sizes()` Twig function (`Twig\PageSizeExtension`), so overriding the template alone can't offer one the service would refuse.

UiBundle registers its **own** menu entry for it (`Management\MenuProvider`, the `media` item), the one entry of this bundle the sidebar keeps `essential`. That was not always so: the entry used to belong to SiteBundle, on the grounds that ConfigBundle owns the menu mechanism and already depends on UiBundle. It moved here because a site running Config + Ui plus a satellite bundle but no SiteBundle had no media library in its back-office at all. Being a menu entry with a `description` of its own, it also gets its step in the onboarding tour for free (see `OnboardingStepBuilder`) — nothing to declare for that.

`Media::$url`/`Media::$description` back the per-project link and text of the `portfolio_grid` kind (see `MediaUploadType`'s `portfolio_grid` context) - a project card's title reuses the existing `$label` field. That link only opens a tab of its own when it leaves the site (it starts with `http`): a project just as legitimately points at a page of this very site - a real `Page` written for it, which wins over the shared detail page - and sending the visitor out of their tab for it would be wrong. The `collection` block's own `portfolio` variant reads it the same way (`blocks/CollectionItem.html.twig`).

Attaching more than one `Media` to a `hero` block lays them out beside the text in one of two ways, picked with its "Media layout" field (`HeroType::$mediaLayout`). A single attached media keeps the plain static image whichever is set, and an unset value reads as `slideshow`, so every hero stored before the field existed renders exactly as before.

- `slideshow` (the default) cycles through them in a pure-CSS crossfade, 6s per slide, no JS, disabled under `prefers-reduced-motion` - see `.hero__media--slideshow`.
- `grid` shows all of them at once in three columns, as square tiles bordered by the section's own tone (`--section-border`) over an opaque plate (`--hero-media-grid-background`, white) rather than a card surface - a logo wall, a set of icons. A mark is drawn for one background, so the plate keeps its colors from mixing into the hero's; for the same reason the tiles carry no `:hover` - they are not links. Nothing animates, so nothing can collide - see `.hero__media--grid`.

Both live in `sass/_page-sections.scss`. `BlockType::HERO_MEDIA_MAX` caps a hero at 9 medias, for the slideshow's sake: its keyframes can't read the slide count, so each slide's turn is a `:nth-child` delay and each count both a `[data-count]` duration and its own `@keyframes`, holding a slide opaque for exactly its share of the cycle - all three generated from `$hero-slide-max`, and an image past that cap would silently collide with an earlier slide's timing. One cap covers both layouts rather than a validation branch reading `mediaLayout` from inside `BlockType`'s `PRE_SUBMIT` listener. The tiles carry no color filter of their own: a site whose icons are monochrome and sitting on a dark flat inverts them from its own `app.css`, which is where rules overriding a bundle's classes belong.

A `hero` block's "Show image as a full-width background" toggle (`HeroType::$hasBackgroundImage`) instead shows the first attached image full-bleed behind the centered text, dropping the side-by-side layout and slideshow - see `.hero--has-bg` in `sass/_page-sections.scss`. That backdrop is a real `<img class="hero__bg">` rather than a CSS `background-image`: a background needs a `style` attribute, which a CSP nonce never covers (nonces only ever apply to `<style>`/`<link>` *elements*).

A `hero` also takes a **video** (`video/mp4`, `video/webm`, `video/ogg` - the same three formats as the `video` kind, the ones every browser's `<video>` can play). It is told apart from the images by its mimetype in `blocks/Hero.html.twig`, exactly as `blocks/Video.html.twig` tells a player's file from its cover, and it needs no toggle of its own: a video only ever makes sense filling the section, so it turns the background mode on by itself and drops the side-by-side layout whatever `hasBackgroundImage` says. It plays `autoplay muted loop playsinline`, with no `controls` - muting is not an option offered to the editor, a background printing no controls giving a viewer no way to turn sound off, and no browser autoplaying an unmuted video anyway.

The `<video>` carries **no `autoplay` attribute**: playing it is `assets/js/hero-video.js`' call (the `heroVideo` Stimulus controller, lazily registered like every other one in `assets/controllers.js`). An attribute is honored before any script runs and nothing can take it back afterwards, where the controller reads `matchMedia("(prefers-reduced-motion: reduce)")` first and follows it for as long as it is connected - a preference turned on mid-visit pauses the video where it stands. It also plays only while the video is on screen (an `IntersectionObserver`), so one further down the page is not downloaded before anyone scrolls to it: the `<video>` carries `preload="none"`, and under reduced motion the controller only raises it to `metadata` once on screen, for the first frame. It **pauses**, never hides: a background video has no visible pause control (WCAG 2.2.2), and a frozen frame goes on filling the section where `display: none` would bare the dark overlay under it. With no JavaScript at all nothing is fetched, which is the point of leaving `autoplay` out: the section keeps the image uploaded beside the video, a still picture the title reads over exactly as it does over a background image.

An image uploaded **beside** the video is that same `<img class="hero__bg">` any other hero gets, printed right before the video and covered by it once it plays - both absolutely placed under the one `.hero__bg` rule, so the later one in the DOM wins. It is worth uploading: it is the section's LCP element, painted at once while megabytes of video download, and what is left if the video never loads at all. `HeroVideoBackgroundTest`, `HeroVideoMotionTest` and `HeroMediaTypesTest` lock the three halves of this - markup, controller, and the kind's accepted formats.

**On paper none of it is printed**: `@media print` drops `.hero__bg` - and a `banner_title`'s own `.banner-title-img` - along with the room a background video was given. Printing is outside the color modes altogether (SiteBundle's `sass/_print.scss` forces black ink on white paper, every painted ground dropped with it, the fixed dark voile these two blocks paint included), so a title left over its own photograph would come out black on it. The block prints as the plain heading it holds. `PrintedBackgroundMediaTest` locks both.

A background video also gets **room of its own**: `object-fit: cover` crops the shot to whatever height the section ends up with, and a hero holding a short title - or none at all - is only as tall as its own paddings, which leaves a strip of video rather than a picture. `.hero--has-bg:has(.hero__bg--video)` therefore sets `min-height: var(--hero-video-min-height, 70vh)` and centers the text in it, the section becoming the column its `.section-wrap` is the single item of. The rule is deliberately scoped to the video: a background image reads fine at any height, and every hero already carrying one goes on rendering exactly as it did. The token is declared nowhere, like the rest of the hero's, so a design opening on a taller or shorter shot sets it in its own `theme.css` (it is offered, commented out, in the scaffolded `ui.css`).

The block showcase shows both looks side by side: `BlockFixtureProvider` gives `hero` a `video` variant next to its default one, and `BlockFixtureMediaAttacher` reads that variant's name to attach the placeholder video (plus one single image as its still) to it alone - the same way `slider` shows its default and `freeflow` layouts together.

A hero's typographic scale is retunable without touching its rules, through five custom properties each read with the bundle's own value as its fallback: `--hero-title-size` (`clamp(40px, 6vw, 66px)`), `--hero-title-letter-spacing` (`-0.01em`), `--hero-title-line-height` (`1.03`), `--hero-sub-size` (`19px`) and `--hero-sub-max-width` (`480px`). They are declared nowhere, so a site setting none of them renders exactly as before - a design wanting a bigger, tighter hero sets them in its own `theme.css` instead of restating `.hero__title`/`.hero__sub`.

A hero's two call-to-action buttons are both optional, the primary one as much as the secondary: a button is only rendered when it holds **both** its label and its url (a label alone would print a box linking to the current page, a url alone an empty clickable box), and the row itself disappears when neither is set, rather than leaving its margins behind under the title.

A `hero` block's "Heading level of the title" field (`HeroType::$titleLevel`) picks between `h1` and `h2`. Leave it on `h1` when the hero opens the page and carries its real title; switch it to `h2` when the page template already prints its own `<h1>` above the blocks, two `<h1>` on one page being announced by screen readers as two top-level headings.

### Headings and the `<section>` element

Every section-level kind whose title is optional (`section_cards`, `flex_columns`, `section_features`, `comparison_table`, `portfolio_grid`, `collection`, `text_section`, `feature_bar`) follows the same two rules, both of them what the W3C validator asks for:

- with an eyebrow but no title, the eyebrow *is* the section's heading and renders as `<h2 class="section-eyebrow">` instead of `<p>` — it keeps its exact eyebrow look, and the slots' own `<h3>` no longer skip a level down from the page's `<h1>`;
- with neither, the wrapper renders as a `<div>` instead of a headingless `<section>` (same rule already applied to the `form` block).

`feature_bar` is the one whose head is *usually* absent: a reassurance band commonly stands on its items alone, and the `<div>` is what it renders as then. Typing an eyebrow or a title turns it into a `<section>` — which is also why it zeroes its own bottom margin, SiteBundle's page-wide `section { margin: 1em auto }` reaching it only in that shape and hanging a step under it the rhythm never declared.

`text_section` derives its in-page anchor from that same heading: from the title, or from the eyebrow when there is no title (`TextSectionType`), so moving a heading from one field to the other doesn't silently drop the anchor other pages may link to.

`cta_band`, `expertise_banner` and `process_steps` are not concerned: their title is a required form field, so their `<h2>` is always there.

`collection` and `portfolio_grid` follow that same rule one level down, for the items they draw: each item's title is an `<h3>` under a block that has a head and an `<h2>` under one that has none, unless the editor picks a level on the block's own **Items title level** field (see "Items title level" above). `portfolio_grid` also drops its head altogether when neither a heading nor a "see all" link fills it, rather than leaving its margins standing over the projects.

A `card` block's own **Level** field stays the editor's call — picking `h3` for a card sitting under a section that has no heading at all still skips a level.

### Image dimensions and layout shift

Every upload records the stored file's own pixel size in `Media::$width`/`$height` (see `VichImageResizeListener`, reading through `ImageDimensionsReader`), so the templates rendering a media can emit real `width`/`height` attributes on the `<img>`.

This is what removes the layout shift Lighthouse reports as CLS, and the `img-responsive` class can't do it: `max-width: 100%; height: auto` keeps an image fluid, but tells the browser nothing about its proportions *before* the file is downloaded — so the box collapses to nothing and the rest of the page jumps once the image arrives. The two are meant to be combined, not chosen between: the attributes let the browser derive an `aspect-ratio` and reserve the right rectangle, then `height: auto` takes over for the actual rendering.

That `height` is mandatory, not decorative. HTML `width`/`height` attributes map to CSS *presentational hints* on the `width`/`height` properties, and a hint only loses to author CSS for a property that CSS actually declares — so a rule shaping an image without ever declaring `height` leaves `height="800"` in charge, and any `aspect-ratio` it sets is ignored once both dimensions are definite. Any sass rule targeting the `img` element must therefore settle its own height, which `tests/Assets/ImageAspectRatioHeightTest` locks for the rules that set an `aspect-ratio`.

Both fields stay editable in the media form, pre-filled with the detected values. Raster formats are measured with `getimagesize()`; an SVG is read from its `width`/`height` attributes, falling back to its `viewBox` when those are absent or expressed in relative units (`100%`, `em`). A media with nothing measurable (PDF, audio, video) simply keeps empty fields.

Because they stay editable, both forms exposing them (`Form\MediaUploadType` for a Block's uploads, `Controller\Management\MediaCrudController` for the media library) run **`Service\MediaDimensionsFiller`** on submit: an entry saved with *both* inputs blank means "unknown" and gets the detected size back, rather than erasing it. A single filled field is enough to leave the media alone — a width typed without a height is a deliberate pair.

Being admin-typed, those fields also accept a CSS length (`50%`, `100px`, `auto`), which an HTML `width`/`height` attribute silently discards. **`Media::getIntrinsicWidth()`/`getIntrinsicHeight()`** return the value only when it's a bare pixel count, so a template can tell a known intrinsic size from a CSS length. Both answer `null` while a language shows a file of its own, whose dimensions were never measured.

Medias uploaded before this existed keep empty fields until you backfill them:

```bash
php bin/console c975l:ui:media-dimensions
```

It only fills a row that has none, so a value typed by hand survives, and it can be re-run at will.

The reserved rectangle fixes the shift, not the delay: the one above-the-fold image likely to be the LCP element should also opt out of lazy-loading, with `priority` on `<twig:c975LUi:Image:Image>`, `<twig:c975LUi:Image:Icon>` or `<twig:c975LUi:Image:Link>` — it renders `loading="eager" fetchpriority="high"` instead of the default `loading="lazy"`. Use it on that one image only; marking everything as priority defeats the point. `<twig:c975LUi:Image:Zoom>` takes the same prop the other way round: the picture a page is built around being above the fold, it is eager by default, and `:priority="false"` puts one placed further down back to lazy. `<twig:c975LUi:Blocks:Blocks>` passes `priority` to its first two blocks itself (`render_block(block, priority: true)`), a text hero being often followed by the picture the page opens on: the `image` and `video` adapters hand it to their component, and `BlockExtension` rewrites the first non-svg `<img>` of the html into `loading="eager" fetchpriority="high"`, whatever kind drew it - cached under a key of its own, so a block moved off the top doesn't keep it.

An image drawn from a bare path has no `Media` to read its size from — a book's cover, a serie's. **`ui_image_size(src)`** (`Twig\ImageSizeExtension`) measures the file under `public/` through the same `ImageDimensionsReader`, answering `{width, height}` or `null` for a remote url, a missing file or a path climbing out of `public/`. `<twig:c975LUi:Image:Link>` calls it when given neither `width` nor `height`, so its `<img>` reserves its box with nothing to pass.

### Declaring where a Media is used

UiBundle only knows about `Media`/`Block`; it has no visibility into which entity of a consuming bundle owns that Block, or holds a direct reference to a Media (like a Page's og-image). Each bundle that knows this can contribute that information:

1. Implement `MediaUsageProviderInterface` in your bundle - no tag needed, it's auto-discovered like `BundleWhatsNewProviderInterface`.
2. Return, for a given batch of already-loaded `Media` rows, the places they're used.

```php
use c975L\UiBundle\Contract\MediaUsageProviderInterface;
use c975L\UiBundle\Entity\Media;

class MyMediaUsageProvider implements MediaUsageProviderInterface
{
    public function getUsages(array $medias): array
    {
        // [mediaId => [['label' => string, 'url' => ?string, 'binned' => bool], ...], ...]
        return [...];
    }
}
```

`url` can be `null` for a purely descriptive entry (no admin page to link to). Every registered provider's results are merged and shown in the "Used in" field of the Media Library's edit page.

`binned` (optional, `false` by default) says the owner of that usage is soft-deleted rather than gone - a Page moved to the bin, say. Report the usage as it stands and mark it: dropping it instead would make the media read as unused, and hand it to the delete button. A media whose *every* usage is binned is left out of the Media Library's gallery (a link on the gallery shows them back) and skipped by the `svg-fonts` health check - nothing is deleted, and restoring the owner brings the media back on its own. A media used nowhere at all is never hidden: it has no owner to be in the bin, and the library is where an admin finds those again.

---

## Automatic CSS injection

UiBundle provides a mechanism for bundles to declare their stylesheets automatically, without requiring manual `@import` or `<link>` additions in each application.

### How CSS injection works

1. Each bundle that provides CSS implements `BundleStylesheetProviderInterface` and registers itself with the `ui.stylesheet` service tag, saying through its `priority` where its sheet belongs in the cascade. An app implements the same interface and tags nothing — see [From the app itself](#from-the-app-itself).
2. UiBundle collects all tagged providers at compile time (ordered by `priority`, highest first).
3. The `bundle_stylesheets()` Twig function returns the resolved list of URLs, ready for use in a layout template.

In `kernel.debug`, `bundle_stylesheets()` returns each bundle's stylesheet separately, for instant reload on every CSS edit. Outside debug (prod), it instead returns a single URL pointing to `public/bundles/build/site.css`, a concatenation of every registered local stylesheet built by `StylesheetCacheWarmer` (auto-registered, runs on `bin/console cache:warmup` / on first request after a cache clear - like any optional Symfony cache warmer). CDN stylesheets (absolute URLs) are excluded from that file and keep being linked on their own in both cases.

A sheet generated under `public/bundles/build/` — the compiled theme variables, the uploaded `@font-face` rules, and `site.css` itself — goes through no asset manifest, so it is linked with its own mtime as a `?v=` query param. Without it, a color or a font changed in the back-office keeps showing its previous value until a hard reload, that directory being served `immutable` for a year by the sites' `.htaccess`.

That directory is the `c975l_ui.build_dir` parameter, `bundles/build` by default and relative to `public/`: an app running a second context against its own database (a demo) sets its own in `config/services.yaml`, or each context's flush overwrites the other's theme and fonts. Its edge slashes are trimmed at compile time, and an empty value fails the container build.

That directory sits under `public/bundles/`, which `assets:install` empties of every folder that is not a bundle's - and a `composer update` runs it right after the `cache:clear` that had just filled it. `Listener\BuildDirRestoreListener` writes it again once a successful `assets:install` ends (theme variables, uploaded fonts, then `site.css` and `admin.css`), so a site keeps its colours and fonts across an update.

A **"Recompile stylesheets"** dashboard tile (`ROLE_SUPER_ADMIN`, Maintenance) rebuilds that file on demand. Saving a `theme-` config already rebuilds it, but an edit to a site's own `assets/styles/themes/*.css` is a file change no entity event reports — without the tile it would only reach the compiled sheet at the next `cache:warmup`, which on a managed host with no console never comes.

### Where the form layer lives

`sass/_forms.scss` styles the bare form controls (`input`, `select`, `textarea`, `label`, the submit button, radio/checkbox rows) and belongs here rather than in SiteBundle: the c975L bundles require `c975l/core-bundle` and none requires `c975l/site-bundle`, so UiBundle is the only floor a form rendered by ShopBundle, BookBundle or PaymentBundle can count on — and UiBundle renders forms of its own (the `Form`/`FormField` builder, `components/Form/Form.html.twig`, the block and captcha form themes).

Its `--input-*`, `--form-*`, `--label-*` and `--required-color` tokens are still declared by SiteBundle's `sass/_variables.scss`, the admin-editable theme contract — see [Token defaults](#token-defaults) for how they resolve without it. Override the width every form is laid out on with `--form-width` (defaults to `min(70vw, 1000px)`) — it is the measure a form is given when it has the page to itself, applied as `min(var(--form-width), 100%)`, so a form dropped into a narrower column stays inside it.

A label reads `--form-label-color`, defaulting to `--black` so it follows the page into dark mode on its own — set that token rather than `--black` for a design whose labels alone read differently, `--black` also carrying `.lead` and SiteBundle's `--navbar-text` default. A focused field keeps `--form-input-color`, the ink it has at rest: focus is marked by the border and the ring, not by a change of text color.

A field turns green or red as soon as it has been judged, replacing the blue focus ring. Two sources, one look: the browser's own constraint validation (`required`, `pattern`, `type="email"`, `minlength`…) through `:user-valid` / `:user-invalid`, and the `.success` / `.error` classes the `password` controller writes for the checks HTML cannot express. `:user-*` rather than `:valid` / `:invalid` on purpose — the latter match from page load and would paint an untouched form red before the visitor typed anything. Green is restricted to fields actually declaring a constraint: `:user-valid` matches any touched field, and turning a free-text input green says nothing. Retune both through `--input-valid-border-color` / `--input-invalid-border-color` (and their `-shadow-` pair), which default to the site's success/danger button colors.

### Token defaults

`sass/_tokens.scss` declares a default for every custom property this bundle reads but does not own — SiteBundle's whole theme contract. It exists because an unresolved `var()` with no fallback makes its entire declaration invalid, so a missing token is a card with *no* border rather than a slightly off one, and the c975L bundles require `c975l/core-bundle` while none requires `c975l/site-bundle`.

They sit in `@layer ui-defaults`, and that layer is the point: a layered rule always loses to an unlayered one whatever the source order, so SiteBundle's `:root`, the admin's compiled `bundles/build/site-theme.css` and a site's own `theme.css` all win without anything having to be sequenced — the two bundles' stylesheet providers share `priority: 100`, so their relative order is not something either can rely on. Nothing else in this bundle is layered, and `TokenDefaultsTest` fails if a token is read without a default, if a default is declared for a token nothing reads, or if a second layer appears.

They are declared on `:root, [data-theme]`, never on `:root` alone — and a site's own theme file has to declare on that same pair, which is how `scaffold/assets/styles/themes/ui.css` ships. A `var()` written inside a custom property's value is substituted where that declaration sits, not where the token is finally read, so a derived token (`--surface-alt`, `--border-color`, the `--section-bg-*` family) would otherwise resolve once against the root palette and descend already computed. Declared on both, any element carrying `data-theme` recomputes the whole chain against the palette in scope — which is what lets a single card or a single section open a second color ambiance below the root.

Values are light-mode only. Dark mode is SiteBundle's (`sass/_theme-dark.scss`); with that bundle absent there is no dark theme to follow.

The brand color is two tokens, and which one a rule reads is decided by what it does with it. `--primary` is the **fill**, painted on the page — a button's background, a chip, a band. `--primary-ink` is that same color as **ink**, read against the page — text, an outline, a rule, a focus ring. They are the same value here and part company in dark mode, where SiteBundle lightens the ink and leaves the fill its hue: a rule writing with `--primary` on a dark ground therefore stays the dark brand color and disappears into it. `PrimaryInkRoleTest` fails if any ink property (`color`, `outline`, `border-*`, `text-decoration-color`, `caret-color`, `fill`, `stroke`) reads `--primary`, the one listed exception being a label on a flat that inverts to a stated white. When `theme-color-primary` is too light to reach 4.5:1 against `theme-color-background` (white when unset), `ThemeVariablesCssListener` also writes `--c975l-color-primary-ink`, the primary darkened just enough, which `--primary-ink` reads before `--primary`: links and headings stay readable, buttons and bands keep the brand colour. The `ui-theme-colors` guided project walks both primary colours, and `ui-pwa-play-store` the two Android settings.

`scaffold/assets/styles/themes/ui.css` is the catalogue of those tokens, installed by `c975l:scaffold:install`: every one of them commented out at its default, so the lines a site leaves active read as exactly what its design decides. One such file per bundle, each holding what that bundle reads — this one travels with UiBundle, so a site running ShopBundle or BookBundle without SiteBundle still gets its whole retunable surface. Colors and fonts are deliberately absent, being admin-editable, and so are the per-variant `--section-*` tokens. `ScaffoldThemeTest` fails if a declared token is missing from it, if a value shown there is no longer the one in force, or if a line ships uncommented.

### The reading measure

`--reading-max-width` is the column body copy is laid out on — SiteBundle declares it, this bundle reads it with `min(75ch, 90vw)` as its fallback. Every block that *is* body copy shares it rather than carrying a length of its own: `.slider`, `.slider-single`, `.image-compare` and `.readmore`. They each used to hardcode 800px, which sat edge to edge on a viewport of exactly that width and drifted apart from the text they sit with. A site retuning its measure now moves all of them at once.

Sections are wider than body copy and keep their own measures, but through tokens too rather than bare lengths: `--section-wrap-max-width`, `--section-head-max-width`, `--hero-text-max-width`, `--hero-media-max-width`, `--cta-band-text-max-width` and `--alert-max-width`. A section's title takes the whole width of its section and wraps only when it runs out of room; the sentence under it (`.section-lead`) stops at `640px`. Setting `--section-head-max-width` gives both the same measure. `ReadingMeasureTest` fails if a column-wide rule goes back to a bare length, or if a section measure is written without a token.

### Adding CSS from your bundle

**Create a provider class** in your bundle:

```php
use c975L\UiBundle\Contract\BundleStylesheetProviderInterface;

class StylesheetProvider implements BundleStylesheetProviderInterface
{
    public function getStylesheets(): array
    {
        return [
            'bundles/mybundle/css/styles.min.css', // local public asset
            'assets/styles/themes/mybundle.css', // the app's own sheet, served by AssetMapper
            'https://cdn.example.com/lib/styles.min.css', // CDN URL, passed through as-is
        ];
    }
}
```

**Register it with the tag** in `config/services.yaml`:

```yaml
services:
    MyBundle\Service\StylesheetProvider:
        tags:
            - { name: 'ui.stylesheet', priority: 10 }
```

A path starting with `assets/` is one of the *app's* own sheets — its theme files — rather than a bundle's compiled one under `public/`. It is read from the project root instead, being an AssetMapper source never copied there, and `bundle_stylesheets()` drops that prefix before asking AssetMapper for its URL, the `assets/` directory being its root. Registering them is what folds a site's theme into the single `site.css` the bundles already share: AssetMapper never merges CSS, so a site splitting its theme one file per bundle would otherwise pay one request each.

The `priority` attribute is optional (default `0`). Higher priority providers are injected first — use a high value (e.g. `100`) for reset/base styles that must load before others.

### From the app itself

A site registers its own theme files the same way, minus the tag: `config/services.yaml` belongs to the app, and the `c975l:scaffold:install` command that writes the theme files may not edit it. So a service merely *implementing* `BundleStylesheetProviderInterface` is tagged at compile time, below every bundle's priority range — which is exactly where a site's theme has to load, after every sheet it means to retune.

```php
namespace App\Service;

use c975L\UiBundle\Contract\BundleStylesheetProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class ThemeStylesheetProvider implements BundleStylesheetProviderInterface
{
    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    // Every sheet the site owns, its own ones first and its themes after them, so a theme retunes what precedes it
    public function getStylesheets(): array
    {
        $stylesheets = [
            ...$this->sheetsIn('/assets/styles'),
            ...$this->sheetsIn('/assets/styles/themes'),
        ];

        return array_map(fn (string $path): string => substr($path, \strlen($this->projectDir) + 1), $stylesheets);
    }

    // A sheet is contributed through its minified twin when one sits beside it, and the source is then skipped rather than sent along with it: the two hold the same rules, and site.css would carry every one of them twice
    private function sheetsIn(string $directory): array
    {
        $sheets = [];
        foreach (glob($this->projectDir . $directory . '/*.css') ?: [] as $path) {
            if (str_ends_with($path, '.min.css')) {
                continue;
            }

            $minified = substr($path, 0, -\strlen('.css')) . '.min.css';
            $sheets[] = is_file($minified) ? $minified : $path;
        }

        return $sheets;
    }
}
```

Globbing both directories rather than listing files means a sheet added to `assets/styles/` is contributed without touching the provider — and, `assets/styles/app.css` being one of them, that its `import './styles/app.css'` in `assets/app.js` can go: what the provider returns is what the compiled `bundles/build/site.css` holds.

**The minified twin is optional and generated, never hand-written.** A site that produces none contributes its sources exactly as before. One that does gets its theme through a real CSS parser instead of through the compiled sheet's comment stripper — which matters because a theme file is deliberately almost all comments, and because a `/*` inside a quoted value is a thing a regex cannot see and a parser can. Sass compiles a plain `.css` file, so no new tool is involved:

```bash
sass --no-charset --style=compressed --no-source-map assets/styles/themes/ui.css assets/styles/themes/ui.min.css
```

Generate it wherever the site's other build steps run, and commit the twin alongside its source: what ships has to be the pair, or the compiled sheet serves yesterday's tokens.

Nothing to add to `config/services.yaml` — autowiring registers the class, and the compiler pass does the rest. Do **not** copy the tagged snippet above into an app: any priority a bundle also uses puts the site's theme ahead of that bundle's sheet, which then overrides the theme rather than the other way round.

### Using it in a layout template

Call `bundle_stylesheets()` in the `stylesheets` block of your layout:

```twig
{% block stylesheets %}
    {% for stylesheet in bundle_stylesheets() %}
        <link rel="stylesheet" href="{{ stylesheet }}">
    {% endfor %}
{% endblock %}
```

Local paths are resolved to absolute versioned URLs via Symfony's asset package. CDN URLs (starting with `http`) are returned as-is.

### No inline styles

`templates/layout.html.twig` calls `csp_nonce('style')` on every page, and EasyAdmin's own layout does the same on every management page. From CSP2 on, a directive carrying a nonce ignores `'unsafe-inline'` altogether — so a `style="..."` attribute, and any rule a script writes onto an element (`el.style.top = …`, `el.style.cssText = …`, `el.setAttribute('style', …)`), is dropped by the browser. Silently, on the sites that have a CSP, and nowhere else.

Nothing in this bundle's front and management templates carries one any more, and no script writes one. Two forms are authorized in their place:

- **A class**, for anything that isn't computed at render time — that is, nearly everything. `sass/management/_block-collection.scss` and `sass/management/_form-fields.scss` hold the rules the back-office scripts used to write themselves.
- **A `<style>` element carrying the nonce, from JS only**, for a value only the running page knows. `assets/js/nonced-style-element.js` builds that element and appends it to the `<head>` — `assets/js/block-edit-overlay.js` uses it to place a button on measured coordinates.

  **A template may not do the same.** A `style` element is metadata content: the HTML spec allows it nowhere but the `<head>`, and a block renders mid-page, so a validator run over any page holding one reports it — which is exactly what a `banner_title` and every `flip_card` on a page used to cost. A per-instance value written server-side is a **step** instead: a closed list of classes, each pointing a token at one of a few values (`banner_title`'s height, a `flip_card`'s ratio, a block's corners and shadow). What that costs is the free value; what it buys is markup that validates, and a database holding no CSS.

  `BlockExtension` still substitutes the `data-ui-nonce` marker a block template may write on a `<style>` opening tag (the rendered html being cached verbatim, a real nonce would freeze into the entry): nothing in this bundle writes one any more, and an app's own block kind should reach for a step before it does.

  ES modules never populate `document.currentScript`, the usual way to read one's own nonce, so that helper reads the `<meta name="csp-nonce">` the layout writes. It has to be that one and not the first nonce'd element found: the browser enforces the CSP header of the response the *document* was built from, Turbo never builds a new one, and every element a navigation brings into the swapped `<body>` carries the *next* response's nonce instead — which is rejected. The meta is the one Turbo leaves in place. Element lookups stay as a fallback for a layout writing no meta at all.

Emails are the exception and keep their inline styles: no CSP applies to them, and mail clients strip everything else.

A site's own templates are subject to the same rule as soon as they render from this layout — see [UPGRADE.md](../UPGRADE.md).

---

## Automatic CSS injection for EasyAdmin management pages

Same idea as above, but for CSS that should only load on the EasyAdmin dashboard (e.g. `/management`), not on the public site. Reach for it as soon as a management template or script needs any styling at all — a single `margin: 0` included, `style="..."` no longer being an option there either (see [No inline styles](#no-inline-styles)). See `templates/management/media_index.html.twig` for an example.

### How it works

1. Each bundle that provides management-only CSS implements `BundleStylesheetManagementProviderInterface` and registers itself with the `ui.management_stylesheet` service tag.
2. UiBundle collects all tagged providers at compile time (ordered by `priority`, highest first) into `StylesheetManagementRegistry`.
3. The EasyAdmin `DashboardController::configureAssets()` method (in the app or in the bundle that owns the dashboard, e.g. ConfigBundle) injects `StylesheetManagementRegistry` and calls `addCssFile()` for each entry.

### Adding management CSS from your bundle

**Create a provider class** in your bundle:

```php
use c975L\UiBundle\Contract\BundleStylesheetManagementProviderInterface;

class StylesheetProvider implements BundleStylesheetManagementProviderInterface
{
    public function getManagementStylesheets(): array
    {
        return [
            'bundles/mybundle/css/management.min.css',
        ];
    }
}
```

**Register it with the tag** in `config/services.yaml`:

```yaml
services:
    MyBundle\Service\StylesheetProvider:
        tags:
            - { name: 'ui.management_stylesheet', priority: 10 }
```

The `priority` attribute is optional (default `0`). Higher priority providers are injected first — use a high value (e.g. `100`) for reset/base styles that must load before others.

### Consuming it in the dashboard controller

```php
use c975L\UiBundle\Registry\StylesheetManagementRegistry;

public function __construct(
    private readonly StylesheetManagementRegistry $stylesheetManagementRegistry,
) {}

public function configureAssets(): Assets
{
    $assets = Assets::new();

    foreach ($this->stylesheetManagementRegistry->all() as $stylesheet) {
        $assets->addCssFile($stylesheet);
    }

    return $assets;
}
```

Unlike the JS admin mechanism (`BundleScriptAdminProviderInterface`), no AssetMapper/importmap entry is needed — `addCssFile()` resolves plain public paths via Symfony's asset package, same as `getStylesheets()` above.

---

## Shared building blocks for satellite bundles

A set of small, dependency-free helpers every c975L bundle attaching blocks or uploading files needs. They live here rather than in SiteBundle, where most of them started as traits: a trait shared across packages is only ever analysed against the callers living in the same package, so a bundle copying it got no help from static analysis - and four satellite bundles (shop, book, gallery, crowdfunding) needed them without needing SiteBundle at all.

| Helper | Role |
| --- | --- |
| `Service\UniqueSlug::build($slugger, $base, $collides)` | Normalizes a raw slug and appends `-2`, `-3`… until `$collides()` reports the candidate free. The scope uniqueness is checked against stays the caller's business (site-wide for a page, per-group for a collection item); only the suffixing is fixed here |
| `Service\BlockFocusUrl::build($adminUrlGenerator, $crudFqcn, $entityId, $block, $extra)` | The EasyAdmin edit URL of a block's owner, optionally jumping straight to that block's own row (`focusBlock`). `$extra` carries the query parameters the owning bundle adds to that screen - the language a page is being read in, say, which only that bundle names |
| `Service\BlockMoveRowAttrBuilder::build($ownerType, $ownerId)` | The `row_attr` array `ea-sortable.js` reads to drag a saved block into a container - URL, CSRF token and failure label included. A service, not a trait: no caller has to know the route id. Returns `[]` for an unsaved entity, so the sortable simply doesn't arm itself |
| `Service\BuildFileWriter::write($projectDir, $filename, $contents)` | The one way a listener drops a generated stylesheet into `public/bundles/build/`. Written to a temp file then `rename()`d, so a request reading it mid-rewrite never gets half a stylesheet |
| `Form\VichImageOptions::default($maxSize, $required)` | The five Vich image-upload options (`allow_delete`, `download_uri`, `asset_helper`, the `File` size constraint…), for both an EasyAdmin `setFormTypeOptions()` and a plain `FormBuilder::add()` |
| `Listener\AbstractBlockCacheInvalidationListener` | The Doctrine lifecycle wiring of a listener reacting to one block kind changing - `postPersist`/`postUpdate`/`preRemove` all delegate to the subclass's `invalidate()`, which only has to say which kind it filters on and which cache tag it drops |

One more applies on its own rather than being called: **`Form\Extension\VichTranslationDomainExtension`** pins the two labels VichUploader ships translations for — the "delete?" checkbox and the "download" link — to the domain those translations live in. Left to their default both inherit the surrounding form's domain, which inside the admin is EasyAdmin's, so every upload field rendered `vich_uploader.form_label.delete_confirm` as-is. Written as a type extension rather than as two more entries in `VichImageOptions` because half the ecosystem's upload fields pass hand-written options and would each have had to remember them; a field naming its own domain still wins.

One of them is JavaScript rather than PHP: **`assets/js/pointer-sort.js`**' `addSortGesture()` is the drag gesture the block sortable runs on, mouse and finger alike, with no idea what it is dragging - see [Reusing the gesture elsewhere](#reusing-the-gesture-elsewhere). Reach for it rather than re-hand-rolling a drag in your own bundle: a grid of thumbnails or a table of rows only has to answer where the dragged element should land, which is the part that genuinely differs.

One is a contract rather than a helper: **`Contract\SocialContentSourceInterface`** hands [SocialBundle](https://github.com/975L/SocialBundle)'s scheduled publication the contents to post on the site's networks — a photo, a story, a product. It is declared here so the bundle owning the content implements it without requiring SocialBundle, which keeps track of what went out where (auto-discovered by interface, no tag needed):

| Method | Answers |
| --- | --- |
| `getSourceType()` | the name stored beside each posted id (`gallery_media`), so two sources may hand out the same numeric id |
| `getRepeatAfterDays()` | the days after which a posted content may be offered again, `null` for never |
| `getNextContent(array $excludedIds)` | the next content to post among those not posted yet, `null` when none is left — the ids already posted are the publisher's to know |
| `getContent(string $sourceId)` | one content read again, `null` once it is gone — a post reviewed tomorrow goes out with the image as it then is |

Each content is a **`Model\SocialContent`**: `sourceId`, `title`, `url`, the image both ways because the networks differ — `imagePath` read from disk for Bluesky, which wants the bytes uploaded, and `imageUrl` for Meta, which downloads a public url itself — its `imageAlt`, and `variables`, the other `{name}` placeholders the site's post template may carry (`category`, `description`…), and its `locale`, the language it is written in, `null` meaning the site's default one.

A source whose contents fall into groups — a gallery's categories — may also implement **`Contract\ScopedSocialContentSourceInterface`**, so a SocialBundle series can be narrowed to some of them: `getScopes()` lists the groups (labels keyed by id), `getNextScopedContent(array $excludedIds, array $scopeIds)` picks only among those given, an empty list meaning every group. It extends the base interface rather than adding to it, so a source without groups has nothing to change.

A source may also implement **`Contract\BrowsableSocialContentSourceInterface`**, so the content of a SocialBundle draft can be changed on its screen: `findContents(array $excludedIds, array $scopeIds, int $limit)` lists the contents still free, the latest first, and `getContentScope(string $sourceId)` names the group a content belongs to, `null` without groups — drawing another one at random going through `getNextScopedContent()` with that group.

A content that only suits one day — an anniversary, a day of the year — calls for **`Contract\DatedSocialContentSourceInterface`**: `getContentForDate(\DateTimeImmutable $date, array $excludedIds)` hands the content for a post's planned date, `null` when that day has none left, and a SocialBundle series then passes over that day instead of ending. It is asked in place of `getNextContent()` and of a scoped source's groups, so `getNextContent()` may simply answer `null` for a source that means nothing without a date. It extends the base interface, a source without dates having nothing to change (read by SocialBundle from v2.28.0).

The other way round, **`Contract\SocialContentStatusProviderInterface`** is implemented by SocialBundle: `getStatuses(string $sourceType, array $sourceIds)` tells the bundle owning the contents which ones a post holds, as a **`Model\SocialContentStatus`** — `reserved` by a draft still to go out, at its planned moment, or `published`, at the moment it went out. The owning bundle takes it as a nullable argument (`?SocialContentStatusProviderInterface $socialStatuses = null`), null on a site without SocialBundle, and shows it in its own lists. A CRUD controller gets that column from **`Controller\Management\Trait\SocialStatusCrudTrait`**: it names the type (`socialSourceType()`) and the domain of its keys (`socialTranslationDomain()`), spreads `socialStatusFields()` among its fields, may hide the column from a trash with `socialStatusColumnShown()`, and leave a row without a badge with `socialStatusRowShown()`. The trait asks about the rows of the page shown in one call from `index()`, and words the badge with the bundle's own `label.<type>_social`, `_date_format`, `_reserved` and `_published` keys, read in the site's time zone; the column carries a `<type>-social` class for a guided project to point at.

A bundle may also offer its pictures and videos to be picked one by one — a gallery's photographs attached to a social post — by implementing **`Contract\PickableMediaProviderInterface`** (auto-discovered by interface, no tag needed): `getPickableMediaLabel()` names the library, `findPickableMedia(string $search, int $limit)` returns `Model\PickableMedia` (path from the site root, title, MIME type, optional thumbnail, optional `sourceType`/`sourceId` naming the content the file belongs to), the latest first. The media library offers its own public pictures and videos this way, those whose rights are reserved left out (`Service\MediaPickableMediaProvider`, `MediaRepository::findPickable()`), an SVG left out as the picker turns each picture into a JPEG, each by the path the web server serves it at, titled by its alt text, else its caption, else its name, holding no content.

### Exporting and importing blocks

**`Management\BlockDataExporter`**/**`Management\BlockDataImporter`** are the shared Block/Media serialization behind every content export carrying a block collection (SiteBundle's `Page`, its `Menu`…), so the recursive walk through a container kind's slots is written once rather than per entity. A block nested in a `flex_columns` round-trips like a top-level one, medias and files included. A members-only document is read from `private/` and travels with its `membersOnly` flag, an archive written without it landing public. The manifest is untrusted: every path it names (`file`, `thumbnail`, `translatedFiles`) goes through `ConfigBundle\Management\ArchivePath::resolve()`, anything outside the extracted folder being ignored, and the stored name comes from `UiMediaNamer`, which keeps to `AllowedUploadExtension`. The same goes for the font and site graphics imports (a font file being one of `Font::FILE_EXTENSIONS`), and none of them removes the archive's copy.

A content export carries the blocks alone, never the `Form`/`EmailTemplate` a `form`-kind block points at. Implement **`Contract\FormBlockDependencyProviderInterface::ensureFormBlockDependenciesExist(array $blockData)`** (auto-discovered, no tag needed - see `ProviderPass`) to seed yours on the way in; the importer asks every registered provider in turn, and a bundle owning none of the imported form names simply does nothing.

### Forcing a download

**`Controller\DownloadController`** (route `download_file`, `/download/{file}`) adds a `Content-Disposition: attachment` on top of a file the web server already serves from `public/` - what a "download this PDF" link needs. It is deliberately **not** merged with `Service\PrivateFileResponseFactory`, which serves the digital items bought through ShopBundle/CrowdfundingBundle from outside `public/` and keeps its own access checks.

The same controller carries `asset_file` (`/asset/{file}`), the other half of the pair: the same file **opened in the browser** rather than saved (`Content-Disposition: inline`) - what a scanned deed, a photograph or a pdf book is looked at through. Its route takes any file name, so the action opens a media or a pdf and nothing else, read off the file's content: an `.htaccess`, an `index.php` or a `.user.ini` sitting in `public/` answers a 404. It is what a site puts behind an `access_control` rule to reserve its own files:

```yaml
    access_control:
        - { path: ^/asset, roles: ROLE_USER }
```

Two differences with `download_file`, both deliberate. Its requirement takes any file name, spaces, accents and parentheses included - the files a site displays this way are named by whoever scanned them - so the action itself refuses any path holding a `..` segment, read off the path as it was asked for rather than off `realpath()`, which would turn a medias directory symlinked under `public/` into a 404. And its response is `private`, carrying `AbstractSessionListener::NO_AUTO_CACHE_CONTROL_HEADER` so the hour it is cached for survives a request with a session - a file served from behind a firewall is the visitor's own, never an intermediary's to hold.

---

## Checking a page's layout

A component centered by `margin: … auto`, or laid out past its measure by a negative one, loses that layout the moment a stronger rule writes the `margin` shorthand over it — with nothing in its own sass changed to show for it. That's how the slider ended up hugging the left edge in v1.12.0, and the colored flats lost their full-bleed breakout in v1.13.0. Two mechanisms cover it, one reading the stylesheet, one reading a rendered page.

### Off the stylesheet, in the test suite

`Testing\StylesheetCascade` reads compiled stylesheets the way the cascade does — in load order, with each rule's specificity — so a test can answer "does this rule beat that one on the same element" without a browser. `Testing\ComponentCenteringAnalyzer` uses it to find the components a sheet centers, the ones it breaks out of their measure, and the rules strong enough to write either away. `ComponentCenteringTest` runs the pair over this bundle's own sheet.

They live in `src/` rather than `tests/` on purpose: a bundle's `tests/` is autoload-dev and never reaches the bundles depending on it, and a stylesheet is only meaningful next to the ones loaded with it. So your own bundle can run the same engine over its sheet **plus** this one's, which is where the cross-bundle collisions are:

```php
use c975L\UiBundle\Testing\ComponentCenteringAnalyzer;
use c975L\UiBundle\Testing\StylesheetCascade;

$analyzer = new ComponentCenteringAnalyzer(StylesheetCascade::fromFiles(
    $uiBundleDir . '/public/css/styles.css',   // load order matters: source order decides between two rules of equal specificity
    $myBundleDir . '/public/css/styles.css',
));

foreach ($analyzer->analyse(ComponentCenteringAnalyzer::tagsByClass($myBundleDir . '/templates/components'))['violations'] as $violation) {
    self::fail(ComponentCenteringAnalyzer::describe($violation));
}
```

`tagsByClass()` folds that reading onto each class, which is what `analyse()` takes. `elements()` keeps it element by element instead — one entry per element, with every class it carries and the tags it is rendered as — for a test asking what a page-wide rule meets rather than which class declares what: a card is a `card box-shadow`, and the margin `.card` states covers the `box-shadow` written next to it. `SectionMarginResetTest` reads it that way.

They're excluded from the service container (see the `Testing/` entry in `config/services.yaml`) — test utilities that ship, in the same spirit as Symfony's own `Test` namespaces.

### Off a rendered page, by hand

Some defects only exist once the page is laid out: a block wider than the viewport, a centering that computes to `0px`, an image blown up past the window. `c975l:ui:layout-audit` measures them in a headless Chrome:

```bash
php bin/console c975l:ui:layout-audit https://example.com/ https://example.com/contact
php bin/console c975l:ui:layout-audit http://127.0.0.1:8000/ --width=390 --width=1280 --strict
```

Run it from the **consuming site's** console, and install its dependency there rather than here — hence `chrome-php/chrome` being a `suggest` of this bundle: `composer require --dev chrome-php/chrome`. Without it the command exits cleanly with a warning, so a site that never installed it is never broken by the command existing.

It reports without failing unless `--strict` is passed — a headless browser is never deterministic enough to gate a push on, and a check that fails at random is a check that ends up disabled. A page it could not measure at all is reported too, rather than counted as a clean one.

Deliberately not a `HealthCheckProviderInterface`: those run from cron on the managed server, which has no browser and no way to install one.

---

## MCP tools

The media library brings its tools to the site's MCP endpoint, `/api/mcp`, which ConfigBundle serves and opens (see its README, "Opening the site to AI agents"): `Mcp\UiMcpProvider`, under the `ui` key of the agent tokens, for an account holding `site-role-editor` as on the library's screen. An agent reads the medias and writes their alt text and caption; nothing it does uploads, replaces or deletes a file, and a site graphic (logo, favicon...) is left to the Site graphics screen. The uploader's account is never given out, and the writes reach the activity log under the token's account, as every write through `/api/mcp` does.

The same provider joins the tools of the shared blocks (`Mcp\SharedBlockTools`) and the reviews (`Mcp\ReviewTools`) for `site-role-editor`, and those of the e-mail templates (`Mcp\EmailTemplateTools`) and the forms (`Mcp\FormTools`) for `site-role-admin`, each the role of its screen, checked with ConfigBundle's `McpGuard`. An agent reads them all and writes words and moderation decisions; creating, deleting, composing fields, markup, links, a form's action and what visitors sent stay a human's.

The blocks of every owner a bundle declares — a page, a menu, a shared run, a book, a gallery, a product... — are composed by `Mcp\BlockTools` under the rules of the owner's own screen: its `BlockOwnerResolverInterface` implements `BlockOwnerScreenInterface` to tell the role that screen asks (`getBlockRoleKey()`) and the context its block picker is built with (`getBlockContext()`); a resolver telling nothing has its owners composed by `site-role-admin` only, in no context. A kind's data goes through the kind's own form type, so its fields, defaults and constraints apply as in the back office; a block's files are sent in base64 under the same role, held to the types its kind accepts as `MediaUploadType` holds them (`MediaUploadType::fileConstraints()`) and to 10 MB (`Mcp\BlockFileReceiver::MAX_SIZE`), the upload form leaning on php.ini alone; a kind needing a file (`mediaRequired`) is given its first by `ui_block_add`. Showing, hiding and deleting a block also ask `site-role-admin`. A review never gives its author's address, a form never its action's settings.

| Tool | Does |
| --- | --- |
| `ui_media_list` | The medias whose alt text, caption, name or file name holds the `search` words, every media without them, only those without an alt text with `withoutAlt`, the latest first, `limit` of them (50 by default, 100 at most), each with its file, url (`media_url()`, the members-only route for a PDF reserved to members), mime type, size, width and height, alt text, caption, site graphic role and where it is used (`MediaUsageRegistry`) |
| `ui_media_get` | A `media`: the same, plus its name, credits, rights reserved and members-only switches |
| `ui_media_edit` | The `alt` text or `caption` given of a `media` changed, only those given, an empty one clearing it, each refused by the entity's own constraints (`Assert\Length(max: 255)`) before any is written; a site graphic is refused |
| `ui_shared_block_list` | The shared blocks by name, each with how many pointers show it (`SharedBlockUsage::countBySlug()`) |
| `ui_shared_block_get` | A `sharedBlock` with the texts of its blocks (`BlockTextCollector`) |
| `ui_shared_block_create` | An empty shared block named `name`, under the `slug` a template places it by (`render_shared_block()`), else one built from the name as the back office does (`UniqueSlug`), a slug already held refused; its blocks composed with the `ui_block` tools, owner type `shared_block` |
| `ui_shared_block_edit` | A `sharedBlock` renamed, its slug kept for the pages pointing at it |
| `ui_review_list` | The reviews, the latest written first, only those of a `status` (pending, published, rejected), `limit` of them (50 by default, 200 at most), each with its source, author name, score, text, answer and owner named through `FavoriteItemRegistry` |
| `ui_review_decide` | A `review` written on the site published or rejected through `ReviewService::decide()`, the moderation screen's own rule; an imported review is refused |
| `ui_review_reply` | The site's answer under a `review` written on the site (`ReviewService::reply()`), an empty one removing it; an imported review is refused |
| `ui_email_template_list` | The e-mail templates by name and locale, each with whether its bundle seeded it |
| `ui_email_template_get` | An `emailTemplate` block by block, each block's type and non-empty words and link |
| `ui_email_block_edit` | The words of one heading, text, button or image `block` (its heading, content, label or alt); markup, slots and fields tables are refused |
| `ui_form_list` | The forms by name, each with whether it is open and seeded |
| `ui_form_get` | A `form` field by field: label, name, type, placeholder, required |
| `ui_form_field_edit` | The `label` or `placeholder` given of a form `field`, the names derived again (`FormFieldNamer`) and the whole form validated, a formula losing its variable refused |
| `ui_block_kinds` | The kinds the picker of an `ownerType`/`ownerId` offers (`BlockRegistry::isAllowedInContext()`), each with its label, description, category, the fields of its data form and their types, whether it holds slots and whether it needs a file |
| `ui_blocks` | The blocks of an owner in their order, each with its kind, data, hidden flag, file count and slots |
| `ui_block_add` | A block of a `kind` added with its `data` submitted through the kind's form, at a `position` or last, at the top or in the slots of a `container` block, its first `file` in base64 named `filename` for a kind needing one |
| `ui_block_edit` | Only the `data` fields given of a `block` changed, through its kind's form, a field of the kind its data lacks stored empty |
| `ui_block_move` | A `block` moved to a `position`, at the top or into a `container`'s slots (`BlockRelocator`), the container refusing a kind its slot context does not take |
| `ui_block_visibility` | Admin: a `block` shown or `hidden` |
| `ui_block_translation` | The words of a `block` a translation covers (`title`, `cards.0.text`), each with its source and its text in `locale`, null where nobody wrote it |
| `ui_block_translate` | Writes those words of a `block` in `locale`, a language of the site other than its default one, an empty text falling back on the source; a word the kind does not translate refused |
| `ui_block_files` | The files of a `block` in their order, each with its id, stored file, url, type, size, readable name, members-only flag and `translations`, the stored file of each language having its own |
| `ui_block_file_add` | A `file` in base64 named `filename` added last among a `block`'s files, a PDF taking a readable `name` (its stored file named after it) and `membersOnly`, the 9 images of a hero (`BlockType::HERO_MEDIA_MAX`) refusing a tenth |
| `ui_block_file_replace` | A `media` of a `block` given a new `file`, the old one deleted by VichUploader, its `name` and `membersOnly` changed when given |
| `ui_block_file_translate` | An image or a video `media` of a `block` given a `file` of its own in `locale`, a video of the original's type alone, no `file` going back to the original (`MediaTranslator::stageFile()`) |
| `ui_block_file_delete` | A `media` of a `block` deleted, the last one of a kind needing a file refused (`RequiredMedia`) |
| `ui_block_delete` | Admin: a `block` deleted with its slots and files, the others closing up |
| `ui_ai_answers` | The answers the AI search kept, the latest first, with their sources and hits (`Mcp\AiAnswerTools`) |
| `ui_ai_answer_delete` | Admin: a kept answer deleted, the next visitor asking it having it written again |
| `ui_field_templates`, `ui_field_template_save` | Admin: the form field templates, added or changed in what is given (`Mcp\FieldTemplateTools`) |
| `ui_field_template_delete` | Admin: a field template deleted, one the site seeded refused |
| `ui_font_list` | Editor: the uploaded fonts, name, weight (0 for a variable font), style, url and size (`Mcp\FontTools`) |
| `ui_font_add` | Editor: a font `file` in base64 (TTF/WOFF/WOFF2, 5 MB max), its name, weight and style read off `filename` unless given |
| `ui_font_edit`, `ui_font_delete` | Editor: a font's name, weight, style or file changed, only those given; a font deleted with its file |
| `ui_legal_models` | The `legal_model` blocks, each with its location, model and how many sections are hidden, rewritten, added or drifted (`Mcp\LegalModelTools`) |
| `ui_legal_model_get` | A legal document in one `locale`, section by section as its screen lists them, its sections of the site's own and the `%markers%` a text may use |
| `ui_legal_model_customize` | Sections hidden, shown, rewritten or restored, sections of the site's own added, rewritten, placed `first` or removed, through `LegalModelCustomizer` as the screen stores them |

---

## AI agent skills

The bundle ships five skills of its own, written for the coding agent of the site installing it rather than for someone modifying it - the last one for the agent of a bundle depending on this one, which is who writes browser tests against the shipped harness. Point your agent at the directory:

```text
vendor/c975l/core-bundle/UiBundle/skills/
```

| Skill | Covers |
| --- | --- |
| `c975l-blocks` | giving an entity blocks, registering a kind, contexts and containers, the render cache, the edit overlay, the legal models |
| `c975l-media` | the shared `Media`, a bundle's own Vich entity, the three derivatives, kept originals, watermarking, private files |
| `c975l-forms-emails` | `Form`/`FormField`, form actions, the shared protections and reCAPTCHA, `EmailTemplate` and the email layout registry |
| `c975l-ui-assets` | the stylesheet and script registries, the token layers, the scaffolded theme files, the helpers a satellite must reuse |
| `c975l-js-testing` | `Testing\JsCase`, what a satellite declares, a scenario and its options, what is given back clean between two, and what still belongs to a textual test |

They are split by subject rather than shipped as one file so that an agent loads the one it needs. Each holds what an agent gets wrong when left to its own habits — that a block's data needs no column, that a kind reading outside data must not be cacheable, that the resize pipeline is never to be rewritten, that a token declared on `:root` alone breaks every scope below it.

Nothing is copied into your project: the files sit in `vendor/` like any other part of the package and follow it at each `composer update`. Agents read skills from `.claude/skills/` alone, though, so one command links them there:

```bash
php bin/console c975l:skills:install
```

It links what **every registered bundle** ships under `skills/<name>/SKILL.md`, not this package alone: that layout is the [agentskills.io](https://agentskills.io) standard, and EasyAdmin 5.6 ships one of its own that way. Links rather than copies, so what an agent reads is always the version `composer update` last installed — nothing to refresh, nothing to check. A directory of your own carrying the name of a shipped skill is never touched, and the links of a skill no bundle ships anymore are deleted. Only `.claude/skills/` is written, not `.agents/skills/` nor the other agents' directories, and EasyAdmin's own `easyadmin:ai:install` then declines to overwrite the link this command made: run either one, not both.

`Tests\SkillsTest` keeps them honest: every path, route, config slug, command, class member, Twig function, block kind and component they quote is checked against the sources, so renaming any of them fails the build rather than leaving an agent confidently wrong.

---

> [!TIP]
> If this project **helps you save development time**:
>
> - [**star** it on GitHub](https://github.com/975L/CoreBundle) — helps others find it
> - [**open an issue**](https://github.com/975L/CoreBundle/issues/new) to share how you use it — genuinely useful feedback
>
> And if you'd like to support the work directly, the **Sponsor** button at the top of the GitHub page is there for that. Thank you!
