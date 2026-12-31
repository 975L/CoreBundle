---
name: c975l-blocks
description: "Use this skill when working with page blocks in a Symfony application built on the c975L ecosystem — attaching a block collection to an entity, registering a custom block kind, containers and their slots, contexts, anchors, the render cache, the edit overlay, and the legal models. Covers what makes a kind cacheable, why a kind is a service tag rather than a class, and how blocks are exported. Triggers on: HasBlocksInterface, LCP, block priority, HasBlocksTrait, BlockRemovalListener, ui.block tag, render_block, BlockRegistry, getContexts, pickable, cacheable, contexts, block_group, flex_columns, anchor, hidden, Block::$hidden, isHidden, showFrom, showUntil, isShownAt, nextSwitchAfter, block_shown, schedule a block, show a block from a date, expiresAt, blockHide, set a block aside, hide a block, BlockCacheInvalidationListener, BlockCacheTagProviderInterface, render_owned_blocks, OwnedBlocksExtension, ownerTag, OwnedBlocksCacheListener, preloadTree, preloadBlocks, renderNested, owner's run cached whole, TwigCachePoolPass, twig.cache, cache.app.taggable, {% cache %}, twig/cache-extra, twig/extra-bundle, fragment cache, BlockOwnerResolverInterface, BlockEditUrlProviderInterface, Edit:Entity, entity_edit_url, block_page_url, BlockPageUrlProviderInterface, PageSectionProviderInterface, PageSectionRegistry, PageSection, add a section to a book page, ui_page_sections, PageSectionRuntime, page slots, entity_edit_pattern, edit-pencils, data-edit-entity, data-edit-field, data-edit-item, focusItem, edit pencil, comparison_table, ComparisonTableType, contact_details, contact_week, opening hours, ContactSnippetBuilder, JsonLdBuilder, json_ld, breadcrumb_json_ld, json_ld_text, publisherId, VideoObject, uploadDate, c975l:ui:video-upload-dates, VideoUploadDateFetcher, VideoUploadDatesCommand, SameAsProviderInterface, sameAs, MapLinkBuilder, map_place_url, map block, MapProviderInterface, MapProviderResolver, LeafletProvider, GoogleMapsProvider, MapType, MapPointType, MapGeocoder, MapGeocoderInterface, ui_map_settings, ui_map_points, vendor-assets.json, VendorAssetsTest, vendored library, ui-map-provider, ui-map-google-api-key, c975l_ui.map.img_origins, leaflet, maplibre, OpenFreeMapProvider, OpenFreeMap, OpenStreetMap, Google Maps, faq, FaqType, FaqItemType, FAQPage, details summary accordion, mind_map, MindMapType, MindMapBranchType, MindMapLayout, ui_mind_map_layout, ui_mind_map_root_lines, mind map, carte mentale, file_drawer, FileDrawerType, drawer game, tiroir à fichiers, legal_model, c975l:ui:block:create, TrashableInterface, TrashableTrait, isDeleted, trash, soft delete, restore, Rating, RatingService, RatingRepository, deleteForOwners, ui_rating, ui_ratings, ui-rating-icon, ui-rating-scale, ui_rating_vote, compact, aggregate, RatingCacheListener, ui_rating_cache_tag, ui_rating_type_cache_tag, rating-vote--compact, RatingSnippetBuilder, AggregateRating, Review, ReviewService, ReviewRepository, ReviewStatus, ReviewCollectionSourceProvider, ReviewReplyPublisherInterface, ReviewReplyRegistry, ReviewVerifierInterface, ReviewVerifierRegistry, verified, ui_reviews, ui_reviews_enabled, ui_reviews_section, ui_review_url, ui-enable-reviews, ReviewShortcutController, ReviewTokenSigner, ReviewNotifier, ReviewAlertProvider, ui_review_new, moderation, avis, site-has-accounts, site-consumer-mediator, consumer mediator, Favorite, FavoriteService, FavoriteRepository, FavoriteItemProviderInterface, FavoriteItemRegistry, ui_favorite_toggle, ui_favorite_list, wishlist, Play, PlayService, PlayRepository, site_play, AppLibraryController, ui_app_library, ui_app_favorite, ui_app_play, ui_play, ui_play_start, PlayController, PlayTicket, PlayDurationProviderInterface, c975l.play_duration_provider, ui-play-ratio, ui-play-count:counted, PlayTotal, PlayTotalRepository, site_play_total, PlayService::totals, play count, ui-play-count, play-count.js, mobile app favorites, plays, PlayService::raise, handover, ui_can_hold_flash, label.rating_throttled, label.favorite_throttled, favorite-status, block-picker, ui-block-picker-trigger, ui-block-picker-on, ui-block-thumb, data-kind-row, Blocks:Thumb, block-thumbs, translatable, getTranslatable, getTranslatableCollections, ContentTranslator::expand, ContentTranslator::read, ContentTranslator::defer, defer_block_translations, repeated texts, cards[].title, Translation, ContentTranslator, TranslationWriteListener, TranslationPurgeListener, TranslationFormContext, translation_locale, site_translation, translate a block, c975l:translate:content, isNeutral, neutral text, TranslatableTextProviderInterface, BlockTextCollector, FormTextProvider, translate the whole site, ai_translatable_locales, MediaTranslator, ui_media, MediaTranslationType, mediaTranslation_, mediaTranslationsRendered, setTranslated, getUntranslated, translate a media, translate a caption, data-media-translation, InternalLinkLocalizerInterface, InternalLinkLocalizerRegistry, ProviderPass, localize a link, LinkTargetType, LinkTargetProviderInterface, LinkTargetRegistry, ProviderPass, link field, pick a page, ai_search, AiSiteSearch, AiSiteSearchClient, AiSearchIndexer, AiSearchPageReader, AiSearchChunk, AiSearchAnswer, AiSearchController, ui_ai_search_ask, ui_ai_search, ui_ai_search_site, c975l:ui:ai-search:index, data-ai-search-ignore, site search, AbstractAiProviderClient, SameOriginRequest, AiSearchAnswerCrudController, AiAnswerTools, ui_ai_answers, ui_ai_answer_delete, ai_search_configured, ai_search_label, ai_search_scope, AiSearchScope, scope the Ctrl+K dialog, ui-ai-assistant-site-label, AiSearch:Dialog, AiSearch:Trigger, data-ai-search-open, withTranslations, importTranslations, TranslationCopier, carry, export translations, booleanQuery, retentionDays, currentVersion, DEFAULT_RETENTION_DAYS, background, HasBackgroundFieldTrait, section-background, colored flat, marker icon, divIcon, SharedBlock, shared_block, shared block, render_shared_block, SharedBlockPickerType, SharedBlockUsage, SharedBlockEditUrl, SharedBlockCacheInvalidationListener, SharedBlockExportProvider, SharedBlockImportProvider, site_shared_block, SharedBlockTextProvider, SharedBlockTools, ui_shared_block_get, ui_shared_block_create, ReviewTools, ui_review_decide, ui_review_reply, ReviewService::decide, BlockOwnerScreenInterface, getBlockRoleKey, getBlockContext, BlockTools, ui_block_add, ui_block_kinds, ui_block_translation, ui_block_translate, importTranslated, a video per language, translate a video link, isLink, LegalModelTools, ui_legal_model_customize, translate a shared block, reusable section, learn_more_about."
---

# c975L UiBundle — blocks

> A page is a sorted collection of blocks composed in the back office. Any entity can own one, and any bundle can add a kind, without either knowing about the other.

