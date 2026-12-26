# Media Library editing in WordPress Playground

The two disposable sites for Core #67044 differ only in `IMAGE_EDIT_OVERWRITE`.
Open Media → Check edits in desktop Chrome and choose a non-sensitive local JPEG
up to 2560 pixels per side. Grid and Single start from the same image. Plain is
an SDR control. Edit, flip, rotate, crop, save and restore, then return to
Check edits to inspect the files. Marker detection cannot confirm visual HDR
quality or alignment. No photos are bundled.

## Core source

This December 26, 2026 build uses [Core PR #16840](https://github.com/WordPress/wordpress-develop/pull/16840)
at [41b41e91](https://github.com/gregbenz/wordpress-develop/tree/41b41e910d86dcf33497ed3f209d688fd886e27d).
The full patch against [c4289602](https://github.com/WordPress/wordpress-develop/tree/c428960256d57db28c084b8a1c2484805ee3b2b3)
has SHA-256 `7383356912ce404532ca230816ffda5858af56c427fd8759fe58bbb9418c820b`.
The exact edited runtime sources are in `files/` inside each ZIP.
The installer overlays them on WordPress 7.2. The separate half-turn and
server cleanup patches are excluded. Scheduled cleanup is disabled in the demo.

## Source downloads

Each ZIP includes the edited Core files, demo scripts, build instructions and
license notices. Download the source for the browser scripts and their dependencies
from these pinned archives.

- [Gutenberg, including upload-media and vips](https://github.com/WordPress/gutenberg/archive/0d30c2fec35aaa0fbabfb2f3ff6b9d14d87624b0.zip)
- [wasm-vips 0.0.20](https://github.com/kleisauke/wasm-vips/archive/43f66c1e5a2f1dba561bc1aec558cb79ebf0045e.zip)
- [comctx 1.4.3](https://github.com/molvqingtai/comctx/archive/ff73a062b6f2c5c54d98549ba4541b0558dbbc4f.zip)
- [uuid 14.0.3](https://github.com/uuidjs/uuid/archive/993ff7b64a289ef7f921ccafc8bb98ef9461d214.zip)

## Rebuild

From the directory containing this file, pass the path to the Core checkout
at the revision above. This uses the included scripts in `assets/` and
doesn't require the original CI artifact.

    python3 build.py /path/to/wordpress-develop

This reads the current Core working tree and creates `67044-off.zip` and
`67044-on.zip` beside this file. Import either ZIP in Playground. Each ZIP
contains a blueprint, the exact runtime files and their SHA-256 manifest, the
build scripts, source references and license notices. The site downloads the
two pinned wasm-vips 0.0.20 modules from jsDelivr at startup. The installer
verifies their hashes and the reconstructed scripts before installing them.
An internet connection to jsDelivr is required.

## Gutenberg provenance

The upload script and complete worker come from
[Gutenberg #89046](https://github.com/WordPress/gutenberg/pull/89046) at
[0d30c2fec35aaa0fbabfb2f3ff6b9d14d87624b0](https://github.com/WordPress/gutenberg/tree/0d30c2fec35aaa0fbabfb2f3ff6b9d14d87624b0).
The official [Build Gutenberg Plugin Zip run](https://github.com/WordPress/gutenberg/actions/runs/51477432823)
produced artifact 17722819002, whose archive digest is
`sha256:953ca3b6a88e1e7f6ac471da39750495a4e9bb732a7527a3986e4058a9de7659`.
The unpacked upload script has SHA-256
`db7ccbc507dff8f8b294f5e73220bf17cef9c86649b2a2743902c12603a9eeaa`.
The complete worker has SHA-256
`985089a4702292fa27b84f308927b105f8ca705de171a390767b2e4269f5751c`.

To refresh the extracted assets from that exact artifact, use an authenticated
GitHub CLI while the artifact is available.

    gh run download 51477432823 --repo WordPress/gutenberg --name gutenberg.zip --dir /path/to/task-temp/artifact
    python3 extract.py /path/to/task-temp/artifact

To build from the pinned Gutenberg source, follow the Node and npm setup in
the [plugin build workflow](https://github.com/WordPress/gutenberg/blob/0d30c2fec35aaa0fbabfb2f3ff6b9d14d87624b0/.github/workflows/build-plugin-zip.yml).
Run these commands from the Gutenberg root.

    NO_CHECKS=true IS_GUTENBERG_PLUGIN=true IS_WORDPRESS_CORE=false npm run build:plugin-zip
    python3 /path/to/demo/extract.py /path/to/gutenberg

Pass the directory containing `build/scripts/` and `build/modules/`.
A new build may differ from the original CI output.
The extractor verifies the script hashes and replaces the two embedded
WebAssembly payloads with placeholders. The installer reconstructs the exact
original worker from the verified wasm-vips modules. No native binaries are
bundled. See the [Gutenberg license](licenses/Gutenberg.md), GPL text in
`licenses/GPL-3.0.txt`, [wasm-vips source](https://github.com/kleisauke/wasm-vips/tree/43f66c1e5a2f1dba561bc1aec558cb79ebf0045e)
and the notices in `licenses/`. WordPress and the demo scripts are licensed
under GPL version 2 or later. Gutenberg is used under GPL version 3 as permitted
by its license. The original demo source was
[93f5c84b03be18343844c3493a178ddfeda1ec05](https://github.com/gregbenz/wordpress-develop/tree/93f5c84b03be18343844c3493a178ddfeda1ec05).
