# Model feedback browser matrix

Use a disposable checkout with PHP 8.3 or later. These synthetic fixtures use the module's PHP
renderers and test doubles. They require no Omeka installation, database or collection files.
From the repository root, create the three pages and serve the test copy on loopback only.

~~~sh
php test/browser/render.php > test/browser/default.html
php test/browser/render.php babylon > test/browser/babylon.html
php test/browser/render.php meshopt > test/browser/meshopt.html
php -S 127.0.0.1:8039
~~~

Open [default](http://127.0.0.1:8039/test/browser/default.html) and
[Babylon](http://127.0.0.1:8039/test/browser/babylon.html) in Chromium, Firefox and WebKit with WebGL
enabled. Babylon uses the module's usual CDN. Scroll each viewer into view to trigger lazy loading.
Throttle the connection to inspect the loading state. Stop the server after testing.

| Fixture or action | Expected result |
| --- | --- |
| Both triangles | Each model appears and its loading message disappears. Rotate the model. |
| Missing GLB and STL | The intentional 404s leave a retrieval or general load message. |
| Missing buffer | The glTF loads but its deliberately absent companion file leaves an error. |
| Empty STL | A read error appears even if the transfer completes. |
| Inspect an error | A bold title sits above a short next step. The white panel matches the viewer controls and has no coloured stripe. |
| Repeat at phone width and 200% text size | The title and guidance wrap inside their own viewer, clear of controls. Working neighbours still respond. |
| Block the viewer library or disable WebGL, then reload | A display error appears in the affected viewer. Restore the library and reload to recover. |
| Inspect the accessibility tree | A visible message is a polite, atomic status. No error contains a path, response body or exception. |
| Default glTF controls | Help and fullscreen remain usable where supported. |

The exact wording depends on the cause exposed by the loader. Browser developer tools may still
log failed requests. The filenames above the models are fixture labels outside the viewers.

## Meshopt

Open [Meshopt](http://127.0.0.1:8039/test/browser/meshopt.html) in the same browsers.
The three synthetic GLBs contain the same triangle with vertices at (-1,-1,0), (1,-1,0)
and (0,1,0). The required and optional variants use Meshopt's ATTRIBUTES mode and no filter.

1. Check that all four triangles appear, including two independent views of the required
   compressed file. In the network panel, verify one local request for `meshopt_decoder.js`.
2. Block that request and reload with caching disabled. Both compressed views should suggest
   an uncompressed GLB. The plain triangle and the optional fallback should still rotate.
3. Restore the request and reload. Check that the compressed triangles display again.
   Repeat after a model-viewer upgrade. Its shared loader is accessed through private symbols.

## Apple Quick Look

Generate the page in the disposable checkout with
`php test/browser/render.php quick-look > test/browser/quick-look.html`.
The synthetic arch in `arch.glb` and `arch.usdz` is 20 cm wide, 17.86 cm high and
8 cm deep. Its five materials and asymmetric gold marker make orientation easy to check.
On macOS run `usdchecker --arkit --strict test/browser/arch.usdz`.

### Prepare the device test

Serve only the following files from a trusted HTTPS test origin, preserving paths from
the origin root. The PHP development server above is sufficient for desktop preview only.

- `test/browser/quick-look.html`, `arch.glb`, `arch.usdz`, `compressed.glb` and `fallback.glb` in that directory
- `asset/css/model-viewer-controls.css`, `asset/css/viewer-status.css` and `asset/js/viewer-controls.js`
- `asset/vendor/model-viewer/model-viewer.min.js` and `asset/vendor/meshoptimizer/meshopt_decoder.js`

Serve the USDZ as `model/vnd.usdz+zip` and allow anonymous HEAD and GET requests.
Keep PHP, configuration and collection files off the static test server.

### Record the result

1. Open `/test/browser/quick-look.html`. On desktop all three previews should work
   without a USDZ request or AR button.
2. In Safari on an AR-capable iPhone or iPad, only the arch should show a cube in the
   upper right. Check Help and fullscreen where available. The triangles exercise a
   missing companion and an unpaired model.
3. Tap the cube. Place the arch on a table next to a ruler before pinching to resize.
   Check the width, upright orange keystone and gold mark on the left when facing the
   front. Return to Safari, rotate the GLB and reopen Quick Look.
4. Block the USDZ or respond with 403, 404, a login redirect or HTML. Confirm that the
   preview remains usable with AR off. Restore the original and reload.
5. Separately, in a disposable Omeka site, follow the
   [pairing guide](../../docs/apple-quick-look.md) signed in and signed out. Check a
   private USDZ, private GLB, private item, hidden marker and removed marker. No affected
   viewer should contain a companion URL. A visitor may be denied the record entirely.

Record device, OS, browser, login state, launch, scale, orientation and return to the viewer.
A direct USDZ preview checks the file only. It cannot confirm the Safari button or Omeka access.
