"""Generates the educational SVG illustrations used on the landing page.
Run: python3 tools/make_svgs.py  (writes into public_html/assets/img/)"""
import math
import os

OUT = os.path.join(os.path.dirname(__file__), '..', 'public_html', 'assets', 'img')

NAVY = '#0b2a5b'
BLUE = '#1565c0'

BONE_DEFS = '''
<linearGradient id="bone" x1="0" y1="0" x2="1" y2="0">
  <stop offset="0" stop-color="#e7dcc3"/><stop offset=".35" stop-color="#fbf6ea"/>
  <stop offset=".7" stop-color="#f3ead6"/><stop offset="1" stop-color="#d9caa8"/>
</linearGradient>
<pattern id="spongy" width="14" height="14" patternUnits="userSpaceOnUse">
  <circle cx="4" cy="4" r="1.6" fill="#d8c9a6" opacity=".55"/><circle cx="11" cy="9" r="1.1" fill="#d8c9a6" opacity=".45"/>
</pattern>
<linearGradient id="cart" x1="0" y1="0" x2="0" y2="1">
  <stop offset="0" stop-color="#bfe3ff"/><stop offset=".5" stop-color="#7cc2f2"/><stop offset="1" stop-color="#4b9fe0"/>
</linearGradient>
<linearGradient id="lig" x1="0" y1="0" x2="1" y2="0">
  <stop offset="0" stop-color="#e9eef3"/><stop offset=".5" stop-color="#ffffff"/><stop offset="1" stop-color="#cfd8e2"/>
</linearGradient>
<pattern id="fibre" width="8" height="8" patternUnits="userSpaceOnUse" patternTransform="rotate(80)">
  <line x1="0" y1="0" x2="0" y2="8" stroke="#b9c5d3" stroke-width="1.2" opacity=".7"/>
</pattern>
<linearGradient id="muscle" x1="0" y1="0" x2="1" y2="1">
  <stop offset="0" stop-color="#f08a84"/><stop offset="1" stop-color="#b9354a"/>
</linearGradient>
<pattern id="striae" width="9" height="9" patternUnits="userSpaceOnUse" patternTransform="rotate(70)">
  <line x1="0" y1="0" x2="0" y2="9" stroke="#fff" stroke-width="1" opacity=".35"/>
</pattern>
<radialGradient id="fluid" cx=".5" cy=".5" r=".5">
  <stop offset="0" stop-color="#7fe7ff" stop-opacity=".85"/><stop offset="1" stop-color="#7fe7ff" stop-opacity="0"/>
</radialGradient>
<radialGradient id="hurt" cx=".5" cy=".5" r=".5">
  <stop offset="0" stop-color="#ff5a1f" stop-opacity=".85"/><stop offset=".45" stop-color="#ff8a3d" stop-opacity=".45"/>
  <stop offset="1" stop-color="#ff8a3d" stop-opacity="0"/>
</radialGradient>
<radialGradient id="halo" cx=".5" cy=".45" r=".55">
  <stop offset="0" stop-color="#e8f4ff"/><stop offset="1" stop-color="#ffffff" stop-opacity="0"/>
</radialGradient>
<filter id="soft" x="-20%" y="-20%" width="140%" height="140%"><feGaussianBlur stdDeviation="6"/></filter>
<filter id="shadow" x="-20%" y="-20%" width="140%" height="140%">
  <feDropShadow dx="0" dy="6" stdDeviation="8" flood-color="#0b2a5b" flood-opacity=".18"/>
</filter>
'''


def svg(w, h, body, defs='', title=''):
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} {h}" role="img" aria-label="{title}">'
            f'<defs>{BONE_DEFS}{defs}</defs>{body}</svg>')


def marker(n, mx, my, tx, ty):
    return (f'<path d="M{tx},{ty} L{mx},{my}" stroke="{NAVY}" stroke-width="2.5" stroke-dasharray="2 5" stroke-linecap="round"/>'
            f'<circle cx="{tx}" cy="{ty}" r="6" fill="#fff" stroke="{NAVY}" stroke-width="3"/>'
            f'<circle cx="{mx}" cy="{my}" r="24" fill="{NAVY}" filter="url(#shadow)"/>'
            f'<text x="{mx}" y="{my + 9}" text-anchor="middle" font-family="Arial, sans-serif" font-weight="700" font-size="26" fill="#fff">{n}</text>')


