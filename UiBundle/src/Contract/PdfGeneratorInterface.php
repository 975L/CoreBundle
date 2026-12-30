<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

// Renders HTML to PDF bytes behind an interface, as the engine depends on the server; the shipped one is pure PHP (DompdfGenerator)
interface PdfGeneratorInterface
{
    // Raw PDF bytes of a Twig print template, whose CSS must stay simple as PDF engines read far less than browsers
    /**
     * @param array<string, mixed> $context the template's own variables
     * @param array<string, mixed> $options 'paper' (a named size or [width, height] in millimetres),
     *                                      'orientation' ('portrait'|'landscape'), 'basePath' (the directory
     *                                      a relative image path is resolved against, defaulting to the
     *                                      site's public directory), 'footer' (a line centred at the bottom of
     *                                      every page, {page} and {pages} replaced by the page number and count,
     *                                      {logo} by the site's logo, or by nothing when it has none, what
     *                                      follows it leading to "site-url")
     */
    public function render(string $template, array $context = [], array $options = []): string;

    // The same, from markup already rendered - what a caller holding HTML rather than a template needs.
    /** @param array<string, mixed> $options as above */
    public function renderHtml(string $html, array $options = []): string;
}
