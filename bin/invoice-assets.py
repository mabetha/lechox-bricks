"""Rebuild the bundled PDF assets with fonttools, brotli and Pillow."""
from pathlib import Path
import json
from fontTools.ttLib import TTFont
from fontTools.varLib.instancer import instantiateVariableFont
from PIL import Image

root = Path(__file__).resolve().parents[1]
dest = root / 'app/invoice-assets'
dest.mkdir(exist_ok=True)
font = TTFont(root / 'public/fonts/dm-sans-latin.woff2')
instantiateVariableFont(font, {'wght': 500}, inplace=True)
font.flavor = None
assert font['head'].unitsPerEm == 1000
font.save(dest / 'dm.ttf')
metrics = {chr(cp): [font.getGlyphID(name), font['hmtx'][name][0]] for cp,name in font.getBestCmap().items()}
(dest / 'metrics.json').write_text(json.dumps(metrics, separators=(',', ':')))
(dest / 'OFL.txt').write_bytes((root / 'public/fonts/OFL.txt').read_bytes())
logo = Image.open(root / 'public/img/logo.jpg').convert('RGBA')
logo.thumbnail((650,240))
rgb = Image.new('RGB',logo.size,'white')
rgb.paste(logo,mask=logo.getchannel('A'))
rgb.save(dest / 'logo.jpg',quality=93)