def write(name, content):
    with open(os.path.join(OUT, name), 'w', encoding='utf-8') as f:
        f.write(content)
    print('wrote', name, len(content))


# ---------------------------------------------------------------- knee anatomy (front view)
def knee_anatomy():
    b = []
    b.append('<rect width="600" height="740" fill="#fff"/><circle cx="300" cy="380" r="330" fill="url(#halo)"/>')
    # muscles (behind bones)
    b.append('<g opacity=".55">'
             '<path d="M262,30 C190,90 110,190 128,280 C138,330 186,340 214,306 C240,262 258,170 262,30 Z" fill="url(#muscle)"/>'
             '<path d="M262,30 C190,90 110,190 128,280 C138,330 186,340 214,306 C240,262 258,170 262,30 Z" fill="url(#striae)"/>'
             '<path d="M338,30 C410,100 488,200 474,290 C466,330 424,338 396,306 C366,262 342,170 338,30 Z" fill="url(#muscle)"/>'
             '<path d="M338,30 C410,100 488,200 474,290 C466,330 424,338 396,306 C366,262 342,170 338,30 Z" fill="url(#striae)"/>'
             '<path d="M232,470 C170,520 150,630 196,740 L262,740 C252,640 250,560 232,470 Z" fill="url(#muscle)"/>'
             '<path d="M232,470 C170,520 150,630 196,740 L262,740 C252,640 250,560 232,470 Z" fill="url(#striae)"/>'
             '<path d="M368,470 C430,520 450,630 404,740 L338,740 C348,640 350,560 368,470 Z" fill="url(#muscle)"/>'
             '<path d="M368,470 C430,520 450,630 404,740 L338,740 C348,640 350,560 368,470 Z" fill="url(#striae)"/>'
             '</g>')
    # joint capsule + synovial fluid
    b.append('<path d="M150,300 C150,270 450,270 452,300 L462,470 C462,500 140,500 140,470 Z" fill="#8fe3ff" opacity=".18" stroke="#3cc4ef" stroke-width="3" stroke-dasharray="8 7"/>')
    b.append('<ellipse cx="300" cy="408" rx="150" ry="26" fill="url(#fluid)"/>')
    # fibula (behind tibia)
    b.append('<path d="M414,468 C432,458 450,468 448,488 C446,502 436,508 434,522 L428,740 L406,740 L412,522 C402,506 400,480 414,468 Z" fill="url(#bone)" stroke="#bfae88" stroke-width="2"/>')
    # femur
    femur = ('M262,0 L338,0 C340,120 344,200 360,250 C380,285 422,298 434,330 C446,364 428,394 398,396 '
             'C376,398 360,386 348,374 C338,362 328,352 300,346 C272,352 262,362 252,374 C240,386 224,398 202,396 '
             'C172,394 154,364 166,330 C178,298 220,285 240,250 C256,200 260,120 262,0 Z')
    b.append(f'<path d="{femur}" fill="url(#bone)" stroke="#bfae88" stroke-width="2"/><path d="{femur}" fill="url(#spongy)" opacity=".6"/>')
    b.append('<path d="M286,40 C284,140 282,210 290,250" stroke="#fff" stroke-width="10" stroke-linecap="round" opacity=".55" fill="none"/>')
    # tibia
    tibia = ('M170,422 C170,412 190,410 210,412 L290,416 C296,408 304,408 310,416 L390,412 C410,410 430,412 430,422 '
             'C432,442 420,460 396,478 C372,495 360,522 356,562 L350,740 L252,740 L246,562 C242,522 228,495 204,478 C180,460 168,442 170,422 Z')
    b.append(f'<path d="{tibia}" fill="url(#bone)" stroke="#bfae88" stroke-width="2"/><path d="{tibia}" fill="url(#spongy)" opacity=".6"/>')
    # cartilage caps
    b.append('<g fill="none" stroke="url(#cart)" stroke-linecap="round">'
             '<path d="M436,336 C444,372 422,398 398,398 C378,398 362,388 350,378" stroke-width="14"/>'
             '<path d="M164,336 C156,372 178,398 202,398 C222,398 238,388 250,378" stroke-width="14"/>'
             '<path d="M178,418 C204,410 268,414 290,418" stroke-width="11"/>'
             '<path d="M310,418 C332,414 396,410 422,418" stroke-width="11"/></g>')
    b.append('<path d="M424,352 C428,374 414,390 398,391" stroke="#fff" stroke-width="3" fill="none" opacity=".8" stroke-linecap="round"/>'
             '<path d="M176,352 C172,374 186,390 202,391" stroke="#fff" stroke-width="3" fill="none" opacity=".8" stroke-linecap="round"/>')
    # menisci
    b.append('<path d="M164,412 C172,398 200,396 230,402 L240,410 C210,410 186,413 166,420 Z" fill="#eef3f8" stroke="#a9b8c9" stroke-width="2"/>'
             '<path d="M436,412 C428,398 400,396 370,402 L360,410 C390,410 414,413 434,420 Z" fill="#eef3f8" stroke="#a9b8c9" stroke-width="2"/>')
    # ligaments: collateral and cruciate
    for d in ['M168,290 C182,284 194,290 194,302 L212,520 C206,530 190,530 186,520 Z',
              'M420,292 C428,284 442,290 442,300 L446,476 C442,486 428,486 426,476 Z',
              'M326,350 L342,356 L296,420 L278,414 Z',
              'M272,352 L290,348 L326,420 L308,424 Z']:
        b.append(f'<path d="{d}" fill="url(#lig)" stroke="#9fb0c2" stroke-width="1.5"/><path d="{d}" fill="url(#fibre)"/>')
    # numbered markers (legend is real HTML text on the page)
    b.append(marker(1, 540, 330, 430, 384))    # cartilage
    b.append(marker(2, 540, 150, 338, 150))    # bone
    b.append(marker(3, 60, 520, 200, 480))     # ligament
    b.append(marker(4, 60, 200, 160, 230))     # muscle
    b.append(marker(5, 540, 500, 420, 430))    # synovial fluid
    write('knee-anatomy.svg', svg(600, 740, ''.join(b), title='Knee anatomy'))


