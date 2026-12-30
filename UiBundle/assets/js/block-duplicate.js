/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from "@hotwired/stimulus";
import { appendBlockField, loadBlockData } from "./block.js";
import { addToolbarButton } from "./block-toolbar.js";

// No width/height here, deliberately - see the same note in ea-sortable.js: EasyAdmin's own icons rely entirely on its global ".icon svg" CSS for sizing, so this needs to too, to stay consistent.
const ICON_COPY = '<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">'
    + '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>'
    + '</svg>';

// Mounted on <body>; adds "Duplicate" to block and media rows, copying client-side with no DB write, even on unsaved pages
export default class extends Controller {
    connect() {
        this.element.querySelectorAll('[data-ea-collection-field]').forEach(field => { this.initField(field); });

        this.boundOnItemAdded = this.onItemAdded.bind(this);
        document.addEventListener('ea.collection.item-added', this.boundOnItemAdded);
    }

    disconnect() {
        document.removeEventListener('ea.collection.item-added', this.boundOnItemAdded);
    }

    onItemAdded(event) {
        const newElement = event.detail?.newElement;
        if (newElement) this.addButtonFor(newElement);
    }

    initField(field) {
        this.collectionItems(field).forEach(item => { this.addButtonFor(item); });
    }

    // Rows are blocks, media or nested items in block data; others are left alone, detected without Vich's classes as EasyAdmin uses its own
    addButtonFor(item) {
        if (item.querySelector('[data-kind-row]')) {
            this.addButton(item, () => this.duplicateBlock(item));
        } else if (item.querySelector('input[type="file"]')) {
            this.addButton(item, () => this.duplicateMedia(item));
        } else if (item.closest('.block-data-form')) {
            this.addButton(item, () => this.duplicateItem(item));
        }
    }

    addButton(item, onClick) {
        if (item.dataset.uiDuplicateBtn) return;
        item.dataset.uiDuplicateBtn = '1';

        // Shared with ea-sortable.js so move, duplicate and delete group in one toolbar whichever script runs first
        addToolbarButton(item, {
            title: 'Dupliquer',
            icon: ICON_COPY,
            order: 2,
            onClick,
        });
    }

    // Finds `field`'s own "add" button, not a nested collection's earlier one that querySelector() would grab
    ownAddButton(field) {
        return [...field.querySelectorAll('.field-collection-add-button')]
            .find(button => button.closest('[data-ea-collection-field]') === field);
    }

    duplicateBlock(sourceItem) {
        const field = sourceItem.closest('[data-ea-collection-field]');
        const kindSelect = sourceItem.querySelector('[data-kind-row] select');
        const kind = kindSelect?.value;
        if (!field || !kind) return;

        const addButton = this.ownAddButton(field);
        if (!addButton) return;

        const payload = this.buildDataPayload(sourceItem);

        // The click synchronously appends a fresh empty row and fires ea.collection.item-added - suppress block-collection.js's auto-scroll/focus for it, we drive this row ourselves.
        field.dataset.uiSuppressAutofocus = '1';
        addButton.click();
        delete field.dataset.uiSuppressAutofocus;

        const items = this.collectionItems(field);
        const newItem = items[items.length - 1];
        if (!newItem || newItem === sourceItem) return;

        sourceItem.after(newItem);
        this.renumberPositions(field);
        newItem.scrollIntoView({ behavior: 'smooth', block: 'center' });

        const newSelect = newItem.querySelector('[data-kind-row] select');
        newSelect.value = kind;

        loadBlockData(newSelect, newSelect.dataset.blockKindUrlValue, kind, payload)
            .then(() => this.copyMediaFiles(sourceItem, newItem));
    }

    // A media row has no dynamic sub-form to (re)load - its fields are already fully rendered, so duplicating it is a straight DOM-to-DOM copy, no server round-trip needed.
    duplicateMedia(sourceItem) {
        const field = sourceItem.closest('[data-ea-collection-field]');
        if (!field) return;

        const addButton = this.ownAddButton(field);
        if (!addButton) return;

        addButton.click();

        const items = this.collectionItems(field);
        const newItem = items[items.length - 1];
        if (!newItem || newItem === sourceItem) return;

        sourceItem.after(newItem);
        this.renumberPositions(field);
        newItem.scrollIntoView({ behavior: 'smooth', block: 'center' });

        this.copyMediaValues(sourceItem, newItem);
        this.copyMediaFile(sourceItem, newItem);
    }

