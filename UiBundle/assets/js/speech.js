/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

// The voice of the browser in the language of the text, shared by the read-aloud controller and any app's own controller reading a text aloud (imported by name, @c975l/ui-bundle/speech.js)

// Whether the browser can speak at all
export function canSpeak() {
    return 'speechSynthesis' in window;
}

// Says a text in its language, the one of the page by default, calling done once it has ended or failed; whatever was being said is stopped first
export function speak(text, done = () => {}, lang = '') {
    const synth = window.speechSynthesis;
    synth.cancel();
    const utterance = new window.SpeechSynthesisUtterance(text);
    utterance.lang = lang || document.documentElement.lang || 'fr';
    utterance.rate = 0.9;
    utterance.voice = voice(utterance.lang);
    utterance.onend = done;
    utterance.onerror = done;
    synth.speak(utterance);
}

// Stops the voice
export function silence() {
    if (canSpeak()) {
        window.speechSynthesis.cancel();
    }
}

// The first voice of a language, or the browser's own choice when none matches
function voice(lang) {
    const prefix = lang.slice(0, 2).toLowerCase();

    return window.speechSynthesis.getVoices().find((candidate) => candidate.lang.toLowerCase().startsWith(prefix)) || null;
}
