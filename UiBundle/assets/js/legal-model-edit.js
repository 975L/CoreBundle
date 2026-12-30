/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from "@hotwired/stimulus";

// Adds a per-section "Edit" button to legal models client-side, as cached documents cannot hold editor urls
export default class extends Controller {
    connect() {
        const wrapper = this.element.closest("[data-block-edit-url]");
        if (!wrapper) return;

        const url = wrapper.dataset.blockEditUrl;
        const separator = url.includes("?") ? "&" : "?";

        // The identifier the models tag their units with, which is also what the customization screen keys its rows on - so it is all the "focus that one" the screen needs (see legal-model.js)
        this.element.querySelectorAll("[data-legal-id]").forEach((unit) => {
            unit.dataset.blockEditUrl = `${url}${separator}focusUnit=${encodeURIComponent(unit.dataset.legalId)}`;
        });
    }
}
