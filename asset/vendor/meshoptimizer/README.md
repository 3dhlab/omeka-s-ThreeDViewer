# Meshopt decoder

Source: [meshoptimizer 1.3.0](https://www.npmjs.com/package/meshoptimizer/v/1.3.0)
by Arseny Kapoulkine, [MIT](LICENSE.md).

The npm package's `meshopt_decoder.mjs` is stored unchanged as `meshopt_decoder.js` so
servers can use their regular JavaScript MIME mapping. The module embeds its WebAssembly.
Only the decoder and license are vendored.

To verify, unpack `npm pack meshoptimizer@1.3.0` in a temporary directory and compare
both files. The decoder SHA-256 is
`10b313edaa0e322b0c1b46443f6c8b186b42139fe1eca189d50c09511d0ebedc`.
When updating model-viewer, repeat the Meshopt checks in test/browser/README.md.
