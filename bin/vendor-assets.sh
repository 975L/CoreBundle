#!/usr/bin/env bash
# (c) 2026: 975L <contact@975l.com>
# (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
#
# This source file is subject to the MIT license that is bundled
# with this source code in the file LICENSE.

# Lists or updates the third-party libraries UiBundle serves, which no package manager tracks
# Run with the dependency updates as it needs the network, VendorAssetsTest checking the manifest offline
#
#   bin/vendor-assets.sh               lists the shipped and published versions
#   bin/vendor-assets.sh leaflet 1.9.5 fetches that version and updates the manifest

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
MANIFEST="$ROOT/UiBundle/config/vendor-assets.json"

if [ ! -f "$MANIFEST" ]; then
    echo "Manifeste introuvable : $MANIFEST" >&2
    exit 1
fi

# Latest version published on npm, read from the registry without npm itself
published() {
    curl -sS -f "https://registry.npmjs.org/$1/latest" | php -r 'echo json_decode(stream_get_contents(STDIN), true)["version"] ?? "?";'
}

check() {
    php -r '
        $manifest = json_decode(file_get_contents($argv[1]), true);
        foreach ($manifest as $library) {
            echo $library["name"], " ", $library["version"], " ", $library["scope"], "\n";
        }
    ' "$MANIFEST" | while read -r name version scope; do
        latest="$(published "$name" || echo '?')"

        [ "$scope" = "tests" ] && suffix=' (fixture de test)' || suffix=''

        if [ "$latest" = "$version" ]; then
            printf '  %-24s %-10s à jour%s\n' "$name" "$version" "$suffix"
        else
            printf '  %-24s %-10s → %s%s\n' "$name" "$version" "$latest" "$suffix"
        fi
    done
}

update() {
    local name="$1" version="$2"

    # Paths and urls come from the manifest, never from a list held here
    php -r '
        $manifest = json_decode(file_get_contents($argv[1]), true);
        foreach ($manifest as $library) {
            if ($library["name"] !== $argv[2]) {
                continue;
            }
            foreach ($library["files"] as $path => $url) {
                echo $path, " ", str_replace("%version%", $argv[3], $url), "\n";
            }
            exit(0);
        }
        fwrite(STDERR, sprintf("Aucune bibliothèque nommée \"%s\" dans le manifeste.\n", $argv[2]));
        exit(1);
    ' "$MANIFEST" "$name" "$version" | while read -r path url; do
        echo "→ $path"
        # The folder may not exist yet, curl not creating it
        mkdir -p "$(dirname "$ROOT/UiBundle/$path")"
        curl -sS -f -o "$ROOT/UiBundle/$path" "$url"
    done

    # Updates the version, and the checksum of libraries printing none, only once the files are fetched
    php -r '
        $manifest = json_decode(file_get_contents($argv[1]), true);
        foreach ($manifest as &$library) {
            if ($library["name"] !== $argv[2]) {
                continue;
            }
            $library["version"] = $argv[3];
            if (null === $library["marker"]) {
                $library["sha256"] = hash_file("sha256", dirname($argv[1], 3) . "/UiBundle/" . array_key_first($library["files"]));
            }
        }
        file_put_contents($argv[1], json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
    ' "$MANIFEST" "$name" "$version"

    echo
    echo "✔ $name en $version. Relancer la suite : le test refuse un fichier qui ne porte pas la version annoncée."
}

if [ $# -eq 0 ]; then
    echo "Bibliothèques servies par UiBundle :"
    check
    exit 0
fi

if [ $# -ne 2 ]; then
    echo "Usage : bin/vendor-assets.sh [<nom> <version>]" >&2
    exit 1
fi

update "$1" "$2"
