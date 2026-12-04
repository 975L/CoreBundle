/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from '@hotwired/stimulus';

// The drawer game: the file being renamed takes its place among the others at every key, sorted by name as a computer sorts them, and the reader is told what is still missing
export default class extends Controller {
    static targets = ['input', 'list', 'file', 'status'];
    static values = { date: String, extension: String, hintDate: String, hintCharacters: String, hintExtension: String, done: String };

    // The other files read once from the markup, the one being renamed being the input's
    connect() {
        this.others = this.fileTargets.filter((file) => !file.hasAttribute('data-mine')).map((file) => file.textContent);
        this.sort();
    }

    // Lays the drawer out again with the name typed, then says how close it is
    sort() {
        const mine = this.inputTarget.value.trim() || '…';
        const names = [...this.others, mine].sort((a, b) => (a < b ? -1 : a > b ? 1 : 0));
        // Each item stays a "file" target, the one renamed marked, so that a snapshot Turbo restores reads the other files again
        this.listTarget.replaceChildren(...names.map((name) => {
            const item = document.createElement('li');
            item.className = 'file-drawer__file' + (name === mine ? ' is-mine' : '');
            item.dataset.uiFileDrawerTarget = 'file';
            item.toggleAttribute('data-mine', name === mine);
            item.textContent = name;
            return item;
        }));
        this.statusTarget.textContent = this.verdict(mine);
    }

    // The first rule the name still breaks, the date first, then the extension, then the characters a file name avoids
    verdict(name) {
        if (!name.startsWith(this.dateValue)) {
            return this.hintDateValue;
        }
        if (!name.toLowerCase().endsWith('.' + this.extensionValue)) {
            return this.hintExtensionValue;
        }
        return /^[A-Za-z0-9_-]+\.[A-Za-z0-9]+$/.test(name) ? this.doneValue : this.hintCharactersValue;
    }
}
