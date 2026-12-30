/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from '@hotwired/stimulus';

// Confirms via EasyAdmin's modal before editing a field that changes the slug, hence public url (mounted by SiteBundle and GalleryBundle)
export default class extends Controller {
    static values = { message: String };

    confirm() {
        if (this.element.dataset.confirmed) {
            return;
        }
        this.element.blur();

        const modalEl = document.querySelector('#modal-action-confirmation');
        const modalTitle = document.querySelector('#action-confirmation-title');
        const modalButton = document.querySelector('#modal-action-confirmation-button');
        if (!modalEl || !modalTitle || !modalButton || !window.bootstrap) {
            return;
        }

        modalTitle.textContent = this.messageValue;
        modalButton.addEventListener('click', () => {
            this.element.dataset.confirmed = '1';
            this.element.focus();
        }, { once: true });

        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}
