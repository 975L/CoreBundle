<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Assets;

use PHPUnit\Framework\TestCase;

// ea.collection.item-added builds Trix before values are copied, and it reads the textarea once, so duplication must rebuild the editor; locked statically
class DuplicatedItemTrixContentTest extends TestCase
{
    private function script(): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2) . '/assets/js/block-duplicate.js');
    }

    public function testDuplicatingAnItemResetsItsTrixEditorsAfterCopyingTheValues(): void
    {
        $this->assertMatchesRegularExpression(
            '/copyItemValues\(sourceItem, newItem\);.*?resetTrixEditors\(newItem\);.*?c975l:block-data-loaded/s',
            $this->script(),
            "duplicateItem() no longer drops the new row's empty Trix editor after copying the values, so the duplicated rich text never reaches the editor."
        );
    }

    public function testResettingATrixEditorClearsTheMarkerSoTheSetupRunsAgain(): void
    {
        $this->assertMatchesRegularExpression(
            '/resetTrixEditors\(item\)\s*\{.*?delete textarea\.dataset\.trixInit;.*?\}/s',
            $this->script(),
            'resetTrixEditors() no longer clears the data-trix-init marker, so trix-editor.js skips the textarea and the duplicated row keeps a bare textarea.'
        );
    }

    // A Trix toolbar ships its own named input (the link dialog's "href"): counted as a form field, it shifts every field after it as soon as one of the two rows has an editor and the other doesn't
    public function testTheValueCopySkipsTrixToolbarInputs(): void
    {
        $this->assertStringContainsString(
            "!el.closest('trix-toolbar')",
            $this->script(),
            "copyItemValues() no longer skips Trix's own toolbar inputs, so the positional field matching drifts on rows holding a rich-text field."
        );
    }
}