**Package:** `c975l/core-bundle` · **Bundle:** `c975L\UiBundle\` · **Twig namespace:** `@c975LUi` · **Translation domain:** `ui`

**Key source paths** (relative to this bundle's directory inside the package):
`src/Entity/Block.php`, `src/Service/JsonLdBuilder.php`, `src/Twig/JsonLdExtension.php`, `src/Command/VideoUploadDatesCommand.php`, `src/Command/TranslateContentCommand.php`, `src/Contract/TranslatableTextProviderInterface.php`, `src/Service/BlockTextCollector.php`, `src/Contract/HasBlocksInterface.php`, `src/Entity/Trait/HasBlocksTrait.php`, `src/Contract/TrashableInterface.php`, `src/Entity/Trait/TrashableTrait.php`, `src/Entity/Trait/CreationTrait.php`, `src/Entity/Trait/ModificationTrait.php`, `src/Entity/Trait/UserTrait.php`, `src/Service/AbstractRowTranslator.php`, `src/Contract/TranslatedRowInterface.php`, `src/Registry/BlockRegistry.php`, `src/Entity/Translation.php`, `src/Service/ContentTranslator.php`, `src/Repository/TranslationRepository.php`, `src/Listener/`, `src/Listener/OwnedBlocksCacheListener.php`, `src/Listener/RatingCacheListener.php`, `src/Twig/OwnedBlocksExtension.php`, `src/DependencyInjection/Compiler/TwigCachePoolPass.php`, `src/Form/Block/`, `src/Twig/`, `src/Management/BlockDataExporter.php`, `src/Management/BlockDataImporter.php`, `src/Entity/Rating.php`, `src/Service/RatingService.php`, `src/Repository/RatingRepository.php`, `src/Controller/RatingController.php`, `src/Service/RatingSnippetBuilder.php`, `src/Entity/Review.php`, `src/Enum/ReviewStatus.php`, `src/Service/ReviewService.php`, `src/Repository/ReviewRepository.php`, `src/Controller/ReviewController.php`, `src/Controller/Management/ReviewCrudController.php`, `src/Form/ReviewType.php`, `src/Service/ReviewCollectionSourceProvider.php`, `src/Contract/ReviewReplyPublisherInterface.php`, `src/Registry/ReviewReplyRegistry.php`, `src/Contract/ReviewVerifierInterface.php`, `src/Registry/ReviewVerifierRegistry.php`, `src/Service/ReviewTokenSigner.php`, `src/Service/ReviewNotifier.php`, `src/Management/ReviewAlertProvider.php`, `templates/review/`, `templates/collection/ReviewItem.html.twig`, `src/Entity/Favorite.php`, `src/Service/FavoriteService.php`, `src/Repository/FavoriteRepository.php`, `src/Controller/FavoriteController.php`, `src/Contract/FavoriteItemProviderInterface.php`, `src/Registry/FavoriteItemRegistry.php`, `src/Entity/Play.php`, `src/Service/PlayService.php`, `src/Service/PlayTicket.php`, `src/Contract/PlayDurationProviderInterface.php`, `src/Controller/PlayController.php`, `src/Controller/AppLibraryController.php`, `templates/blocks/`, `templates/components/Blocks/`, `assets/js/block-picker.js`, `sass/_block-thumbs.scss`, `src/Entity/SharedBlock.php`, `src/Twig/SharedBlockExtension.php`, `src/Service/SharedBlockUsage.php`, `src/Management/SharedBlockExportProvider.php`, `src/Management/SharedBlockImportProvider.php`, `src/Service/SharedBlockTextProvider.php`, `src/Mcp/SharedBlockTools.php`, `src/Mcp/ReviewTools.php`, `src/Mcp/AiAnswerTools.php`, `config/services.yaml`

**Related skills:** `c975l-media`, `c975l-forms-emails`, `c975l-ui-assets`, `c975l-js-testing` in this same bundle, and `c975l-config`, `c975l-management` in ConfigBundle beside it.

## Giving an entity blocks

**This is the highest-value thing a satellite bundle can do**, and it is three files:

```php
class Product implements HasBlocksInterface
{
    use HasBlocksTrait;

    #[ORM\ManyToMany(targetEntity: Block::class, cascade: ['persist', 'remove'])]
    #[ORM\JoinTable(name: 'shop_product_block')]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending])]
    private Collection $blocks;
}
```

```twig
<twig:c975LUi:Blocks:Blocks blocks="{{ product.blocks }}"/>
```

plus a `BlockOwnerResolverInterface` (`supports($ownerType)` / `find($ownerType, $ownerId)`) so a
block's edit screen can find its way back to its owner. Have the same resolver implement
`BlockOwnerScreenInterface` too: `getBlockRoleKey($ownerType)` names the config entry of the role its
screen asks (`site-role-editor`, `site-role-admin`) and `getBlockContext($ownerType, $owner)` the context its
block picker is built with (`page`, `menu`...). That is what `Mcp\BlockTools` (`ui_block_*`, under the `ui`
key of the agent tokens) reads to let an agent compose its blocks under the same rules, their files
included (`ui_block_files`, `ui_block_file_add`, `_replace`, `_translate`, `_delete`, sent in base64 and held to the
kind's accepted types like `MediaUploadType`, 10 MB at most); without it, only
`site-role-admin` composes them, in no context.

- **`ManyToMany`, never `OneToMany`** — `Block` has no foreign key back to any owner, which is what
  keeps this bundle out of your domain.
- **Name the join table explicitly.**
- **Never add `orphanRemoval`**: `removeBlock()` queues the block and `BlockRemovalListener` removes it
  on `preFlush`.
- Then `doctrine:migrations:diff` and `migrate`.

From there the entity's page is composed in the back office with every registered kind — hero, text
section, image, slider, cards, cta band — **with no template of its own to write**.

## Deleting an entity in two steps

An entity carrying `TrashableInterface` and `TrashableTrait` is never lost in one click: its
back-office **delete** writes a flag, the row and its files staying where they are until a second,
deliberate deletion. Unlike `HasBlocksTrait` above, the trait carries its own `isDeleted` column
mapping — a relation's mapping differs at every use, a boolean column's never does — so generate a
migration after adding it. `CreationTrait`, `ModificationTrait` and `UserTrait` carry theirs the same way:
use them rather than writing these columns again, except where one is nullable.

The flag is all the bundle gives; the two steps are yours, and always the same three moves:

- **`deleteEntity()`** sets the flag and flushes instead of calling `remove()`. That is what spares the
  cascades and the file listeners, which only ever run from a real removal.
- **The read paths filter it out, in the repository, never at each caller** — one caller forgetting is
  what puts a trashed entity back on the site. Leave the by-slug lookup unfiltered, so the front office
  can answer **410 Gone** from the row itself.
- **The index switches** on a `?trash=1` query parameter (`createIndexQueryBuilder()`), where a restore
  and a permanent delete appear. **Hold the permanent one at a higher role**: it is the only
  irreversible one, and `use` ConfigBundle's `TrashBatchDeleteTrait` so the batch one is held there too.

## Registering a kind

A kind is a **service tag**, not a class to extend:

```yaml
ui.block.booking:
    class: stdClass
    tags:
        - name: ui.block
          kind: booking
          label: label.block_booking
          description: label.block_booking_description
          translation_domain: my_bundle
          category: label.category_booking
          form: App\Form\Block\BookingType
          template: '@App/blocks/booking.html.twig'
          pickable: true
          cacheable: true
          translatable: 'title, content'
