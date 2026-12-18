# Generator logo Rajled (A, B, C): parts/logo/*.php i assets/img/logo/*.svg.
# Wymaga: pip install fonttools brotli; font Space Grotesk (OFL) z github.com/floriankarsten/space-grotesk
# (SPACE_GROTESK_DIR=.../fonts/ttf/). Uruchomienie: python3 tools/logo/build.py
import os
from fontTools.ttLib import TTFont
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.pens.boundsPen import BoundsPen
from fontTools.varLib.instancer import instantiateVariableFont

SG = os.environ.get('SPACE_GROTESK_DIR', 'space-grotesk/fonts/ttf/')
def vf(path, w): return instantiateVariableFont(TTFont(path), {"wght": w})
fonts = {
    'sg700': TTFont(SG + 'static/SpaceGrotesk-Bold.ttf'),
    'sg600': vf(SG + 'SpaceGrotesk[wght].ttf', 600),
    'in700': vf(os.path.join(os.path.dirname(__file__), '../../assets/fonts/inter-latin.woff2'), 700),
}
fmt = lambda v: ('%.1f' % v).rstrip('0').rstrip('.')

def word(font, text, tracking, size):
    """Ścieżki napisu w px przy danym rozmiarze fontu; zwraca (lista (char, d), szerokość, bbox)."""
    upm = font['head'].unitsPerEm; s = size / upm
    gs = font.getGlyphSet(); cmap = font.getBestCmap(); hm = font['hmtx']
    x = 0; out = []; bp = BoundsPen(gs)
    for ch in text:
        g = cmap[ord(ch)]
        t = (s, 0, 0, -s, x, 0)
        pen = SVGPathPen(gs, ntos=fmt); gs[g].draw(TransformPen(pen, t)); out.append((ch, pen.getCommands()))
        gs[g].draw(TransformPen(bp, t))
        x += hm[g][0] * s + tracking * size
    return out, x - tracking * size, bp.bounds

BULB = '<path d="M18 3a14 14 0 0 0-8.5 25.1c1.6 1.3 2.5 3 2.5 5V35h12v-1.9c0-2 .9-3.7 2.5-5A14 14 0 0 0 18 3z" fill="none" stroke="{t}" stroke-width="3" stroke-linejoin="round"/><path d="M12.5 39.5h11" stroke="{t}" stroke-width="3" stroke-linecap="round"/><path class="rl-logo__glow" d="M13 19.5l5 6.5 5-6.5" fill="none" stroke="{a}" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>'
R_MARK = '<rect width="44" height="44" rx="12" fill="#39d353"/><path d="M14 34V10h10.5a7.5 7.5 0 0 1 0 15H14M24 25l8.5 9" fill="none" stroke="#0b1a10" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>'

def svg(w, h, body, label=None, cls=None, vb_y=0):
    a = ' role="img" aria-label="%s"' % label if label else ' aria-hidden="true" focusable="false"'
    c = ' class="%s"' % cls if cls else ''
    return '<svg xmlns="http://www.w3.org/2000/svg"%s%s viewBox="0 %s %s %s" width="%s" height="%s">%s</svg>' % (c, a, fmt(vb_y), fmt(w), fmt(h), fmt(w), fmt(h), body)