# ---------------------------------------------------------------- cartilage healthy / worn
def cartilage(worn):
    b = ['<rect width="600" height="560" fill="#fff"/>']
    if worn:
        b.append('<circle cx="300" cy="300" r="250" fill="url(#halo)"/>')
    else:
        b.append('<circle cx="300" cy="300" r="250" fill="url(#halo)"/>')
    fem = 'M60,0 L540,0 L540,150 C540,250 430,290 300,290 C170,290 60,250 60,150 Z'
    gap_y = 330 if not worn else 312
    tib = f'M40,560 L40,{gap_y + 40} C120,{gap_y + 22} 200,{gap_y + 20} 300,{gap_y + 22} C400,{gap_y + 20} 480,{gap_y + 22} 560,{gap_y + 40} L560,560 Z'
    # fluid
    if not worn:
        b.append(f'<ellipse cx="300" cy="{gap_y + 8}" rx="250" ry="34" fill="url(#fluid)"/>')
    else:
        b.append(f'<ellipse cx="300" cy="{gap_y + 6}" rx="150" ry="16" fill="url(#fluid)" opacity=".5"/>')
        b.append(f'<ellipse cx="300" cy="{gap_y + 4}" rx="190" ry="70" fill="url(#hurt)"/>')
    b.append(f'<path d="{fem}" fill="url(#bone)" stroke="#bfae88" stroke-width="2"/><path d="{fem}" fill="url(#spongy)"/>')
    b.append(f'<path d="{tib}" fill="url(#bone)" stroke="#bfae88" stroke-width="2"/><path d="{tib}" fill="url(#spongy)"/>')
    top_curve = 'M58,150 C58,252 170,294 300,294 C430,294 542,252 542,150'
    bot_curve = f'M40,{gap_y + 40} C120,{gap_y + 22} 200,{gap_y + 20} 300,{gap_y + 22} C400,{gap_y + 20} 480,{gap_y + 22} 560,{gap_y + 40}'
    if not worn:
        b.append(f'<path d="{top_curve}" fill="none" stroke="url(#cart)" stroke-width="30" stroke-linecap="round"/>')
        b.append(f'<path d="{bot_curve}" fill="none" stroke="url(#cart)" stroke-width="26" stroke-linecap="round"/>')
        b.append('<path d="M120,236 C170,270 240,284 300,286" stroke="#fff" stroke-width="5" fill="none" opacity=".75" stroke-linecap="round"/>')
        b.append(f'<path d="M120,{gap_y + 30} C200,{gap_y + 16} 260,{gap_y + 15} 330,{gap_y + 16}" stroke="#fff" stroke-width="4" fill="none" opacity=".7" stroke-linecap="round"/>')
        for x, y, r in [(170, gap_y + 6, 5), (240, gap_y + 10, 4), (380, gap_y + 8, 6), (450, gap_y + 4, 4), (320, gap_y + 12, 3)]:
            b.append(f'<circle cx="{x}" cy="{y}" r="{r}" fill="#fff" opacity=".8"/>')
    else:
        b.append(f'<path d="{top_curve}" fill="none" stroke="url(#cart)" stroke-width="11" stroke-dasharray="70 16 40 22 90 14 30 26 60 18" stroke-linecap="round" opacity=".9"/>')
        b.append(f'<path d="{bot_curve}" fill="none" stroke="url(#cart)" stroke-width="9" stroke-dasharray="50 20 80 14 30 30 70 18" stroke-linecap="round" opacity=".9"/>')
        # cracks & exposed bone, spurs
        for d in ['M200,284 l8,-16 l-6,-10 l9,-14', 'M330,292 l-6,-14 l8,-9 l-4,-15', 'M430,268 l6,-15 l-8,-8',
                  f'M250,{gap_y + 22} l6,14 l-5,10', f'M380,{gap_y + 21} l-7,13 l6,11']:
            b.append(f'<path d="{d}" stroke="#8a6f45" stroke-width="2.5" fill="none" stroke-linecap="round"/>')
        b.append(f'<path d="M64,190 C50,200 46,214 58,222" fill="#efe4cc" stroke="#bfae88" stroke-width="2"/>')
        b.append(f'<path d="M536,190 C552,198 556,214 542,224" fill="#efe4cc" stroke="#bfae88" stroke-width="2"/>')
        for x, y in [(160, gap_y + 4), (285, gap_y + 2), (410, gap_y + 6)]:
            b.append(f'<path d="M{x},{y} l10,-4 l6,6 l-8,5 Z" fill="#7cc2f2" opacity=".85"/>')
    write('cartilage-worn.svg' if worn else 'cartilage-healthy.svg',
          svg(600, 560, ''.join(b), title='Worn cartilage' if worn else 'Healthy cartilage'))


