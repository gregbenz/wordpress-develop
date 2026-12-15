<?php
// Use only the two expected files from the upstream PR build.
$zip = new ZipArchive();
if ( true !== $zip->open( '/tmp/gutenberg.zip', ZipArchive::RDONLY ) ) {
    throw new RuntimeException( 'Could not read the Gutenberg PR build.' );
}
$assets = [
    'build/scripts/upload-media/index.js' => [
        'upload-media.js',
        'b45620f6ea043cc29ae46ff2c1a0044edffc309342799127aa257463cac9d548',
    ],
    'build/modules/vips/worker.min.js' => [
        'script-modules/vips/worker.min.js',
        '3b1e0297eb6be8625590c5ec003b519da0ca19d20cb131673e6951af8bc84d25',
    ],
];
foreach ( $assets as $source => [ $target, $expected ] ) {
    $bytes = $zip->getFromName( $source );
    if ( ! $bytes || hash( 'sha256', $bytes ) !== $expected ) {
        throw new RuntimeException( 'The Gutenberg PR build has changed. This demo needs an update.' );
    }
    if ( file_put_contents( '/wordpress/wp-includes/js/dist/' . $target, $bytes ) !== strlen( $bytes ) ) {
        throw new RuntimeException( 'Could not install the image editor.' );
    }
}
$zip->close();
unlink( '/tmp/gutenberg.zip' );
