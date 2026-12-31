---
name: c975l-media
description: "Use this skill when handling uploads or images in a Symfony application built on the c975L ecosystem — the shared Media entity, the site-wide graphics, a satellite bundle's own Vich media entity, the three-sizes derivatives, keeping the untouched original, watermarking, private files, PDFs reserved to signed-in members, generating PDFs, PDF thumbnails and the media library. Covers what is generated for you and must never be re-implemented. Triggers on: ui_image_size, ImageSizeExtension, image size from path, membersOnly, isMembersOnly, members only, reserved to members, MEMBERS_ONLY_DIRECTORY, MediaController, ui_media_file, MediaVoter, C975L_VIEW_MEDIA, media_url, PrivateDirectory, MediaMembersOnlyListener, __serialize, cached media, PdfGeneratorInterface, DompdfGenerator, WeasyPrintGenerator, PdfGenerator, ui-pdf-engine, ui-pdf-weasyprint-path, PdfEngineHealthCheckProvider, EmailAttachment, generate a PDF, print template, Media entity, VichMediaTrait, VichMediaNamableInterface, VichMultiSizeImageInterface, VichImageResizeListener, VichOriginalKeepableInterface, VichWatermarkableInterface, VichPrivateFileInterface, MediaFileRemoveListener, PrivateFileResponseFactory, createDownloadResponse, createInlineResponse, paywall, site_media, site_random_media, MEDIA_SINGLETONS_CACHE_TAG, MEDIA_ROLES_CACHE_TAG, media_singletons, media_roles, findIdsByRole, error-image, error page, TwigBundle Exception, favicon, app-icon, ROLE_APP_ICON, app-screenshot, ROLE_APP_SCREENSHOT, app-opening, ROLE_APP_OPENING, c975l:ui:app-screenshots, AppScreenshotsCommand, PwaController, c975l:ui:media-optimize, MediaOptimizeCommand, optimizeStoredImage, convert to webp, ui-pwa-enabled, pwa_enabled, manifest.webmanifest, service worker, logo, logo-on-dark, ROLE_LOGO_ON_DARK, og-image, ROLE_WATERMARK, MediaUsageProviderInterface, binned, MediaUsageRegistry, getBinnedOnlyMediaIds, findAttachedToBlock, PlaceholderMediaProviderInterface, PlaceholderMediaRegistry, PickableMediaProviderInterface, PickableMedia, MediaPickableMediaProvider, findPickable, keyed_images, getImagesFor, placeholderImagesFor, BlockFixtureMediaAttacher, OgImageType, OgImageField, ogImage, ogImageAlt, share image, markAsOgImage, isOgImage, FixedIconFormat, SvgRasterizer, SVG og-image, thumbnail, highres, Image:Zoom, imageZoom, lightbox, see_high_resolution, enlarge_image, VichPdfThumbnailListener, pdfinfo, poppler-utils, PdfThumbnailHealthCheckProvider, pdf-thumbnail, PdfDocumentSourceInterface, PdfDocumentRegistry, ProviderPass, UploadProgress, upload progress bar, formAttr, NestedFileSystemStorage, listFiles, vich:cleanup, PropertyMappingInterface, declared files, directory, files-ui, QrCodeGenerator, QrCodeOptions, QrCodeImage, QR code, MediaTranslator, stageSubmitted, MediaTranslationType, og_image, OG_IMAGE_MIME_TYPES, isTranslatedFilePath, ui_media, setTranslated, getUntranslated, translate a caption, translate an alt, DrawableMediaInterface, getCssClasses, isAbove, getMimeType, drawable media, Slider controls, _controls.html.twig, DemoFixtureMediaCopier, demo fixture, ReplacingFile, UiMcpProvider, ui_media_list, ui_media_get, ui_media_edit, findForAgents, MCP, agent token, alt text from an agent."
---

# c975L UiBundle — media and uploads

> One media library for the site, one trait for a bundle that needs its own, and a resize pipeline that no bundle should ever write twice.