def build(var_t, var_a, var_n):
    """Zwraca słownik wariant -> (svg body, w, h). var_t: kolor tekstu, var_a: akcent, var_n: kolor napisu neonu."""
    res = {}
    # A: żarówka 40x48 + odstęp 14 + RAJLED 32 px (Space Grotesk 700, tracking .04)
    chars, ww, (x0, y0, x1, y1) = word(fonts['sg700'], 'RAJLED', 0.04, 32)
    icon_h = 48; icon_w = 36 * icon_h / 44; gap = 14
    cap = 32 * 0.7; base = icon_h / 2 + cap / 2
    paths = ''.join('<path fill="%s" d="%s"/>' % (var_a if i >= 3 else var_t, d) for i, (c, d) in enumerate(chars))
    body = '<g transform="scale(%s)">%s</g><g transform="translate(%s %s)">%s</g>' % ('%.4f' % (icon_h / 44), BULB.format(t=var_t, a=var_a), fmt(icon_w + gap), fmt(base), paths)
    res['a'] = (body, icon_w + gap + ww, icon_h)
    # B: rajled 52 px (Space Grotesk 600) + dioda
    chars, ww, (x0, y0, x1, y1) = word(fonts['sg600'], 'rajled', 0.0, 52)
    r = 6; top = y0; bot = y1  # granice już w układzie SVG (oś Y w dół)
    pad = 2
    paths = ''.join('<path d="%s"/>' % d for c, d in chars)
    dot = '<circle class="rl-logo__dot" cx="%s" cy="%s" r="%s" fill="%s"/>' % (fmt(ww + 4 + r), fmt(-8 - r + 6), r, var_a)
    h = (bot - top) + 2 * pad
    body = '<g transform="translate(%s %s)"><g fill="%s" class="rl-logo__neon">%s</g>%s</g>' % (fmt(pad - x0), fmt(pad - top), var_n, paths, dot)
    res['b'] = (body, ww + 4 + 2 * r + 2 * pad - x0, h)
    # C: znak 48x48 + odstęp 14 + Rajled 32 px (Inter 700, tracking -.01)
    chars, ww, b = word(fonts['in700'], 'Rajled', -0.01, 32)
    s = 48; gap = 14; cap = 32 * 0.727; base = s / 2 + cap / 2
    paths = ''.join('<path fill="%s" d="%s"/>' % (var_t, d) for c, d in chars)
    body = '<g transform="scale(%s)">%s</g><g transform="translate(%s %s)">%s</g>' % ('%.4f' % (s / 44), R_MARK.format(a=var_a), fmt(s + gap), fmt(base), paths)
    res['c'] = (body, s + gap + ww, s)
    return res

root = os.path.normpath(os.path.join(os.path.dirname(__file__), '../..'))
os.makedirs(root + '/parts/logo', exist_ok=True); os.makedirs(root + '/assets/img/logo', exist_ok=True)

# 1) Wersje do motywu: kolory z CSS (zmienne zależne od trybu jasny/ciemny).
for k, (body, w, h) in build('var(--rl-logo-text)', 'var(--rl-logo-accent)', 'var(--rl-logo-neon)').items():
    php = "<?php\n/**\n * Logo wariant %s (wbudowane SVG; kolory z tokenów: --rl-logo-text, --rl-logo-accent, --rl-logo-neon).\n * Wygenerowane: tools/logo/build.py – nie edytować ręcznie.\n */\ndefined( 'ABSPATH' ) || exit;\n?>\n%s\n" % (k.upper(), svg(w, h, body, cls='rl-logo__svg rl-logo__svg--' + k))
    open('%s/parts/logo/%s.php' % (root, k), 'w').write(php)
    print(k, round(w, 1), round(h, 1))

# 2) Pliki samodzielne (faktury, e-maile, social media): jasne tło i ciemne tło.
for mode, t, a, n in [('jasne-tlo', '#111a15', '#1f9a3a', '#111a15'), ('ciemne-tlo', '#ffffff', '#39d353', '#c8ffd2')]:
    for k, (body, w, h) in build(t, a, n).items():
        open('%s/assets/img/logo/rajled-%s-%s.svg' % (root, k, mode), 'w').write(svg(w, h, body, label='Rajled') + '\n')

# 3) Ikony strony (favicon): kwadrat 64x64.
fav = {
    'a': '<rect width="64" height="64" rx="14" fill="#0f1411"/><g transform="translate(13.5 8) scale(1.05)">%s</g>' % BULB.format(t='#ffffff', a='#39d353').replace('stroke-width="3"', 'stroke-width="3.6"'),
    'b': None,
    'c': '<g transform="scale(%s)">%s</g>' % ('%.4f' % (64 / 44), R_MARK.format(a='#39d353')),
}
chars, ww, (x0, y0, x1, y1) = word(fonts['sg600'], 'r', 0, 52)
fav['b'] = '<rect width="64" height="64" rx="14" fill="#0f1411"/><g transform="translate(%s %s)" fill="#c8ffd2">%s</g><circle cx="44" cy="44" r="5" fill="#39d353"/>' % (fmt((64 - (x1 - x0)) / 2 - x0 - 5), fmt(32 - (y0 + y1) / 2), ''.join('<path d="%s"/>' % d for c, d in chars))
for k, body in fav.items():
    open('%s/assets/img/logo/ikona-%s.svg' % (root, k), 'w').write(svg(64, 64, body) + '\n')
