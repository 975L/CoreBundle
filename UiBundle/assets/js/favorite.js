/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from "@hotwired/stimulus";
import { read, write, newToken } from "./favorite-store.js";

// Favorite heart on cached shared pages: state is read from the visitor's browser and corrected by the next click's answer
export default class extends Controller {
    static targets = ["button", "status"];

    static values = {
        url: String,
        key: String,
        addLabel: String,
        removeLabel: String,
        errorLabel: String,
        throttledLabel: String,
    };

    // Reads only - nothing is written to the browser's storage until the visitor actually puts something aside
    connect() {
        this.sending = false;
        this.paint(read().keys[this.keyValue] === true);
    }

    async toggle() {
        // One click at a time: two in a row would send two toggles, and the second would take back what the first put aside
        if (this.sending) {
            return;
        }

        // Cleared once the click is taken, not before: an ignored double click must not wipe a message still worth reading, and a second refusal has to be announced as a change to be read out again
        this.statusTarget.textContent = "";

        const store = read();
        // The token is minted here, on the click, and not before
        store.token = store.token || newToken();

        // Raised only after prior steps succeed and lowered in finally, else a failed crypto.randomUUID() (needs secure context) kills the heart
        this.sending = true;

        let answer;
        try {
            const response = await fetch(this.urlValue, {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                // Same-origin only, which is also what the route checks: it takes no csrf token, so the browser must not be allowed to carry this anywhere else
                credentials: "same-origin",
                body: JSON.stringify({ token: store.token }),
            });
            if (!response.ok) {
                throw new Error(String(response.status));
            }
            answer = await response.json();
        } catch (error) {
            // Messages go in their own element, not "aria-label", as in the rating widget; rate limit 429 is matched strictly, unlike network errors
            this.statusTarget.textContent = "429" === error.message ? this.throttledLabelValue : this.errorLabelValue;

            return;
        } finally {
            this.sending = false;
        }

        // The server decides, and this browser records what it decided: an account holding the thing already answers "removed" where the empty heart would have assumed "added"
        if (answer.favorited) {
            store.keys[this.keyValue] = true;
        } else {
            delete store.keys[this.keyValue];
        }
        write(store);

        this.paint(answer.favorited);
        // Whoever is showing how many things are put aside - a navbar icon, a page heading - hears it from here rather than being handed a reference to this controller
        this.dispatch("changed", { detail: { count: answer.count }, prefix: "ui-favorite", bubbles: true });
    }

    paint(favorited) {
        this.buttonTarget.classList.toggle("favorite-button--on", favorited);
        this.buttonTarget.setAttribute("aria-pressed", favorited ? "true" : "false");
        this.buttonTarget.setAttribute("aria-label", favorited ? this.removeLabelValue : this.addLabelValue);
    }
}
