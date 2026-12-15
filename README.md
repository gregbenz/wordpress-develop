# Media Library image editing in WordPress Playground

These two disposable test sites for [Core #67044](https://core.trac.wordpress.org/ticket/67044) differ only in the value of `IMAGE_EDIT_OVERWRITE`. Use a non-sensitive JPEG in desktop Chrome. Choose Grid or Single, open Edit Image and look for “Browser editor”. After saving, go back to Media → Check edits to inspect the generated files. Marker detection alone cannot verify HDR rendering.

## Source and rebuilding

The demo applies the eight runtime files from [Core commit f9ddc8c](https://github.com/gregbenz/wordpress-develop/commit/f9ddc8cc11fae4df9cea8f83466a072b7c3ca017) to WordPress 7.2. No photos are bundled. Run `python3 build.py /path/to/wordpress-develop` from this branch with the Core checkout at that commit. WordPress and the demo scripts are licensed under [GPL version 2 or later](license.txt).

The upload script and worker come from [Gutenberg #82362](https://github.com/WordPress/gutenberg/pull/82362) at 47ebfa5c53b4dbfbe6df73b47e6528607e3fe599. [Download the complete corresponding Gutenberg source](https://codeload.github.com/WordPress/gutenberg/zip/47ebfa5c53b4dbfbe6df73b47e6528607e3fe599), including the package sources, lockfile, build tools and [build workflow](https://github.com/WordPress/gutenberg/blob/47ebfa5c53b4dbfbe6df73b47e6528607e3fe599/.github/workflows/build-plugin-zip.yml). Use the Node and npm versions specified there, install the locked dependencies and run `npm run build:plugin-zip`. The affected packages are upload-media, vips and worker-threads. The Gutenberg code is distributed here under [GPLv3](licenses/GPL-3.0.txt) as permitted by [its license](licenses/Gutenberg.md).

On December 15, 2026, the two embedded WebAssembly payloads were removed from the worker for transport. The original [build](https://github.com/WordPress/gutenberg/actions/runs/48867679172) had SHA-256 `013d444e472dab9da39793051e84a5aa9af6db05245b69df49f397b84490727c`. Run `python3 extract.py gutenberg.zip` to repeat that separation if you have the original archive. Rebuilding the demo ZIPs from this branch does not require the CI archive.

At launch, Playground retrieves the two unmodified modules from wasm-vips 0.0.20 via jsDelivr. The installer verifies their hashes, restores the original worker and verifies both complete scripts against the tested build. To use a different build, update the hashes in extract.py and install.php, repeat the extraction and rebuild. No native binaries are distributed in these ZIPs.

## Dependencies

- [wasm-vips 0.0.20 source and build scripts](https://github.com/kleisauke/wasm-vips/tree/43f66c1e5a2f1dba561bc1aec558cb79ebf0045e), [npm package](https://registry.npmjs.org/wasm-vips/-/wasm-vips-0.0.20.tgz), [MIT license](licenses/wasm-vips.txt), [Emscripten license](licenses/Emscripten.txt) and [upstream dependency notices](licenses/wasm-vips-dependencies.md).
- [comctx 1.4.3](https://registry.npmjs.org/comctx/-/comctx-1.4.3.tgz) and [uuid 14.0.3](https://registry.npmjs.org/uuid/-/uuid-14.0.3.tgz) are included under their respective [comctx](licenses/comctx.txt) and [uuid](licenses/uuid.md) MIT licenses.
