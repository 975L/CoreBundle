/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

// Nonced CSP blocks inline style attributes, so JS-computed styles go through a nonced <style>; callers must handle a null "sheet"
export function createNoncedStyleElement() {
    const style = document.createElement('style');
    const nonce = documentNonce();
    if (nonce) {
        style.nonce = nonce;
    }
    document.head.appendChild(style);

    return style;
}

// The document's own nonce, from the layout <meta> that Turbo keeps, else a style-src carrier then [nonce]; new body nonces are rejected
function documentNonce() {
    const meta = document.querySelector('meta[name="csp-nonce"]');
    if (meta?.content) {
        return meta.content;
    }

    const carrier =
        document.querySelector('link[rel~="stylesheet"][nonce], style[nonce]') ??
        document.querySelector('[nonce]');

    return carrier?.nonce;
}