```

`bin/console c975l:ui:block:create` scaffolds the form type, the template and the test in a consuming
app. The block's own data is JSON in `Block::$data` — **no column, no migration, ever.** A bundle's form
type extends `Form\Block\AbstractBlockType` and redeclares `TRANSLATION_DOMAIN`, with no
`configureOptions()` of its own.

- **`pickable: false`** for a singleton managed from its own dashboard entry and rendered through
  `BlockRepository::findOneByKind()`, so editors cannot create separately-filled copies per page.
- **`cacheable`** — see below. Declare both explicitly; neither has a useful default.
- **`contexts`** restricts a kind to named contexts. A few are **exclusive** (the navbar's, a
  `flex_columns` slot's): there the rule is reversed and only a kind that opted in is offered.
  `BlockRegistry::getContexts()` reads that list back, a non-empty one telling a kind reachable only
  inside a parent from one offered everywhere.
- `media_types`, `media_required`, `media_multi_upload` drive the media collection, `media_types`
  being enforced on both the input's `accept` and a server-side `File` constraint. A PDF picked through
  `media_multi_upload` gets its entry's `name` from its file (`MultiUploadMerger`).
- **`translatable`** lists the keys of the kind's own data another language may cover, read back with
  `BlockRegistry::getTranslatable()` — see below. Nothing declared means nothing translatable, which
  is what every kind means until it says otherwise: **there is no discovery from the form type**, a
  text field holding a css class or an icon name having no business being offered for translation.
- A key written **`cards[].title`** in that same list names a **repeated text** of a collection the
  kind holds as json — a FAQ's questions, a grid's cards, the steps of a process, the points of a map
  — read back with `BlockRegistry::getTranslatableCollections()` as `collection => the fields of one
  entry`. A translation names it by its place (`cards.0.title`), so a card that moves or is deleted in
  the writing language takes its own with it. `ContentTranslator::expand()` names every one the data
  holds, and `ContentTranslator::read()` reads one back by that name.
- A **link** may be translatable too: `video_iframe` translates its `src`, a language then playing a
  video of its own, its poster's still imported in that language by `VideoPosterImporter::importTranslated()`
  (language screen and `ui_block_translate`). A link is offered as it is rather than between brackets
  (`ContentTranslator::prompt()`, `isLink()`), and `c975l:translate:content` leaves it out.
- The owning bundle is derived from the template's Twig namespace — no attribute to fill.

**Un-registering a kind is safe**: a `Block` row outlives its tag, and `render_block()` skips an
unknown kind rather than throwing, so uninstalling a bundle blanks its blocks out of the pages instead
of taking them down.

## Choosing a kind in the back office

`assets/js/block-picker.js` puts a visual palette in front of each row's kind `<select>`: silhouettes
and labels grouped by the categories the select already carries, searched over the label, the
description and the slug, opened as a full-height sheet on a phone and as a centred dialog above it.
The select is never removed, only hidden by CSS (`.ui-block-picker-on`), so every kind-change rule of
`Form\BlockType` still reads a posted `kind` and a browser without JavaScript keeps the plain field.

**A registered kind needs nothing to appear there.** `BlockType` writes `data-kind-row` on the row and
`data-label`/`data-description` on each `<option>` (`choice_attr`, read off `BlockRegistry`), which is
all the palette reads — so a kind's `label` and `description` are what an editor sees on its tile.

The silhouette is markup plus CSS, no image: five `<b>` parts arranged per kind in
`sass/_block-thumbs.scss`, a kind with no rule of its own still drawing the generic one. A page
listing kinds **outside** `/management` — a site's public showcase — draws the same tile with
`<twig:c975LUi:Blocks:Thumb kind="banner_title"/>` and loads
`bundles/c975lui/css/block-thumbs.min.css` from its own `BundleStylesheetProviderInterface`; the
back-office gets the rules through `sass/management.scss` instead.

## The render cache

Each block's rendered HTML is cached with an infinite TTL, keyed by block id and locale, and
invalidated by a Doctrine listener watching `Block`, `Media` **and** `Translation` — a swapped image
or a translated title does not touch the parent block's own fields. `bin/console cache:clear` invalidates everything, which is how a
template-only release is picked up.

**Set `cacheable: false` whenever the output is not a pure function of (block id, data, locale)**:

- it embeds a per-request form (a cached CSRF token would be served to every visitor);
- it reads another block's data (a pointer kind rendering a site-wide singleton);
- it queries entities the invalidation listener does not watch.

**When in doubt, `cacheable: false`** — the cost is one avoidable render, not a correctness bug. To
keep a kind cacheable while reading outside data, implement `BlockCacheTagProviderInterface` and
invalidate your own tag where that data changes.

### An owner's whole run as one entry

```twig
{{ render_owned_blocks(product) }}
```

`render_owned_blocks()` (`Twig\OwnedBlocksExtension`) renders what `Blocks:Blocks` renders for any
`HasBlocksInterface`, kept as **one** entry per owner and locale, so a hit reads neither the blocks,
their medias nor their slots — the owner's own row is all the request loads.

- Tagged with every block's `block_{id}` and kind tags, `blocks_all`, and
  `OwnedBlocksExtension::ownerTag()` (`owned_blocks_<short class>_<id>`, nothing to declare).
- **A block added, removed or moved** writes only the join table: `OwnedBlocksCacheListener` reads the
  owner's collection off the unit of work and empties its tag after the flush. A block edited in place
  reaches the entry through its own `block_{id}`.
- **One block refusing the cache** (uncacheable kind, a resolver's `null`) stores nothing for the run,
  which falls back on `render_block()`'s per-block entries.
- **Live** for an editor (`site-role-editor`), while `BlockRenderContext` has the cache disabled (a
  preview), and outside a request.
- On a miss `BlockRepository::preloadTree()` reads the run, its medias and its slots one query per
  level, then `ContentTranslator::preloadBlocks()` reads the whole tree's translations in two queries
  (blocks, medias); `BlockExtension::renderNested()` lays the CSP nonce and the localized links once, outside the
  stored html, on the hit as on the miss.
- A run rendered by `Blocks:Blocks` without that entry (a footer, a navbar) goes through
  `defer_block_translations()`: nothing is read while every block is cached, and the first miss reads
  the whole run's translations in one query (`ContentTranslator::defer()`).
- `Blocks:Blocks` renders its first two blocks with `render_block(block, priority: true)`: the `image`
  and `video` adapters receive `priority`, and `BlockExtension` rewrites the first non-svg `<img>` of
  any kind into `loading="eager" fetchpriority="high"`, so the likeliest LCP picture is fetched first.
  That render is cached under its own `block_render_<id>_priority` key.

### `{% cache %}` fragments share the same tags

`DependencyInjection\Compiler\TwigCachePoolPass` aliases `twig.cache` (`twig/extra-bundle`) to
`cache.app.taggable`, the pool every c975L bundle empties its tags in. A fragment tagged with the tag
the entity behind it already empties — a collection source's `cacheTags`, `ui_reviews`,
`ui_rating_cache_tag()`, ConfigBundle's `url_metadata` — goes stale on the same save as the blocks,
**with no listener of its own**. `blocks_all` makes one go on a release too.

## Translating a block's content

**Only on a site offering several languages** (`SiteLocales::isMultilingual()`, see `c975l-config`) —
everywhere else none of this runs and nothing changes.

`Entity\Translation` (`site_translation`) holds **one field of one thing said in one other language**,
keyed by `ownerType` / `ownerId` / `field` / `locale`. It names its owner (`ui_block`, `ui_media`)
rather than pointing at it, like `Favorite` and `Rating`: **no foreign key**, which is why
`TranslationPurgeListener` deletes a block's - and a media's - rows on their `postRemove`.

**The default language is never stored.** It stays in `Block::$data` and plays the part of the msgid,
so a single-language site holds not one row here.

- **`Service\ContentTranslator`** is the one service reading and writing them, for a page's own fields
  as much as a block's. `BlockExtension` lays what it returns *over* the stored data — a field nobody
  translated keeps the text it was written in, and the block templates never hear about any of this.
- **The language screen** is `BlockType` given a `translation_locale`: the same fields, rendered
  unmapped, filled with what that language says or the source text between brackets where it says
  nothing yet, and narrowed to the kind's `translatable` list. The kind is locked and the entrance
  animation left out — neither says anything a language could change.
- **A collection is rendered there with its entries and without Add or Delete**: a page is composed
  once, in the language it was written in, and a card taken away from a language screen would be taken
  away from every language at once. A card dragged elsewhere takes its translations to the place it
  lands, and one whose words are gone loses them, compared on the words alone so a rich text editor's
  re-serialisation is not read as a rewrite.
- **What that form writes is staged, not stored**: a form's POST_SUBMIT fires before the root form is
  validated, so `ContentTranslator::stage()` holds it until `TranslationWriteListener` writes it on the
  flush that saves the block. A field handed back still holding the bracketed source is stored as
  nothing.
- **`c975l:translate:content` translates the whole site in one go**, through the AI key, one field per
  call, skipping what is already written (`--dry-run`, `--force`, `--owner`). A neutral text
  (`TranslateContentCommand::isNeutral()`: no letter, or a domain name) is never sent, and ` | `-separated
  table cells are translated one by one. Each bundle hands it what
  the site says through `Contract\TranslatableTextProviderInterface`, blocks read by
  `BlockTextCollector` — never a book or a product, written in a language of its own.
- **A block's own links follow the language being read**: the html it renders is offered to
  `Registry\InternalLinkLocalizerRegistry`, which chains the registered
  `Contract\InternalLinkLocalizerInterface` — each bundle rewriting the paths it recognises and
  giving everything else back untouched, a link being as often a word inside a rich text as a field of
  its own. Applied outside the render cache, at the outermost `render_block()` like the nonce, so a
  page gaining a language changes the links pointing at it with no entry to invalidate. Implement it
  in the bundle owning the urls; a site with none registered leaves every link exactly as it was
  stored. A link a template *generates* is ConfigBundle's `localized_path()`, see `c975l-config`.
- **A `cta_band`'s button is optional**: left without a label or a target, the band renders its title
  and text alone, a statement with no button pointing nowhere.
- **A block's link fields are `Form\LinkTargetType`** (`button`, `card`, `collection`, `cta_band`,
  `hero`, `portfolio_grid`, `slide`, `video_grid`): a searchable list of pages and sections plus any
  address typed by hand. The list comes from `Contract\LinkTargetProviderInterface::linkTargets()`
  (`label => stored value`, e.g. `page:12#offer-34`), auto-discovered by `ProviderPass` into
  `Registry\LinkTargetRegistry`; the same bundle maps those values back to urls through its
  `InternalLinkLocalizerInterface`. Never print a link field's raw value as visible text — a stored
  `page:` code only becomes a url inside `href`.
