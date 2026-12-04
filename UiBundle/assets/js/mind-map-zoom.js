/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from '@hotwired/stimulus';
import { createNoncedStyleElement } from './nonced-style-element.js';

// Opens the star of a mind map over the page on a click, to zoom with the wheel, a pinch or the buttons and move around by dragging
export default class extends Controller {
    static targets = ['dialog', 'stage'];

    static MIN = 1;
    static MAX = 6;

    connect() {
        this.pointers = new Map();
    }

    // The rule moving the drawing goes with the map
    disconnect() {
        this.styleElement?.remove();
        this.styleElement = null;
    }

    // The drawing of the page copied into the dialog on the first opening, then shown at its whole size
    open() {
        if (!this.stageTarget.querySelector('svg')) {
            const svg = this.element.querySelector('.mind-map__star');
            if (!svg) {
                return;
            }
            const clone = svg.cloneNode(true);
            clone.removeAttribute('aria-labelledby');
            clone.removeAttribute('data-action');
            clone.removeAttribute('tabindex');
            this.stageTarget.append(clone);
        }
        this.reset();
        this.dialogTarget.showModal();
    }

    close() {
        this.dialogTarget.close();
    }

    zoomIn() {
        this.zoomAt(this.scale * 1.5);
    }

    zoomOut() {
        this.zoomAt(this.scale / 1.5);
    }

    // Back to the whole drawing, centred
    reset() {
        this.scale = 1;
        this.x = 0;
        this.y = 0;
        this.apply();
    }

    // The wheel zooms around the pointer, so what is under it stays under it
    wheel(event) {
        event.preventDefault();
        this.zoomAt(this.scale * (event.deltaY < 0 ? 1.2 : 1 / 1.2), event.clientX, event.clientY);
    }

    // A finger or the mouse put down, a second finger starting a pinch
    down(event) {
        this.stageTarget.setPointerCapture(event.pointerId);
        this.pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
        this.pinch = this.pointers.size === 2 ? this.distance() : null;
    }

    // One finger or the mouse moves the drawing, two fingers zoom it around their middle
    move(event) {
        const last = this.pointers.get(event.pointerId);
        if (!last) {
            return;
        }
        this.pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
        if (this.pointers.size === 2 && this.pinch) {
            const distance = this.distance();
            const [a, b] = [...this.pointers.values()];
            this.zoomAt(this.scale * distance / this.pinch, (a.x + b.x) / 2, (a.y + b.y) / 2);
            this.pinch = distance;
            return;
        }
        this.x += event.clientX - last.x;
        this.y += event.clientY - last.y;
        this.apply();
    }

    // A finger or the mouse lifted, ending any pinch
    up(event) {
        this.pointers.delete(event.pointerId);
        this.pinch = null;
    }

    // A new scale kept within its bounds, the point given (the centre of the stage by default) staying where it is
    zoomAt(scale, clientX = null, clientY = null) {
        const next = Math.min(this.constructor.MAX, Math.max(this.constructor.MIN, scale));
        const box = this.stageTarget.getBoundingClientRect();
        const px = (clientX ?? box.left + box.width / 2) - box.left - box.width / 2;
        const py = (clientY ?? box.top + box.height / 2) - box.top - box.height / 2;
        this.x = px - (px - this.x) * next / this.scale;
        this.y = py - (py - this.y) * next / this.scale;
        this.scale = next;
        if (next === this.constructor.MIN) {
            this.x = 0;
            this.y = 0;
        }
        this.apply();
    }

    // The gap between the two fingers of a pinch
    distance() {
        const [a, b] = [...this.pointers.values()];

        return Math.hypot(a.x - b.x, a.y - b.y);
    }

    // The drawing of the dialog moved and scaled by a rule of a nonced <style> element, the one way a nonced style-src lets a script style an element
    apply() {
        this.stageTarget.id ||= `mind-map-stage-${Math.random().toString(36).slice(2)}`;
        this.styleElement ??= createNoncedStyleElement();
        this.styleElement.textContent = `#${CSS.escape(this.stageTarget.id)} svg { transform: translate(${this.x}px, ${this.y}px) scale(${this.scale}); }`;
    }
}
