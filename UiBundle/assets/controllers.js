import { startStimulusApp } from '@symfony/stimulus-bundle';
import AnimateScrollController from './js/animate-scroll.js';
import MenuController from './js/menu.js';

// Front-end controllers, loaded as their own module tag (see importmap.php), joining the one Stimulus application of the page: each startStimulusApp() call also registers everything controllers.json enables, so five barrels built "live" five times
globalThis.c975lStimulusApp ??= startStimulusApp();
const app = globalThis.c975lStimulusApp;
app.register('animateScroll', AnimateScrollController);
app.register('menu', MenuController);

// Dynamic import() so AssetMapper marks these lazy: an importmap entry, but no <link rel="modulepreload">
// Keys are the Stimulus identifiers as registered, matching what the templates write in data-controller
const LAZY_CONTROLLERS = {
    // Kebab-case identifier, same reason as cookie-consent below: the "data-age-gate-*-value" bindings are derived from it
    'age-gate': () => import('./js/age-gate.js'),
    analytics: () => import('./js/analytics.js'),
    // Kebab-case identifier, same reason as cookie-consent below: the "data-analytics-order-*-value" bindings are derived from it
    'analytics-order': () => import('./js/analytics-order.js'),
    blockEditOverlay: () => import('./js/block-edit-overlay.js'),
    captcha: () => import('./js/captcha.js'),
    // Kebab-case identifier on purpose - Stimulus derives value attribute names from the identifier as registered, so a camelCase one silently breaks every "data-cookie-consent-*-value" binding
    'cookie-consent': () => import('./js/cookie-consent.js'),
    confetti: () => import('./js/confetti.js'),
    // Kebab-case identifier, same reason as cookie-consent above: the "data-edit-pencils-pattern-value" binding is derived from it
    'edit-pencils': () => import('./js/edit-pencils.js'),
    flipCard: () => import('./js/flip-card.js'),
    heroVideo: () => import('./js/hero-video.js'),
    imageCompare: () => import('./js/image-compare.js'),
    imageZoom: () => import('./js/image-zoom.js'),
    infiniteScroll: () => import('./js/infinite-scroll.js'),
    'legal-model-edit': () => import('./js/legal-model-edit.js'),
    mediaPreload: () => import('./js/media-preload.js'),
    password: () => import('./js/password.js'),
    pwa: () => import('./js/pwa.js'),
    // Kebab-case identifier, same reason as cookie-consent above: every "data-pwa-download-*-value" binding is derived from it
    'pwa-download': () => import('./js/pwa-download.js'),
    'pwa-downloads': () => import('./js/pwa-downloads.js'),
    readmore: () => import('./js/readmore.js'),
    // Kebab-case identifier, same reason as cookie-consent above: the "data-ui-read-aloud-*-value" bindings are derived from it
    'ui-read-aloud': () => import('./js/read-aloud.js'),
    scrollButtons: () => import('./js/scroll-buttons.js'),
    slider: () => import('./js/slider.js'),
    toc: () => import('./js/toc.js'),
    // Kebab-case identifier, same reason as cookie-consent above: the "data-ui-calculator-url-value" binding is derived from it
    'ui-calculator': () => import('./js/calculator.js'),
    // Kebab-case identifier, same reason as cookie-consent above: every "data-ui-map-*-value" binding is derived from it
    'ui-map': () => import('./js/map.js'),
    // Kebab-case identifier, same reason as cookie-consent above: every "data-ui-rating-*-value" binding is derived from it
    'ui-rating': () => import('./js/rating.js'),
    'ui-favorite': () => import('./js/favorite.js'),
    // Kebab-case identifier, same reason as cookie-consent above: every "data-ui-file-drawer-*-value" binding is derived from it
    'ui-file-drawer': () => import('./js/file-drawer.js'),
    'ui-login-door': () => import('./js/login-door.js'),
    'ui-mind-map-zoom': () => import('./js/mind-map-zoom.js'),
    // Kebab-case identifier, same reason as cookie-consent above: every "data-ui-ai-search-*-value" binding is derived from it
    'ui-ai-search': () => import('./js/ai-search.js'),
    'ui-ai-search-dialog': () => import('./js/ai-search-dialog.js'),
    // Kebab-case identifier, same reason as cookie-consent above: the "data-ui-suggest-*" bindings are derived from it
    'ui-suggest': () => import('./js/suggest.js'),
    'ui-review-form': () => import('./js/review-form.js'),
    // The same lazy fold as the review form's, registered under its own name the values and targets of the report fold are read by
    'ui-report-form': () => import('./js/review-form.js'),
    'ui-favorite-count': () => import('./js/favorite-count.js'),
    'ui-favorites': () => import('./js/favorites.js'),
    // Kebab-case identifier, same reason as cookie-consent above: every "data-ui-passkey-*-value" binding is derived from it
    'ui-passkey': () => import('./js/passkey.js'),
    // Kebab-case identifier, same reason as cookie-consent above: every "data-ui-play-count-*-value" binding is derived from it
    'ui-play-count': () => import('./js/play-count.js'),
    videoIframe: () => import('./js/video-iframe.js'),
};

const registered = new Set();

// Registers only the lazy controllers this document actually contains. Stimulus connects a controller as soon as it is registered, so a late registration still picks up elements already in the DOM - there is no race to lose here.
function registerPresentControllers() {
    for (const [identifier, load] of Object.entries(LAZY_CONTROLLERS)) {
        if (registered.has(identifier) || !document.querySelector(`[data-controller~="${identifier}"]`)) {
            continue;
        }

        registered.add(identifier);
        load().then((module) => app.register(identifier, module.default));
    }
}

registerPresentControllers();

// Turbo swaps the <body> without re-running this module, so a page reached by navigation would otherwise never get its own lazy controllers - a slider on page 2 would simply never start after landing on page 1 first
document.addEventListener('turbo:load', registerPresentControllers);

// Markup injected after the load (the cards a site search answer brings, see ai-search.js) says so, for the same reason
document.addEventListener('c975l:content-loaded', registerPresentControllers);

// Turbo keeps the page as it is left: a dialog kept open would come back out of its modal state, and its button could not open it again
document.addEventListener('turbo:before-cache', () => {
    for (const dialog of document.querySelectorAll('dialog[open]')) {
        dialog.close();
    }
});
