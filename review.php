<?php
// Diagnostics for the disposable review site only.
defined('ABSPATH') || exit;
add_filter('image_edit_thumbnails_separately', '__return_true');
function review_67044_files() {
    $rows = [];
    foreach (get_option('review_67044_ids', []) as $label => $id) {
        $full = get_attached_file($id);
        $meta = wp_get_attachment_metadata($id);
        $files = ['full' => $full];
        foreach ($meta['sizes'] ?? [] as $name => $size) {
            $files[$name] = path_join(dirname($full), $size['file']);
        }
        foreach ($files as $name => $path) {
            if (!is_readable($path)) {
                $rows[$label][$name] = ['Missing', '', ''];
                continue;
            }
            $bytes = file_get_contents($path);
            $marker = "urn:iso:std:iso:ts:21496:-1";
            $map = substr_count($bytes, $marker) >= 2 && str_contains($bytes, "MPF\0");
            $rows[$label][$name] = [basename($path), $map ? 'Detected' : 'Absent', hash('sha256', $bytes)];
        }
    }
    return $rows;
}
function review_67044_import() {
    check_admin_referer('review_67044_import');
    $input = $_FILES['fixture'] ?? [];
    $source = $input['tmp_name'] ?? '';
    if (($input['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($source)) {
        return 'Choose a JPEG within the upload limit.';
    }
    $info = wp_getimagesize($source);
    if (!$info || $info[2] !== IMAGETYPE_JPEG || max($info[0], $info[1]) > 2560) {
        return 'Choose a JPEG up to 2560 pixels on each side.';
    }
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $ids = [];
    foreach (['grid', 'single', 'plain'] as $name) {
        $file = wp_tempnam($name.'.jpg');
        if ($name === 'plain') {
            $image = imagecreatefromjpeg($source);
            $ok = $image && imagejpeg($image, $file, 95);
        } else {
            $ok = copy($source, $file);
        }
        $id = $ok ? media_handle_sideload(['name'=>$name.'.jpg','tmp_name'=>$file], 0) : 0;
        if (!$id || is_wp_error($id)) {
            if (is_file($file)) wp_delete_file($file);
            foreach ($ids as $created) wp_delete_attachment($created, true);
            return 'Could not prepare the test images. Please try another JPEG.';
        }
        $ids[$name] = $id;
    }
    update_option('review_67044_ids', $ids);
    update_option('review_67044_initial', review_67044_files());
    return '';
}
add_action('admin_menu', static function () {
    add_media_page('Check edits', 'Check edits', 'manage_options', 'review-67044', static function () {
        if (!current_user_can('manage_options')) return;
        $error = '';
        if (!get_option('review_67044_ids') && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $error = review_67044_import();
        }
        $initial = get_option('review_67044_initial', []);
        $ids = get_option('review_67044_ids');
        echo '<div class="wrap"><h1>Check Media Library edits</h1><p>Core #67044 with Gutenberg #82362. Overwrite is <b>'.(IMAGE_EDIT_OVERWRITE ? 'on' : 'off').'</b>.</p>';
        if (!$ids) {
            echo '<p>Use desktop Chrome. Choose a test JPEG from your computer. To try HDR, download and unzip the sample from <a target="_blank" rel="noopener noreferrer" href="https://github.com/WordPress/gutenberg/issues/82295">Gutenberg #82295</a>.</p>';
            echo '<p>Use a non-sensitive test image up to 2560 pixels on each side. This demo makes three copies in Playground. The copies can include embedded metadata.</p>';
            if ($error) echo '<p role="alert">'.esc_html($error).'</p>';
            echo '<form method="post" enctype="multipart/form-data">';
            wp_nonce_field('review_67044_import');
            echo '<input type="file" name="fixture" aria-label="Test JPEG" accept="image/jpeg" required>';
            submit_button('Prepare test images');
            echo '</form></div>';
            return;
        }
        echo '<p>Choose Grid or Single below, click <b>Edit Image</b>, rotate it and save. Return to <b>Media → Check edits</b> to see which files changed. Click a filename to inspect that size. Try a thumbnail crop, then Restore Original Image.</p>';
        echo '<p>Look for “Browser editor” above the preview. If you see “Server fallback”, try desktop Chrome. Grid and Single start with the same JPEG. Plain is an SDR control. Initial sub-sizes are server-generated and may lack HDR. Detection checks ISO and MPF markers only. It cannot confirm visual quality or alignment.</p>';
        foreach (review_67044_files() as $label => $rows) {
            $id = $ids[$label];
            $url = $label === 'grid' ? "upload.php?item=$id" : "post.php?post=$id&action=edit";
            echo '<h2><a href="'.esc_url(admin_url($url)).'">'.esc_html(ucfirst($label)).'</a> · Attachment '.(int)$id.'</h2>';
            $same = count($rows) === count($initial[$label]) && $rows == $initial[$label];
            echo '<p>'.($same ? 'All filenames and bytes match the starting files.' : 'The file set has changed.').'</p>';
            echo '<table class="widefat striped"><thead><tr><th>Size</th><th>File</th><th>Gain map markers</th><th>Compared with start</th></tr></thead><tbody>';
            $base = trailingslashit(dirname(wp_get_attachment_url($id)));
            foreach ($rows as $name => $row) {
                $file = esc_html($row[0]);
                if ($row[2] !== '') {
                    // A second overwrite can change the bytes at the same URL.
                    $url = add_query_arg('ver', substr($row[2], 0, 16), $base.rawurlencode($row[0]));
                    $file = '<a target="_blank" rel="noopener noreferrer" href="'.esc_url($url).'">'.$file.'</a>';
                }
                $status = ($initial[$label][$name] ?? null) === $row ? 'Unchanged' : 'Changed';
                echo '<tr><td>'.esc_html($name).'</td><td>'.$file.'</td><td>'.esc_html($row[1]).'</td><td>'.$status.'</td></tr>';
            }
            echo '</tbody></table>';
        }
        echo '</div>';
    });
});
add_action('admin_footer', static function () {
    if (!current_user_can('manage_options')) return;
    ?>
    <script>
    new MutationObserver(() => {
        document.querySelectorAll('.imgedit-crop-wrap:not([data-checked])').forEach(panel => {
            panel.dataset.checked = '1';
            const note = document.createElement('p');
            note.textContent = panel.dataset.source ? 'Playground · Browser editor' : 'Playground · Server fallback';
            panel.before(note);
        });
    }).observe(document.body, {childList:true, subtree:true});
    </script>
    <?php
});
