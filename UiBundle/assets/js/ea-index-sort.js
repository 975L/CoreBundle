/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from '@hotwired/stimulus';
import { addSortGesture } from './pointer-sort.js';
import { MOVE_ICON } from './sort-icon.js';

// Drag reordering of EasyAdmin index rows declaring data-reorder-url (POSTs {group, ids, _token}, returns {positions}), with "data-reorder-group" scoping
export default class extends Controller {
    connect() {
        // Where the row was picked up, read back at the drop or at a refusal: by then it already sits wherever it was dragged to
        this.originParent = null;
        this.originNextSibling = null;

        this.rows().forEach(row => { this.addHandle(row); });
    }

    rows() {
        return [...this.element.querySelectorAll('table.datagrid tbody tr[data-id][data-reorder-url]')];
    }

    // The drag grip is prepended to the "position" cell and alone arms the gesture, so row clicks still open the edit page (see pointer-sort.js)
    addHandle(row) {
        const cell = row.querySelector('td[data-column="position"]');
        if (!cell) return;

        const handle = document.createElement('span');
        // "pr-1" is EasyAdmin's icon spacing, so the grip matches other icons; cursor and touch target come from .ui-sort-handle
        handle.className = 'ui-sort-handle pr-1';
        // Assigned raw on purpose: MOVE_ICON is a literal SVG constant, never a runtime value. The <span class="icon"> wrapper is what EasyAdmin's global CSS sizes and aligns every icon by
        handle.innerHTML = `<span class="icon">${MOVE_ICON}</span>`;
        cell.prepend(handle);

        addSortGesture(handle, {
            item: row,
            onStart: dragged => this.onDragStart(dragged),
            onMove: (dragged, x, y) => this.onDragMove(dragged, x, y),
            onDrop: dragged => this.onDrop(dragged),
            onCancel: dragged => this.revert(dragged),
        });
    }

    onDragStart(row) {
        this.originParent = row.parentElement;
        this.originNextSibling = row.nextElementSibling;
        row.classList.add('ui-dragging-visual');
    }

    // What "dragover" used to give for free: the pointer belongs to the gesture for its whole duration, so the row being flown over receives no event of its own and has to be hit-tested instead
    onDragMove(row, x, y) {
        const under = document.elementFromPoint(x, y);
        const target = under?.closest('tr[data-id][data-reorder-url]');
        if (!target || target === row || !this.sameGroup(target, row)) return;

        const box = target.getBoundingClientRect();
        const before = y < box.top + box.height / 2;
        target.parentElement.insertBefore(row, before ? target : target.nextElementSibling);
    }

    // A drag never crosses from one sortable set to another: an index scoped to a group only ever reorders within it
    sameGroup(row, other) {
        return (row.dataset.reorderGroup || '') === (other.dataset.reorderGroup || '');
    }

    groupRows(row) {
        return this.rows().filter(sibling => this.sameGroup(sibling, row));
    }

    async onDrop(row) {
        row.classList.remove('ui-dragging-visual');

        const ids = this.groupRows(row).map(sibling => parseInt(sibling.dataset.id, 10));

        try {
            const response = await fetch(row.dataset.reorderUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ group: row.dataset.reorderGroup || '', ids, _token: row.dataset.reorderToken }),
            });

            if (!response.ok) {
                this.revert(row);
                return;
            }

            this.applyPositions(await response.json());
        } catch {
            this.revert(row);
        }
    }

    // Writes persisted positions into cells, matched by row dataset rather than a selector, since arbitrary ids could break it
    applyPositions(payload) {
        const positions = payload?.positions || {};

        this.rows().forEach(row => {
            const position = positions[row.dataset.id];
            if (undefined === position) return;

            const cell = row.querySelector('td[data-column="position"]');
            const label = cell && [...cell.childNodes].find(node => Node.TEXT_NODE === node.nodeType);
            if (label) label.textContent = String(position);
        });
    }

    // The browser took the gesture back, or the server refused the new order: the row goes back where it was picked up rather than staying wherever the pointer had pushed it
    revert(row) {
        row.classList.remove('ui-dragging-visual');

        if (!this.originParent) return;

        if (this.originNextSibling && this.originNextSibling.parentElement === this.originParent) {
            this.originParent.insertBefore(row, this.originNextSibling);
        } else {
            this.originParent.appendChild(row);
        }
    }
}
