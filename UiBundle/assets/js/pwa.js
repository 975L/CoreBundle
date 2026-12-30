/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from "@hotwired/stimulus";

// The install offer fires once per page load, so it is kept at module level to restore the button after Turbo visits
let installPrompt = null;
const installButtons = new Set();

// iOS has no install prompt, so the button explains Safari's Share menu until installed; iPads are told apart by touch
const isIos = /iPhone|iPad|iPod/.test(navigator.userAgent) || ("MacIntel" === navigator.platform && navigator.maxTouchPoints > 1);
const isStandalone = window.matchMedia("(display-mode: standalone)").matches || true === navigator.standalone;
const explainsIosInstall = isIos && !isStandalone;

// Whether the button has something to do: an offer from the browser to use, or the iOS way to explain
function canInstall() {
    return null !== installPrompt || explainsIosInstall;
}

// Shows or hides every install button on the page, whichever controller instance wrote it
function refreshInstallButtons() {
    installButtons.forEach((button) => {
        button.hidden = !canInstall();
    });
}

window.addEventListener("beforeinstallprompt", (event) => {
    event.preventDefault();
    installPrompt = event;
    refreshInstallButtons();
});

window.addEventListener("appinstalled", () => {
    installPrompt = null;
    refreshInstallButtons();
});

// Registers the service worker (see PwaController) and drives the "install" button, hidden until the browser offers
export default class extends Controller {
    static targets = ["install"];

    connect() {
        if ("serviceWorker" in navigator) {
            navigator.serviceWorker.register("/sw.js").catch(() => {});
        }
    }

    installTargetConnected(button) {
        installButtons.add(button);
        button.hidden = !canInstall();
    }

    installTargetDisconnected(button) {
        installButtons.delete(button);
    }

    // Opens the install dialog, or the iOS explanation; an offer is single use and a new one comes later if declined
    async install() {
        if (null === installPrompt) {
            if (explainsIosInstall) {
                document.getElementById("pwa-ios-install")?.showModal();
            }

            return;
        }

        const prompt = installPrompt;
        installPrompt = null;
        refreshInstallButtons();
        await prompt.prompt();
    }
}
