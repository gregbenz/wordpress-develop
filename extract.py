"""Refresh the scripts from the pinned Gutenberg CI artifact directory or ZIP."""
import hashlib
import sys
import zipfile
from pathlib import Path

root = Path(__file__).resolve().parent
artifact = Path(sys.argv[1])
if artifact.is_dir():
    upload = (artifact / 'build/scripts/upload-media/index.js').read_bytes()
    worker = (artifact / 'build/modules/vips/worker.min.js').read_bytes()
else:
    with zipfile.ZipFile(artifact) as archive:
        upload = archive.read('build/scripts/upload-media/index.js')
        worker = archive.read('build/modules/vips/worker.min.js')

if hashlib.sha256(upload).hexdigest() != 'db7ccbc507dff8f8b294f5e73220bf17cef9c86649b2a2743902c12603a9eeaa':
    raise ValueError('Unexpected upload script')
if hashlib.sha256(worker).hexdigest() != '985089a4702292fa27b84f308927b105f8ca705de171a390767b2e4269f5751c':
    raise ValueError('Unexpected worker')

# Keep the JavaScript, excluding the two native binaries.
for marker in (b'@@VIPS@@', b'@@HEIF@@'):
    start = worker.index(b'\\\\0asm')
    end = worker.index(b'";\n', start)
    worker = worker[:start] + marker + worker[end:]

(root / 'assets/upload-media.js').write_bytes(upload)
(root / 'assets/worker.js.in').write_bytes(worker)
