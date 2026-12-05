#!/usr/bin/env bash
#
# Record, and later verify, which sources the committed build output came from.
#
# Since v0.5.3 the built assets under `resources/assets/` are committed, covered
# by the theme's signature and shipped as those exact bytes -- nothing rebuilds
# them downstream. So a release that forgets to rebuild ships the previous
# release's CSS and JS. The failure is quiet: the HTML is complete and its byte
# size barely moves, so a size-based health check reports the site healthy while
# it renders with stale styles. See Dixlase/theme-dixlase-onepage#133.
#
# This script digests every build input in this repository and `npm run build`
# writes that digest beside the output (`--write`, via the `postbuild` hook).
# The release workflow recomputes it from the tag's own sources (`--check`): a
# mismatch means the committed assets were not built from this tree.
#
# Why a digest of the inputs rather than a diff against the previous tag: a
# change to `resources/views/**` that introduces no new utility class produces
# byte-identical CSS, and the output filenames are content hashes, so
# `manifest.json` is byte-identical too. Comparing the manifest against the
# previous tag would therefore fail a release that did rebuild -- common for a
# copy edit or a rearrangement of existing classes. The digest cannot do that:
# identical inputs give an identical digest, and any changed input changes it.
#
# Scope is this repository only. The stylesheet's `@source` list also scans the
# core's `resources/views/components/**` and several plugins' `resources/views`
# at whatever revision happens to be checked out next to the theme. This
# repository cannot see whether those moved, and a release must not fail because
# an unrelated repository did. #133 records that as out of scope.
#
# The file list comes from git, so untracked files -- a macOS `.DS_Store`, an
# editor's scratch file, `node_modules` -- cannot change the digest. The content
# is read from the working tree, which is what was actually built: building with
# uncommitted edits therefore produces a digest the tag cannot reproduce, and
# the check fails. That is intended.
#
# Usage:
#   build-inputs-hash.sh            print the digest of the current inputs
#   build-inputs-hash.sh --write    write it to the stamp file (postbuild)
#   build-inputs-hash.sh --check    compare the stamp with the current inputs
#
set -euo pipefail

STAMP='resources/assets/build-inputs.sha256'

# Every build input this repository owns. A path that does not exist is simply
# absent from the listing, which changes the digest -- deterministically.
INPUTS=(
    'resources/src'
    'resources/views'
    'package.json'
    'package-lock.json'
    'vite.config.js'
    'postcss.config.js'
    '.nvmrc'
)

# Run from the repository root whatever the caller's directory is, so the
# relative paths above and the digest itself do not depend on it.
cd "$(dirname "$0")/.."

# sha256 of stdin. `sha256sum` on Linux, `shasum` on macOS.
sha256_stdin() {
    if command -v sha256sum >/dev/null 2>&1; then
        sha256sum | cut -d' ' -f1
    elif command -v shasum >/dev/null 2>&1; then
        shasum -a 256 | cut -d' ' -f1
    else
        echo "build-inputs-hash: no sha256sum or shasum on PATH" >&2
        exit 1
    fi
}

# The tracked input files, one per line, in a locale-independent order.
list_inputs() {
    git ls-files -z -- "${INPUTS[@]}" | tr '\0' '\n' | sed '/^$/d' | LC_ALL=C sort
}

# One digest over "<hash>  <path>" for every input, so both the content and the
# set of files take part.
compute() {
    list_inputs | while IFS= read -r f; do
        printf '%s  %s\n' "$(sha256_stdin < "$f")" "$f"
    done | sha256_stdin
}

case "${1-}" in
    '')
        compute
        ;;
    --write)
        digest="$(compute)"
        mkdir -p "$(dirname "$STAMP")"
        printf '%s\n' "$digest" > "$STAMP"
        echo "build inputs: $digest -> $STAMP ($(list_inputs | wc -l | tr -d ' ') files)"
        ;;
    --check)
        if [ ! -f "$STAMP" ]; then
            echo "$STAMP is missing, so there is no record of what the committed assets were built from."
            echo
            echo "Rebuild and commit the result:"
            echo
            echo "    rm -rf node_modules resources/assets"
            echo "    npm ci"
            echo "    npm run build"
            echo
            echo "A tag cut before this check existed carries no stamp; that is expected."
            exit 1
        fi

        want="$(tr -d '[:space:]' < "$STAMP")"
        got="$(compute)"

        if [ "$want" = "$got" ]; then
            echo "The committed assets were built from these sources ($got)."
            exit 0
        fi

        echo "The committed assets were not built from this tree."
        echo
        echo "  recorded in $STAMP : $want"
        echo "  this tree's inputs : $got"
        echo
        echo "Either the assets were not rebuilt for this release, or they were"
        echo "built from a tree that is not this one. Rebuild and commit:"
        echo
        echo "    rm -rf node_modules resources/assets"
        echo "    npm ci"
        echo "    npm run build"
        echo
        echo "Then bump, write the changelog, sign and tag -- signing stays last,"
        echo "so the manifest covers the bytes that were just built."
        exit 1
        ;;
    *)
        echo "build-inputs-hash: unknown argument '$1' (expected --write or --check)" >&2
        exit 2
        ;;
esac