# ---------------------------------------------------------------- body map (back view)
def body_map():
    skin = '#bfe0fa'
    b = ['<rect width="420" height="860" fill="#fff"/><ellipse cx="210" cy="840" rx="120" ry="12" fill="#0b2a5b" opacity=".08"/>']
    b.append(f'<g fill="{skin}" stroke="#8cc3ee" stroke-width="2" opacity=".95">'
             '<ellipse cx="210" cy="72" rx="44" ry="52"/>'
             '<path d="M190,118 L230,118 L234,146 L186,146 Z"/>'
             '<path d="M124,156 C146,142 178,138 210,138 C242,138 274,142 296,156 C318,168 322,200 316,240 L302,340 C300,368 304,388 312,412 L108,412 C116,388 120,368 118,340 L104,240 C98,200 102,168 124,156 Z"/>'
             '</g>')
    b.append(f'<g stroke="{skin}" stroke-linecap="round" fill="none">'
             '<path d="M118,170 C96,190 88,230 86,280 L80,370 L76,440" stroke-width="38"/>'
             '<path d="M302,170 C324,190 332,230 334,280 L340,370 L344,440" stroke-width="38"/>'
             '<path d="M168,420 L162,610 L168,800" stroke-width="62"/>'
             '<path d="M252,420 L258,610 L252,800" stroke-width="62"/></g>')
    b.append('<g stroke="#8cc3ee" stroke-width="2" fill="none" opacity=".7">'
             '<path d="M210,404 L210,430"/></g>')
    # skeleton
    bone = '#fbf6ea'
    b.append('<g>')
    for i, y in enumerate(range(150, 392, 17)):
        w = 16 + (i * 0.9)
        b.append(f'<rect x="{210 - w / 2:.1f}" y="{y}" width="{w:.1f}" height="12" rx="5" fill="{bone}" stroke="#c8b78f" stroke-width="1.5"/>')
    b.append(f'<path d="M150,396 C170,380 250,380 270,396 C282,420 260,444 236,440 L210,452 L184,440 C160,444 138,420 150,396 Z" fill="{bone}" stroke="#c8b78f" stroke-width="2"/>')
    b.append(f'<path d="M158,186 C178,176 196,184 200,200 M262,186 C242,176 224,184 220,200" stroke="{bone}" stroke-width="7" fill="none" stroke-linecap="round"/>')
    b.append(f'<g stroke="{bone}" stroke-linecap="round" fill="none"><path d="M178,440 L166,596" stroke-width="13"/><path d="M242,440 L254,596" stroke-width="13"/>'
             '<path d="M166,624 L170,790" stroke-width="11"/><path d="M254,624 L250,790" stroke-width="11"/></g>')
    for x in (166, 254):
        b.append(f'<ellipse cx="{x}" cy="610" rx="17" ry="12" fill="{bone}" stroke="#c8b78f" stroke-width="1.5"/>')
    b.append('</g>')
    # target zones
    b.append('<ellipse cx="210" cy="350" rx="74" ry="56" fill="url(#hurt)"/>')
    b.append('<ellipse cx="166" cy="610" rx="50" ry="46" fill="url(#hurt)"/><ellipse cx="254" cy="610" rx="50" ry="46" fill="url(#hurt)"/>')
    b.append('<g fill="none" stroke="#ff6a2a" stroke-width="3" stroke-dasharray="6 6">'
             '<ellipse cx="210" cy="350" rx="70" ry="50"/><circle cx="166" cy="610" r="40"/><circle cx="254" cy="610" r="40"/></g>')
    write('body-map.svg', svg(420, 860, ''.join(b), title='Areas of application'))


