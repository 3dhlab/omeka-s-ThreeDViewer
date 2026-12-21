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

Generate a fourth page with `php test/browser/render.php quick-look > test/browser/quick-look.html`.
The included USDZ is a synthetic double-sided triangle with the same vertices as the GLB.
On macOS, run `usdchecker --arkit --strict test/browser/triangle.usdz`.

For device testing, serve the generated page, its synthetic models and the module assets from
the same trusted HTTPS origin under their existing paths. Serve the USDZ as
`model/vnd.usdz+zip`. Keep source, test scripts and configuration off the web server.

1. On desktop, all three GLBs should work with no AR button or USDZ request.
2. On an AR-capable iPhone and iPad in Safari, only the first viewer should show the AR
   button. The second has a missing target and the third has no pairing. Check that Help and
   fullscreen remain accessible. Tap AR, inspect the triangle in Quick Look and return.
3. Repeat with the USDZ returning 403, 404, a login redirect or HTML. The GLB should still
   work, with no AR button. Restore the file and refresh to recover.
4. In a disposable Omeka instance, test the [pairing instructions](../../docs/apple-quick-look.md)
   signed in and signed out. A private target must produce no companion URL in the viewer
   even for a signed-in editor. Check a private GLB, private item and private marker as well.
