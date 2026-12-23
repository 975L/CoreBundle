/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
// OpenFreeMap's side of the map (see assets/js/map.js and Map/OpenFreeMapProvider): its vector style drawn by this bundle's own copy of MapLibre, and the Leaflet driver taking over wherever that cannot be drawn
import { BOUNDS_PADDING, PIN_SIZE, load } from "./map.js";
import leaflet from "./map-leaflet.js";

const HOST = "tiles.openfreemap.org";

// How long the style is waited for before Leaflet is drawn instead
const STYLE_TIMEOUT = 8000;

// MapLibre counts its zoom levels on tiles twice as wide as Leaflet's: the same view is one level lower
const ZOOM_OFFSET = 1;

// Clear of the pin's round top, which its turn raises above its box
const POPUP_OFFSET = PIN_SIZE + 6;

// Asked on a canvas of its own, so a browser unable to draw the map is not sent the library
function hasWebGl() {
    const context = document.createElement("canvas").getContext("webgl2");
    context?.getExtension("WEBGL_lose_context")?.loseContext();

    return null !== context;
}

// The style read here rather than by the library: a refusal is then known before anything is drawn, and answered by Leaflet
async function fetchStyle(url) {
    const response = await fetch(url, { signal: AbortSignal.timeout(STYLE_TIMEOUT) });
    if (!response.ok) {
        throw new Error(`The map style answered ${response.status}`);
    }

    return response.json();
}

// The style names places in English: they are named in the page's language first, then in Latin letters, then as they are written there
export function localize(style, language) {
    const name = ["coalesce", ["get", `name:${language}`], ["get", "name:latin"], ["get", "name"]];

    return {
        ...style,
        layers: style.layers.map((layer) =>
            JSON.stringify(layer.layout?.["text-field"])?.includes("name_en") ? { ...layer, layout: { ...layer.layout, "text-field": name } } : layer,
        ),
    };
}

async function loadMapLibre(settings) {
    if (!hasWebGl()) {
        throw new Error("No WebGL to draw the map with");
    }

    const [style, maplibre] = await Promise.all([
        fetchStyle(settings.style),
        import(settings.maplibreScript),
        load("link", { rel: "stylesheet", href: settings.maplibreStylesheet }),
    ]);
    maplibre.setWorkerUrl(new URL(settings.maplibreWorker, document.baseURI).href);

    return { maplibre, style };
}

// The pin sits inside the element MapLibre is given and is never that element: the library writes its own transform there, which would undo the one turning the pin upright
function markerElement(point) {
    const element = document.createElement("div");
    element.title = point.label;
    element.setAttribute("aria-label", point.label);

    const pin = document.createElement(point.icon ? "img" : "div");
    if (point.icon) {
        Object.assign(pin, { src: point.icon, alt: "", width: PIN_SIZE, height: PIN_SIZE });
    } else {
        pin.className = "ui-map__pin";
    }
    element.append(pin);

    return element;
}

export default {
    blocks(uri) {
        return Boolean(uri?.includes(HOST));
    },

    // Answers what draw() needs of either library, "leaflet" being set on the fallback alone
    load(settings) {
        return loadMapLibre(settings).catch(async () => ({ leaflet: await leaflet.load(settings) }));
    },

    draw(c, library) {
        if (library.leaflet) {
            return leaflet.draw(c, library.leaflet);
        }

        const { maplibre, style } = library;
        const position = (point) => [Number(point.longitude), Number(point.latitude)];
        const zoom = c.zoomValue - ZOOM_OFFSET;
        const map = new maplibre.Map({
            container: c.canvasTarget,
            // Named at each drawing: Turbo changes the page's language while the library stays loaded
            style: localize(style, document.documentElement.lang.split("-")[0].toLowerCase()),
            center: position(c.pointsValue[0]),
            zoom,
            dragRotate: false,
            pitchWithRotate: false,
            touchPitch: false,
        });
        map.touchZoomRotate.disableRotation();
        map.keyboard.disableRotation();
        map.addControl(new maplibre.NavigationControl({ showCompass: false }), "top-left");

        const bounds = new maplibre.LngLatBounds();
        const markers = c.pointsValue.map((point) => {
            bounds.extend(position(point));

            return new maplibre.Marker({ element: markerElement(point), anchor: "bottom" })
                .setLngLat(position(point))
                .setPopup(new maplibre.Popup({ offset: POPUP_OFFSET, focusAfterOpen: false }).setDOMContent(c.popup(point)))
                .addTo(map);
        });

        const closePopups = () => markers.filter((marker) => marker.getPopup().isOpen()).forEach((marker) => {
            marker.togglePopup();
        });
        const fit = (animate) => map.fitBounds(bounds, { padding: BOUNDS_PADDING, animate });
        c.frame(markers.length, () => fit(false));

        // Same contract as the Leaflet driver: the view the map opened on, and the popup left open closed with it
        c.reframe = () => {
            closePopups();
            c.frame(markers.length, () => fit(true));
        };

        // Same contract as the Leaflet driver: the view is brought onto the marker, never taken further away than it already was, and its own popup is opened
        c.locator = (index) => {
            closePopups();
            map.easeTo({ center: markers[index].getLngLat(), zoom: Math.max(map.getZoom(), zoom) });
            markers[index].togglePopup();
        };
        c.locateEarlyPick();

        return map;
    }
};
