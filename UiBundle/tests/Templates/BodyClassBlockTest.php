<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Templates;

use PHPUnit\Framework\TestCase;

// Pages with their own ground (GalleryBundle's viewer) fill this block; without it they silently take the site's color
class BodyClassBlockTest extends TestCase
{
    public function testTheBodyOffersTheBlock(): void
    {
        $this->assertMatchesRegularExpression(
            '/<body id="top" class="\{\{[^}]+\}\}\{% block bodyClass %\}\{% endblock %\}"/',
            $this->layout(),
            'The layout\'s body no longer offers the "bodyClass" block, so a page has no way to be laid on a ground of its own.'
        );
    }

    // What a child layout adds site-wide is written before the block, so a page filling it never wipes it out
    public function testTheChildLayoutClassesComeFirst(): void
    {
        $this->assertStringContainsString(
            '{{ bodyClasses|default(\'\') }}{% block bodyClass %}',
            $this->layout(),
            'The layout no longer writes "bodyClasses" before the block, so a layout extending it cannot add a site-wide class.'
        );
    }

    private function layout(): string
    {
        $path = dirname(__DIR__, 2) . '/templates/layout.html.twig';
        $this->assertFileExists($path);

        return (string) file_get_contents($path);
    }
}
