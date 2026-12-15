"""Build both Playground ZIPs. Pass the reviewed Core checkout as the first argument."""
import json
import sys
import zipfile
from pathlib import Path

core = Path(sys.argv[1]) / 'src'
artifact = 'https://playground.wordpress.net/plugin-proxy.php?org=WordPress&repo=gutenberg&workflow=Build%20Gutenberg%20Plugin%20Zip&artifact=gutenberg.zip&pr=82362'
files = {
    'wp-admin/js/media-upload-pipeline.js': core / 'js/_enqueues/admin/media-upload-pipeline.js',
    'wp-admin/js/image-edit.js': core / 'js/_enqueues/lib/image-edit.js',
    'wp-content/mu-plugins/review-67044.php': Path('review.php'),
}
for name in [
    'wp-admin/includes/ajax-actions.php',
    'wp-admin/includes/image-edit.php',
    'wp-admin/includes/meta-boxes.php',
    'wp-includes/default-filters.php',
    'wp-includes/media.php',
    'wp-includes/rest-api/endpoints/class-wp-rest-attachments-controller.php',
]:
    files[name] = core / name

for mode in ('off', 'on'):
    steps = [
        {'step': 'defineWpConfigConsts', 'consts': {
            'SCRIPT_DEBUG': True, 'IMAGE_EDIT_OVERWRITE': mode == 'on', 'DISABLE_WP_CRON': True,
        }},
        {'step': 'writeFile', 'path': '/tmp/gutenberg.zip', 'data': {'resource': 'url', 'url': artifact}},
        {'step': 'runPHP', 'code': Path('install.php').read_text()},
        {'step': 'mkdir', 'path': '/wordpress/wp-admin/js'},
        {'step': 'mkdir', 'path': '/wordpress/wp-content/mu-plugins'},
    ]
    blueprint = {
        'preferredVersions': {'php': '8.3', 'wp': '7.2'},
        'landingPage': '/wp-admin/upload.php?page=review-67044',
        'login': True,
        'steps': steps,
    }
    with zipfile.ZipFile('67044-' + mode + '.zip', 'w') as z:
        def put(name, data):
            z.writestr(zipfile.ZipInfo(name), data, compress_type=zipfile.ZIP_DEFLATED)
        put('license.txt', Path('license.txt').read_bytes())
        for dest, source in files.items():
            key = 'files/' + source.name
            put(key, source.read_bytes())
            steps.append({'step': 'writeFile', 'path': '/wordpress/' + dest,
                          'data': {'resource': 'bundled', 'path': key}})
        steps.append({'step': 'runPHP', 'code': "<?php require_once '/wordpress/wp-load.php'; update_option('show_avatars', 0);"})
        put('blueprint.json', json.dumps(blueprint, indent=2))
