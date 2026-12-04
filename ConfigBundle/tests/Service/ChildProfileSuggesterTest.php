<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Service;

use c975L\ConfigBundle\Entity\Child;
use c975L\ConfigBundle\Repository\ChildRepository;
use c975L\ConfigBundle\Service\ChildProfileSuggester;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

class ChildProfileSuggesterTest extends TestCase
{
    // An animal, an adjective and a number, the words a pseudo cannot hold left out
    public function testPseudo(): void
    {
        $pseudo = $this->suggester(['child.pseudo_animals' => 'Loup, otter, élan', 'child.pseudo_adjectives' => 'calm'])->pseudo('en');

        $this->assertMatchesRegularExpression('/^otter-calm-\d{2}$/', $pseudo);
        $this->assertMatchesRegularExpression('/^' . Child::PSEUDO_PATTERN . '$/', $pseudo);
    }

    // The adjective first for a language putting it first
    public function testAdjectiveFirst(): void
    {
        $suggester = $this->suggester(['child.pseudo_animals' => 'otter', 'child.pseudo_adjectives' => 'calm', 'child.pseudo_order' => 'adjective-animal']);

        $this->assertMatchesRegularExpression('/^calm-otter-\d{2}$/', $suggester->pseudo('en'));
        $this->assertMatchesRegularExpression('/^CalmOtterCalm\d{3}$/', $suggester->password('en'));
    }

    // Drawn again while another profile holds the pseudo
    public function testPseudoTakenIsDrawnAgain(): void
    {
        $taken = new Child();
        $repository = $this->createStub(ChildRepository::class);
        $repository->method('findOneBy')->willReturnOnConsecutiveCalls($taken, $taken, null);
        $translator = $this->translator(['child.pseudo_animals' => 'otter', 'child.pseudo_adjectives' => 'calm']);

        $this->assertMatchesRegularExpression('/^otter-calm-\d{2}$/', new ChildProfileSuggester($repository, $translator)->pseudo('en'));
    }

    // A list without any usable word says which translation to fix
    public function testEmptyListIsRefused(): void
    {
        $this->expectExceptionMessageIsOrContains('child.pseudo_animals');
        $this->suggester(['child.pseudo_animals' => 'Élan', 'child.pseudo_adjectives' => 'calm'])->pseudo('fr');
    }

    // The suggester over the words given, no profile holding any pseudo
    /** @param array<string, string> $words */
    private function suggester(array $words): ChildProfileSuggester
    {
        return new ChildProfileSuggester($this->createStub(ChildRepository::class), $this->translator($words));
    }

    // A catalogue answering the words given, the key itself otherwise
    /** @param array<string, string> $words */
    private function translator(array $words): TranslatorInterface
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $key): string => $words[$key] ?? $key);

        return $translator;
    }
}
