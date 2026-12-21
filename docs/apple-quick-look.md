# Apple Quick Look for public GLB models

Keep a GLB for the browser and pair it with a USDZ of the same object for
[Apple Quick Look](https://developer.apple.com/augmented-reality/quick-look/).
The default model-viewer renderer offers an AR button in the upper right on compatible
iPhones and iPads. Desktop visitors keep the interactive GLB.

## Before uploading

1. Confirm that both originals are cleared for public distribution. Anyone who knows
   a file URL may be able to download it from
   [Omeka's default storage](https://forum.omeka.org/t/media-privacy-and-direct-file-urls/29696).
   Use protected storage for restricted content.
2. Have a global administrator check
   [Settings → Security](https://omeka.org/s/docs/user-manual/admin/settings/).
   ThreeDViewer leaves the USDZ upload policy unchanged. If the site's policy permits
   USDZ, append `usdz` without a dot to **Allowed file extensions**. Preserve the existing
   comma-separated entries and keep **Disable file validation** unchecked.
3. Check **Allowed media types** against the type detected during upload. Omeka S 4.2.1
   with PHP Fileinfo identified our test USDZ as `application/zip`. Its default media
   type list already included that type, so adding only the extension was sufficient.
   Other installations may report `model/vnd.usdz+zip` or `application/octet-stream`.
   Review any change to the permitted types with the administrator because it applies
   across the installation.
4. Serve the originals on the same HTTPS origin as the item. For the USDZ, the web server
   must return [`Content-Type: model/vnd.usdz+zip`](https://developer.apple.com/videos/play/wwdc2025/237/?time=991)
   even if Omeka recorded the upload as ZIP. Check the original URL with
   `curl -I https://example.org/files/original/example.usdz`. Expect HTTP 200, no redirect
   and a nonempty file. The browser checks these headers without sending cookies.

## Pair two media records

1. Add the two files to the same public item, make both media public and save. Open the
   USDZ media page. In a URL ending in `/admin/media/42`, the **media ID** is `42`.
2. [Edit the GLB media record](https://omeka.org/s/docs/user-manual/content/media/).
   Add a public **Text** value to **Dublin Core → Has Format** (`dcterms:hasFormat`).
   Enter `usdz:42` using your USDZ media ID. Save the media record.
3. Open the item in Safari and wait for the GLB to load. Tap the cube in the upper right.
   Compare the object, materials, scale and orientation in Quick Look. Close it and
   confirm the browser viewer still rotates.

Use one public `usdz:` marker per GLB. Other text values are ignored. Remove the marker
to turn off AR. Removing it does not revoke the original URL. Recheck IDs after a migration.

## If the cube is missing

| What to check | Expected result |
| --- | --- |
| Renderer and device | The default model-viewer loads a GLB in an AR-capable browser. Babylon.js, standalone glTF and STL are unchanged. |
| Pairing | One marker points to a USDZ on the same item. The item, both media and marker are public, readable and have the required originals. |
| File delivery | The anonymous `HEAD` request succeeds. Login redirects, private files, cross-origin hosts and signed query URLs are excluded. |
| Native launch | Open the approved USDZ directly on the device to isolate file compatibility. On macOS, run `usdchecker --arkit --strict example.usdz`. |

A failed pairing leaves the GLB preview available. The browser checks response headers.
Only inspecting both models can establish that they depict the same object at the right scale.