    // A nested collection item is already fully rendered, so it is copied DOM to DOM without a server round-trip
    duplicateItem(sourceItem) {
        const field = sourceItem.closest('[data-ea-collection-field]');
        if (!field) return;

        const addButton = this.ownAddButton(field);
        if (!addButton) return;

        addButton.click();

        const items = this.collectionItems(field);
        const newItem = items[items.length - 1];
        if (!newItem || newItem === sourceItem) return;

        sourceItem.after(newItem);
        this.renumberPositions(field);
        newItem.scrollIntoView({ behavior: 'smooth', block: 'center' });

        this.copyItemValues(sourceItem, newItem);
        // "add" builds Trix on the empty textarea, read only once, so the editor is dropped and rebuilt from the copied value
        this.resetTrixEditors(newItem);
        // Re-runs Trix setup on uninitialized textareas of the new row, now that values are copied
        document.dispatchEvent(new CustomEvent('c975l:block-data-loaded'));
    }

    // Removes ".ea-text-editor-wrapper" and clears the marker so the textarea is eligible for Trix setup again
    resetTrixEditors(item) {
        item.querySelectorAll('textarea[data-trix][data-trix-init]').forEach(textarea => {
            const editor = item.querySelector(`trix-editor[input="${CSS.escape(textarea.id)}"]`);
            if (editor) {
                (editor.closest('.ea-text-editor-wrapper') || editor).remove();
            }
            delete textarea.dataset.trixInit;
        });
    }

    // Matched by position since both rows use the same entry form type, unlike copyMediaValues with differing fields
    copyItemValues(sourceItem, targetItem) {
        // Excludes Trix toolbar inputs such as the link "href", which would shift fields when only one row has an editor
        const copyable = el => el.name && !el.disabled && el.type !== 'file' && !this.isPosition(el) && !el.closest('trix-toolbar');

        const sourceFields = [...sourceItem.querySelectorAll('input, select, textarea')].filter(copyable);
        const targetFields = [...targetItem.querySelectorAll('input, select, textarea')].filter(copyable);

        sourceFields.forEach((source, i) => {
            const target = targetFields[i];
            if (target) this.copyFieldValue(source, target);
        });
    }

    copyFieldValue(source, target) {
        if (source.type === 'checkbox' || source.type === 'radio') {
            target.checked = source.checked;
            return;
        }
        if (source.multiple && target.multiple) {
            [...target.options].forEach(opt => {
                opt.selected = [...source.selectedOptions].some(sOpt => sOpt.value === opt.value);
            });
            return;
        }
        target.value = source.value;
        target.dispatchEvent(new Event('input', { bubbles: true }));
    }

    // Copies "data" values as "data[...]" for BlockFormController::dataForm; medias excluded since a data_class Media form refuses arrays
    buildDataPayload(sourceItem) {
        const params = new URLSearchParams();

        sourceItem.querySelectorAll('.block-data-form input, .block-data-form select, .block-data-form textarea')
            .forEach(el => {
                if (!el.name || el.disabled || el.type === 'file') return;
                if (el.name.includes('[medias]')) return; // handled entirely client-side, see copyMediaFiles

                const marker = '[data]';
                const idx = el.name.indexOf(marker);
                if (idx === -1) return;
                appendBlockField(params, `data${el.name.slice(idx + marker.length)}`, el);
            });

        return params;
    }

    // The media field name after its item index, e.g. "[alt]", to match the same field across rows
    mediaLocalName(name) {
        const marker = '[medias][';
        const idx = name.indexOf(marker);
        if (idx === -1) return null;
        const closeBracket = name.indexOf(']', idx + marker.length);
        return name.slice(closeBracket + 1);
    }