# ---------------------------------------------------------------- cream on knee / lower back
CREAM_DEFS = '''
<linearGradient id="skin" x1="0" y1="0" x2="1" y2="0">
  <stop offset="0" stop-color="#b9805c"/><stop offset=".4" stop-color="#dcaa86"/><stop offset=".75" stop-color="#d39d78"/><stop offset="1" stop-color="#a8704e"/>
</linearGradient>
<radialGradient id="creamg" cx=".35" cy=".3" r=".7">
  <stop offset="0" stop-color="#e9f6ff"/><stop offset=".45" stop-color="#9fd3f7"/><stop offset="1" stop-color="#5aa9e6"/>
</radialGradient>
<marker id="arr" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="5" markerHeight="5" orient="auto-start-reverse">
  <path d="M0,0 L10,5 L0,10 Z" fill="#1565c0"/>
</marker>
'''


def cream_blob(x, y, s=1.0):
    return (f'<g transform="translate({x},{y}) scale({s})">'
            '<path d="M-26,8 C-30,-8 -14,-20 0,-18 C16,-22 32,-8 26,8 C22,20 -20,22 -26,8 Z" fill="url(#creamg)" stroke="#4f9bd6" stroke-width="1.5"/>'
            '<path d="M-12,-8 C-6,-13 4,-13 10,-9" stroke="#fff" stroke-width="3" fill="none" stroke-linecap="round" opacity=".9"/></g>')


