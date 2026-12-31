/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from "@hotwired/stimulus";

// WebAuthn speaks in bytes and the server in base64url: the two ways between them
const toBytes = (text) => Uint8Array.from(window.atob(text.replace(/-/g, "+").replace(/_/g, "/")), (char) => char.charCodeAt(0));

const toText = (buffer) => window.btoa(Array.from(new Uint8Array(buffer), (byte) => String.fromCharCode(byte)).join(""))
    .replace(/\+/g, "-")
    .replace(/\//g, "_")
    .replace(/=+$/, "");

const withBytes = (descriptors) => (descriptors ?? []).map((descriptor) => ({ ...descriptor, id: toBytes(descriptor.id) }));

// Whether this very device has a lock of its own to sign with: a fingerprint, a face, its code
async function isCapable() {
    try {
        return true === await window.PublicKeyCredential?.isUserVerifyingPlatformAuthenticatorAvailable();
    } catch {
        return false;
    }
}

// Passkey sign-in or device registration: fetch options, send the device's answer, then go where the server says (PasskeyController)
export default class extends Controller {
    static targets = ["button", "status"];

    static values = {
        optionsUrl: String,
        url: String,
        token: String,
        adding: Boolean,
        errorLabel: String,
        knownLabel: String,
        unknownLabel: String,
    };

    // Hidden until the device says it can, and the password form told so beside it
    async connect() {
        if (!await isCapable()) {
            return;
        }

        this.element.hidden = false;
        this.tellForm("1");
    }

    // What the password form sends along, "missed" having the passkey offered again (PasskeyOffer)
    tellForm(value) {
        document.querySelectorAll("[data-passkey-capable]").forEach((field) => {
            field.value = value;
        });
    }

    async run() {
        this.buttonTarget.disabled = true;
        this.statusTarget.textContent = "";

        try {
            const options = await this.post(this.optionsUrlValue);
            const credential = this.addingValue ? await this.create(options) : await this.sign(options);
            const answer = await this.post(this.urlValue, credential);
            window.location.assign(answer.redirect);
        } catch (error) {
            this.statusTarget.textContent = this.reason(error);
            this.buttonTarget.disabled = false;
            if (!this.addingValue) {
                this.tellForm("missed");
            }
        }
    }

    // A refusal carries the server's own words, everything else (a lost session, no network) the general ones
    async post(url, body) {
        const response = await fetch(url, {
            method: "POST",
            headers: { "Content-Type": "application/json", "X-CSRF-Token": this.tokenValue },
            credentials: "same-origin",
            body: body ? JSON.stringify(body) : null,
        });
        const answer = await response.json();
        if (!response.ok) {
            throw Object.assign(new Error("refused"), { said: answer.error });
        }

        return answer;
    }

    async create(options) {
        const credential = await navigator.credentials.create({
            publicKey: {
                ...options,
                challenge: toBytes(options.challenge),
                user: { ...options.user, id: toBytes(options.user.id) },
                excludeCredentials: withBytes(options.excludeCredentials),
            },
        });

        return this.answer(credential, {
            attestationObject: toText(credential.response.attestationObject),
            transports: credential.response.getTransports?.() ?? [],
        });
    }

    async sign(options) {
        const credential = await navigator.credentials.get({
            publicKey: {
                ...options,
                challenge: toBytes(options.challenge),
                allowCredentials: withBytes(options.allowCredentials),
            },
        });

        return this.answer(credential, {
            authenticatorData: toText(credential.response.authenticatorData),
            signature: toText(credential.response.signature),
            userHandle: credential.response.userHandle ? toText(credential.response.userHandle) : null,
        });
    }

    answer(credential, response) {
        return {
            id: credential.id,
            rawId: toText(credential.rawId),
            type: credential.type,
            response: { clientDataJSON: toText(credential.response.clientDataJSON), ...response },
        };
    }

    // A browser answers the same for its window closed and for a device never added: signing in says where to add it, adding says nothing, and a device already added says so
    reason(error) {
        if (["NotAllowedError", "AbortError"].includes(error.name)) {
            return this.addingValue ? "" : this.unknownLabelValue;
        }

        return "InvalidStateError" === error.name ? this.knownLabelValue : error.said ?? this.errorLabelValue;
    }
}