- **`Service\TranslationFormContext`** carries the language being written for what cannot be handed
  the form's options — the AI toolbar of a field several levels below the sub-form.
- **A media's own texts are translated too** (`ui_media`, `Service\MediaTranslator`): `label`,
  `description` and `alt` live on the `Media` row and not in `Block::$data`, so the kind's
  `translatable` list cannot declare them. `BlockExtension` lays the language on the entities as an
  **unmapped overlay** (`Media::setTranslated()`), which the getters prefer and Doctrine never
  persists — the templates go on saying `media.label`. The language screen adds one
  `MediaTranslationType` per media, named `mediaTranslation_<id>` and carrying
  `data-media-translation` for a guided step to point at, plus a `mediaTranslationsRendered`
  marker without which nothing is staged: an unrendered child submits null, which would otherwise take
  the translations away on every save. Only the fields the media says something in are offered, plus
  an upload for an image, which can show a file of its own in that language (see `c975l-media`); its
  link, its credits and its dimensions never are.
- The render cache is already keyed by locale, and `BlockCacheInvalidationListener` watches
  `Translation` too, a row of another table otherwise touching no block — a `ui_media` row resolving
  to the block its media hangs from.

- **A bundle's own entity** (a product, a book) implements `Contract\TranslatedRowInterface`, and the
  bundle's translator extends `Service\AbstractRowTranslator` with `owner()` and `fields()` alone, the
  first field being the name that makes the row exist in a language. Never write that service again.

## Anchors, containers, edit overlay

Any page-section kind can carry an anchor, which is what makes it a menu target; the whole page tree
is walked, nested sections included. Container kinds hold other blocks in slots, and a saved block is
dragged from one collection to another.

`BlockEditUrlProviderInterface` returns an edit url per block id so an editor gets the hover **Edit**
button on the rendered page — call `Service\LegalModelEditUrl::build()` first in your implementation,
a `legal_model` block being edited on its own screen. `BlockLocationProviderInterface` tells the
screens listing one kind site-wide where each block actually lives. `BlockPageUrlProviderInterface` and
`block_page_url(kind)` answer where the site shows a block of some kind (SiteBundle: the published `Page`
holding it, anchor included), so a bundle links to its own block without knowing the page; `null` when none does.

A section that is not a block — computed thing by thing rather than composed by an editor — goes
through `PageSectionProviderInterface` (autoconfigured): for a display page another bundle owns
(`book`, `shop_product`, `crowdfunding`), it returns `PageSection`s naming the section they follow,
their fragment and its variables, or none for a thing with nothing to show. The page's bundle reads
`PageSectionRegistry::sectionsFor()` and lays them among its own sections; a page without a keyed
list (a product, a campaign) calls `ui_page_sections(page, subject, after)` at each slot it names,
then once without `after`, last, for what comes after nothing or after a slot it never named.

An entity of the site's own gets the same button: wrap its public page in
`<twig:c975LUi:Edit:Entity entity="{{ resistant }}">`, and `entity_edit_url()` finds its CRUD by name
(`App\Entity\Resistant` → `App\Controller\Management\ResistantCrudController`), answering `null` below
`site-role-editor`. **The wrapper goes around a render cache, never inside it.** Inside a cached
fragment, mark elements neutrally instead — `data-edit-entity="<kind>:<id>"` on a card, the kind being
the CRUD's route path, `data-edit-field="<property>"` on a section of a fiche — and the `edit-pencils`
controller the layout mounts for editors (from `entity_edit_pattern()`) turns them into edit urls.
A block's template marks one of its items with `data-edit-item="rows.3"` (collection property, then
the entry's **stored key**, never `loop.index0`): that pencil opens the block's form on that entry
(`focusItem`, read by `block-focus.js`), as each `comparison_table` row does.

## Painting a section as a flat

`hero`, `feature_bar`, `text_section`, `collection`, `cta_band`, `flex_columns` and `section_cards`
carry an optional **Background** field (`HasBackgroundFieldTrait`), painting the section as a
full-width flat: light grey, the site's primary color, or dark. It is a field and not a token because
a colored band has to **invert everything it holds** — title, muted text, eyebrow, dividers,
translucent chips, and the primary CTA, itself a `--primary` flat turning white-on-color over one.

Unset keeps meaning "no flat", so a block saved before the field renders exactly as it did. A section
used as a column of a `flex_columns` drops the page gutters it would otherwise read twice, and its
flat paints that column rather than breaking out of the row.

## Setting a block aside

`Block::$hidden` keeps a block on the page and renders it nowhere: its fields, its medias, its slots and
its place in the order are untouched, which is what lets a page be seen without a block instead of the
block being deleted and built back afterwards. The eye button of each row's toolbar toggles it, driving
the row's own hidden checkbox (`Form\BlockType`, never shown) so the state is stored by the same save as
every other field.

`BlockExtension::renderBlock()` is the single gate — a hidden block returns an empty string, wrappers
included, whether it is a page's own block or a slot of a container — and the check sits **before** the
render cache, so toggling the flag changes the page with no entry to invalidate. A template laying its
blocks out in cells of its own has to drop them earlier still: `Blocks.html.twig` filters them before its
card grouping counts kinds, and `Section/FlexColumns`, `Section/Cards` and `Video/Grid` before they count
their slots, a hidden one otherwise holding an empty cell — or a whole row — open. The flag travels
through `BlockDataExporter`/`BlockDataImporter`, an archive with no `hidden` key landing visible.

## Showing a block between two dates

`Block::$showFrom` and `Block::$showUntil` (both optional, site time) bound when a block renders;
`Block::isShownAt()` answers for them and the hidden flag together, and the `block_shown` Twig test
reads it at `now()` (`symfony/clock`, so a test mocks the time with `ClockSensitiveTrait`). Filter with
`block is block_shown`, never `not block.hidden`. Since no save happens when a date passes,
`BlockCacheTagResolver::resolve($block, $nextSwitch)` also returns by reference the closest date to come
over everything the html holds, out-of-window blocks included, and `render_block()`/`render_owned_blocks()`
call `expiresAt()` with it. A tag resolver rendering blocks it does not own returns `null` while one of
them waits for a date. MCP: `ui_block_add`/`ui_block_edit` take `showFrom`/`showUntil`
(`"2026-12-25 08:00"`, empty clears), `ui_blocks` lists them.

## The contact graph

The `contact_details` kind has two outputs off the same fields: the panel a visitor reads, and the
schema.org JSON-LD graph `ContactSnippetBuilder` assembles, every field optional and an empty one
dropped rather than published blank. The panel lays its opening hours out through the `contact_week()`
Twig function: one line per day, the whole week, a day no range names reading `Closed`.

A bundle holding the urls of the profiles naming that same business elsewhere — a Google listing, a
social account — implements `SameAsProviderInterface` and they reach that graph's `sameAs`, the
property tying the site and those profiles into one entity. Same auto-discovery as everything above,
no tag needed; the registry is read at render time, so urls kept in the database are current, and it
de-duplicates across providers. **Do not add a field to the block for them** — the bundle owning the
profiles is the only one that knows their urls.

A block whose name is the `site-name` takes the `@id` of SiteBundle's publisher node
(`JsonLdBuilder::publisherId()`), so the two merge into one business; any other name — a partner, a
second agency — stays a node of its own.

Every graph is encoded by `Service\JsonLdBuilder` — `encode()` from PHP, the `json_ld()` Twig function
from a template, `json_ld_text` for a rich field's plain text, `breadcrumb()`/`itemList()` for the shared
shapes. **Do not `json_encode` a graph yourself**: its flags are what keep a typed `</script>` from
closing the tag and a stray byte from emptying the graph.

## The questions block

The `faq` kind is the other kind publishing structured data off its own fields: a list of questions
each unfolding under its own `<summary>`, and a schema.org `FAQPage` payload built from those very
questions, which is what puts the answers in a search result. It is `<details>`/`<summary>` and not a
script, so the accordion works before any JavaScript loads and a printed page shows every answer. The
`<details>` of a block share one `name` (`faq-<anchor>`, `faq-items` without one), so opening a question
folds the other one open in that block only. It renders as a page section like the other kinds
(`block-section`, `section-wrap`), its title drawn by the shared `components/Section/_head.html.twig`.

