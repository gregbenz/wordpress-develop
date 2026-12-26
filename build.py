"""Build both Playground ZIPs. Pass the reviewed Core checkout as the first argument."""
import json
import hashlib
import sys
import zipfile
from pathlib import Path

root = Path(__file__).resolve().parent
core = Path(sys.argv[1]).resolve() / 'src'
cdn = 'https://cdn.jsdelivr.net/npm/wasm-vips@0.0.20/lib/'
files = {
    'wp-admin/js/media-upload-pipeline.js': core / 'js/_enqueues/admin/media-upload-pipeline.js',
    'wp-admin/js/image-edit.js': core / 'js/_enqueues/lib/image-edit.js',
    'wp-content/mu-plugins/review-67044.php': root / 'review.php',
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
    ]
    for name in ['vips.wasm', 'vips-heif.wasm']:
        steps.append({'step': 'writeFile', 'path': '/tmp/' + name,
                      'data': {'resource': 'url', 'url': cdn + name}})
    for name in ['worker.js.in', 'upload-media.js']:
        steps.append({'step': 'writeFile', 'path': '/tmp/' + name,
                      'data': {'resource': 'bundled', 'path': 'assets/' + name}})
    steps.extend([
        {'step': 'runPHP', 'code': (root / 'install.php').read_text()},
        {'step': 'mkdir', 'path': '/wordpress/wp-admin/js'},
        {'step': 'mkdir', 'path': '/wordpress/wp-content/mu-plugins'},
    ])
    blueprint = {
        'preferredVersions': {'php': '8.3', 'wp': '7.2'},
        'landingPage': '/wp-admin/upload.php?page=review-67044',
        'login': True,
        'steps': steps,
    }
    with zipfile.ZipFile(root / ('67044-' + mode + '.zip'), 'w') as z:
        def put(name, data):
            z.writestr(zipfile.ZipInfo(name), data, compress_type=zipfile.ZIP_DEFLATED)
        put('license.txt', (root / 'license.txt').read_bytes())
        for name in ['README.md', 'build.py', 'extract.py', 'install.php', 'review.php']:
            put(name, (root / name).read_bytes())
        for folder in ['licenses', 'assets']:
            for item in sorted((root / folder).iterdir()):
                if item.is_file() and not item.name.startswith('.'):
                    put(item.relative_to(root).as_posix(), item.read_bytes())
        manifest = {}
        for dest, source in files.items():
            key = 'files/' + source.name
            data = source.read_bytes()
            manifest[dest] = hashlib.sha256(data).hexdigest()
            put(key, data)
            steps.append({'step': 'writeFile', 'path': '/wordpress/' + dest,
                          'data': {'resource': 'bundled', 'path': key}})
        steps.append({'step': 'runPHP', 'code': "<?php require_once '/wordpress/wp-load.php'; update_option('show_avatars', 0);"})
        put('runtime-sha256.json', json.dumps(manifest, indent=2))
        put('blueprint.json', json.dumps(blueprint, indent=2))
