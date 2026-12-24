# Lab installation and release guide

## Choose an archive

The 1.1.1-beta.1 prerelease requires Omeka S 4.x and PHP 8.3 or later within PHP 8.x.
Check PHP before upgrading from an older module. Use an isolated copy first.
Use the versioned **ThreeDViewer ZIP** and matching SHA-256 file from the
[published Lab prerelease](https://github.com/3dhlab/omeka-s-ThreeDViewer/releases/tag/1.1.1-beta.1).
GitHub's generated source ZIP has the development version and a different folder layout.

Run this from the download directory on macOS. On Linux use `sha256sum -c` instead.

```sh
shasum -a 256 -c ThreeDViewer-1.1.1-beta.1.zip.sha256
```

## Install or upgrade

1. Pause writes. Back up the database, media, complete previous module folder, settings,
   upload rules and server configuration together. Record the previous version and hashes.
2. Unpack outside the web root. For an upgrade, deactivate ThreeDViewer in Admin → Modules.
   Move the old folder outside the installation. Keep it for rollback. Uninstalling can remove settings.
3. Place the new folder so the path is `modules/ThreeDViewer/Module.php`.
   In [Modules](https://omeka.org/s/docs/user-manual/modules/) select Install for a fresh copy,
   or Upgrade for an existing module. Activate if necessary. Check the version and settings.
4. Check an ordinary GLB, glTF and STL, Help and missing-file feedback. Test a required
   Meshopt model and a model with fallback data. If the decoder is blocked, the latter
   should still display and the former should suggest an uncompressed file.

## Public Quick Look only

Both originals must be cleared for unrestricted public download. The public item, GLB,
USDZ and pairing value must be readable. A hidden marker, private record or removed
button cannot revoke a direct original URL. Keep all restricted originals and derivatives
out of this feature. Authenticated delivery requires a separate protected storage design.

With administrator approval, append `usdz` without a dot to **Settings → Security →
Allowed file extensions**. Preserve existing entries and keep file validation enabled.
The module does not change this installation-wide policy. The Omeka S 4.2.1 test
recognized USDZ as ZIP and already allowed that media type. Review local detection
before expanding any allowlist. Serve the USDZ as `model/vnd.usdz+zip` on the same
HTTPS origin, with anonymous HEAD and GET returning 200 without redirects.

Follow the [pairing guide](apple-quick-look.md). Use one public Text value such as
`usdz:42` in the GLB media record's Dublin Core Has Format field for the matching
USDZ media ID on the same item. Recheck IDs after migration. Check anonymous and
signed-in rendering, including missing and private companions, with synthetic fixtures.

## Limits and rollback

The Lab reported successful iPhone and iPad Quick Look tests with a synthetic arch.
Individual device versions and ruler measurements were not recorded. Verify scale,
orientation, placement, materials and return to Safari on your own approved models.
Quick Look uses the default model-viewer GLB path. Standalone glTF, STL and Babylon.js
keep their regular viewers. Meshopt requires WebAssembly and a compatible internal
loader hook. Retest after viewer changes. Themes, CDN policy and storage can affect results.

To stop offering AR, remove the pairing value and clear affected caches. If exposure
is suspected, restrict original access at storage and the edge immediately, purge caches
and verify anonymous denial. To roll back the module, pause writes, deactivate, move
the candidate aside and restore the previous folder and its matching database snapshot,
media, permissions, settings and server rules. Reconcile any later writes first.
Clear caches, check the previous version, activation, rendering and access controls,
then reopen writes.

## Maintainer checklist

1. Review the [changelog](changelog.md) and verify all checks on the exact commit.
   Routine CI archives use `0.0.0-alpha.<run number>` and are for validation only.
2. To reproduce the published prerelease, use a clean checkout of tag `1.1.1-beta.1`.
   With Python 3.9+ and GNU Make, run `make package VERSION=1.1.1-beta.1`.
   Verify the resulting ZIP against the checksum downloaded from the published release.
3. For a future release, build the proposed new version twice from the same clean main
   commit. Never reuse a published version for changed files. Verify identical bytes,
   the single ThreeDViewer root, version, translations and licenses. Rehearse a fresh
   install, upgrades and rollback on disposable copies and archive the evidence.
4. Obtain explicit approval for the verified SHA and version. Only then tag the exact
   commit using the unprefixed version, check tag CI and prepare a draft release.
   Attach the reviewed module ZIP and checksum separately. Verify both downloads before
   publication and again afterward. The build workflow cannot publish or deploy.