**The payload is published in one column only.** schema.org reads a `FAQPage` as one ordered list, and
the block's two-column option says the page is not one — so a two-column FAQ renders the questions and
nothing else. Answers are stripped of their markup on the way into the payload, and a question with no
answer yet is left out of it. Every `faq` block of a page shares one `@id` (the page's url plus `#faq`),
merged into one `FAQPage`.

## The mind map and the drawer game

The `mind_map` kind draws a centre, its branches and their leaves as a star, laid out in php by
`MindMapLayout` and read in Twig through `ui_mind_map_layout()` and `ui_mind_map_root_lines()`: a slide
or a printed sheet drawing the same map calls them rather than placing anything itself. **Its fills are
SVG attributes on purpose**, a PDF engine such as WeasyPrint applying no stylesheet to an inline SVG; the
screen repaints them from the theme. **The order of a node is `data-order`, never a `style` attribute**,
which a nonced `style-src` drops: `sass/_mind-map.scss` turns it into `--order`, up to
`MAX_BRANCHES × (1 + MAX_LEAVES)`. The `file_drawer` kind is a naming game: a file to rename jumps to its
place among the others, sorted by name, as the reader types. Neither declares a context: a site wanting
them in a context of its own (a lesson, a lab) gets them there as it gets every kind declaring none, and
narrows its own picker by kind name if it must.

## Shared blocks

A section shown on several pages is written once as a `SharedBlock` (the **Blocs partagés** screen,
`SharedBlockCrudController`) and placed with the `shared_block` kind, which stores only `{"slug": ...}`
and draws the run live through `render_shared_block()`. Never copy such a section from page to page:
copies drift apart, and editing one leaves the others behind. A `SharedBlock` is a `HasBlocksInterface`
owner, so its run is cached, dragged and removed like a page's. `BlockCacheTagResolver` tags the
pointer with the shared block's owner tag and each inner block's tags, and caches nothing when one of
them is not cacheable. The slug never changes after creation; deleting a shared block still named by a
pointer is refused (`SharedBlockUsage`), and a slug naming nothing renders nothing.

A page export carries only its pointers' slugs: the shared blocks travel on their own as the
`site_shared_block` kind (`SharedBlockExportProvider` / `SharedBlockImportProvider`), matched back by
slug, the run replaced as a whole. Their texts are translated like a page's — on the edit screen's
language tabs (`ContentLocaleScreen`, blocks only, neither add nor delete) and by
`c975l:translate:content` through `SharedBlockTextProvider`.

On the site's MCP endpoint (`Mcp\SharedBlockTools`, `ui` key, `site-role-editor`) an agent lists the
shared blocks with their pointer count, reads their texts and renames them; the slug and the blocks stay
the back office's.

## The video blocks' graph

`video` and `video_iframe` publish a `VideoObject` only with a title, a cover and an upload date —
never a date made up, and with the title standing in for a missing description. A `video` is dated by its file; a `video_iframe` by its `uploadDate` field, which
`c975l:ui:video-upload-dates` fills from YouTube, Vimeo or Dailymotion (`VideoUploadDateFetcher`), its
`embedUrl` being the player's (`privacy_embed_url`).

## The map block

The `map` kind holds a list of places, each set **either** by its address **or** by its GPS
coordinates — the editor says which, rather than the form guessing from which field they filled.
An address is geocoded once, on save (`MapGeocoder`, Nominatim, aliasable through
`MapGeocoderInterface`), and the coordinates are kept beside it, so a page carrying a map never
geocodes while a visitor waits and a block saved again is not geocoded again.

**The list of places is the content, the map is what the browser makes of it**: the list is rendered
server-side, each entry linking to the place on OpenStreetMap, and the map is drawn over it. That is
what a visitor with no JavaScript, a browser that never got the library, and a Google key that was refused
all keep — and the only version a keyboard and a screen reader can work through.

**A long listing can go into a picker**: the block's `list` option (`list="select"` on
`<twig:c975LUi:Map:Map>`, `full` by default) renders a hidden `<select>` that `assets/js/map.js`
reveals in the list's place once the map is scheduled. Picking a place brings the map onto its marker,
even when picked before the library arrived; a map that never draws, a visitor with no JavaScript and
a printed page all keep the written-out list.

**A single place can be drawn with an image of its own**: `<twig:c975LUi:Map:Map>` reads an optional
`icon` url on a point and draws that marker with it, whatever the provider, a point naming none keeping
the pin `sass/_map.scss` paints. It is for a listing whose places are of several sorts and is read by
telling them apart — no field of the `map` block, whose editor places one sort at a time, but a key a
bundle or an app building its own points passes through.

