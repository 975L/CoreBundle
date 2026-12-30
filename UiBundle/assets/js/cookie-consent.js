/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    static values = {
        message: String,
        accept: String,
        reject: String,
        label: String,
        policyUrl: String,
        policyLabel: String,
        lang: { type: String, default: "fr" },
        // Defaults match the vendored copies shipped in this bundle's public/ - the template passes the asset()-resolved (cache-busted) URLs, these are only the fallback when it doesn't
        stylesheet: { type: String, default: "/bundles/c975lui/css/cookieconsent.css" },
        script: { type: String, default: "/bundles/c975lui/js/cookieconsent.umd.js" },
    };

    connect() {
        // vanilla-cookieconsent (MIT, https://cookieconsent.orestbida.com/) served locally so no IP leaks before consent, only on pages rendering the banner
        this.loadStylesheet(this.stylesheetValue);
        this.loadScript(this.scriptValue, () => {
            if (!window.CookieConsent) {
                return;
            }

            // "label" is the banner's aria-label - without it (or a title, which the "bar inline" layout has no room for) the role="region" has no accessible name at all
            const consentModal = {
                label: this.labelValue,
                description: this.messageValue,
                acceptAllBtn: this.acceptValue,
                acceptNecessaryBtn: this.rejectValue,
            };
            if (this.hasPolicyUrlValue && this.policyUrlValue) {
                consentModal.footer = `<a href="${this.policyUrlValue}" target="_blank" rel="noopener">${this.policyLabelValue}</a>`;
            }

            // One non-essential category, "content", on purpose, covering third-party embeds and matching the Accept/Reject UI with no preferences panel
            window.CookieConsent.run({
                categories: {
                    necessary: {
                        enabled: true,
                        readOnly: true,
                    },
                    content: {},
                },
                guiOptions: {
                    consentModal: {
                        layout: "bar inline",
                        position: "bottom",
                    },
                },
                language: {
                    default: this.langValue,
                    translations: {
                        [this.langValue]: { consentModal },
                    },
                },
            });
        });
    }

    loadScript(src, callback) {
        const script = document.createElement("script");
        script.src = src;
        script.onload = callback;
        document.head.appendChild(script);
    }

    loadStylesheet(href) {
        const link = document.createElement("link");
        link.rel = "stylesheet";
        link.href = href;
        document.head.appendChild(link);
    }
}
