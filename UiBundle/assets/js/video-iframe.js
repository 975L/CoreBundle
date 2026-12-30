/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from "@hotwired/stimulus";
import * as consent from "./consent.js";

import { createNoncedStyleElement } from "./nonced-style-element.js";

// Permissions the framed player needs; autoplay is left out so a returning consenting visitor gets no video starting unasked
const ALLOW = "accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture";

// The iframe inherits the page referrer policy, so without this a no-referrer site has videos refused by platforms checking the domain
const REFERRER_POLICY = "strict-origin-when-cross-origin";

// Injects the ~1 MB iframe only within 200px of the viewport, since `loading="lazy"` does not cover an iframe inserted on connect()
const ROOT_MARGIN = "200px";

// Not tied to a banner: asks consent.js, whose adapter defaults to vanilla-cookieconsent v3 and keeps consent itself without a banner
export default class extends Controller {
    static targets = ["placeholder", "consent", "play"];
    static values = { src: String, title: String, width: String, height: String };

    connect() {
        this.onConsent = this.onConsent.bind(this);

        // Empty src would load the page inside itself, so leave early, which also spares consent listeners and the observer
        if (!this.srcValue) {
            return;
        }

        // Set on connect so the consent cover holds the player's width instead of a grey box as wide as the page
        this.applySizing();

        // Asked whether or not the page carries a banner: without one, consent.js keeps the accord given in place for the visit
        if (consent.isAccepted("content")) {
            this.onConsentSettled();
            return;
        }

        // Consent not yet decided (or lib still loading) - wait for it
        this.listen();
    }

    // The banner announces the choice on every page load so returning visitors get the iframe without clicking; listened only once
    listen() {
        this.unlisten ??= consent.onChange(this.onConsent);
    }

    // Turbo snapshots the page, so the play button is hidden behind its prompt again before consent is rechecked (as in flip-card.js)
    disconnect() {
        if (this.hasPlayTarget) {
            this.playTarget.hidden = true;
        }
        if (this.hasConsentTarget) {
            this.consentTarget.hidden = false;
        }

        this.stopListening();
        this.observer?.disconnect();
        this.sizingStyleEl?.remove();
    }

    stopListening() {
        this.unlisten?.();
        this.unlisten = null;
    }

    accept() {
        consent.accept("content");
    }

    onConsent() {
        if (consent.isAccepted("content")) {
            this.onConsentSettled();

            return;
        }

        // The category was withdrawn from the banner after the poster had been revealed - the play button goes back behind the prompt, or it goes on offering a video the visitor has just refused
        if (this.hasPlayTarget) {
            this.playTarget.hidden = true;
            if (this.hasConsentTarget) {
                this.consentTarget.hidden = false;
            }
        }
    }

    // With a poster the ~1 MB player waits for a click; without one it loads on approach, as there is nothing to show but an empty box
    onConsentSettled() {
        if (!this.hasPlayTarget) {
            this.scheduleIframe();
            return;
        }

        // Listeners stay while the poster awaits a click so a consent withdrawal removes the button; the bound reference attaches them once
        this.listen();

        if (this.hasConsentTarget) {
            this.consentTarget.hidden = true;
        }
        this.playTarget.hidden = false;
    }

    // Rechecks consent on click, as an unannounced withdrawal leaves the button shown, and restores the prompt instead of framing
    play() {
        if (consent.isReady() && !consent.isAccepted("content")) {
            this.playTarget.hidden = true;
            if (this.hasConsentTarget) {
                this.consentTarget.hidden = false;
            }
            this.listen();

            return;
        }

        this.renderIframe();
    }

    // Consent is settled, so loading waits until the figure nears the viewport (see ROOT_MARGIN), immediately after an "accept" click
    scheduleIframe() {
        this.stopListening();

        if (!("IntersectionObserver" in window)) {
            this.renderIframe();
            return;
        }

        this.observer = new IntersectionObserver((entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                this.renderIframe();
            }
        }, { rootMargin: ROOT_MARGIN });
        this.observer.observe(this.element);
    }

    // Size is carried by the component, not the <iframe> alone, so the cover and the player keep the same width
    applySizing() {
        // Only one side is configured in practice, so the other is derived off the iframe's 300x150 default
        const RATIO = 16 / 9;
        let width = this.widthValue ? parseInt(this.widthValue, 10) : null;
        let height = this.heightValue ? parseInt(this.heightValue, 10) : null;
        if (width && !height) {
            height = Math.round(width / RATIO);
        } else if (height && !width) {
            width = Math.round(height * RATIO);
        }

        if (!width || !height) {
            return;
        }

        // An id-scoped <style> element: width/height attributes lose to any CSS declaration, and a CSP nonce never covers an inline style attribute
        if (!this.element.id) {
            this.element.id = `video-iframe-${Math.random().toString(36).slice(2)}`;
        }

        // A ceiling and not a fixed width, and "auto" + aspect-ratio rather than a height in pixels: a column narrower than the requested size then scales the whole down proportionally
        const id = CSS.escape(this.element.id);
        this.sizingStyleEl = createNoncedStyleElement();
        this.sizingStyleEl.textContent =
            `#${id} { max-width: ${width}px; margin-inline: auto; }` +
            `#${id} iframe { width: 100%; height: auto; aspect-ratio: ${width} / ${height}; }`;
    }

    renderIframe() {
        this.stopListening();
        this.observer?.disconnect();

        const iframe = document.createElement("iframe");
        iframe.src = this.srcValue;
        iframe.title = this.titleValue || "Video player";
        iframe.frameBorder = "0";
        iframe.allow = ALLOW;
        iframe.referrerPolicy = REFERRER_POLICY;
        iframe.allowFullscreen = true;
        iframe.loading = "lazy";
        this.element.replaceChildren(iframe);
    }
}