Which service draws it is **site-wide**, never a field of the block: `ui-map-provider` picks between
`leaflet`, `openfreemap` and `google`, `ui-map-google-api-key` holds the key. A provider is a connector, a
`Contract\MapProviderInterface` (auto-tagged `c975l.map_provider`) plus its driver in the driver map of
`assets/js/map.js` — consent, usability, the settings its driver draws with, its own place links and
CSP origins — and `ui_map_settings()` hands that to the component. **Never a `google`/`leaflet` branch
in `map.js` nor in a template.** Google writes cookies and is billed per load, so it waits on the same
`content` consent category as `video_iframe`; OpenStreetMap's and OpenFreeMap's tiles write none and
are never gated.
Both embeds ask **`assets/js/consent.js`**, the consent connector (vanilla-cookieconsent by default, a
site's own banner through `window.c975lConsentAdapter`): never `window.CookieConsent` from an embed.
A page with no banner still asks: `consent.js` keeps the accord given in place for the visit. A banner
whose script is blocked keeps the button working too, the accord held in memory for the page only.
The map block is cached under `MapCacheTagProvider::CACHE_TAG` (invalidated on any `ui-map-` entry by
`MapSettingsCacheListener`), so it never carries who is looking: the editor's diagnostic sentences come
from the layout's `components/Map/_diagnostic.html.twig` (`ui_map_diagnostic()`), read by `map.js`.
Leaflet is **served by this bundle** (`public/js/leaflet.js`, declared in `config/vendor-assets.json`),
appended on demand like `cookie-consent.js` serves its banner — a consuming app installs nothing. The
origins are three container parameters, one per directive (`c975l_ui.map.img_origins`, `.script_origins`,
`.connect_origins`), for the **site** to name in its own policy; a site on OpenStreetMap names the image
one alone, a site on OpenFreeMap the image and connect ones. **`openfreemap` falls back on Leaflet** (no
WebGL 2, style unreachable or refused by the policy), so its provider extends `LeafletProvider`: keep both
sets of settings and origins. MapLibre is vendored the same way (`public/js/maplibre-gl.js` and its
worker). Google's API also injects `<style>` into the head, which the nonce-only `style-src` the c975L
sites run blocks outright — turning it on means giving up that hardening.

Separately, the `contact_details` block builds its own **link to the map** from its coordinates or
its address when the box is ticked (`MapLinkBuilder`, `map_place_url()`): a plain link to the provider
in use's own map, free and loading no script.

## Legal models

The legal notice, privacy policy, data security, terms of sales and use, cookies, copyright and photographs licence
are **this bundle's**: the `legal_model` block renders them and the **Legal models** screen customizes
them section by section. A site running a shop with no page management needs them just as much. **Do
not write legal text into a template**, and do not duplicate the models in a satellite bundle.

`france/data-security` states a measure only when `security_measure()` sees it in the last health checks. Keep it so:
no measure nothing verifies, and never a promise that the data runs no risk.
Its reporting address is `legal_var('site-security-email')`, the one `security.txt` gives, `site-contact-email` standing in while it is empty.

The customization is a delta stored in the block's `customization`: hiding and reordering apply in every
language, wording does not — a rewrite lives under `overrides.{locale}.{id}`, an added section keeps one
`title`/`content` per locale and falls back to the French one where a language has none.
`LegalModelRenderer` opens every translated model on a notice saying the French version prevails, on a site
offering French: do not write one into a template or an added section.
A negative `positions` entry puts a top-level added section ahead of the model's, and the screen keeps it
when saved. An agent customizes through `LegalModelTools` (`ui_legal_models`, `ui_legal_model_get`,
`ui_legal_model_customize`), never by writing `customization` into the block's data by hand.
`LegalModelRenderer::forLocale()` is the one place the delta is read for a locale (older, unsplit deltas
included); go through it rather than reading `overrides` or `extra` directly.

A model states only the processing the site actually does: `site-has-accounts` (bool, `true` by
default) drops the account, password and login-identifier passages of the privacy policy on a site
holding no accounts, a text describing processing that does not exist being worse than a short one.
A setting rather than a check on a route or a form — the login exists everywhere for the
administrator, and accounts outlive a closed registration.
A cached model is dropped by `LegalPlaceholderCacheListener` when an entry it reads changes, the
connectors it names included (`captcha-*`, `analytics-*`, `age-verification-*`, `ui-map-*`, `login-*`):
a new connector keeps its keys under its family's prefix. A model never prints what depends on the
visitor: the legal notice lists the public legal pages only, whoever renders it first.

The terms of sales name the consumer mediator from `site-consumer-mediator` (ConfigBundle, `legal` group, read through `legal_var()` line by line), and point to the ministry's list of mediators while it is empty.

On a site read in several languages, the legal identity written in sentences (`site-owner`, `site-producer`, `site-hosting-provider`, `site-consumer-mediator`) is read in the language of the document drawn (`LegalModelPlaceholders::inLocale()`, a PDF or an attachment not sharing the visitor's), and a translation written on one of them empties the cached renders as an edit of its value does.

## Visitor ratings

Anything at all is rated by a visitor, blocks or not — the rated thing is **named**, never related:
`Entity\Rating` stores an `ownerType`/`ownerId` pair, the same vocabulary `BlockOwnerResolverInterface`
round-trips, so no bundle maps a collection it never reads.

```twig
<twig:c975LUi:Rating:Rating ownerType="book" ownerId="{{ book.id }}"/>
```

`ui_rating(ownerType, ownerId)` returns `{average, count, scale, icon}`, and
`ui_ratings(ownerType, ids)` one tally per id **in a single query** — what a listing needs to avoid an
N+1.

On a listing, two more props turn the widget into what a catalog card has room for:

```twig
{% set ratings = ui_ratings('book', books|map(b => b.id)) %}
<twig:c975LUi:Rating:Rating ownerType="book" ownerId="{{ book.id }}" compact="true" :aggregate="ratings[book.id]"/>
```

- **`compact`** prints the score and nothing else — no "37 avis", and nothing at all before the first
  vote, the empty row of icons saying it already. Except on a **scale of 1**, where the count *is* the
  reading and there is no average to drop it for.
- **`aggregate`** hands the widget the tally the listing already read, so thirty cards run **no query
  of their own**; left out, each one reads its own. `ui_rating()` takes it as a fifth argument, and
  reads anything but that shape as no vote at all — a catalog card is no place to raise an error.
- **Only a listing rendered outside the block cache asks for it.** The html of a cached block is shared
  by every visitor and its averages would freeze with it, which is why `Book:Books`, `Strip:Cards` and
  ShopBundle's `Product:Products` all take the widget as an opt-in prop their index pages alone pass.
- **`locale`** names the language the rated thing is written in — a book's page reading in French
  whatever language the visitor arrived in. It carries the words of the tally rendered server-side and
  the ones handed to `assets/js/rating.js`, so a vote reads in the language of the page it was cast on;
  left out, the widget speaks the visitor's own.

- **The icon and the scale are the site's**, two `configs.json` entries of the `general` group:
  `ui-rating-icon` (`star`, `heart`, `thumbs-up`, `face-smile`) and `ui-rating-scale` (1 to 10). A
  scale of **1 is a "like"**: the count replaces the average and clicking again takes the vote back.
- **The scale is read server-side, never off the request** — a forged POST would otherwise store a 10
  on a site rated out of 5.
- **One vote each, without a login**: an authenticated visitor is keyed on their account, anyone else
  on a 32-hex token their own browser mints **on the click** and never before, which is what keeps the
  widget out of consent territory. Both land in the same `voter` column under one unique constraint.
- **`POST /rating/{ownerType}/{ownerId}` (`ui_rating_vote`) takes no CSRF token** and answers
  `no-store`: a token would open a session whose `Set-Cookie` the shared cache would hand to the next
  visitor. A json body, an `Origin`/`Referer` of this site and the `ui_rating` limiter stand in its
  place. An id its `FavoriteItemProviderInterface` has nothing to show for (a draft, an unknown id) is a
  404, a kind nobody resolves staying votable.
- **A vote the limiter turns down is told apart from every other failure** — the widget writes
  `label.rating_throttled` into its tally, not `label.rating_error`: a visitor rating a whole catalog
  reaches that ceiling in the ordinary course of browsing, and "come back in a few minutes" is the one
  thing that answers it. Either key is overridden in the app's own `translations/`.
- **`RatingSnippetBuilder` publishes the tally to a search engine** — `build($ownerType, $ownerId)`, or
  `buildFromAggregate($aggregate)` off a tally the listing already read. It returns a *fragment*, never
  a graph: schema.org reads an `AggregateRating` as a property of the thing rated, so the bundle owning
  that thing nests the node in its own. An owner nobody voted on returns `[]`, a zeroed node being what
  Google rejects the whole rich result for.
- **A fragment printing an average can be cached** with the tag a vote empties: `RatingCacheListener`
  invalidates `ui_rating_cache_tag(ownerType, ownerId)` and `ui_rating_type_cache_tag(ownerType)` on
  any vote cast, changed or withdrawn, a review's score included, once per flush. The first is for one
  owner's tally (a product sheet, its `aggregateRating`), the second for a grid of several owners of a
  type. The voter's own score is never in the fragment: `assets/js/rating.js` paints it from the browser.
- **Nothing cascades.** Whichever service deletes the rated row *for good* calls
  `RatingRepository::deleteForOwner()` — on the permanent delete only, never on a trash: a restored
  entity has to find its notes where it left them. A whole set goes through
  `deleteForOwners($ownerType, $ownerIds)`, one query for the lot rather than one per row.

## Written reviews

A rating is one anonymous click; a **review** is a text, a name and a decision to publish. Two things,
one owner vocabulary: `Entity\Review` carries the same `ownerType`/`ownerId` pair as `Rating`, both
nullable — filled for a review about one listed thing, null for a review about the site itself.

The same rows hold **what a visitor wrote here** and **what a platform was asked for** (see
c975l/social-bundle's `ReviewsSourceInterface`). Only `source` tells them apart: `Review::SOURCE_SITE`
(`'site'`) for the first, the platform's own name for the second. What separated them was never worth
two entities — ten columns out of eleven were the same.

```twig
{# The whole section - the published reviews and the fold the form opens in - rendered once and kept #}
{{ ui_reviews_section('book', book.id) }}
```

`ui_reviews_section()` holds its render in the same tagged cache the page's blocks are in, emptied on
every review written, imported or moderated, and answers an empty string while `ui-enable-reviews` is
off. Reach for `ui_reviews()` and the `Review/List` component directly only to lay the section out
differently — the caching is then yours to do.

- **`ui-enable-reviews`** (bool, `false` by default) gates the public side at once: the form, the
  published reviews, the collection source. Off, `ui_reviews()` returns `[]` rather than failing. The
  moderation screen, its menu entry and its guided project stay, the index warning that nothing reaches
  visitors (with the switch's edit link for `site-role-admin`).
  It is flipped from the dashboard's own toggle row as well as from the Config screen
  (`Controller\Management\ReviewShortcutController`, `site-role-admin`).
- **A submission is born `pending` and unverified**, whatever the form sent — the two fields deciding
  whether a text is readable and whether the site vouches for it are never the author's to fill.
  `ReviewStatus` is `pending` / `published` / `rejected`; an import is born `published`, its platform
  having moderated it already.
- **Nothing but `published` is ever served**: every repository method a visitor reaches goes through
  `publishedQueryBuilder()`, so adding one never adds a way around moderation.
- **`GET|POST /review/{token}` (`ui_review_new`) names what is reviewed through a signed token**, never
  through its id: `ReviewTokenSigner` signs `ownerType:ownerId` with the app secret, so a public url
  prints no database id and `/review/book/1..n` walks nothing. Build it with `ui_review_url()` and
  never with `path()`, which has no id to be given any more. It resolves what is being reviewed
  through `FavoriteItemProviderInterface` — the wishlist's own providers, rather than a contract of
  its own — and 404s on an unsigned token as on an id nobody claims.
- **The form is fetched, not printed.** The section renders a `<details>` fold whose panel loads the
  form on the first open (`assets/js/review-form.js`); the same route serves the form alone to an
  XHR and the whole page to a plain visit, so the sheet around it carries no session, no CSRF token
  and no `Set-Cookie`, and works with javascript off as a plain link.
- **A submitted review is notified to the site.** `ReviewNotifier` sends the site's own `email-to`
  address a plain-text notice in the site's locale, its result ignored — a review is stored whatever
  the mailer answers. `ReviewAlertProvider` says on the dashboard how many are waiting, `ui-enable-reviews` on or off.
- **The score goes into the same average as the clicks.** Publishing a review carrying a rating calls
  `RatingService::record()` under a voter derived from the author's e-mail for a verified review (a truncated
  sha-256, so `Rating` still holds no address of anyone) and from the review's own id for any other, so typing someone's
  address reaches nobody's score; rejecting or deleting it calls `withdraw()`.
  Scores published before v1.85.0 stood under the address for every review: `c975l:ui:review-ratings-rekey`
  (`--dry-run`), once per site, moves them; `syncRating()` does the same for whatever it is handed
  (`rekeyLegacyRating()`), so a site that has not run it does not count a score under both keys.
  `ReviewService::syncRating()` does both and is called on **every** save, so no transition has to be
  remembered. A visitor who clicked the stars *and* left a scored review counts twice — the price of
  the anonymous vote, already accepted in `resolveVoter()`.
- **The form prefills the address of a signed-in visitor** (`CurrentAccountAddress::address()`, in `ReviewController`, a page no shared cache keeps), which is also the only address a verified review accepts.
- **The "vérifié" badge is earned, never assumed.** `ReviewVerifierInterface` (auto-discovered, one per
  owner type) answers "did that address get hold of that thing?"; the shop's own implementation reads
  the paid orders of the address and compares **item ids**, never titles or slugs. No verifier for
  a kind means `verified: false` — the badge says the site checked, not that it had no way to. Only asked
  for the address of the account signing the review (`CurrentAccountAddress`), a typed one proving nothing. Settled
  once in `submit()` and never recomputed: an order archived years later must not un-verify a review.
- **A review is never rewritten here.** The moderation screen edits nothing the author wrote: a local
  review can be published, rejected or deleted, an imported one answered but never deleted. Any review
  is shown or hidden with the list's **Displayed** switch (`Review::isDisplayed()`/`setDisplayed()`, a
  virtual property over the status, `Published` or `Rejected`), through `updateEntity()` and so
  `syncRating()`; a sync never touches the status of a review it already holds.
- **The public answer travels first.** `ReviewService::reply()` hands the reply to
  `ReviewReplyRegistry`, which finds the platform's publisher (`ReviewReplyPublisherInterface`,
  auto-discovered by interface) and lets its exception through — a reply stored here but refused there
  would show an answer its author never received. A local review has no platform and is simply stored.
- **Displayed by the generic `collection` block** for a wall mixing every source:
  `ReviewCollectionSourceProvider` exposes the source `ui.collection.reviews`, cache tag `ui_reviews`,
  item template `templates/collection/ReviewItem.html.twig` — the very card `ui_reviews()` draws, so a
  book's reviews and the site's wall never drift apart. The imported Google reviews have their own
  `google_reviews` block in SocialBundle, drawing the same card.
- **Decided in one place**: `ReviewService::decide()` writes the status then `syncRating()`, called by
  the moderation screen's two buttons and by `Mcp\ReviewTools` (`ui_review_decide`, `ui_review_reply`,
  `ui` key, `site-role-editor`), both refusing an imported review. The agent's list never carries
  `authorEmail`.

