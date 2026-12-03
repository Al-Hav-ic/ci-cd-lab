import pymupdf
import os

pdf = r"D:\PhPLabs\lab9\_captures\lab9-preview.pdf"
out = r"D:\PhPLabs\lab9\_captures\preview"
os.makedirs(out, exist_ok=True)
doc = pymupdf.open(pdf)
print("pages", doc.page_count)
for n in [0, 1, 2, 3, 4, 5, 8, 12, 16, 20, 25, 30, 35, 38]:
    if n >= doc.page_count:
        continue
    page = doc[n]
    pix = page.get_pixmap(dpi=110)
    path = os.path.join(out, f"page-{n+1:02d}.png")
    pix.save(path)
    print(path, pix.width, pix.height)
doc.close()