def circ_arrow(cx, cy, r, a0, a1):
    p0 = (cx + r * math.cos(math.radians(a0)), cy + r * math.sin(math.radians(a0)))
    p1 = (cx + r * math.cos(math.radians(a1)), cy + r * math.sin(math.radians(a1)))
    large = 1 if (a1 - a0) % 360 > 180 else 0
    return (f'<path d="M{p0[0]:.1f},{p0[1]:.1f} A{r},{r} 0 {large} 1 {p1[0]:.1f},{p1[1]:.1f}" fill="none" stroke="#1565c0" '
            f'stroke-width="5" stroke-linecap="round" marker-end="url(#arr)"/>')


def cream_knee():
    b = ['<rect width="600" height="720" fill="#f3f8fd"/><circle cx="300" cy="360" r="290" fill="#fff"/>']
    leg = ('M196,0 L404,0 C398,150 382,250 374,330 C370,380 380,420 386,470 C394,560 382,660 364,720 '
           'L236,720 C218,660 206,560 214,470 C220,420 230,380 226,330 C218,250 202,150 196,0 Z')
    b.append(f'<path d="{leg}" fill="url(#skin)" filter="url(#shadow)"/>')
    b.append('<ellipse cx="300" cy="352" rx="48" ry="56" fill="#e7b896" opacity=".7"/>'
             '<path d="M262,318 C276,300 324,300 338,318" stroke="#9c6747" stroke-width="2.5" fill="none" opacity=".45"/>'
             '<path d="M258,402 C280,420 320,420 342,402" stroke="#9c6747" stroke-width="2.5" fill="none" opacity=".45"/>')
    b.append('<path d="M196,0 L404,0 L400,70 L200,70 Z" fill="#d8cbb4"/><path d="M200,70 L400,70" stroke="#bfae92" stroke-width="4"/>')
    b.append(cream_blob(270, 330, 1.2) + cream_blob(338, 372, 1.0) + cream_blob(286, 410, 0.85))
    b.append(circ_arrow(300, 360, 120, 200, 330) + circ_arrow(300, 360, 120, 20, 150))
    write('cream-knee.svg', svg(600, 720, ''.join(b), CREAM_DEFS, title='Applying the cream to the knee'))


def cream_back():
    b = ['<rect width="600" height="720" fill="#f3f8fd"/><circle cx="300" cy="360" r="290" fill="#fff"/>']
    torso = ('M120,40 C170,10 430,10 480,40 C520,60 520,140 500,240 C488,320 480,400 488,480 '
             'L500,620 L100,620 L112,480 C120,400 112,320 100,240 C80,140 80,60 120,40 Z')
    b.append(f'<path d="{torso}" fill="url(#skin)" filter="url(#shadow)"/>')
    b.append('<path d="M300,40 C298,200 298,380 300,600" stroke="#9c6747" stroke-width="4" fill="none" opacity=".35"/>'
             '<path d="M180,160 C220,190 250,200 280,200 M420,160 C380,190 350,200 320,200" stroke="#9c6747" stroke-width="3" fill="none" opacity=".3"/>')
    b.append('<path d="M92,600 L508,600 L512,720 L88,720 Z" fill="#1d3557"/><path d="M92,600 L508,600" stroke="#0f223d" stroke-width="6"/>')
    b.append('<ellipse cx="300" cy="470" rx="150" ry="80" fill="url(#hurt)" opacity=".45"/>')
    b.append(cream_blob(250, 460, 1.2) + cream_blob(350, 470, 1.15) + cream_blob(300, 520, 0.9))
    b.append(circ_arrow(240, 480, 70, 190, 340) + circ_arrow(360, 480, 70, 200, 350))
    write('cream-back.svg', svg(600, 720, ''.join(b), CREAM_DEFS, title='Applying the cream to the lower back'))


