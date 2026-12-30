/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    static targets = ["face"];

    connect() {
        // The fold is CSS, undone by <noscript> without JS; this only adds the toggles that turn the card
        this.element.querySelectorAll(".flip-card-toggle").forEach((button) => { button.removeAttribute("hidden"); });
        this.flipped = false;
        this.apply();
    }

    // Turbo caches the page as it stands, so the enhancement is undone here rather than left frozen in a snapshot restored before this controller connects again
    disconnect() {
        this.element.classList.remove("is-flipped");
        this.faceTargets.forEach((face) => { face.removeAttribute("inert"); });
        this.element.querySelectorAll(".flip-card-toggle").forEach((button) => { button.setAttribute("hidden", ""); });
    }

    toggle() {
        this.flipped = !this.flipped;
        this.apply();
        // Focus moves to the revealed face's toggle, since the hidden one is inert, so screen readers announce which side is up
        this.faceTargets[this.flipped ? 1 : 0]?.querySelector(".flip-card-toggle")?.focus();
    }

    // "inert" is what keeps the face turned away out of the tab order and out of the accessibility tree: backface-visibility only hides it from the eye, its buttons and links stay reachable without this
    apply() {
        this.element.classList.toggle("is-flipped", this.flipped);
        this.faceTargets.forEach((face, index) => {
            face.toggleAttribute("inert", index === (this.flipped ? 0 : 1));
        });
    }
}
