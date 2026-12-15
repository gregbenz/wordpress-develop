# Media Library image editing in WordPress Playground

These two disposable test sites for [Core #67044](https://core.trac.wordpress.org/ticket/67044) differ only in the value of `IMAGE_EDIT_OVERWRITE`. Use a non-sensitive JPEG in desktop Chrome. Choose Grid or Single, open Edit Image and look for “Browser editor”. After saving, go back to Media → Check edits to inspect the generated files. Marker detection alone cannot verify HDR rendering.

The ZIPs contain the eight changed runtime source files from [the Core patch](https://github.com/gregbenz/wordpress-develop/commit/f9ddc8cc11fae4df9cea8f83466a072b7c3ca017), a test-only report and setup instructions for WordPress 7.2. No test photos are bundled. Playground downloads the [Gutenberg #82362](https://github.com/WordPress/gutenberg/pull/82362) build directly from the WordPress Playground plugin proxy. Only the upload script and image worker matching the two SHA-256 hashes in install.php are installed. If that PR build changes or expires, the demo will need an update.

Run `python3 build.py /path/to/wordpress-develop` in this directory with the Core checkout at the commit linked above to rebuild both ZIPs. WordPress and these test files are distributed under the GNU GPL, version 2 or later. See [license.txt](license.txt).