## Wishlist

The same terms as the ratings above, for a thing a visitor puts *aside*: `Entity\Favorite` stores an
`ownerType`/`ownerId` pair and a `holder`, so no bundle maps a collection it never reads.

```twig
<twig:c975LUi:Favorite:Button ownerType="shop_product" ownerId="{{ product.id }}"/>
```

- **A row is unreadable until its owner resolves it.** Implement `Contract\FavoriteItemProviderInterface`
  in the bundle owning the thing — `supports($ownerType)` plus `getItems($ownerType, $ownerIds)`
  answering **the whole page at once**, keyed by owner id, as the very `Model\CollectionItem` the
  `collection` block hands its own items over as. Auto-discovered, no tag
  (`DependencyInjection\Compiler\ProviderPass`). Two providers claiming one `ownerType`
  throws; a kind nobody implements is simply dropped from the list rather than drawn empty.
- **Leaving out what the visitor may no longer see** — a draft, something trashed, something withdrawn
  from sale — **is the provider's own call**, being the only one that knows what "published" means for
  its kind of thing. A wishlist is public reading.
- **Whose list it is** is one opaque `holder`: `u<id>` for an authenticated visitor, so it follows them
  to another browser, a 32-hex token their own browser mints **on the click** otherwise, kept in its own
  `localStorage` store. One column for both, under a unique constraint on
  `(owner_type, owner_id, holder)` — which is what lets a list built anonymously be handed over to the
  account on the next authenticated request carrying that token.
- **The three routes take no CSRF token**, for the reason the vote's does not: `ui_favorite_page`
  (`GET /favorites`, the cacheable shell), `ui_favorite_toggle` and `ui_favorite_list` (both POST,
  `no-store`). A json body, an `Origin`/`Referer` of this site and the `ui_favorite` limiter stand in
  its place. `ui_favorite_list` is a POST because of the token, which must not reach a url.
- **A refused change is read on a line of its own** — a `role="status"` paragraph under the heart
  (`.favorite-status`, `data-ui-favorite-target="status"`), carrying `label.favorite_throttled` when the
  limiter turned the change down and `label.favorite_error` otherwise. The button is a shape cut out of a
  color: it carries no visible text and is in no live region, so a message written into its `aria-label`
  is neither seen nor announced. One bucket per address covers `ui_favorite_toggle` and `ui_favorite_list`
  alike, so `/favorites` opens on that same message rather than announcing a breakdown.
- **A template overriding `templates/components/Favorite/Button.html.twig` has to keep that element** —
  the controller empties it on every click, and Stimulus throws on a target it cannot find. A copy taken
  before this release leaves the heart dead on the first click.
- **The button dispatches `ui-favorite:changed`** with `{count}`, bubbling — what a navbar counter
  listens to.
- **Nothing cascades here either**: `FavoriteRepository::deleteForOwner()` / `deleteForOwners()`, on the
  permanent delete only.
- **The site's mobile app has its own routes** under `/app/api/` (`AppLibraryController`, JSON body with
  the device `token`, `ui_favorite` limiter): `ui_app_library`, `ui_app_favorite` (an order with
  `favorited`, idempotent, not a toggle) and `ui_app_play`. `Entity\Play` (`site_play`) is one row per
  thing played to its end, held under the favorites' keys and moved to the account by `PlayService::merge()`.
  `ui_app_library` also takes in the `favorites` and `plays` an app held before it was connected, known
  things only, counts raised by `PlayService::raise()` rather than added, so a handover sent twice is a no-op.
  Every play also adds one to `Entity\PlayTotal` (`site_play_total`), the count by anyone that
  `PlayService::totals()` reads; an app with no account nor token is counted there alone. The site's pages
  count theirs through `ui_play` (`PlayController`, same-origin json, sent by the `ui-play-count` Stimulus
  controller, the `<audio>` before any `<video>`), never minting a token, and only on a `PlayTicket`:
  `ui_play_start` hands it out as the media starts (signed, holding its start time and holder), `ui_play`
  takes it back once `ui-play-ratio` (70% by default) of the media is reached, and counts it once
  (`PlayTicket::spend()`) if that much time went by on the server's clock - the length coming from a
  `PlayDurationProviderInterface` (tag `c975l.play_duration_provider`; a kind none supports, or a thing whose length
  cannot be read, counts on the ticket alone). The controller then dispatches `ui-play-count:counted` with the ticket, for a site giving
  something for a play to check it with `PlayTicket::isHeard()`. `ui_app_play` takes no ticket: an app
  counts listens made offline too, so `PlayService::recordFromApp()` keeps them out of the public total, under
  `PlayService::APP_TOTAL_PREFIX` + the owner type.
  The account side is ConfigBundle's `AppConnectController`.

## Site search

