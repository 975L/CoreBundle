import { Controller } from '@hotwired/stimulus';
import { canSpeak, silence, speak } from './speech.js';

// Reads the visible text of its "text" targets aloud with the voice of the browser, in the language the text is marked with (its closest "lang"): the button, hidden in the markup, shows only where the browser can speak, and a second press stops it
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
