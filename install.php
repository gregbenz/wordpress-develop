<?php
// Reconstruct the two nested JavaScript string literals used by the tested build.
// Each byte becomes a Latin-1 character, escaped first for JS, then for a template.
function encode_module( $filename, $sha256 ) {
    $bytes = file_get_contents( $filename );
    if ( hash( 'sha256', $bytes ) !== $sha256 ) {
        throw new RuntimeException( 'Unexpected wasm-vips module.' );
    }
    $table = [
        "\0" => '\0', "\x07" => '\x07', "\x08" => '\b', "\n" => '\n',
        "\v" => '\v', "\f" => '\f', "\r" => '\r', "\x1B" => '\x1B',
        '"' => '\\"', "\\" => "\\\\",
    ];
    for ( $i = 128; $i <= 255; ++$i ) {
        $table[ chr( $i ) ] = chr( 192 + ( $i >> 6 ) ) . chr( 128 + ( $i & 63 ) );
    }
    $table["\xA0"] = '\xA0';
    for ( $i = 0; $i <= 9; ++$i ) {
        $table[ "\0" . $i ] = '\x00' . $i;
    }
    return strtr( strtr( $bytes, $table ), [
        "\\" => "\\\\", '`' => '\`', '${' => '\${',
    ] );
}

$worker = strtr( file_get_contents( '/tmp/worker.js.in' ), [
    '@@VIPS@@' => encode_module( '/tmp/vips.wasm', 'a057b101e3f3796146fb7bcacb63903d3b42dc783d187deeaecdca2dfc9b4349' ),
    '@@HEIF@@' => encode_module( '/tmp/vips-heif.wasm', '4fec007c584a40b2960217a8ebd0242c470ecf34209d1e312b454ed1b3a52ad3' ),
] );
$upload = file_get_contents( '/tmp/upload-media.js' );
if ( hash( 'sha256', $worker ) !== '3b1e0297eb6be8625590c5ec003b519da0ca19d20cb131673e6951af8bc84d25'
    || hash( 'sha256', $upload ) !== 'b45620f6ea043cc29ae46ff2c1a0044edffc309342799127aa257463cac9d548' ) {
    throw new RuntimeException( 'Gutenberg scripts do not match the tested build.' );
}
$dist = '/wordpress/wp-includes/js/dist/';
if ( ! is_dir( $dist . "script-modules/vips" ) ) {
    mkdir( $dist . "script-modules/vips", 0755, true );
}
foreach ( [ 'upload-media.js' => $upload, 'script-modules/vips/worker.min.js' => $worker ] as $path => $data ) {
    if ( file_put_contents( $dist . $path, $data ) !== strlen( $data ) ) {
        throw new RuntimeException( 'Could not install the image editor.' );
    }
}
foreach ( [ 'worker.js.in', 'upload-media.js', 'vips.wasm', 'vips-heif.wasm' ] as $name ) {
    unlink( '/tmp/' . $name );
}
