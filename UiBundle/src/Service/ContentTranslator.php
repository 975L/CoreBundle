<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\ConfigBundle\Service\SiteLocales;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Entity\Translation;
use c975L\UiBundle\Repository\TranslationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

// What a page says in a language other than the one it was written in - a service rather than a trait shared by two packages, which ECOSYSTEM.md §24 warns against
// The default language is never stored, this only ever laying something over it: a site declaring one language has isActive() false, and every call below returns what it was given
class ContentTranslator
{
    // What has already been read this request, per owner type and language: a page walks its blocks one by one, and each would otherwise cost a query of its own
    private array $loaded = [];

    // What a form has handed over and no flush has written yet (see stage())
    private array $pending = [];

    // Ids announced ahead per owner type, read along with the first query this request runs for that type (see defer())
    private array $deferred = [];

    public function __construct(
        private readonly TranslationRepository $repository,
        private readonly EntityManagerInterface $manager,
        private readonly RequestStack $requestStack,
        private readonly SiteLocales $siteLocales,
    ) {
    }

    // Nothing to translate on a site offering a single language, which is the short-circuit the whole design rests on
    public function isActive(): bool
    {
        return $this->siteLocales->isMultilingual();
    }

    /**
     * The languages a translation may be written in: every declared one but the default, which is the text itself.
     *
     * @return list<string>
     */
    public function getTranslatableLocales(): array
    {
        return $this->siteLocales->translatable();
    }

    // Announces owners about to be rendered without reading anything: none is read while all come from the cache, the first one missing it reads them all
    /** @param list<int> $ownerIds */
    public function defer(string $ownerType, array $ownerIds): void
    {
        foreach ($ownerIds as $ownerId) {
            $this->deferred[$ownerType][$ownerId] = $ownerId;
        }
    }

    /**
     * Reads ahead the translations of a whole set of owners, so a page costs one query rather than one per block.
     *
     * @param list<int> $ownerIds
     */
    public function preload(string $ownerType, array $ownerIds, ?string $locale = null): void
    {
        $locale ??= $this->currentLocale();
        if (!$this->translates($locale) || [] === $ownerIds) {
            return;
        }

        $known = $this->loaded[$ownerType][$locale] ?? [];
        $missing = array_values(array_diff($ownerIds, array_keys($known)));
        if ([] === $missing) {
            return;
        }

        // The owners announced ahead ride along, the query being paid anyway
        $missing = array_values(array_unique(array_merge($missing, array_diff(array_values($this->deferred[$ownerType] ?? []), array_keys($known)))));

        // Ids holding no translation are remembered empty, or each would be asked of the database again for every block rendered
        $found = $this->repository->findValues($ownerType, $missing, $locale);
        foreach ($missing as $ownerId) {
            $known[$ownerId] = $found[$ownerId] ?? [];
        }

        $this->loaded[$ownerType][$locale] = $known;
    }

    // Reads ahead the translations of everything a page is about to render - its blocks, the slots its containers hold, and the medias hanging from any of them - so the page costs two queries where each block and each card asking for itself would run one apiece
    /** @param iterable<Block> $blocks */
    public function preloadBlocks(iterable $blocks, ?string $locale = null): void
    {
        if (!$this->translates($locale ?? $this->currentLocale())) {
            return;
        }

        $ids = [];
        $mediaIds = [];
        $this->collectBlockIds($blocks, $ids, $mediaIds);

        $this->preload(Translation::OWNER_BLOCK, array_values($ids), $locale);

        // The same walk rather than one of its own: a grid's cards are read from the very blocks just collected, and MediaTranslator then lays them on without a query of its own (see BlockExtension::doRender)
        if ([] !== $mediaIds) {
            $this->preload(Translation::OWNER_MEDIA, array_values($mediaIds), $locale);
        }
    }

    /**
     * @param iterable<Block> $blocks
     * @param array<int, int> $ids
     * @param array<int, int> $mediaIds
     */
    private function collectBlockIds(iterable $blocks, array &$ids, array &$mediaIds): void
    {
        foreach ($blocks as $block) {
            $id = $block->getId();

            // Kept rather than followed blindly: a container and one of its slots pointing at each other would spin here for good, as BlockCacheInvalidationListener already notes
            if (null === $id || isset($ids[$id])) {
                continue;
            }

            $ids[$id] = $id;

            foreach ($block->getMedias() as $media) {
                $mediaId = $media->getId();
                if (null !== $mediaId) {
                    $mediaIds[$mediaId] = $mediaId;
                }
            }

            $this->collectBlockIds($block->getSlots(), $ids, $mediaIds);
        }
    }

