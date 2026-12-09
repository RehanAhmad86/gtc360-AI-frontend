import re, base64

with open('portfolio_index.html', 'r', encoding='utf-8') as f:
    html = f.read()

m = re.search(r'data:image/([^;]+);base64,([^"]+)', html)
if m:
    mime = m.group(1)
    b64 = m.group(2)
    print("Found mime:", mime)
    print("b64 length:", len(b64))
    raw = base64.b64decode(b64)
    print("Decoded raw bytes length:", len(raw))
    print("Raw header prefix:", raw[:16])
    with open('test_photo.webp', 'wb') as img_f:
        img_f.write(raw)
    print("Saved test_photo.webp successfully!")
else:
    print("No data:image found!")