**Package:** `c975l/core-bundle` · **Bundle:** `c975L\UiBundle\` · **Twig namespace:** `@c975LUi`

**Key source paths** (relative to this bundle's directory inside the package):
`src/Entity/Media.php`, `src/Twig/ImageSizeExtension.php`, `src/Entity/Trait/VichMediaTrait.php`, `src/Contract/`, `src/Listener/VichImageResizeListener.php`, `src/Listener/MediaFileRemoveListener.php`, `src/Listener/VichPdfThumbnailListener.php`, `src/Registry/PdfDocumentRegistry.php`, `src/Service/ImageWatermarker.php`, `src/Service/PrivateFileResponseFactory.php`, `src/Storage/PrivateDirectory.php`, `src/Controller/MediaController.php`, `src/Security/Voter/MediaVoter.php`, `src/Listener/MediaMembersOnlyListener.php`, `src/Twig/MediaUrlExtension.php`, `src/Twig/MediaExtension.php`, `src/Namer/UiMediaNamer.php`, `src/Command/MediaOptimizeCommand.php`, `src/Storage/NestedFileSystemStorage.php`, `src/Service/UploadProgress.php`, `src/Controller/Management/`, `src/Form/VichImageOptions.php`, `src/Form/OgImageType.php`, `src/Field/OgImageField.php`, `assets/js/upload-progress.js`, `assets/js/image-zoom.js`, `templates/components/Image/Zoom.html.twig`, `src/Service/QrCodeGenerator.php`, `src/Model/QrCodeOptions.php`, `src/Mcp/UiMcpProvider.php`

**Related skills:** `c975l-blocks`, `c975l-forms-emails`, `c975l-ui-assets`, `c975l-js-testing` in this same bundle, and `c975l-operations` in ConfigBundle beside it.

## Two ways to hold a file

- **The shared `Media` entity** — attached to a `Block`, or holding one of the site-wide graphics by
  `role` (favicon, Apple touch icon, the 512px `app-icon` the installable web app's manifest lists - see
  `PwaController`, on behind `ui-pwa-enabled` -, logo, its optional `logo-on-dark` twin, default og-image, the
  error-image pool, the `app-screenshot` pool the install dialog shows - replaced whole from a folder by `c975l:ui:app-screenshots <folder>` -, the `app-opening` pool a native app shows full screen as it opens - 1600px wide, handed out by BookBundle's listening JSON -, the two watermarks). `Media::ROLE_LOGO_ON_DARK` is the same logo drawn for a dark
  page, read through `site_media('logo-on-dark')`: a site whose logo carries both grounds uploads none,
  and the dashboard never asks for it. The `app-icon` is asked for only while `ui-pwa-enabled` is on.
  Managed from the Media library and the Site graphics screens, exported and imported with the rest.
  Cached whole, like a `Block`, it **comes back with `getUser()` null**: `__serialize()` leaves the user
  out, which serializing would otherwise load, or throw on once that account was deleted.
- **A media entity of your own**, when a satellite bundle needs its own table (a gallery photo, a
  product picture). Use `Entity\Trait\VichMediaTrait` for the id/position/name/size/file/updatedAt/user
  fields: **no Doctrine relation to this bundle's `Media`, and therefore no dependency between two
  satellite bundles that both need one.**

On your own entity, implement `Contract\VichMediaNamableInterface::getVichMediaPath()` — the trait
deliberately does not, the path depending on your storage layout. That one method buys the naming
strategy and `MediaFileRemoveListener`, which deletes the file from `public/` when the row is removed,
with **no listener of your own to write**. On a `VichPrivateFileInterface` entity it also deletes the
file a new upload replaces — Vich's own `delete_on_update` never finds that one, the file having been
moved out of `public/`.

**`Contract\DrawableMediaInterface` is the other half**: the `Vich*` contracts say how a file is
stored, named and resized, this one says what a component reads off it to draw it — `getAlt()`,
`getMimeType()`, `getLabel()`, `getWidth()`/`getHeight()`, `getCssClasses()`, `isAbove()`,
`getCredits()`, `isRightsReserved()` — the last two drawn over a single media as over a slide. Implement
it and your own entity goes straight to `<twig:c975LUi:Slider:Slider>`, `ImageCompare` or
`Text:Section` instead of the templates being read to find out what they expect. **Every value is
optional** — an entity answering null, `[]` and `false` to all of them still draws — so implementing
it says the entity *can* be drawn, not that it carries anything. `DrawableMediaInterfaceTest` reads
those three components back in both directions: a property a component starts reading without being
declared here is guesswork again, and one declared and read nowhere is an entity answering for
nothing.

## What a media says, in each language

`label`, `description` and `alt` are prose a visitor reads, so on a site declaring several languages
they are translated the way a block's own data is — under the `ui_media` owner, through
`Service\MediaTranslator`, on the same `site_translation` table. Its link, its credits and its
dimensions are the same in every language: those are never offered.

**An image or a video can have a file per language** too, for a picture carrying words (a screenshot, a
banner) or a spoken film, a video taking one of the original's type alone
(`MediaTranslator::fileMimeTypes()`). An agent sends it by `ui_block_file_translate`.
`MediaTranslator::stageFile()` names it after the media's own file with the language and a hash of
its content added (`block-hero-12-ab-en-1a2b3c4d.webp`), beside it, so a replaced file gets a new
URL, and stages the path as a `filename` translation.
`Listener\MediaTranslationFileListener` writes the file once the flush saving the block goes
through, and deletes it with the media, when the media is given a new picture, or when another one
replaces it, unless another media still shows it (a duplicated page). `Media::getFilename()` reads the overlay, so
`vich_uploader_asset()` serves the right file with no template change. The Sync export carries these
files in its archive (`translatedFiles`), dropping the path of a file gone from the disk, and the
import puts them back only under a name `MediaTranslator::isTranslatedFilePath()` recognises (an image
or a video named after the media's own, with a language and a hash): anything else is neither written nor stored.
A screen offering that upload hands what its `Form\MediaTranslationType` sent to
**`MediaTranslator::stageSubmitted()`**, texts and file at once; a share image's field passes
`og_image: true`, which accepts only JPEG, PNG or WebP under 2 MB, that file never being converted.
While a language shows a file of its own, `getIntrinsicWidth()`/`getIntrinsicHeight()` answer `null`.

The getters answer the language being rendered, `MediaTranslator::apply()` having laid it on as
an **unmapped overlay** (`Media::setTranslated()`) Doctrine never persists. Read the row's own words
with **`Media::getUntranslated($field)`** — what a form screen must show, and what tells a field
nobody translated from a written one. See `c975l-blocks` for the language screen itself.

## Three sizes of one image

Implement `Contract\VichMultiSizeImageInterface`, declaring three widths and nothing else:

| Method | File | Used for |
| --- | --- | --- |
| `getImageWidth()` | the stored file, downscaled in place | what a page displays |
| `getThumbnailSize()` | `-thumb.webp` beside it | grids |
| `getHighresWidth()` | `-highres.webp` beside it | zoom |

`Listener\VichImageResizeListener` generates both siblings from the **untouched original**, never from
the already-downscaled stored file, and never upscales past it. Nothing is stored in the database for
them: the entity reads their names back from its own filename.

**The `-highres.webp` has a renderer**: `<twig:c975LUi:Image:Zoom src="..." highres="..."/>` shows the
stored file and opens the heavy one over the page in a native `<dialog>`, fetching it only on the first
opening. It is a real `<a>` toward the file, so the high resolution stays reachable without javascript.
It also takes optional `width`/`height`, emitted on the `<img>` so a grid reserves its box. **A block
with its `zoom` box ticked** (`true`, not a map's numeric level) stores its images `1600px` wide
rather than `800px`, so a screenshot stays readable once opened. **A caller
with no `-highres` sibling hands the same file twice** — `Media` does not implement
`VichMultiSizeImageInterface` — and the link is then announced `label.enlarge_image` rather than
`label.see_high_resolution`, which would promise a resolution that is not coming.
**A `highres` missing on disk** (checked with `asset_exists()`) is replaced by `src`, so the link never
leads to a 404 — `:highresExists="true"` skips that check for a private file served by a route,
which no public file answers for; `linkClass` adds a class to the `<a>`, and the click following a
swipe or a long press on it is ignored. `<twig:c975LUi:Slider:Slider zoom="true">` hands each image to `Image:Zoom`, naming
the `-highres.webp` of a `VichMultiSizeImageInterface` media and the stored file of any other one; an
image already linking to `slide.url` keeps its link, and a caption stays outside the zoom's link.
A carousel drawing its own items for the `slider` controller takes its arrows, play/pause and dots
from `components/Slider/_controls.html.twig` (`count`, `duration`) rather than copying them.
**It works in the back office too**: `controllers-admin.js` registers `imageZoom` and `management.css`
carries its styles, so a management screen uses the same component rather than a lightbox of its own.

**The thumbnail keeps the image's proportions**, the longest side capped — it is square only for a
square original. A grid wanting square tiles uses `object-fit: cover`, which stays reversible where a
file cropped square could never give the pixels back.

The derivatives are plain files Vich knows nothing about, so **`MediaFileRemoveListener` removes them**
with the stored file, on a delete as on a replacing upload — and a PDF's `.webp` first page with it, public
or members-only — never write a listener of your own for them. `getThumbnailSize()` returning `0` asks for no thumbnail at all, for an image no grid shows.

A photo is straightened from its EXIF orientation tag once, before anything is measured, and
everything written is webp, a format saved without EXIF, so nothing downstream rotates it twice.

`UiMediaNamer` names a file `.webp` only for an entity implementing `VichImageResizableInterface`; any
other keeps its own extension. A file stored before its entity opted in, or copied by an import, is
brought back in line by `c975l:ui:media-optimize [--dry-run]`, which runs
`VichImageResizeListener::optimizeStoredImage()` over every resizable entity: converted and resized in
place, under the same name, a multi-size one resized without touching its derivatives, a watermarked one only converted, a fixed icon left alone.

## Keeping the original, and signing it

- `Contract\VichOriginalKeepableInterface` **copies** the untouched upload into a directory of the
  entity's choosing (`private`, typically) — unlike a private file, which *moves* the stored file out
  of `public/`. The extension is decided on the mime type read off the file's own bytes, against an
  allow-list, never on the name the browser sent. Nothing serves or removes that copy: its lifecycle is
  yours, and a backed-up root grows by the full upload size.
- `Contract\VichWatermarkableInterface` answers two questions: `wantsWatermark()` — decided per **row**,
  a press photo being nobody's to sign — and `getWatermarkPosition()`. The signature itself is a site
  graphic under two roles, one for a light background and one for a dark one, and the watermarker
  measures the luminance of the very corner it is about to occupy to pick the readable one. Stamping
  happens **once per upload, on the highres**, every smaller size being cut from that already-signed
  image, so no size can carry a different signature and a double stamp is impossible by construction.
  Three `general` configs govern it, all expressed as a percentage of the image's own width.
- `Contract\VichPrivateFileInterface` plus `Service\PrivateFileResponseFactory::createDownloadResponse()`
  serve a paid file from outside `public/`. **It only builds the response — the access check stays your
  controller's job.**
- `createInlineResponse()` on the same service is for a private file meant to be **looked at in the page**
  rather than saved — a paywalled photo or video. Inline disposition, response marked `private` so no shared
  cache keeps what one visitor paid for, `nosniff`, and `Range` requests left to `BinaryFileResponse`: without
  them a video plays from its start and cannot be moved through. **Do not reach for `createDownloadResponse()`
  and change its disposition afterwards.** The access check is still yours — PaymentBundle's
  `BasketRepository::hasPaidFor()` when a purchase is what gates it.

## A PDF reserved to members

The shared `Media` needs no controller of yours for this: its `membersOnly` switch, on a PDF upload and
on the media screen, moves the file from `public/` to `Media::MEMBERS_ONLY_DIRECTORY` (`private`), and
`Controller\MediaController` serves it inline on the `ui_media_file` route (`/media/{id}`) behind
`Security\Voter\MediaVoter`. **Any signed-in visitor** passes, no role asked; an anonymous one is sent to
the login form by the site's `main` firewall and brought back once signed in.

- **Link it with `media_url()`**: the web server's address for a public media, the route for a reserved
  one. `vich_uploader_asset()` names a file `public/` no longer holds.
- **A PDF only** — `Media::isMembersOnly()` ignores the flag on an image, whose `-thumb`/`-highres`
  siblings a move would leave behind.
- Ticked or unticked without a new upload, `Listener\MediaMembersOnlyListener` moves the stored file and
  its thumbnail on `postFlush`. The thumbnail is kept next to the PDF under `private/`.
- **Show its thumbnail with `document_thumbnail_url()`**, never a path of your own: for a reserved document
  it names `ui_media_thumbnail` (`/media/{id}/thumbnail`), which answers a member with the `.webp` and
  anybody else with a lock (`no-store`). The choice is the route's, so a cached block stays right for every
  visitor — do not branch on `is_granted()` in a cached template, and keep `/media` out of `access_control`.
- `Storage\PrivateDirectory::resolve()` answers where a file lives for a `VichPrivateFileInterface` entity
  and a reserved `Media` alike — ask it rather than testing either case yourself.

## Checking the files are still there

A file is uploaded on the server that serves it and never travels with a deployment, so one that goes
missing leaves no trace at all: the row still names it, every screen still lists it, and only the page
carrying it shows the hole. `Management\AbstractDeclaredFilesHealthCheckProvider` is the check that
answers for that — one row per file a bundle's rows name, **error** when the file is not there, ok when
it is. `Management\MediaFilesHealthCheckProvider` (kind `files-ui`) covers this bundle's own `Media`
and `Font` rows.

A row is looked for under `public/` unless it yields a **`directory`** of its own, which is what a file
served by a controller needs — ShopBundle's digital items are moved under `private/` once uploaded (see
`VichPrivateFileInterface`), and every one of them would otherwise be reported missing; this bundle's
own rows yield `PrivateDirectory::resolve()` there, for a PDF reserved to members. The row's
identity stays the public url whatever directory holds the file, the exhaustive purge retiring a row by
that value.

**`vich:cleanup` deletes nothing here, on purpose.** Vich 3 asks a storage for the files it holds, and
`Storage\NestedFileSystemStorage::listFiles()` returns none: it diffs one mapping at a time, where
`block_media` and `site_font` share a single upload destination and each would call the other's files
orphans — and every image carries its `-thumb`/`-highres`/original siblings and every PDF its poster,
none of them held in any `filename` column. An orphan is found by the health check above, not by that
command.

The abstract provider declares itself exhaustive (see ConfigBundle's `HealthCheckExhaustiveInterface`),
which is what takes a fixed file back to green: `UiMediaNamer` names a re-uploaded file anew, so the ok
row lands on a url of its own and the old error url is dropped rather than left standing. A subclass
inherits that, and must therefore yield **every** file it declares on every run.

A bundle storing uploads of its own extends it and implements `declaredFiles()` alone, yielding
`filename`, `label` and `editUrl` per file — the screen the file is **re-uploaded from**. Only the file
a row names, never a derivative: a thumbnail is rebuilt, a named file gone is not.

**A PDF's `.webp` thumbnail is the derivative that check leaves out**, and losing it is silent too:
`Management\PdfThumbnailHealthCheckProvider` (kind `pdf-thumbnail`, exhaustive as well) answers for it.
It reads this bundle's own `Media` library alone, so a bundle holding its documents in a table of its
own implements `Contract\PdfDocumentSourceInterface` and hands them over — the same `filename`, `label`
and `editUrl` triple, `filename` relative to `public/` and exactly as the row stores it, since the
`.webp` is derived from that very string (`VichPdfThumbnailListener::toWebpPath()`). Auto-discovered by
`ProviderPass`, no tag needed.

The thumbnail is rendered at a resolution fitted to the page (`VichPdfThumbnailListener::resolution()`):
twice its width, capped at 300 dpi and 25 Mpx, the page size read by `pdfinfo` (poppler-utils), 72 dpi
without it. Never go back to a fixed dpi: a poster-sized page ran GD out of memory and took the save down.

## In the app

```twig
{{ site_media('logo') }}
<twig:c975LUi:Image:Link src="..." url="..." alt="..." width="150" height="150"/>
```

`ui_image_size(src)` (`Twig\ImageSizeExtension`) measures a bare path under `public/` — `{width, height}`,
or `null` for a remote url, a missing file or a path leaving `public/`. `Image:Link` calls it when given
neither `width` nor `height`, so a cover drawn from a path still reserves its box.

`site_media()` answers the singleton roles from one preload cached under
`MediaExtension::MEDIA_SINGLETONS_CACHE_TAG`. `site_random_media('error-image')` draws a row of a
repeatable role: the role's ids are cached under `MediaExtension::MEDIA_ROLES_CACHE_TAG`
(`MediaRepository::findIdsByRole()`), the draw is made in PHP on every call and only the row drawn is
loaded, by id. It is what the shared error page (`templates/bundles/TwigBundle/Exception/error.html.twig`,
registered as TwigBundle's own) shows, falling back on the six `images/error-*.webp` this bundle ships
while the pool is empty. `BlockCacheInvalidationListener` empties **both** tags on any `Media` written or
removed, whatever its role — a media leaving a role goes stale as much as one entering it.

`Form\VichImageOptions::default($maxSize, $required)` is the one place the five Vich upload options
live, for an EasyAdmin `setFormTypeOptions()` and a plain `FormBuilder::add()` alike. It carries
`Validator\AllowedUploadExtension`, which any other upload field adds to its `constraints`: `UiMediaNamer` stores
under `public/` nothing off that list, an extension off it being read from the bytes and otherwise becoming `.bin`.
An avif is refused by its bytes too (`REFUSED_MIME_TYPES`), an import asking `AllowedUploadExtensionValidator::hasRefusedType()`.
Every uploaded SVG is rewritten without scripts, event handlers nor remote references by `Listener\SvgSanitizeListener`
(`enshrined/svg-sanitize`, `vich_uploader.post_upload`, priority 20), one that does not parse removed and refused.
A file copied under `public/` without Vich goes through its static `SvgSanitizeListener::copy()`, as a language's file does.
The SVGs stored before it are cleaned by `c975l:ui:media-sanitize-svg [--dry-run]` (all of `public/medias`, an unreadable one listed, never removed).

An entity carrying a share image of its own - SiteBundle's `Page`, ConfigBundle's `UrlMetadata` - embeds
`Form\OgImageType`, a single `Media` upload and its alternative text. On an EasyAdmin screen it is
`Field\OgImageField::new('ogImage')` and nothing else: the widget, `required` false and the write
screens only come with it. **Never carry that form type on a `TextField`** - EasyAdmin's text
configurator throws "can't be converted into a string" for the `Media` on every page it configures,
forms included, so the edit screen of a row whose image is set breaks - nor on an untyped field, which
resolves to an `AssociationField` off the Doctrine mapping and force-injects options the type does not
declare.

That `Media` carries no role, so `OgImageType` marks it with `Media::markAsOgImage()` on submit: it is
then validated, named, sized and converted exactly like the site-wide og-image — 600px wide, stored as
`.webp`, **an SVG rasterized** (no social network reads one) or refused by `Validator\FixedIconFormat`
when the server can't render it. The flag is transient: **an import provider building such a `Media`
itself must call `markAsOgImage()` before the flush**, as SiteBundle's `PageImportProvider` and
ConfigBundle's `UrlMetadataImportProvider` do, or its SVG is stored as SVG.

A bundle needing the PNG of an SVG without storing it calls `SvgRasterizer::rasterize($path, $width)`:
the PNG at that width, the file untouched, null for anything that is not an SVG it can render - never a
second ImageMagick pipeline of its own.

Two contributions worth knowing: `MediaUsageProviderInterface` tells the media library where a media
is used inside your own entities — without it the library cannot warn before a deletion — and
`PlaceholderMediaProviderInterface` offers stand-in images. `Contract\PickableMediaProviderInterface`
offers your own pictures and videos to be picked by another bundle (`Model\PickableMedia`), its optional
`sourceType`/`sourceId` naming the content the file belongs to so the picker can tell its owner. The
media library is one of them (`Service\MediaPickableMediaProvider`): its public pictures and videos,
no SVG nor any whose rights are reserved, the latest first, are offered to a social post as a gallery's are.

A usage may carry an optional `binned` flag saying whether the owner naming it is in the bin. A media
every owner of which is binned is left out of the gallery — a binned page keeps its blocks and their
medias, which crowded the library with files nobody could act on — and the gallery offers a link
showing them back. `Registry\MediaUsageRegistry::getBinnedOnlyMediaIds()` reads the verdict across
every provider: one live usage keeps a media, a provider omitting the flag has no verdict and does not
vote, and a media used nowhere at all is never hidden. It is fed
`Repository\MediaRepository::findAttachedToBlock()`, the rows hanging off a block being the only ones
a binned page can hold on its own — a provider voting `binned` on a media with no block would go
unread. Nothing is deleted: restoring the page brings them straight back.

That provider returns `images` — a pool a showcase draws from when anything will do — plus
`keyed_images`, an array of slug ⇒ paths holding the pictures of one **named** row, in the order they
are to be attached: `'shop/table-basse-chene'` being that product's own photographs, which no rotation
through a generic pool can stand in for. Slugs are namespaced by the bundle they belong to, two bundles
being free to name a row alike, and `Registry\PlaceholderMediaRegistry::getImagesFor($slug)` reads them
back — empty for anything the site has none of, which is what every site starts as. A showcase asks
`Service\BlockFixtureMediaAttacher::placeholderImagesFor($slug, $alt)` instead, which hands back the
`Media` themselves, in the declared order — the sibling of `nextPlaceholderImage()` for a single named
row rather than the rotating pool, and empty the same way, each caller falling back on its own.
`keyed_images` is merged one slug at a time, so declaring a single product's pictures never takes away
another provider's, and a slug declared empty overrides nothing. Where a showcase's stand-ins **lead**
is the `ui-showcase-demo-url` config entry: their rows exist in a demonstration site and never in the
one rendering the showcase, so a link built on that site's own routes answers a 404 - left empty, the
examples are not clickable at all.

A demo dataset (`DemoFixtureProviderInterface`) attaching one of those placeholders hands Vich
`Service\DemoFixtureMediaCopier::copy($publicPath)`: a `ReplacingFile` copy of the site's `public/`
file, null when the site no longer holds it, its leftovers deleted at the end of the request or command.

## The library for an AI agent

`Mcp\UiMcpProvider` brings the library to the site's MCP endpoint under the `ui` key of the agent
tokens, for an account holding `site-role-editor` as on `MediaCrudController`: `ui_media_list` (search
words over the alt text, caption, name and file name, a `limit` of 100 at most, `withoutAlt` for the
medias still lacking one, read through `Repository\MediaRepository::findForAgents()`), `ui_media_get`
and `ui_media_edit`, which writes only the alt text and caption given, each checked by the entity's own
constraints first, and refuses a site graphic as the library does. Uploading, replacing and deleting
a file of the library stay a human's; a block's own files go through the `ui_block_file` tools of
`Mcp\BlockTools`, held to `MediaUploadType::fileConstraints()` and 10 MB, and
the fonts through `Mcp\FontTools` (both decode through `Mcp\BlockFileReceiver`). The uploader's account is never part of the output: **a field added to what these
tools return is read for personal data first.**

## Showing the progress of an upload

A form posting files holds the screen for the whole transfer plus everything the server then does with
it — fifty photos to resize and watermark is minutes of a page showing nothing, which reads as a click
that never registered and is clicked again. Two lines arm the bar:

```php
// In the form type
'attr' => $this->uploadProgress->formAttr(),

