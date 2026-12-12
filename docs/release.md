# Cutting a release of Dixlase OnePage

Japanese version: [ja/release.md](./ja/release.md).

Since v0.5.3 the built front-end assets under `resources/assets/` are **committed**,
covered by the theme's signature manifest and distributed as those exact bytes.
Nothing rebuilds them downstream: the release ZIP carries them, and the core's
extension updater installs them as they are, because a production host is
guaranteed neither Node nor Composer.

That makes the build a step of the release rather than of the install, and it
makes forgetting to build a silent defect. Stale CSS and JS still render a
complete page whose byte size barely moves, so a size-based health check reports
the site healthy while it shows the previous release's styles.

## Rebuild every time, unconditionally

The stylesheet sees plugin views only through core's plugin-source aggregate,
`resources/src/common/css/dixlase-tailwind-plugin-sources.css` in the core
checkout the theme sits in. Regenerate it from **every plugin on disk** first.
Without `--from-disk` it describes only the plugins one site has enabled, and
the committed CSS would lack the utilities of every plugin that site has not
turned on.

```bash
# In the core checkout (inside its container), with every plugin the release
# should support present under plugins/
php artisan dls:tailwind:regenerate-plugin-sources --from-disk

# In the theme
nvm use                 # the version in .nvmrc
rm -rf node_modules resources/assets
npm ci
npm run build:release
```

`npm run build:release` is `npm run build` behind a stricter check: it stops
when the aggregate is missing, was not generated with `--from-disk`, lists no
plugin, or comes from a core that still scans plugin admin views (this
stylesheet is the front one; admin screens are styled by core). An ordinary
`npm run build` only warns about those, because on a working site the enabled
plugins are what its own build should see.

Then bump the version, write the changelog, **sign**, commit, and create the
annotated tag. Signing stays last: the manifest covers the version files, the
changelog and the built assets, so a signature made earlier invalidates itself.

**Unconditionally, not "when the sources changed".** The condition cannot be
evaluated from this repository. The stylesheet also scans the core's view
components and, through the aggregate, every plugin's views, at whatever
revision happens to sit next to the theme, so a class can appear in the output
with nothing in this repository having moved. Neither this repository nor the person cutting the
release can see that.

Rebuilding when nothing changed costs nothing. The output filenames are content
hashes, so identical input produces identical output and there is nothing to
commit.

`npm run build` also writes `resources/assets/build-inputs.sha256` through its
`postbuild` hook — a digest of this repository's build inputs. **Commit it with
the assets.** It is what the release workflow checks.

## The release refuses assets that were not built from it

`.github/workflows/release.yml` runs `scripts/build-inputs-hash.sh --check`
before it stages the ZIP. The script recomputes the digest from the tag's own
sources and compares it with the committed one. A mismatch, or a missing digest,
means the committed assets did not come from this tree, and the workflow fails.

The workflow runs on `release: published`, so the release itself already exists
by then; what the failure withholds is the ZIP, which is the only thing an
operator installs. The remedy is to rebuild, re-sign and re-tag.

A manual `workflow_dispatch` run only warns. It exists to test the packaging,
and a tag cut before this check landed carries no digest to compare against.

The digest covers, as git tracks them:

- `resources/src/**` and `resources/views/**`
- `package.json`, `package-lock.json`
- `vite.config.js`, `postcss.config.js`
- `.nvmrc`

The file list comes from `git ls-files`, so an untracked file — a macOS
`.DS_Store`, an editor's scratch file, `node_modules` — cannot change it. The
content is read from the working tree, which is what was actually built, so
building with uncommitted edits produces a digest the tag cannot reproduce and
the check fails. That is intended.

**Not covered:** drift that originates outside this repository — a plugin adds a
class and this theme is not rebuilt. Catching that needs the core and plugin
checkouts next to the theme, and as a release gate it would fail on movement
unrelated to this release. See issue #133.

## Pin the toolchain

`.nvmrc` holds the Node version a release is built with. `package.json`'s
`engines` field states only a lower bound, and a different Node can change the
output hashes with no source change — noise that would make the digest above
report a difference that is not one. Run `nvm use` before building, and change
`.nvmrc` deliberately, in its own commit.

## Who releases

Only the environment that holds the signing key signs, tags and publishes. Every
other checkout develops on a branch, merges into `next`, and asks for a release.
Signing never happens in CI: a key reachable from a workflow can be used by
anything with workflow-write access, and the key id is recorded in every
manifest ever signed, so a leak would invalidate the whole history.
