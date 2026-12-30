/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

// Drops "accept" on touch so Android opens the document picker with all providers, types being enforced server-side; delegated for late inputs

// A list mixing in any other type (application/pdf, font/woff2...) already opens the document picker, and its filter is worth keeping
const MEDIA_ONLY = /^(image|video)\//;

document.addEventListener('pointerdown', event => {
    if ('mouse' === event.pointerType) return;

    // A tap can land on the input itself or on the label that opens it - HTMLLabelElement.control resolves both the "for" attribute and the wrapping form
    const target = event.target.closest?.('input[type="file"][accept], label');
    const input = target?.control ?? target;
    if ('file' !== input?.type || !input.hasAttribute('accept')) return;

    const types = input.getAttribute('accept').split(',').map(type => type.trim()).filter(Boolean);
    if (!types.every(type => MEDIA_ONLY.test(type))) return;

    input.removeAttribute('accept');
});
