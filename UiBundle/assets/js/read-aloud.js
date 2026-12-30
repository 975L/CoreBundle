/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

import { Controller } from '@hotwired/stimulus';
import { canSpeak, silence, speak } from './speech.js';

// Reads "text" targets aloud with the browser voice in their closest "lang"; the button shows only if supported, a second press stops
export default class extends Controller {
    static targets = ['button', 'text'];
    static values = { listen: String, stop: String };

    // Shows the button once the browser is known to speak
    connect() {
        if (!canSpeak()) {
            return;
        }
        this.buttonTarget.hidden = false;
    }

    // Stops the voice when the text is left
    disconnect() {
        silence();
    }

    // Starts reading the text, or stops it when it is already speaking
    toggle() {
        if (window.speechSynthesis.speaking) {
            silence();
            this.done();

            return;
        }

        const text = this.textTargets.map((target) => target.innerText).join('\n').trim();
        if ('' === text) {
            return;
        }

        speak(text, () => this.done(), this.textTargets[0].closest('[lang]')?.lang);
        this.buttonTarget.setAttribute('aria-pressed', 'true');
        this.buttonTarget.textContent = this.stopValue;
    }

    // Puts the button back to listening
    done() {
        this.buttonTarget.setAttribute('aria-pressed', 'false');
        this.buttonTarget.textContent = this.listenValue;
    }
}
