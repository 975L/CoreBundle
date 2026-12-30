/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from "@hotwired/stimulus";

// Sends file forms via XMLHttpRequest, the only api reporting upload progress, showing transfer percentage then an indeterminate phase
export default class extends Controller {
    static targets = ["panel", "bar", "status", "submit"];

    static values = {
        uploadingMessage: String,
        processingMessage: String,
        failedMessage: String,
    };

    send(event) {
        this.form = this.formElement();

        // Nothing to take over: the controller is mounted somewhere holding no form at all, and the browser goes on submitting as it always did
        if (!this.form) {
            return;
        }

        // The form goes out from here on, a native submit alongside would send the whole batch twice
        event.preventDefault();

        const request = new XMLHttpRequest();
        request.open("POST", this.form.getAttribute("action") || window.location.href);
        // Lets the server answer with a url instead of a 302 that XHR would follow, spending the flash message (see UploadProgress::redirect)
        request.setRequestHeader("X-Requested-With", "XMLHttpRequest");
        request.upload.addEventListener("progress", (progress) => this.transferring(progress));
        // Fires once the last byte has left, everything after it being the server's own work
        request.upload.addEventListener("load", () => this.processing());
        request.addEventListener("load", () => this.done(request));
        request.addEventListener("error", () => this.failed());
        request.addEventListener("timeout", () => this.failed());

        // Read before begin() disables the clicked button, the submitter being added as its own entry so EasyAdmin knows where to land
        const data = new FormData(this.form, event.submitter);

        this.begin();
        request.send(data);
    }

    // The form is the element itself or the one it wraps, as EasyAdmin screens can only add a div around it; submit bubbles to it
    formElement() {
        return this.element.closest("form") ?? this.element.querySelector("form");
    }

    // The submit is taken away for the whole wait, a second click being what this screen invites and what would send the batch again
    begin() {
        // Reuses the panel already in the form so a retry does not stack bars, looked up on the form to survive restore()
        const panel = this.hasPanelTarget
            ? this.panelTarget
            : (this.form.querySelector(".upload-progress") ?? this.build());
        panel.hidden = false;
        this.bar = this.hasBarTarget ? this.barTarget : panel.querySelector("progress");
        // Shown again, failed() having hidden it on the previous attempt
        this.bar.hidden = false;
        this.line = this.hasStatusTarget ? this.statusTarget : panel.querySelector("p");
        this.toggleSubmit(true);
    }

    // Built here so forms need only declare the controller (own panels kept via targets), placed above the submit that started the wait
    build() {
        const panel = document.createElement("div");
        panel.className = "upload-progress";

        const bar = document.createElement("progress");
        bar.className = "upload-progress-bar";
        bar.max = 100;

        const status = document.createElement("p");
        status.className = "upload-progress-status";
        // Announced, not merely displayed: from the submit on, the wait is what the screen is about
        status.setAttribute("role", "status");

        panel.append(bar, status);

        const [submit] = this.submitButtons();
        if (submit) {
            submit.before(panel);
        } else {
            this.form.append(panel);
        }

        return panel;
    }

    // Only what was actually measured: a transfer whose total the browser can't state leaves the bar where it stands rather than jumping to a made-up figure
    transferring(progress) {
        if (!progress.lengthComputable) {
            return;
        }

        const percent = Math.round((progress.loaded / progress.total) * 100);
        this.bar.value = percent;
        this.line.textContent = this.fill(this.uploadingMessageValue, {
            "%percent%": percent,
            "%sent%": this.megabytes(progress.loaded),
            "%total%": this.megabytes(progress.total),
        });
    }

    // A <progress> with no value is indeterminate, as server progress is unknown and a bar frozen at 100% would look stopped
    processing() {
        this.bar.removeAttribute("value");
        this.line.textContent = this.processingMessageValue;
    }

    done(request) {
        // Only for transfers that never landed (status 0, 413, server error); a 422 with validation errors belongs to restore()
        if (0 === request.status || 413 === request.status || request.status >= 500) {
            this.failed();

            return;
        }

        const redirect = this.redirect(request);
        if (redirect) {
            window.location.assign(redirect);

            return;
        }

        // Otherwise it is the form re-rendered with server errors: swapping it reconnects Stimulus controllers without losing the input
        this.restore(request.responseText);
    }

    // The url a successful submission is answered with, json being the one shape that isn't the form coming back
    redirect(request) {
        if (!request.getResponseHeader("Content-Type")?.includes("application/json")) {
            return null;
        }

        try {
            return JSON.parse(request.responseText).redirect ?? null;
        } catch {
            return null;
        }
    }

    restore(html) {
        const parsed = new DOMParser().parseFromString(html, "text/html");
        const form = this.form.id ? parsed.getElementById(this.form.id) : parsed.querySelector("form");

        // A response holding no form of its own is one this controller can't read: told as a failure, the selection kept and the submit handed back, rather than left on a bar that will never move
        if (!form) {
            this.failed();

            return;
        }

        this.form.replaceWith(form);
    }

    // The submit is handed back: a batch the network refused is one to send again, and the selection that was made is still on the screen
    failed() {
        this.bar.hidden = true;
        this.line.textContent = this.failedMessageValue;
        this.toggleSubmit(false);
    }

    toggleSubmit(disabled) {
        for (const button of this.submitButtons()) {
            button.disabled = disabled;
        }
    }

    // Falls back to whatever submit the form holds, EasyAdmin rendering the buttons of its own screens and leaving no place to declare a target on them
    submitButtons() {
        return this.hasSubmitTarget ? this.submitTargets : Array.from(this.form.querySelectorAll('[type="submit"]'));
    }

    fill(message, replacements) {
        return Object.entries(replacements).reduce(
            (text, [placeholder, value]) => text.replaceAll(placeholder, String(value)),
            message
        );
    }

    // One decimal: a batch of 112.4 MB has to read as a size, not as a rounded 112
    megabytes(bytes) {
        return (bytes / (1024 * 1024)).toFixed(1);
    }
}
