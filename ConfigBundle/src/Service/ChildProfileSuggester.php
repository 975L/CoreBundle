<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use c975L\ConfigBundle\Repository\ChildRepository;
use Symfony\Contracts\Translation\TranslatorInterface;

// What is offered to a parent creating a child's profile, in the language of the page: a pseudo, an animal, an adjective and a number ("loutre-agile-27", "agile-otter-27"), drawn again while another profile holds it, and a password easy to remember made of the same words, one adjective more and three digits ("RenardCalmeAgile482"). The words are read in the "config" catalogue (child.pseudo_*), so a site adds a language or changes a word by translating them, a language without its own falling back as every label does
class ChildProfileSuggester
{
    private const int ATTEMPTS = 10;

    // The order of the two words, "adjective-animal" for a language putting the adjective first
    private const string ADJECTIVE_FIRST = 'adjective-animal';

    public function __construct(
        private readonly ChildRepository $childRepository,
        private readonly TranslatorInterface $translator,
    ) {
    }

    // A pseudo no profile holds, the last one drawn kept in the very unlikely case every attempt is taken, the form then saying so
    public function pseudo(string $locale): string
    {
        $pseudo = '';
        for ($attempt = 1; $attempt <= self::ATTEMPTS; ++$attempt) {
            $pseudo = implode('-', [...$this->words($locale), random_int(10, 99)]);
            if (null === $this->childRepository->findOneBy(['pseudo' => $pseudo])) {
                break;
            }
        }

        return $pseudo;
    }

    // Three words each with a capital and a number of three digits, about a billion passwords, so that it holds the capital, the lower case letter and the digit a child's password asks for
    public function password(string $locale): string
    {
        $adjectives = $this->list('child.pseudo_adjectives', $locale);
        $words = [...$this->words($locale), $adjectives[random_int(0, \count($adjectives) - 1)]];

        return implode('', array_map(ucfirst(...), $words)) . random_int(100, 999);
    }

    // One animal and one adjective in the order of the language, drawn by random_int as they make a password
    /** @return array{string, string} */
    private function words(string $locale): array
    {
        $animals = $this->list('child.pseudo_animals', $locale);
        $adjectives = $this->list('child.pseudo_adjectives', $locale);
        $animal = $animals[random_int(0, \count($animals) - 1)];
        $adjective = $adjectives[random_int(0, \count($adjectives) - 1)];

        return self::ADJECTIVE_FIRST === $this->translator->trans('child.pseudo_order', [], 'config', $locale) ? [$adjective, $animal] : [$animal, $adjective];
    }

    // The words of a list, those a pseudo cannot hold (accents, capitals, spaces) left out
    /** @return non-empty-list<string> */
    private function list(string $key, string $locale): array
    {
        $words = array_values(array_filter(
            array_map(trim(...), explode(',', $this->translator->trans($key, [], 'config', $locale))),
            static fn (string $word): bool => 1 === preg_match('/^[a-z0-9]+$/', $word),
        ));

        return [] !== $words ? $words : throw new \LogicException(sprintf('The "%s" translation lists no word a pseudo can hold (lower case ascii letters and digits, comma separated).', $key));
    }
}