// In the controller receiving the submission, instead of $this->redirect($url)
return $this->uploadProgress->redirect($request, $url);
```

`Service\UploadProgress::formAttr()` **merges** with what the form already declares, a controller and
an action of its own kept. The second line is the one that cannot be skipped:
`XMLHttpRequest` follows a 302 by itself, so the arrival page — and the flash message it reads — would
be built inside a request nobody ever sees. `Service\UploadProgress::redirect()` answers an ordinary
submission with a real redirect, so nothing is duplicated for the two cases.

The bar itself is built by the `upload-progress` Stimulus controller: the transfer counted in
megabytes, then the processing, which has no percentage to give and is shown as an indeterminate
`<progress>`. Anything the server answers that is not that json is taken to be the form rendered again
with its errors, and swapped in place. The submit is taken away for the wait, handed back if the
network refuses the batch.

## Generating a PDF

`Contract\PdfGeneratorInterface` turns a Twig template - or markup already rendered - into the bytes of a PDF.
Ask for the **interface**, never for an engine:

```php
$pdf = $this->pdfGenerator->render('@app/invoice.html.twig', ['order' => $order]);
$pdf = $this->pdfGenerator->render('@app/card.html.twig', ['card' => $card], ['paper' => [85.6, 54]]);
```

`options`: `paper` (a named size, or `[width, height]` **in millimetres** for a document that is an object rather
than a page - a card, a ticket, a label), `orientation`, `basePath` (what a relative image path resolves against,
`public/` by default), `footer` (a line at the bottom of every page, `{page}` and `{pages}` as placeholders - the
way to number pages, as Dompdf ignores the `@page` margin boxes - and `{logo}` for the site's logo, what
follows it leading to `site-url`, the whole line with WeasyPrint).

**Two engines, one setting.** `DompdfGenerator` is pure PHP and ships as a `require`, so it runs wherever Composer
does; `WeasyPrintGenerator` shells out to the `weasyprint` binary and draws modern CSS. `ui-pdf-engine` picks:
`auto` (default - the binary is asked, not the configuration), `dompdf` or `weasyprint`. `ui-pdf-weasyprint-path`
locates the command where it is not on the PATH. `Service\PdfGenerator` is what the contract is aliased to and
what decides; `Management\PdfEngineHealthCheckProvider` says which engine a site landed on.

Shipping the WeasyPrint class costs nobody a dependency - the same reasoning as Ghostscript for the thumbnails
above: an optional binary, a graceful fallback, a dashboard row saying whether it answers.

**Write every print template against the weaker engine**: absolute positioning, stated lengths, millimetres, no
stylesheet shared with the screen. Dompdf reads CSS 2.1 - no flexbox, no grid, no custom properties - and a
template is shipped to sites running either engine.

- **Do not inject `DompdfGenerator` or `WeasyPrintGenerator`** - inject `PdfGeneratorInterface` and let the site's
  setting decide.
- **Do not reuse a screen stylesheet in a print template.** They share no layout model.
- **Do not turn remote fetching on.** A document is drawn out of markup an admin typed; an engine allowed to fetch
  a url of that markup's choosing is an SSRF.
- **Do not write a PDF to `public/`** to serve it - answer the bytes with a `Response` and the right headers.


## QR codes

**`Service\QrCodeGenerator::generate($data, new QrCodeOptions(...), tags: [...])`** draws a code once and
reads it back from `cache.app.taggable` afterwards: a code is derived data, never a file of its own, so there
is nothing to store or purge. `Model\QrCodeOptions` holds plain values (`png`/`svg`, size, margin, colors,
logo, label), and `QrCodeImage::getDataUri()` embeds it in a page or a PDF while `response()` serves it with
cache headers. Hand over the owner's tags and invalidate them when the url a code encodes changes. Pass
`cached: false` for options a visitor picks freely (colors from a query string), which would otherwise fill the cache.

## Do not

- **Do not write an image resizer, a thumbnail generator or a Vich naming strategy.** Declare the
  three sizes and let the listener work.
- **Do not relate your media entity to this bundle's `Media`** — use the trait.
- **Do not crop a thumbnail square on disk.** Use `object-fit`.
- **Do not derive a thumbnail from the stored file** — the pipeline uses the original.
- **Do not report a PDF under anything but its stored `filename`** in a `PdfDocumentSourceInterface`,
  nor under an absolute path: the check derives the `.webp` from it and would look at a file the site
  never asks for.
- **Do not build a filename from what the browser sent.**
- **Do not serve a private file directly**, and do not skip the access check because the factory
  built the response.
- **Do not link a `Media` that may be a PDF with `vich_uploader_asset()`** — `media_url()` answers the
  route a member opens a reserved one from.
- **Do not write a controller or an `access_control` rule for a PDF reserved to members** —
  `MediaController` and `MediaVoter` already guard it.
- **Do not override `__serialize()` on a `Block` or `Media` subclass without leaving the user out** —
  a cached row would load it again, and throw once that account is deleted.
- **Do not forget to remove your own derivatives** when a row is deleted — nothing does it for you.
- **Do not upload the site logo or favicon as an entity of your own**; they are `Media` roles.
- **Do not query a role's rows yourself to pick one at random** — `site_random_media()` draws from the
  cached ids, emptied on any `Media` save.
- **Do not read `getLabel()`/`getAlt()`/`getDescription()` on a form screen** — they answer the
  language being rendered; `getUntranslated()` is what the row itself says.
- **Do not write a file-exists check of your own** for your uploads — extend
  `AbstractDeclaredFilesHealthCheckProvider` and name the rows.
- **Do not draw a share image with a `TextField` or an untyped field** - `OgImageField::new()` is the
  whole call, and a `TextField` breaks the edit screen as soon as an image is set.
- **Do not hand Vich a placeholder file itself, nor a plain `File`** — the upload moves it, and a plain
  `File` is silently ignored; `DemoFixtureMediaCopier::copy()` is the call.
- **Do not write a lightbox of your own** for a `-highres.webp` — `Image:Zoom` is the component, and it
  must not be placed inside a `<p>`, which `<dialog>` closes implicitly.
- **Do not write a progress bar of your own**, and do not redirect from a controller answering a form
  that carries one — hand the url over.