    // The values given, with whatever this owner has been translated to laid over them: a merge and not a resolution, a field nobody translated keeping the text it was written in rather than showing a hole
    /**
     * @param array<string, mixed> $values
     * @param list<string>         $fields the keys a translation may cover, an empty list meaning none
     *
     * @return array<string, mixed>
     */
    public function translate(string $ownerType, ?int $ownerId, array $values, array $fields, ?string $locale = null): array
    {
        $locale ??= $this->currentLocale();

        if (null === $ownerId || [] === $fields || !$this->translates($locale)) {
            return $values;
        }

        $this->preload($ownerType, [$ownerId], $locale);

        foreach ($this->loaded[$ownerType][$locale][$ownerId] ?? [] as $field => $value) {
            // An empty translation never overwrites the original text, being an entry opened then left blank
            if (!\in_array($field, $fields, true) || null === $value || '' === $value) {
                continue;
            }

            self::layOver($values, $field, $value);
        }

        return $values;
    }

    // Every field a translation may cover of this very data: the plain keys, plus one name per entry the collections actually hold. Read off the data rather than declared, which is what keeps a deleted card - with nothing left to say in any language - out
    /**
     * @param array<string, mixed>        $data
     * @param list<string>                $fields      the kind's plain translatable keys
     * @param array<string, list<string>> $collections collection key => the fields of one entry (see BlockRegistry::getTranslatableCollections)
     *
     * @return list<string>
     */
    public static function expand(array $data, array $fields, array $collections): array
    {
        foreach ($collections as $collection => $keys) {
            if (!\is_array($data[$collection] ?? null)) {
                continue;
            }

            foreach (array_keys($data[$collection]) as $index) {
                foreach ($keys as $key) {
                    $fields[] = $collection . '.' . $index . '.' . $key;
                }
            }
        }

        return $fields;
    }

    // One value of the data under a name expand() gave, "cards.0.title" reaching into the collection the block holds as json - null for an entry the data no longer has
    /**
     * @param array<string, mixed> $data
     */
    public static function read(array $data, string $field): mixed
    {
        $value = $data;

        foreach (explode('.', $field) as $step) {
            if (!\is_array($value) || !\array_key_exists($step, $value)) {
                return null;
            }

            $value = $value[$step];
        }

        return $value;
    }

    // Lays one value over the data, "cards.0.title" reaching into the collection the block holds as json: an entry the source no longer has is never brought back, or a deleted card would reappear in one language alone (see BlockType, which carries those rows along when the source moves and drops them when its words are gone)
    /**
     * @param array<string, mixed> $values
     */
    private static function layOver(array &$values, string $field, string $value): void
    {
        $path = explode('.', $field);

        if (1 === \count($path)) {
            $values[$field] = $value;

            return;
        }

        [$collection, $index, $key] = $path + [null, null, null];

        if (null !== $key && isset($values[$collection][$index]) && \is_array($values[$collection][$index])) {
            $values[$collection][$index][$key] = $value;
        }
    }

    /**
     * Writes what the "Translate" screen was given: one row per field, the empty ones taken away rather than stored.
     *
     * @param array<string, string|null> $values field => value
     */
    public function store(string $ownerType, int $ownerId, string $locale, array $values): void
    {
        if (!$this->translates($locale)) {
            return;
        }

        foreach ($values as $field => $value) {
            $translation = $this->repository->findOneField($ownerType, $ownerId, $field, $locale);
            $value = null === $value || '' === trim($value) ? null : $value;

            if (null === $value) {
                if (null !== $translation) {
                    $this->manager->remove($translation);
                }

                continue;
            }

            $translation ??= new Translation($ownerType, $ownerId, $field, $locale);
            $translation->setValue($value);
            $this->manager->persist($translation);
        }

        $this->manager->flush();

        // What has just been written has to show: the locale is already in the block cache key, but that language's entry keeps being served until something invalidates it
        unset($this->loaded[$ownerType][$locale][$ownerId]);
    }

    // What a language screen offers in a field nobody has written yet: the source text between brackets, both the thing to translate and the mark of what is left to do. A link is offered as it is, a url field refusing it between brackets, and kept as the source when it comes back unchanged
    public static function prompt(mixed $source): ?string
    {
        if (!is_string($source) || '' === $source) {
            return null;
        }

        return self::isLink($source) ? $source : '[' . $source . ']';
    }

