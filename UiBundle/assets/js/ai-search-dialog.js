/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from "@hotwired/stimulus";

// Opens the site search dialog from data-ai-search-open or Ctrl/Cmd+K, listening on document as the trigger is far away
export default class extends Controller {
    openFrom(event) {
        const trigger = event.target.closest("[data-ai-search-open]");
        if (null !== trigger) {
            event.preventDefault();
            this.open();
        }
    }

    // Ignored while the dialog is open; checks KeyboardEvent since Chrome autofill fires a plain "keydown" that passes Stimulus's filter
    shortcut(event) {
        if (!(event instanceof KeyboardEvent)) {
            return;
        }
        event.preventDefault();
        if (!this.element.open) {
            this.open();
        }
    }

    open() {
        this.element.showModal();
        this.element.querySelector("input")?.focus();
    }

    // A click landing on the dialog itself and not on its content is a click on the backdrop around it
    backdrop(event) {
        if (event.target === this.element) {
            this.element.close();
        }
    }
}
