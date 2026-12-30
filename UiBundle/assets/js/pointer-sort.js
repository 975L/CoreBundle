/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

// Pointer Events gesture layer for back-office sortables, since touch may never fire "dragstart"; drop logic stays with callers

// Pixels the pointer has to travel before the gesture counts as a drag rather than a click
const DRAG_THRESHOLD = 5;

// Distance to the top/bottom of the viewport within which the page scrolls itself, and how fast it does at the very edge
const SCROLL_EDGE = 60;
const SCROLL_STEP = 14;

// Milliseconds a finger stays still on a "hold" zone before its item is picked up
export const HOLD_DELAY = 400;

// One gesture at a time, module-scoped rather than per-zone: the move/up listeners live on the document, and a second finger landing on another handle must not start a competing drag
let active = null;

// A press on a handle selects no text, the pointer otherwise stretching a selection over the whole page as it drags
const refuseSelection = event => event.preventDefault();

// Starts a drag after DRAG_THRESHOLD px; options item, touch, mouse, hold (HOLD_DELAY ms), ignore and four on* hooks
export function addSortGesture(zone, options) {
    zone.addEventListener('pointerdown', event => onPointerDown(event, options));
    if (options.hold) {
        holdZone(zone);

        return;
    }

    // Without "touch-action" the browser claims the gesture for panning; only set on touch zones, else whole headers block scrolling
    if (false !== options.touch) zone.classList.add('ui-sort-zone-touch');
}

// Hold zones keep scrolling until the item is held, without long-press menu or selection; touchmove listener must be non-passive
function holdZone(zone) {
    zone.classList.add('ui-sort-zone-hold');
    zone.addEventListener('touchmove', event => { if (active?.held) event.preventDefault(); }, { passive: false });
    zone.addEventListener('contextmenu', event => { if (active && 'mouse' !== active.pointerType) event.preventDefault(); });
}

// Arms the gesture without committing to it yet - the drag itself only begins once the pointer moves (see onPointerMove)
function onPointerDown(event, options) {
    if (active || 0 !== event.button) return;
    if (false === options.touch && 'mouse' !== event.pointerType) return;
    if (false === options.mouse && 'mouse' === event.pointerType) return;
    if (options.ignore && event.target.closest(options.ignore)) return;

    const item = 'function' === typeof options.item ? options.item(event) : options.item;
    if (!item) return;

    active = {
        options,
        item,
        pointerId: event.pointerId,
        pointerType: event.pointerType,
        startX: event.clientX,
        startY: event.clientY,
        x: event.clientX,
        y: event.clientY,
        started: false,
        frame: null,
        // A finger on a "hold" zone has to stay still first, the mouse never waits
        held: !options.hold || 'mouse' === event.pointerType,
        timer: null,
    };
    if (!active.held) active.timer = setTimeout(hold, HOLD_DELAY);
    document.addEventListener('selectstart', refuseSelection, true);

    // Listens on document rather than setPointerCapture(), since reparenting the dragged element would lose the capture
    document.addEventListener('pointermove', onPointerMove);
    document.addEventListener('pointerup', onPointerUp);
    document.addEventListener('pointercancel', onPointerCancel);
}

function onPointerMove(event) {
    if (!active || event.pointerId !== active.pointerId) return;

    active.x = event.clientX;
    active.y = event.clientY;

    if (!active.started) {
        if (Math.abs(active.x - active.startX) < DRAG_THRESHOLD && Math.abs(active.y - active.startY) < DRAG_THRESHOLD) return;

        // A finger moving before it was held is scrolling the page
        if (!active.held) return finish(true);
        begin();
    }

    active.options.onMove?.(active.item, active.x, active.y);
}

// Held still long enough: the item is lifted, the next move dragging it rather than scrolling
function hold() {
    active.held = true;
    active.timer = null;
    active.item.classList.add('ui-sort-held');
    navigator.vibrate?.(15);
}

// The point of no return: past here the gesture is a drag and no longer a click
function begin() {
    active.started = true;
    active.item.classList.add('ui-dragging');
    window.getSelection()?.removeAllRanges();

    // The dragged element is removed from hit-testing so callers see what it is dropped onto, not itself
    document.body.classList.add('ui-dragging-body');

    active.options.onStart?.(active.item);

    // Looked for once per drag, not per frame: the page itself (null) would otherwise walk the ancestors again sixty times a second
    active.box = scrollBox(active.item);
    active.frame = requestAnimationFrame(autoScroll);
}

// Scrolls near viewport edges like native drag did, else tall collections only reorder within the screen
function autoScroll() {
    if (!active) return;

    // A box taller than the viewport scrolls at the viewport's edges, the only ones a finger can reach
    const edges = active.box ? active.box.getBoundingClientRect() : { top: 0, bottom: window.innerHeight };
    const above = active.y - Math.max(edges.top, 0) - SCROLL_EDGE;
    const below = active.y - (Math.min(edges.bottom, window.innerHeight) - SCROLL_EDGE);
    let delta = 0;

    if (above < 0) delta = Math.max(above / SCROLL_EDGE, -1) * SCROLL_STEP;
    else if (below > 0) delta = Math.min(below / SCROLL_EDGE, 1) * SCROLL_STEP;

    // Replayed at the unchanged pointer position: the rows just moved under it, so the landing spot is no longer the one computed before the scroll
    if (0 !== delta) {
        (active.box ?? window).scrollBy(0, delta);
        active.options.onMove?.(active.item, active.x, active.y);
    }

    active.frame = requestAnimationFrame(autoScroll);
}

// The nearest ancestor scrolling on its own (a dialog, a panel), null for the page itself
function scrollBox(item) {
    for (let box = item.parentElement; box && box !== document.body && box !== document.documentElement; box = box.parentElement) {
        if (box.scrollHeight > box.clientHeight && /auto|scroll/.test(getComputedStyle(box).overflowY)) return box;
    }

    return null;
}

function onPointerUp(event) {
    if (!active || event.pointerId !== active.pointerId) return;
    finish(false);
}

function onPointerCancel(event) {
    if (!active || event.pointerId !== active.pointerId) return;
    finish(true);
}

// A gesture that never passed the threshold ends silently: it was a click, and the caller is told nothing about it
function finish(cancelled) {
    const { options, item, started, frame, held, timer, pointerType } = active;

    if (null !== frame) cancelAnimationFrame(frame);
    clearTimeout(timer);
    item.classList.remove('ui-sort-held');
    document.removeEventListener('pointermove', onPointerMove);
    document.removeEventListener('pointerup', onPointerUp);
    document.removeEventListener('pointercancel', onPointerCancel);
    document.removeEventListener('selectstart', refuseSelection, true);
    active = null;

    // A finger held then lifted where it was is no tap: what the zone opens on a tap stays shut
    if (!started) {
        if (held && options.hold && 'mouse' !== pointerType) suppressNextClick();

        return;
    }

    item.classList.remove('ui-dragging');
    document.body.classList.remove('ui-dragging-body');
    suppressNextClick();

    if (cancelled) options.onCancel?.(item);
    else options.onDrop?.(item);
}

// Swallows the click after a drag, also disarming on next pointerdown since a moved pointer often yields no click
function suppressNextClick() {
    const stop = () => {
        document.removeEventListener('click', swallow, true);
        document.removeEventListener('pointerdown', stop, true);
    };
    const swallow = event => {
        event.preventDefault();
        event.stopPropagation();
        stop();
    };

    document.addEventListener('click', swallow, true);
    document.addEventListener('pointerdown', stop, true);
}