The `ai_search` block asks the site's own LLM about the site's own pages (see the readme's "Site
search"). What matters when touching it:

- **The index is the site read anonymously**: `AiSearchIndexer` fetches the *titled* sitemap urls over
  http as `HealthCheck::USER_AGENT`, `AiSearchPageReader` keeps the `<main>` text. Mark anything a page
  shows that must not answer questions with `data-ai-search-ignore`; never feed it from the database.
- **No link the model writes reaches the page**: it names passage numbers, `AiSiteSearch` maps them back
  to the index. Keep it that way, and keep the front writing with `textContent` only.
- **The model is never called without passages**, and a question already asked against the same
  `indexVersion` is served from `site_ai_search_answer`.
- **A page may hand the dialog its own questions**: its controller calls
  `new AiSearchScope($url, $placeholder, $suggestions)->applyTo($request)`, and the layout's dialog (and the
  navbar's magnifier, even while the site search is off) then asks `$url`, a route answering in the same
  `{answer, sources: [{url, title}], found, cards}` shape. That route keeps its own guards (access, limiter,
  `SameOriginRequest`); the dialog's markup and `ai-search.js` stay the bundle's, never copied.
- **Its spend has its own `AiUsage` row** (`AiUsage::FEATURE_SITE_SEARCH`): a provider call goes through
  `AbstractAiProviderClient`, never a second copy of it. The API itself is a `Contract\AiProviderInterface`
  (`anthropic`, `openai`, `euria` ship, a new one is auto-tagged `c975l.ai_provider`): never a `match` on the
  provider in a feature. Every provider enforces the `$maxTokens` ceiling: `max_tokens` for Anthropic and
  Euria, `max_completion_tokens` for OpenAI (its reasoning models refuse `max_tokens`, and count their reasoning
  in it, so each is asked for its lowest `reasoning_effort`, as the Claude 5 models are for the `low` effort), so a feature with long answers passes a wide one of its own. An answer the ceiling cut comes back
  `truncated`: `send()` records it as a failure and returns null.
  `send()` takes `$images` (base64 data URIs) for a model that sees: pass them there, never build an
  image request of your own.
- `POST /ai-search` takes no CSRF token, like the vote: `SameOriginRequest` plus the `ui_ai_search` and
  `ui_ai_search_site` limiters stand in its place. The block is not cacheable, drawn only while
  `ai_search_enabled()`.
- **Searched in the page's locale**: the block sends `app.request.locale` with the question, and
  `AiSearchController` keeps it only if `SiteLocales::all()` holds it - the route carries no `_locale`.
- **What was asked is read in `AiSearchAnswerCrudController`**, and by an agent through `Mcp\AiAnswerTools` (`ui_ai_answers` for an editor, `ui_ai_answer_delete` for an administrator, the next visitor asking it having it written again), and the privacy policy describes the search
  under `ai_search_configured()` - the config alone, where `ai_search_enabled()` also needs an index. Its
  four config entries are in `LegalPlaceholderCacheListener`'s `CONDITION_SLUGS`, so a cached legal model
  follows them.
- **One reading of the retention**: `AiSiteSearch::retentionDays()` (90 when empty or not positive) is what
  the purge applies and what `legal_var('ui-ai-assistant-site-retention-days')` prints. Never read the raw
  entry elsewhere.
- **The same question asked twice at once** loses on the unique `questionHash`: `AiSiteSearch` catches it
  and resets the manager, as `AiUsageTracker` does on the month's row. A flush that failed closes the
  entity manager, so a catch without `resetManager()` still ends in a 500.
- **The layout already places it** (`AiSearch:Dialog`, opened by `AiSearch:Trigger` or Ctrl/Cmd+K): don't add
  the block to a page just to offer the search. Search markup lives once, in `ai_search/_search.html.twig`; its optional `url` points it at
  another route answering the same `{answer, sources, found, cards}` shape, `ui_ai_search_ask` by default.
- **The badge carries the name the site gave its assistant**: `ai_search_label()` reads
  `ui-ai-assistant-site-label`, and the template writes the translated `label.ai_search_badge`
  (`Donovan (AI)`, 975L's own) when it is empty.
- **`AiSearchChunkRepository::currentVersion()` is cached** with no expiry (an empty string standing for
  "never indexed"), and `replaceAll()` deletes it: the triggers ask it several times per page. Swap the
  index through `replaceAll()` only, or the search keeps reading the old version.
- **The index is rebuilt by `c975l:ui:ai-search:index`**, nightly through `UiMaintenanceTaskProvider`,
  which purges the answers past their retention first, even on a site whose search is switched off.

## Exporting

`BlockDataExporter` / `BlockDataImporter` are the shared Block/Media serialization behind every content
export carrying a block collection, containers walked recursively, medias and files included. **Reuse
them** rather than writing a walk of your own. A members-only document travels from `private/` with its
`membersOnly` flag. Every path the manifest names goes through ConfigBundle's `ArchivePath::resolve()`,
and the file is handed to Vich as `new ReplacingFile($path, true, false, false)`, the archive's copy kept. A content export never carries the `Form` or
`EmailTemplate` a `form` block points at — seed yours on the way in with
`FormBlockDependencyProviderInterface`.

**Translations travel in the archive**: each block and media entry carries a `translations` key
(locale => field => value) when the site holds any, since a translation names its owner by an id the
importing site will not share. On the way in, `TranslationCopier::carry()` writes them over the row's
own once the flush has given it its id; an archive without the key leaves the row's translations as
they are. A satellite exporting the entity owning the blocks (a Page's title) calls
`BlockDataExporter::withTranslations()` / `BlockDataImporter::importTranslations()` for it too.

## Do not

- **Do not add a column for a block's own data** — it goes in `Block::$data`.
- **Do not print an editor's rich text `|raw`** — `{{ text|default('')|sanitize_html('c975l.rich') }}`, `|nl2br` after it where a bare newline matters.
- **Do not leave a url field of a block's form bare** — it carries `new SafeUrl()` (`Validator\SafeUrl`), which `LinkTargetType` holds on its own.
- **Do not put `Edit:Entity` or an `entity_edit_url()` inside a render cache** — the fragment is served
  to every visitor with an editor's url in it. Mark it with `data-edit-entity` / `data-edit-field`.
- **Do not use `OneToMany` or `orphanRemoval`** for a blocks collection.
- **Do not `remove()` a trashable entity from its delete action**, and do not filter the flag out at
  each caller instead of in the repository.
- **Do not write a page template per entity** when blocks would compose it.
- **Do not copy a section from page to page** — write it once as a `SharedBlock` and place a `shared_block` pointer.
- **Do not cache a kind that embeds a form or reads outside data.**
- **Do not write a listener to empty a `{% cache %}` fragment**, nor `clear()` `twig.cache` — it is
  `cache.app.taggable`; tag the fragment with the tag its entity already empties.
- **Do not wrap `render_owned_blocks()` in a `{% cache %}` of your own** — it already keeps its entry,
  and knows when to stay live for an editor.
- **Do not test `hidden` at each caller** — `render_block()` already answers with an empty string. Filter
  with `block is block_shown` only where a template counts blocks or opens a cell of its own before rendering them.
- **Do not re-implement the block export walk.**
- **Do not write legal text in a template** or duplicate the legal models.
- **Do not add a field for outside profile urls** to the contact block — contribute them through
  `SameAsProviderInterface`.
- **Do not add a provider or an API key field to the `map` block** — both are site-wide settings, and
  an editor composing a page must not be asked to decide them again on every map.
- **Do not geocode at render time**, and do not put `leaflet` back into an app's importmap — the bundle
  serves it, so a consuming site has nothing to install and no script host to open in its policy.
- **Do not bump a vendored library's number without fetching the file** (or the other way round) —
  `bin/vendor-assets.sh <name> <version>` does both, and `VendorAssetsTest` refuses the mismatch.
- **Do not reach for `symfony/ux-map` for a block** — it builds one renderer from a compile-time DSN,
  which a provider picked in the back office and a key held in the database can never reach.
- **Do not make a singleton kind pickable.**
- **Do not store a block's default language in `site_translation`** — it stays in `Block::$data`.
- **Do not offer a field for translation because it is a text field**: declare `translatable`
  key by key, or a css class and an icon name end up on a language screen.
- **Do not write a translation from a form's POST_SUBMIT** — stage it, and let
  `TranslationWriteListener` write it on the flush that saves the owner.
- **Do not map a relation to `Rating`**, and do not read a rating's scale off the request.
- **Do not map a relation to `Favorite`** either, and do not resolve a wishlist one row at a time —
  `getItems()` is handed the whole page's ids.
- **Do not return from a `FavoriteItemProviderInterface` what the visitor may no longer see.**
- **Do not publish `RatingSnippetBuilder`'s node as a graph of its own** — nest it in the node of the
  thing rated.
- **Do not read `app.flashes` unguarded** in a template or in an overridden `{% block flashes %}`:
  reading the bag starts a session for every anonymous visitor. Wrap it in `ui_can_hold_flash()`, as
  this bundle's `layout.html.twig` and `Form` component do.
- **Do not call `RatingRepository::deleteForOwner()` from a trash action** — only from the
  permanent delete.
- **Do not build the review url with `path('ui_review_new', ...)`** — the route takes a signed token,
  which only `ui_review_url()` (or `ReviewTokenSigner::sign()`) mints.
- **Do not screenshot a block to illustrate it** — the silhouette is drawn in
  `sass/_block-thumbs.scss`, and a capture goes stale the day a template or the theme moves.
- **Do not write the thumb's five parts out by hand** — render `c975LUi:Blocks:Thumb`, the very markup
  the picker builds.
- **Do not add a built-in kind to this bundle from an app** — `c975l:ui:block:create` generates into
  the app's own namespace, which is where a one-off kind belongs.
