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
