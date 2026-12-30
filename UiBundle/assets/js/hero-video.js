/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from "@hotwired/stimulus";

// Autoplaying videos (hero, flipbook) use this controller, not "autoplay", which cannot be revoked and fetches the whole file
export default class extends Controller {
    connect() {
        this.motion = window.matchMedia("(prefers-reduced-motion: reduce)");
        this.visible = false;
        // Bound once, the same reference being what removeEventListener() needs on disconnect
        this.onMotionChange = () => this.apply();
        this.motion.addEventListener("change", this.onMotionChange);
        // Played only while on screen: a flipbook further down the page is not downloaded before anyone scrolls to it, and one scrolled past stops spending the visitor's data
        this.observer = new IntersectionObserver((entries) => {
            this.visible = entries[entries.length - 1].isIntersecting;
            this.apply();
        });
        this.observer.observe(this.element);
    }

    // Turbo caches the page as it stands, and the listener would otherwise outlive the element it drives
    disconnect() {
        this.motion.removeEventListener("change", this.onMotionChange);
        this.observer.disconnect();
    }

    // Reduced-motion preference is the only pause (WCAG 2.2.2); paused, not hidden, so the frame stays and the overlay is not bared
    apply() {
        if (this.motion.matches || !this.visible) {
            this.element.pause();

            // Nothing is fetched with the page ("preload" none): a visitor asking for reduced motion is still shown the first frame once the video is on screen
            if (this.visible) {
                this.element.preload = "metadata";
            }

            return;
        }

        // Rejected by a browser refusing to play it at all (iOS Low Power Mode): the first frame is still fetched, so the section is not left bare
        this.element.play().catch(() => {
            this.element.preload = "metadata";
        });
    }
}
