#!/usr/bin/env python3
"""Add the IPTC "Digital Source Type: trained algorithmic media" label (XMP) to JPEG and WebP files
in place, without re-encoding the image. Google Merchant Center requires this label on AI-generated
product images. Usage: ai_label.py FILE [FILE ...]"""
import struct, sys

SRC = 'http://cv.iptc.org/newscodes/digitalsourcetype/trainedAlgorithmicMedia'
XMP = ('<?xpacket begin="﻿" id="W5M0MpCehiHzreSzNTczkc9d"?>'
       '<x:xmpmeta xmlns:x="adobe:ns:meta/"><rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#">'
       '<rdf:Description rdf:about="" xmlns:Iptc4xmpExt="http://iptc.org/std/Iptc4xmpExt/2008-02-29/">'
       '<Iptc4xmpExt:DigitalSourceType>' + SRC + '</Iptc4xmpExt:DigitalSourceType>'
       '</rdf:Description></rdf:RDF></x:xmpmeta><?xpacket end="w"?>').encode('utf-8')
JPEG_XMP_NS = b'http://ns.adobe.com/xap/1.0/\x00'


def jpeg(data: bytes) -> bytes:
    assert data[:2] == b'\xff\xd8', 'not a JPEG'
    pos, insert_at = 2, 2
    while pos + 4 <= len(data) and data[pos] == 0xFF:
        marker = data[pos + 1]
        if marker in (0xDA, 0xD9):  # start of scan / end of image
            break
        size = struct.unpack('>H', data[pos + 2:pos + 4])[0]
        seg = data[pos + 4:pos + 2 + size]
        if marker == 0xE1 and seg.startswith(JPEG_XMP_NS):  # existing XMP: replace it
            payload = JPEG_XMP_NS + XMP
            return data[:pos] + b'\xff\xe1' + struct.pack('>H', len(payload) + 2) + payload + data[pos + 2 + size:]
        if marker in (0xE0, 0xE1):  # keep JFIF/EXIF first
            insert_at = pos + 2 + size
        pos += 2 + size
    payload = JPEG_XMP_NS + XMP
    return data[:insert_at] + b'\xff\xe1' + struct.pack('>H', len(payload) + 2) + payload + data[insert_at:]


def webp_chunks(data: bytes):
    assert data[:4] == b'RIFF' and data[8:12] == b'WEBP', 'not a WebP'
    pos, out = 12, []
    while pos + 8 <= len(data):
        fourcc, size = data[pos:pos + 4], struct.unpack('<I', data[pos + 4:pos + 8])[0]
        out.append((fourcc, data[pos + 8:pos + 8 + size]))
        pos += 8 + size + (size & 1)
    return out


def webp_size(chunks):
    for fourcc, body in chunks:
        if fourcc == b'VP8 ':
            w, h = struct.unpack('<HH', body[6:10])
            return w & 0x3FFF, h & 0x3FFF
        if fourcc == b'VP8L':
            b = int.from_bytes(body[1:5], 'little')
            return (b & 0x3FFF) + 1, ((b >> 14) & 0x3FFF) + 1
    raise ValueError('no image data')


def webp(data: bytes) -> bytes:
    chunks = [c for c in webp_chunks(data) if c[0] != b'XMP ']
    if chunks[0][0] == b'VP8X':
        flags = bytearray(chunks[0][1]); flags[0] |= 0x04  # XMP present
        chunks[0] = (b'VP8X', bytes(flags))
    else:
        w, h = webp_size(chunks)
        flags = 0x04 | (0x10 if any(c[0] in (b'ALPH', b'VP8L') for c in chunks) else 0)  # XMP (+ alpha)
        vp8x = bytes([flags, 0, 0, 0]) + (w - 1).to_bytes(3, 'little') + (h - 1).to_bytes(3, 'little')
        chunks.insert(0, (b'VP8X', vp8x))
    chunks.append((b'XMP ', XMP))
    body = b''.join(f + struct.pack('<I', len(b)) + b + (b'\x00' if len(b) & 1 else b'') for f, b in chunks)
    return b'RIFF' + struct.pack('<I', len(body) + 4) + b'WEBP' + body


for path in sys.argv[1:]:
    raw = open(path, 'rb').read()
    new = jpeg(raw) if path.lower().endswith(('.jpg', '.jpeg')) else webp(raw)
    open(path, 'wb').write(new)
    print(f'labelled {path} (+{len(new) - len(raw)} bytes)')
