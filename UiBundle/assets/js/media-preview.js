/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

// Shows a preview of a freshly picked Vich image, which EasyAdmin only names until saved, via "change" events
document.addEventListener('change', event => {
    const input = event.target;
    if (input.tagName !== 'INPUT' || input.type !== 'file') return;

    // Only image fields render this wrapper class - a non-image Vich field (.ea-vich-file) has no thumbnail to show and is left untouched.
    const wrapper = input.closest('.ea-vich-image');
    if (!wrapper) return;

    const file = input.files?.[0];
    let preview = wrapper.querySelector('.ui-media-preview');

    if (!file) {
        if (preview) preview.remove();
        return;
    }

    if (!preview) {
        preview = document.createElement('img');
        preview.className = 'ui-media-preview';
        wrapper.prepend(preview);
    }

    // Uses a "data:" URI rather than "blob:", which img-src CSP would need to allow explicitly
    const reader = new FileReader();
    reader.onload = () => { preview.src = reader.result; };
    reader.readAsDataURL(file);
});
