"""Refresh the two pinned scripts from the original Gutenberg CI ZIP."""
import hashlib
import sys
import zipfile
from pathlib import Path

with zipfile.ZipFile(sys.argv[1]) as archive:
    upload = archive.read('build/scripts/upload-media/index.js')
    worker = archive.read('build/modules/vips/worker.min.js')

if hashlib.sha256(upload).hexdigest() != 'b45620f6ea043cc29ae46ff2c1a0044edffc309342799127aa257463cac9d548':
    raise ValueError('Unexpected upload script')
if hashlib.sha256(worker).hexdigest() != '3b1e0297eb6be8625590c5ec003b519da0ca19d20cb131673e6951af8bc84d25':
    raise ValueError('Unexpected worker')

# Keep the JavaScript, excluding the two native binaries.
for marker in (b'@@VIPS@@', b'@@HEIF@@'):
    start = worker.index(b'\\\\0asm')
    end = worker.index(b'";\n', start)
    worker = worker[:start] + marker + worker[end:]

Path('assets/upload-media.js').write_bytes(upload)
Path('assets/worker.js.in').write_bytes(worker)
