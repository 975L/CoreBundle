/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from "@hotwired/stimulus";

// Legal model customization screen: reordering is ea-sortable.js's; this adds custom sections and resets units to the bundle wording
export default class extends Controller {
    static targets = ["holder"];
    static values = { removeLabel: String };

    // Scrolls to and focuses the "focusUnit" card sent by legal-model-edit.js, after full load since Trix changes heights
    connect() {
        const unitId = new URLSearchParams(window.location.search).get("focusUnit");
        if (!unitId) return;

        if (document.readyState === "complete") {
            this.focusUnit(unitId);

            return;
        }

        window.addEventListener("load", () => this.focusUnit(unitId), { once: true });
    }

    // Rows are keyed on "data-legal-id" from hidden fields; client-added sections are outside the units and match nothing
    focusUnit(unitId) {
        const idInput = [...this.element.querySelectorAll('input[name$="[id]"]')].find((el) => el.value === unitId);
        const card = idInput?.closest(".field-collection-item");
        if (!card) return;

        card.scrollIntoView({ behavior: "smooth", block: "center" });

        const title = card.querySelector('input[name$="[title]"]');
        if (title) title.focus({ preventScroll: true });
    }

    // A custom admin page, not an EasyAdmin CRUD form, so EasyAdmin's own collection JS never mounts here and the plain data-prototype dance has to be done by hand
    add() {
        const holder = this.holderTarget;
        const index = Number(holder.dataset.index || 0);

        const card = document.createElement("div");
        card.className = "card mb-3";
        // Assigned raw on purpose: Symfony's own data-prototype, server-rendered into the template, so sanitizing it would strip the form widgets it is made of
        card.innerHTML = `<div class="card-body">${holder.dataset.prototype.replace(/__name__/g, String(index))}</div>`;
        card.querySelector(".card-body").appendChild(this.removeButton());

        holder.appendChild(card);
        holder.dataset.index = String(index + 1);

        // What trix-editor.js listens for: without it the inserted textarea stays a hidden <textarea>
        document.dispatchEvent(new CustomEvent("ea.collection.item-added", { detail: { newElement: card } }));
    }

    // The template renders this button on the sections already stored; a prototype one is given it here
    removeButton() {
        const button = document.createElement("button");
        button.type = "button";
        button.className = "btn btn-danger btn-outline btn-sm";
        button.dataset.action = "legal-model#remove";

        // Same inner span as EasyAdmin's Button component renders on the stored sections
        const label = document.createElement("span");
        label.className = "btn-label";
        label.textContent = this.removeLabelValue;
        button.appendChild(label);

        return button;
    }

    // Dropping the card is enough: the collection allows deletion, and an entry that no longer submits is simply not part of the delta rebuilt on save
    remove(event) {
        const card = event.target.closest(".card");
        if (card) card.remove();
    }

    // Refills a unit with the text the bundle ships, held on the row since it was rendered. Saving then stores nothing for it, which is what puts it back on the updatable path
    reset(event) {
        const item = event.target.closest(".field-collection-item");
        if (!item) return;

        const title = item.querySelector('input[name$="[title]"]');
        if (title) title.value = item.dataset.legalTitle || "";

        const textarea = item.querySelector("textarea[data-trix]");
        if (!textarea) return;

        const content = item.dataset.legalContent || "";
        textarea.value = content;

        // Trix keeps its own document: writing the textarea alone would be overwritten on the next keystroke
        const editor = item.querySelector("trix-editor");
        if (editor?.editor) {
            editor.editor.loadHTML(content);
        }
    }
}
