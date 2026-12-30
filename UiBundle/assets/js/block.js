/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from "@hotwired/stimulus";

// Fetches the kind's "data" sub-form, shared by kind changes and block-duplicate.js, which posts values to pre-fill it
export function loadBlockData(selectElement, kindUrl, kind, body) {
    const prefix   = selectElement.name.replace(/\[kind\]$/, '');
    const idPrefix = selectElement.id.replace(/_kind$/, '');
    const kindRow  = selectElement.closest('[data-kind-row]');
    const compound = kindRow?.parentElement;
    if (!compound) return Promise.resolve();

    let container = compound.querySelector('.block-data-form');
    if (!container) {
        container = document.createElement('div');
        container.className = 'block-data-form';
        // Inserted before "animation" (rather than appended at the end) so the kind-specific fields (e.g. MenuLinkType's "target") always render above it, matching the server-rendered order
        const animationRow = compound.querySelector('[data-animation-row]');
        compound.insertBefore(container, animationRow);
    }

    if (!kind) {
        container.innerHTML = '';
        return Promise.resolve();
    }

    const init = body ? { method: 'POST', body } : {};

    return fetch(`${kindUrl}?k=${encodeURIComponent(kind)}`, init)
        .then(r => r.text())
        .then(html => {
            // Raw on purpose: a Symfony fragment from the bundle's own route, and sanitizing would strip its inputs
            container.innerHTML = html
                .replaceAll('_block_[', `${prefix}[`)
                // Scoped to attribute-value/anchor starts (id="block_…", for="block_…", href="#block_…") rather than a blind replace, so it can't corrupt an unrelated class or text containing "block_".
                .replace(/(["'#])block_/g, `$1${idPrefix}_`);

            // A kind may add a file input after the form's enctype was fixed, so it must be set or files are silently dropped
            if (container.querySelector('input[type="file"]')) {
                const form = selectElement.closest('form');
                if (form) form.enctype = 'multipart/form-data';
            }

            document.dispatchEvent(new CustomEvent('c975l:block-data-loaded'));
            // Wires EasyAdmin's "add" button on the injected collection; "newElement" must be a real element, field-slug.js dereferencing it unconditionally
            document.dispatchEvent(new CustomEvent('ea.collection.item-added', { detail: { newElement: container } }));
        });
}

// Appends one field's current value to `params`, under the plain "data[...]" name BlockFormController::dataForm expects. Shared with block-duplicate.js, which feeds that same route the very same way.
export function appendBlockField(params, name, el) {
    if (el.type === 'checkbox' || el.type === 'radio') {
        if (el.checked) params.append(name, el.value);
        return;
    }
    if (el.multiple) {
        [...el.selectedOptions].forEach(opt => { params.append(name, opt.value); });
        return;
    }
    params.append(name, el.value);
}

// Current "data" values are posted on kind change to pre-fill shared fields, matched by "<block>[data]" prefix to skip slots
function currentDataPayload(selectElement) {
    const prefix = `${selectElement.name.replace(/\[kind\]$/, '')}[data]`;
    const form = selectElement.closest('form');
    if (!form) return null;

    const params = new URLSearchParams();
    form.querySelectorAll('input, select, textarea').forEach(el => {
        if (!el.name || el.disabled || el.type === 'file' || !el.name.startsWith(prefix)) return;
        appendBlockField(params, `data${el.name.slice(prefix.length)}`, el);
    });

    return [...params.keys()].length ? params : null;
}

export default class extends Controller {
    static values = { kindUrl: String };

    loadData(event) {
        loadBlockData(this.element, this.kindUrlValue, event.target.value, currentDataPayload(this.element));
    }
}
