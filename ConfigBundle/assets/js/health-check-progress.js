/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from "@hotwired/stimulus";

// Follows the "Run health check now" run, whose Messenger worker writes results to the database, reloading as each arrives
export default class extends Controller {
    static targets = ['message', 'spinner'];
    static values = {
        url: String,
        // What the page was rendered with: anything above it means results landed since, and the tables below are out of date
        done: Number,
        interval: { type: Number, default: 5000 },
        timedOutMessage: String,
    };

    connect() {
        this.timer = setInterval(() => this.poll(), this.intervalValue);
    }

    disconnect() {
        clearInterval(this.timer);
    }

    async poll() {
        let progress;

        // A failed poll is not worth reporting: the run carries on regardless, and the next poll is 5 seconds away
        try {
            const response = await fetch(this.urlValue, { headers: { Accept: 'application/json' } });
            if (!response.ok) {
                return;
            }
            progress = await response.json();
        } catch {
            return;
        }

        // Run timed out server-side, often with no worker started; tested before reload, since that poll may bring results and clear the run
        if (progress.timedOut) {
            clearInterval(this.timer);
            this.messageTarget.textContent = this.timedOutMessageValue;
            this.spinnerTarget.remove();
            this.element.classList.replace('alert-info', 'alert-warning');

            return;
        }

        if (progress.done > this.doneValue || progress.finished) {
            window.location.reload();
        }
    }
}
