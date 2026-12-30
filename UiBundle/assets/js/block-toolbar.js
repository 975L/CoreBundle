/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

// Shared by sortable, duplicate and hide scripts so their buttons and EasyAdmin's delete form one top-right toolbar
const TOOLBAR_CLASS = 'ui-row-toolbar';

// Finds or creates the toolbar in the accordion header, forcing flex rather than assuming EasyAdmin's CSS
export function getToolbar(item) {
    const header = item.querySelector('.accordion-header');
    if (!header) return null;

    let toolbar = header.querySelector(`:scope > .${TOOLBAR_CLASS}`);
    if (toolbar) return toolbar;

    header.classList.add('ui-row-header-flex');

    toolbar = document.createElement('div');
    toolbar.className = TOOLBAR_CLASS;
    header.appendChild(toolbar);

    // EasyAdmin's delete button is moved in and reset from "position: absolute" so `order`/`gap` apply to it
    const deleteButton = header.querySelector('.field-collection-delete-button');
    if (deleteButton) {
        toolbar.appendChild(deleteButton);
    }

    return toolbar;
}

// order: 1 = leftmost (e.g. move handle), 2 = duplicate, 3 = hide toggle, 4 = delete (see getToolbar, the delete button carrying its own order from the stylesheet).
export function addToolbarButton(item, { title, icon, order, onClick }) {
    const toolbar = getToolbar(item);
    if (!toolbar) return null;

    // Classes and padding match EasyAdmin's delete button, as differing heights would misalign the flex row
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'btn btn-link ui-toolbar-btn';
    btn.title = title || '';
    // SVGs are wrapped in <span class="icon"> as EasyAdmin does; raw assignment is safe, the icon being a literal constant
    btn.innerHTML = `<span class="icon">${icon || ''}</span>`;
    btn.classList.add(`ui-toolbar-btn--order-${order}`);
    btn.addEventListener('click', onClick);
    toolbar.appendChild(btn);

    return btn;
}
