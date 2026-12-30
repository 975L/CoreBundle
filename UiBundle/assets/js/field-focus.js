/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from "@hotwired/stimulus";

// Mounted on <body>; a "focusField=<property>" link opens the field's tab, scrolls and focuses it (see PageHealthCheckAdviceBuilder)
export default class extends Controller {
    connect() {
        const field = new URLSearchParams(window.location.search).get('focusField');
        if (!field) return;

        // EasyAdmin names every field "<FormName>[<property>]", the form name varying with the entity - matching on the suffix alone keeps this free of it
        const target = this.element.querySelector(`[name$="[${field}]"]`) ?? this.collection(field);
        if (!target) return;

        // A field in an inactive tab has no size, so its tab is shown first, via href or data-bs-target
        const pane = target.closest('.tab-pane');
        const trigger = pane && document.querySelector(`[data-bs-toggle="tab"][href="#${pane.id}"], [data-bs-target="#${pane.id}"]`);
        if (trigger) trigger.click();

        // One frame later: showing a tab moves the focus itself (Bootstrap's own handling, and the fragment navigation of an <a href="#pane"> trigger), which would take it straight back off the field
        requestAnimationFrame(() => {
            target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            // A no-op on the collection row found below, which is a <div> nothing can focus - it is scrolled to, and the row it opens on is where the caret belongs anyway
            target.focus({ preventScroll: true });
        });
    }

    // CollectionField has a <legend> and no id, so it is found by entry or prototype names, returning the whole row in case of collapsed entries
    collection(field) {
        const entry = this.element.querySelector(`[name*="[${field}]["]`);

        return entry?.closest('[data-ea-collection-field]') ?? this.element.querySelector(`[data-prototype*="[${field}]["]`);
    }
}