    // Whether a text is a web link rather than words, protocol-relative as a pasted embed code gives it: a language changes it for another link, never by translating it
    public static function isLink(mixed $text): bool
    {
        if (!\is_string($text)) {
            return false;
        }

        $url = str_starts_with($text, '//') ? 'https:' . $text : $text;

        return \in_array(strtolower((string) parse_url($url, \PHP_URL_SCHEME)), ['http', 'https'], true) && false !== filter_var($url, \FILTER_VALIDATE_URL);
    }

    // Whether what came back is still the prompt above rather than a translation, compared on the words alone: a rich text editor re-serialises what it was given
    public static function untouched(mixed $value, mixed $source): bool
    {
        $prompt = self::prompt($source);
        if (!is_string($value) || null === $prompt) {
            return false;
        }

        return self::plain($value) === self::plain($prompt);
    }

    // The words a text says, whatever the markup carrying them: entities decoded, tags dropped, runs of space squeezed - the one comparison every source/translation check here is made on
    public static function plain(string $text): string
    {
        return trim((string) preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($text), \ENT_QUOTES | \ENT_HTML5)));
    }

    // The places a repeated text no longer says what it said, each with the place that said those words before - the same key of another entry - or null when none did: compared on the words alone, a raw !== reading an entry nobody touched as a rewritten one (see BlockType and FormTranslator::followMovedLinks())
    /**
     * @param array<string, string|null> $before "cards.0.title" => words, before the submission
     * @param array<string, string|null> $after  the same, once it is mapped
     *
     * @return array<string, string|null> field => field its translations come from
     */
    public static function movedFields(array $before, array $after): array
    {
        $plain = static fn (?string $text): string => null === $text ? '' : self::plain($text);

        $moves = [];
        foreach (array_keys($before + $after) as $field) {
            $text = $plain($after[$field] ?? null);
            if ($text === $plain($before[$field] ?? null)) {
                continue;
            }

            $from = '' === $text ? null : self::formerField((string) $field, $text, $before, $plain);

            // A place only the new source has, with words no entry said before, has no translation to drop
            if (null !== $from || array_key_exists($field, $before)) {
                $moves[$field] = $from;
            }
        }

        return $moves;
    }

    // The place that said these words before, in the same collection and under the same key: "cards.2.title" for what "cards.0.title" now says
    /** @param array<string, string|null> $before */
    private static function formerField(string $field, string $text, array $before, \Closure $plain): ?string
    {
        [$collection, , $key] = explode('.', $field, 3) + [null, null, null];

        foreach ($before as $candidate => $words) {
            [$candidateCollection, , $candidateKey] = explode('.', (string) $candidate, 3) + [null, null, null];

            if ($candidateCollection === $collection && $candidateKey === $key && $plain($words) === $text) {
                return (string) $candidate;
            }
        }

        return null;
    }

    // What a form has just been given, kept until the flush that saves its owner goes through: a POST_SUBMIT store() would persist a submission about to be refused, so TranslationWriteListener drains this on postFlush instead
    /** @param array<string, string|null> $values field => value */
    public function stage(string $ownerType, int $ownerId, string $locale, array $values): void
    {
        $this->pending[] = [$ownerType, $ownerId, $locale, $values];
    }

    /**
     * What is waiting to be written, emptied on the way out so a second flush writes nothing twice.
     *
     * @return list<array{0: string, 1: int, 2: string, 3: array<string, string|null>}>
     */
    public function takePending(): array
    {
        $pending = $this->pending;
        $this->pending = [];

        return $pending;
    }

    /**
     * Every language this owner has been given, for the screen that writes them.
     *
     * @return array<string, array<string, string|null>> locale => field => value
     */
    public function all(string $ownerType, int $ownerId): array
    {
        return $this->isActive() ? $this->repository->findByOwner($ownerType, $ownerId) : [];
    }

    // What one owner says in one language, read through the same cache the rendering fills: a language screen asks this once per block, and the whole tree costs the one query preload() already ran rather than one apiece
    /** @return array<string, string|null> field => value */
    public function values(string $ownerType, int $ownerId, string $locale): array
    {
        $this->preload($ownerType, [$ownerId], $locale);

        return $this->loaded[$ownerType][$locale][$ownerId] ?? [];
    }

    // A language other than the one the text was written in, on a site declaring several: everything else is already stored
    private function translates(string $locale): bool
    {
        return \in_array($locale, $this->getTranslatableLocales(), true);
    }

    private function currentLocale(): string
    {
        return $this->requestStack->getCurrentRequest()?->getLocale() ?? $this->siteLocales->getDefaultLocale();
    }
}