# ---------------------------------------------------------------- capsule
def capsule():
    defs = '''<linearGradient id="capW" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset=".55" stop-color="#eef2f7"/><stop offset="1" stop-color="#c9d3df"/></linearGradient>
<linearGradient id="capB" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#5aa9f0"/><stop offset=".5" stop-color="#1565c0"/><stop offset="1" stop-color="#0b3d86"/></linearGradient>'''
    b = ['<rect width="600" height="600" fill="#fff"/><circle cx="300" cy="300" r="270" fill="url(#halo)"/>',
         '<ellipse cx="300" cy="430" rx="190" ry="22" fill="#0b2a5b" opacity=".12" filter="url(#soft)"/>',
         '<g transform="rotate(-28 300 300)">',
         '<path d="M300,240 L170,240 A60,60 0 0 0 170,360 L300,360 Z" fill="url(#capW)" stroke="#c3ccd8" stroke-width="2"/>',
         '<path d="M290,232 L430,232 A68,68 0 0 1 430,368 L290,368 Z" fill="url(#capB)"/>',
         '<path d="M180,262 L290,262" stroke="#fff" stroke-width="10" stroke-linecap="round" opacity=".9"/>',
         '<path d="M310,256 L430,256" stroke="#fff" stroke-width="10" stroke-linecap="round" opacity=".45"/>',
         '<path d="M290,232 L290,368" stroke="#0b3d86" stroke-width="3" opacity=".5"/>', '</g>']
    write('capsule.svg', svg(600, 600, ''.join(b), defs, title='Capsule'))


# ---------------------------------------------------------------- everyday situations (figures)
FIG = '#173a6b'


def limb(points, w=20, color=FIG):
    d = 'M' + ' L'.join(f'{x},{y}' for x, y in points)
    return f'<path d="{d}" stroke="{color}" stroke-width="{w}" stroke-linecap="round" stroke-linejoin="round" fill="none"/>'


def glow(x, y, r=38):
    return f'<circle cx="{x}" cy="{y}" r="{r}" fill="url(#hurt)"/>'


def scene(name, body, bg_extra=''):
    b = ['<rect width="600" height="400" rx="0" fill="#eef6fd"/><circle cx="470" cy="90" r="150" fill="#ffffff" opacity=".8"/>', bg_extra, body]
    write(name, svg(600, 400, ''.join(b), title=name))


def figure(head, neck, hip, arms, legs, scarf=False):
    out = []
    for a in arms:
        out.append(limb(a, 17))
    out.append(limb([neck, hip], 34))
    for l in legs:
        out.append(limb(l, 21))
    out.append(f'<circle cx="{head[0]}" cy="{head[1]}" r="21" fill="{FIG}"/>')
    if scarf:
        out.append(f'<path d="M{head[0]-24},{head[1]+4} C{head[0]-26},{head[1]-30} {head[0]+26},{head[1]-30} {head[0]+24},{head[1]+4} L{head[0]+18},{head[1]+30} L{head[0]-18},{head[1]+30} Z" fill="#2e6fb7"/>')
    return ''.join(out)


