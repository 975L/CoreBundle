/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from "@hotwired/stimulus";
import { read } from "./favorite-store.js";

// Favorites count beside the list link, read from browser storage, since cached navbar html would show the previous visitor's count
export default class extends Controller {
    static targets = ["count"];

    // Reads only, like the heart itself: nothing is written to the browser for someone who merely walks past the navbar
    connect() {
        this.paint(Object.keys(read().keys).length);
    }

    // The heart announcing it sits on a card far from here and its event bubbles to the document, hence the "@window" binding in the template
    update(event) {
        this.paint(event.detail.count);
    }

    // Hidden rather than showing a zero: an empty list has nothing to say, and the link alone reads better than "Ma liste 0"
    paint(count) {
        this.countTarget.textContent = String(count);
        this.countTarget.hidden = count < 1;
    }
}
