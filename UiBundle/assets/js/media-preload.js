/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from "@hotwired/stimulus";

// Fetches player metadata once on screen, delaying but not shrinking the request
export default class extends Controller {
    connect() {
        this.observer = new IntersectionObserver((entries) => {
            if (!entries[entries.length - 1].isIntersecting) {
                return;
            }

            // Raising the preload is enough for the browser to fetch what the first frame needs
            this.element.preload = "metadata";
            this.observer.disconnect();
        });
        this.observer.observe(this.element);
    }

    disconnect() {
        this.observer.disconnect();
    }
}
