# Apple Quick Look for public GLB models

Use this option when you have a GLB for the browser and a USDZ of the same object for
[Apple Quick Look](https://developer.apple.com/augmented-reality/quick-look/).
The default model-viewer renderer keeps the GLB as the preview. Compatible iPhones and
iPads can open the separate USDZ from the AR button in the upper right.

## Pair two media records

1. Confirm you can distribute both originals publicly. Add both files to the same public
   item and save it. Use the USDZ **media ID** from its Omeka media page, not the item ID.
2. [Edit the GLB media record](https://omeka.org/s/docs/user-manual/content/media/).
   Add a public text value to **Dublin Core → Has Format** (`dcterms:hasFormat`).
   For USDZ media ID 42, enter `usdz:42`. Save the media record.
3. Visit the item in Safari on a supported device. Tap the AR button after the GLB loads.
   Check orientation, scale, materials and object identity in Quick Look. Remove the
   text value to turn off AR. Recheck IDs when migrating a collection.

Each GLB accepts one public `usdz:` marker. Other text values are ignored. The module
checks the media extensions, recorded types, parent item, visibility and read permissions.
It cannot tell whether two files depict the same object.

## File delivery

- The site administrator controls the upload policy. The module leaves it unchanged.
  Confirm that the installation permits `.usdz` and the detected media type before
  uploading. Keep file validation enabled. Some systems identify the container as ZIP.
- Serve both files from the site over HTTPS. The public USDZ original must answer an
  anonymous `HEAD` request with HTTP 200 and
  [`model/vnd.usdz+zip`](https://developer.apple.com/videos/play/wwdc2025/237/?time=991).
  Login redirects, cross-origin delivery, signed query URLs and private media are excluded.
- This feature only links public files. [Omeka's default storage can serve a known file
  URL directly](https://forum.omeka.org/t/media-privacy-and-direct-file-urls/29696).
  Use access-controlled storage for restricted files. Removing the pairing does not
  revoke a file URL or change the visibility of the separate media record.

If the pairing or delivery check fails, the GLB remains available. The feature leaves
desktop controls, Babylon.js, standalone glTF and STL unchanged.