    // Copies non-file media values by local field name, as a source with a file has an extra Vich "delete" checkbox
    copyMediaValues(sourceItem, targetItem) {
        // The value is part of the key too, since checkboxes like "cssClasses[]" share one name and would collapse onto the last
        const keyOf = el => {
            const name = el.name && this.mediaLocalName(el.name);
            if (!name) return null;
            return (el.type === 'checkbox' || el.type === 'radio') ? `${name}=${el.value}` : name;
        };

        const sourceByKey = new Map();
        sourceItem.querySelectorAll('input, select, textarea').forEach(el => {
            const key = keyOf(el);
            if (key) sourceByKey.set(key, el);
        });

        targetItem.querySelectorAll('input, select, textarea').forEach(el => {
            if (!el.name || el.type === 'file' || this.isPosition(el)) return;
            const key = keyOf(el);
            const source = key && sourceByKey.get(key);
            if (!source || source.type === 'file') return;

            if (el.type === 'checkbox' || el.type === 'radio') {
                el.checked = source.checked;
                return;
            }
            if (el.multiple && source.multiple) {
                [...el.options].forEach(opt => {
                    opt.selected = [...source.selectedOptions].some(sOpt => sOpt.value === opt.value);
                });
                return;
            }
            el.value = source.value;
        });
    }

    // The new block has no medias, so for each source media click "add", then reuse the single-media copy
    copyMediaFiles(sourceItem, newItem) {
        const sourceMediasField = this.mediasFieldIn(sourceItem);
        const targetMediasField = this.mediasFieldIn(newItem);
        if (!sourceMediasField || !targetMediasField) return;

        const sourceItems = this.collectionItems(sourceMediasField);
        if (!sourceItems.length) return;

        const addButton = this.ownAddButton(targetMediasField);
        if (!addButton) return;
        sourceItems.forEach(() => { addButton.click(); });

        this.collectionItems(targetMediasField).forEach((targetMediaItem, i) => {
            if (!sourceItems[i]) return;
            this.copyMediaValues(sourceItems[i], targetMediaItem);
            this.copyMediaFile(sourceItems[i], targetMediaItem);
        });
    }

    // Finds the nested "medias" collection by the file input in its prototype, as generated ids are not reliable
    mediasFieldIn(item) {
        return [...item.querySelectorAll('[data-ea-collection-field]')]
            .find(field => /type=(["'])file\1/.test(field.dataset.prototype || ''));
    }

    copyMediaFile(sourceMediaItem, targetMediaItem) {
        const sourceInput = sourceMediaItem.querySelector('input[type="file"]');
        const targetInput = targetMediaItem.querySelector('input[type="file"]');
        if (!sourceInput || !targetInput) return;

        if (sourceInput.files?.length) {
            this.setFiles(targetInput, [...sourceInput.files]);
            return;
        }

        const url = this.existingFileUrl(sourceMediaItem);
        if (!url) return;

        fetch(url)
            .then(r => r.blob())
            .then(blob => {
                const filename = decodeURIComponent(url.split('/').pop().split('?')[0]) || 'file';
                this.setFiles(targetInput, [new File([blob], filename, { type: blob.type })]);
            })
            .catch(() => {}); // best-effort: leave that one media without a file rather than break the page
    }

    // Image URL comes from the <img>, since its lightbox link href is "#"; non-images use any real link
    existingFileUrl(mediaItem) {
        const img = mediaItem.querySelector('img[src]');
        if (img) return img.src;

        const link = [...mediaItem.querySelectorAll('a[href]')]
            .find(a => a.getAttribute('href') && a.getAttribute('href') !== '#');
        return link ? link.href : null;
    }

    setFiles(input, files) {
        const dataTransfer = new DataTransfer();
        files.forEach(file => { dataTransfer.items.add(file); });
        input.files = dataTransfer.files;
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }

    // Positions are not copied: renumberPositions wrote the right one, and copying would leave two rows at the same place
    isPosition(el) {
        return el.name.endsWith('[position]');
    }

    collectionItems(field) {
        return [...field.querySelectorAll('.field-collection-item')]
            .filter(item => item.closest('[data-ea-collection-field]') === field);
    }

    renumberPositions(field) {
        this.collectionItems(field).forEach((item, i) => {
            const pos = item.querySelector('[name$="[position]"]');
            if (pos) pos.value = i;
        });
    }
}
