<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form;

use Symfony\Component\Form\DataTransformerInterface;

// Strips pasted style attributes both ways, which the CSP blocks; in PHP as a browser parse raises the same violation
class StripInlineStyleTransformer implements DataTransformerInterface
{
    // Content already stored is cleaned on its way to the editor, so nothing is applied on load - saving the form is then what takes the attributes out of the database
    public function transform(mixed $value): ?string
    {
        return $this->strip($value);
    }

    public function reverseTransform(mixed $value): ?string
    {
        return $this->strip($value);
    }

    private function strip(mixed $value): ?string
    {
        if (!\is_string($value) || !str_contains($value, 'style=')) {
            return $value;
        }

        // A fragment, so the parse is scoped to <body> - the tag is added here because createFromString() would otherwise put loose inline content in <head>
        $document = \Dom\HTMLDocument::createFromString('<body>' . $value . '</body>', LIBXML_NOERROR);
        foreach ($document->querySelectorAll('[style]') as $element) {
            $element->removeAttribute('style');
        }

        return $document->body->innerHTML;
    }
}
