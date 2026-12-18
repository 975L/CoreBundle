/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from "@hotwired/stimulus";

const YEAR = 31536000;

// The side of the sign-in page this device uses ("child" or "member"), kept for its next visit to open on it. The stylesheet alone shows the form, so nothing here is needed to sign in
export default class extends Controller {
    keep(event) {
        const secure = "https:" === window.location.protocol ? "; secure" : "";
        document.cookie = `c975l_login_door=${encodeURIComponent(event.target.value)}; max-age=${YEAR}; path=/; samesite=lax${secure}`;
    }
}
