/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from "@hotwired/stimulus";

// Fills fields with what a url suggests: a button names a key of the answer (data-ui-suggest-key-param), every field marked with that key (data-ui-suggest-key) receives it, a password field turned to plain text so that whoever chose it reads it (ConfigBundle's children's profiles draw a pseudo and a password this way)
export default class extends Controller {
    static values = { url: String };

    // The fields of the key filled, left as they were when the url does not answer
    async fill(event) {
        const key = event.params.key;
        const suggestion = await this.fetchSuggestion();
        if (!suggestion || typeof suggestion[key] !== "string") {
            return;
        }

        this.element.querySelectorAll(`[data-ui-suggest-key="${key}"]`).forEach((field) => {
            field.value = suggestion[key];
            if ("password" === field.type) {
                field.type = "text";
            }
        });
    }

    // The answer of the url, null when it does not answer
    async fetchSuggestion() {
        try {
            const response = await fetch(this.urlValue, { headers: { Accept: "application/json" } });

            return response.ok ? await response.json() : null;
        } catch {
            return null;
        }
    }
}