def scenes():
    ground = '<path d="M0,360 L600,360" stroke="#b9d3ea" stroke-width="4"/>'
    # stairs
    stairs = '<path d="M150,360 L150,320 L230,320 L230,280 L310,280 L310,240 L390,240 L390,200 L600,200 L600,400 L150,400 Z" fill="#d7e7f6"/>' \
             '<path d="M150,320 L230,320 M230,280 L310,280 M310,240 L390,240 M390,200 L600,200" stroke="#a9c6e2" stroke-width="4"/>' \
             '<path d="M170,250 L420,130" stroke="#8fb2d4" stroke-width="6" stroke-linecap="round"/>'
    body = figure((262, 120), (262, 146), (262, 214),
                  arms=[[(262, 156), (292, 176), (314, 158)], [(258, 156), (248, 196), (262, 226)]],
                  legs=[[(262, 214), (300, 244), (296, 278)], [(258, 214), (248, 272), (240, 318)]], scarf=True)
    scene('life-stairs.svg', stairs + body + glow(298, 246))
    # walking
    palms = '<path d="M80,360 C84,280 90,220 96,170" stroke="#9fbcd8" stroke-width="8" fill="none"/>' \
            '<path d="M96,170 C70,150 50,156 36,168 M96,170 C116,146 140,148 152,160 M96,170 C90,140 74,126 58,124 M96,170 C108,138 126,128 142,128" stroke="#9fbcd8" stroke-width="7" fill="none" stroke-linecap="round"/>'
    body = figure((330, 140), (330, 166), (326, 240),
                  arms=[[(328, 176), (352, 214), (360, 244)], [(328, 176), (316, 214), (318, 236)]],
                  legs=[[(326, 240), (350, 296), (366, 350)], [(326, 240), (306, 298), (290, 350)]])
    scene('life-walking.svg', ground + palms + body + glow(322, 226))
    # standing at kitchen counter
    counter = '<rect x="330" y="230" width="270" height="130" fill="#d7e7f6"/><rect x="320" y="220" width="290" height="16" rx="4" fill="#a9c6e2"/>' \
              '<g fill="#c3dbf0"><rect x="350" y="120" width="34" height="34"/><rect x="390" y="120" width="34" height="34"/><rect x="430" y="120" width="34" height="34"/><rect x="470" y="120" width="34" height="34"/></g>' \
              '<circle cx="420" cy="208" r="14" fill="#f2a65a"/><circle cx="446" cy="210" r="11" fill="#7fbf6a"/>'
    body = figure((270, 112), (272, 138), (272, 216),
                  arms=[[(274, 148), (310, 182), (338, 214)], [(270, 148), (248, 184), (264, 214)]],
                  legs=[[(272, 216), (280, 288), (282, 354)], [(270, 216), (258, 288), (254, 354)]], scarf=True)
    scene('life-standing.svg', ground + counter + body + glow(270, 210))
    # sitting at desk
    desk = '<rect x="330" y="220" width="250" height="14" rx="4" fill="#a9c6e2"/><path d="M350,234 L350,360 M560,234 L560,360" stroke="#a9c6e2" stroke-width="10"/>' \
           '<path d="M380,220 L400,168 L470,168 L456,220 Z" fill="#7ea4c8"/><rect x="410" y="214" width="70" height="6" fill="#5f87ad"/>' \
           '<path d="M190,250 L290,250 L290,262 L190,262 Z M196,262 L196,360 M284,262 L284,360 M190,250 L178,150" stroke="#8fb2d4" stroke-width="10" fill="none" stroke-linecap="round"/>'
    body = figure((222, 112), (226, 138), (236, 228),
                  arms=[[(228, 148), (270, 190), (300, 214)], [(224, 148), (206, 186), (222, 220)]],
                  legs=[[(236, 228), (310, 240), (318, 352)], [(232, 232), (300, 248), (300, 352)]])
    scene('life-sitting.svg', ground + desk + body + glow(232, 214))
    # carrying bags
    stalls = '<path d="M40,360 L40,180 L200,180 L200,360" fill="#d7e7f6"/><path d="M30,180 L210,180 L190,140 L50,140 Z" fill="#f2b27c"/>' \
             '<g fill="#f2a65a"><circle cx="80" cy="240" r="16"/><circle cx="112" cy="244" r="14"/><circle cx="150" cy="240" r="16"/></g>'
    bags = '<path d="M266,250 L300,250 L306,312 L260,312 Z" fill="#7fbf6a"/><path d="M380,250 L414,250 L420,312 L374,312 Z" fill="#7fbf6a"/>' \
           '<path d="M274,250 C276,232 290,232 292,250 M388,250 C390,232 404,232 406,250" stroke="#5c9a4b" stroke-width="4" fill="none"/>'
    body = figure((350, 120), (344, 146), (330, 224),
                  arms=[[(342, 156), (310, 196), (284, 240)], [(346, 156), (372, 196), (396, 240)]],
                  legs=[[(330, 224), (352, 288), (358, 354)], [(330, 224), (306, 290), (304, 354)]])
    scene('life-carrying.svg', ground + stalls + body + bags + glow(332, 216) + glow(352, 290, 28))


if __name__ == '__main__':
    knee_anatomy()
    cartilage(False)
    cartilage(True)
    body_map()
    cream_knee()
    cream_back()
    capsule()
    # scenes() kept for reference; section 07 uses real photos instead
