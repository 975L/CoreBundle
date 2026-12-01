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
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use Twig\Loader\FilesystemLoader;

// The standalone form page draws its form in a section of the page, keeping the page's step under the navbar
class FormPageSectionTest extends TestCase
{
    public function testTheFormStandsInASection(): void
    {
        $filesystem = new FilesystemLoader();
        $filesystem->addPath(\dirname(__DIR__, 2) . '/templates', 'c975LUi');
        $twig = new Environment(new ChainLoader([new ArrayLoader([
            'layout.html.twig' => '<main>{% block content %}{% endblock %}</main>',
            'inner.html.twig' => '<form>item-1</form>',
        ]), $filesystem]));

        $html = $twig->render('@c975LUi/form/page.html.twig', ['innerTemplate' => 'inner.html.twig']);

        $this->assertMatchesRegularExpression('#<div class="block-section ui-form-page">\s*<div class="section-wrap">\s*<form>item-1</form>#', $html);
    }
}
