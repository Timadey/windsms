#!/usr/bin/env python3
"""Builds the windsms homepage mockup.

Writes:
  /home/user/hp/project/      Design canvas files (canvas.json, Main.dc.html, Desktop.dc.html)
  /mnt/project-files/windsms-homepage/
      preview.html            the same page as plain HTML (open in any browser)
      homepage.css            all the page's CSS, animations included
      svg/*.svg               each illustration on its own
Run: python3 build.py
"""
import json, os, re, datetime, html as H

OUT = '/mnt/project-files/windsms-homepage'
CANVAS = '/home/user/hp/project'
os.makedirs(OUT + '/svg', exist_ok=True)
os.makedirs(CANVAS, exist_ok=True)

BLUE = '#1B66C9'; SKY = '#7CC4FF'; INK = '#0B1E3A'; SUN = '#FFB020'; MIST = '#E7F1FD'
CLOUD = '#F5F9FF'; SLATE = '#4A5D78'; LINE = '#DCE7F5'; OK = '#18794E'; OKBG = '#E4F4EC'; BAD = '#B4372A'

# ---------------------------------------------------------------- Kito parts
DIAMOND = 'M80 22L124 68L80 122L36 68Z'
def kito_body(outline=False):
    s = ''
    if outline:  # white rim so the blue kite reads on a blue background
        s += f'<path d="{DIAMOND}" fill="#FFFFFF" stroke="#FFFFFF" stroke-width="20" stroke-linejoin="round"></path>'
    s += (f'<path d="{DIAMOND}" fill="{BLUE}" stroke="{BLUE}" stroke-width="12" stroke-linejoin="round"></path>'
          f'<path d="M80 22V122M36 68H124" stroke="{SKY}" stroke-width="2.5" stroke-linecap="round" opacity="0.8"></path>')
    return s

def arm(d, outline=False, cls=''):
    c = f' class="{cls}"' if cls else ''
    s = f'<g{c}>'
    # on blue, his arms are drawn white so they show
    s += f'<path d="{d}" fill="none" stroke="{"#FFFFFF" if outline else BLUE}" stroke-width="5" stroke-linecap="round"></path></g>'
    return s

def eyes(dx=0, dy=0):
    return (f'<circle cx="68" cy="74" r="7" fill="#FFFFFF"></circle><circle cx="92" cy="74" r="7" fill="#FFFFFF"></circle>'
            f'<circle cx="{68+dx}" cy="{74+dy}" r="3.5" fill="{INK}"></circle><circle cx="{92+dx}" cy="{74+dy}" r="3.5" fill="{INK}"></circle>')

SMILE = '<path d="M72 90Q80 97 88 90" fill="none" stroke="#FFFFFF" stroke-width="3.5" stroke-linecap="round"></path>'
SUNDOT = f'<circle cx="80" cy="128" r="5.5" fill="{SUN}"></circle>'

def svg(vb, body, label=None, cls=''):
    a = f'role="img" aria-label="{label}"' if label else 'aria-hidden="true"'
    c = f' class="{cls}"' if cls else ''
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{vb}" {a}{c}>{body}</svg>'

# ---------------------------------------------------------------- hero scene
def bez(p0, p1, p2, p3, t):
    u = 1 - t
    return tuple(u**3*a + 3*u*u*t*b + 3*u*t*t*c + t**3*d for a, b, c, d in zip(p0, p1, p2, p3))

S, C1, C2, E = (118, 92), (178, 40), (214, 176), (290, 214)
FLY_D = f'M{S[0]} {S[1]}C{C1[0]} {C1[1]} {C2[0]} {C2[1]} {E[0]} {E[1]}'

def fly_keyframes():
    # The message rides the wind line from Kito to the phone in the first 46% of the loop.
    frames = ['0%{opacity:0;transform:translate(118px,92px) scale(.4)}']
    n = 8
    for i in range(1, n + 1):
        t = i / n
        x, y = bez(S, C1, C2, E, t)
        pct = 4 + 42 * t
        sc = 1 - 0.3 * t if t > 0.15 else 0.4 + 4 * t
        op = 1 if t < 0.95 else 0.6
        frames.append(f'{pct:.1f}%{{opacity:{op};transform:translate({x:.1f}px,{y:.1f}px) scale({sc:.2f})}}')
    frames.append(f'49%,100%{{opacity:0;transform:translate({E[0]}px,{E[1]}px) scale(.6)}}')
    return '@keyframes hp-fly{' + ''.join(frames) + '}'

def hero_scene():
    b = ''
    # drifting background wind
    for d, w, o in [('M-20 60C60 30 120 80 200 50S330 20 380 40', 2, .35),
                    ('M-20 250C80 220 140 270 230 236S330 220 380 230', 2, .3),
                    ('M-20 150C40 130 70 170 120 150', 2, .35)]:
        b += f'<path class="hp-drift" d="{d}" fill="none" stroke="{SKY}" stroke-width="{w}" stroke-linecap="round" opacity="{o}"></path>'
    # the wind line the message rides
    b += f'<path class="hp-trail" d="{FLY_D}" fill="none" stroke="{SKY}" stroke-width="3" stroke-linecap="round" stroke-dasharray="2 9"></path>'
    # phone
    b += (f'<rect x="232" y="104" width="116" height="210" rx="22" fill="{INK}"></rect>'
          f'<rect x="239" y="112" width="102" height="210" rx="16" fill="#FFFFFF"></rect>'
          f'<circle cx="258" cy="130" r="7" fill="{MIST}"></circle><circle cx="258" cy="130" r="3" fill="{BLUE}"></circle>'
          f'<rect x="270" y="126" width="42" height="7" rx="3.5" fill="{INK}" opacity=".85"></rect>'
          f'<path d="M246 146H334" stroke="{LINE}" stroke-width="1.5"></path>'
          # earlier messages
          f'<rect x="247" y="156" width="62" height="22" rx="9" fill="{MIST}"></rect>'
          f'<rect x="254" y="164" width="40" height="5" rx="2.5" fill="{BLUE}" opacity=".35"></rect>'
          f'<rect x="247" y="184" width="54" height="16" rx="8" fill="{MIST}"></rect>'
          f'<rect x="254" y="189.5" width="30" height="5" rx="2.5" fill="{BLUE}" opacity=".35"></rect>')
    # the new message lands in the phone
    b += (f'<g class="hp-land"><rect x="247" y="206" width="82" height="34" rx="11" fill="{MIST}" stroke="{BLUE}" stroke-width="2"></rect>'
          f'<rect x="256" y="215" width="56" height="5" rx="2.5" fill="{BLUE}"></rect>'
          f'<rect x="256" y="225" width="38" height="5" rx="2.5" fill="{BLUE}" opacity=".55"></rect></g>')
    b += (f'<g class="hp-tick"><circle cx="252" cy="254" r="7" fill="{OK}"></circle>'
          f'<path d="M248.6 254.2l2.4 2.4 4.4-4.6" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>'
          f'<rect x="264" y="251.5" width="32" height="5" rx="2.5" fill="{OK}" opacity=".7"></rect></g>')
    for i, (cx, cy, r, col) in enumerate([(338, 200, 4, SUN), (350, 222, 3, SUN), (326, 186, 3, SKY)]):
        b += f'<circle class="hp-spark hp-spark{i+1}" cx="{cx}" cy="{cy}" r="{r}" fill="{col}"></circle>'
    # Kito, flying, bobbing on the wind
    kito = ('<path d="M6 58h24M14 72h28M6 86h20" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round" opacity=".7"></path>'
            f'<path d="M61 125C48 140 34 136 24 150C16 160 8 158 2 166" fill="none" stroke="{INK}" stroke-width="2" stroke-linecap="round"></path>'
            f'<rect x="30" y="128" width="20" height="12" rx="5" fill="{SKY}"></rect>'
            f'<rect x="8" y="148" width="20" height="12" rx="5" fill="#FFFFFF" stroke="{INK}" stroke-width="2"></rect>'
            '<g transform="rotate(20 80 72)">' + kito_body(True) + eyes(2.5, 0)
            + '<path d="M72 90Q80 96 88 90" fill="none" stroke="#FFFFFF" stroke-width="3.5" stroke-linecap="round"></path>'
            + arm('M120 66C134 62 140 66 148 62', True) + SUNDOT + '</g>')
    b += f'<circle cx="80" cy="82" r="66" fill="#FFFFFF" opacity=".1"></circle>'
    b += f'<g class="hp-bob"><g transform="translate(18 26) scale(.78)">{kito}</g></g>'
    # the message in flight (drawn last, on top)
    b += (f'<g class="hp-fly"><rect x="-19" y="-12" width="38" height="24" rx="9" fill="#FFFFFF"></rect>'
          f'<rect x="-11" y="-5" width="22" height="4" rx="2" fill="{BLUE}"></rect>'
          f'<rect x="-11" y="2" width="14" height="4" rx="2" fill="{BLUE}" opacity=".55"></rect></g>')
    return svg('0 0 360 300', b, 'Kito the kite sends a message on the wind into a customer\u2019s phone', 'hp-scene-svg')

# ---------------------------------------------------------------- step art
def step_contacts():
    b = f'<rect x="12" y="8" width="66" height="56" rx="11" fill="#FFFFFF"></rect>'
    for i, (y, col, w) in enumerate([(22, BLUE, 32), (36, SKY, 38), (50, INK, 26)]):
        b += (f'<g class="hp-row hp-row{i+1}"><circle cx="26" cy="{y}" r="6" fill="{col}"></circle>'
              f'<rect x="37" y="{y-3}" width="{w}" height="6" rx="3" fill="{LINE}"></rect></g>')
    b += (f'<g class="hp-plus"><circle cx="78" cy="12" r="10" fill="{BLUE}"></circle>'
          '<path d="M78 7v10M73 12h10" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round"></path></g>')
    return svg('0 0 96 72', b, None, 'hp-step-svg')

def step_write():
    b = (f'<g class="hp-v hp-v2"><rect x="40" y="46" width="48" height="20" rx="8" fill="{BLUE}"></rect>'
         '<rect x="47" y="53.5" width="26" height="5" rx="2.5" fill="#FFFFFF" opacity=".8"></rect></g>'
         f'<g class="hp-v hp-v1"><rect x="30" y="30" width="54" height="24" rx="9" fill="{SKY}"></rect>'
         f'<rect x="38" y="39.5" width="30" height="5" rx="2.5" fill="{INK}" opacity=".45"></rect></g>'
         f'<rect x="8" y="8" width="58" height="34" rx="11" fill="#FFFFFF" stroke="{BLUE}" stroke-width="2"></rect>'
         f'<rect x="16" y="17" width="38" height="5" rx="2.5" fill="{INK}" opacity=".75"></rect>'
         f'<rect x="16" y="27" width="26" height="5" rx="2.5" fill="{INK}" opacity=".35"></rect>'
         f'<path class="hp-star" d="M80 6l2.6 6.4L89 15l-6.4 2.6L80 24l-2.6-6.4L71 15l6.4-2.6Z" fill="{SUN}"></path>')
    return svg('0 0 96 72', b, None, 'hp-step-svg')

def step_send():
    b = ''
    for i, d in enumerate(['M4 30H30', 'M10 40H32', 'M4 50H26']):
        b += f'<path class="hp-wind hp-wind{i+1}" d="{d}" stroke="{SKY}" stroke-width="3" stroke-linecap="round"></path>'
    b += (f'<g class="hp-press"><circle cx="56" cy="40" r="21" fill="{BLUE}"></circle>'
          '<path d="M48 30L68 40L48 50L52 40Z" fill="#FFFFFF" stroke="#FFFFFF" stroke-width="2.5" stroke-linejoin="round"></path></g>')
    for i, d in enumerate(['M76 26L90 14', 'M80 36L94 30']):
        b += f'<path class="hp-streak hp-streak{i+1}" d="{d}" stroke="{SUN}" stroke-width="3" stroke-linecap="round"></path>'
    return svg('0 0 96 72', b, None, 'hp-step-svg')

def kito_wave():
    b = ('<circle cx="80" cy="76" r="74" fill="#FFFFFF" opacity=".1"></circle><g class="hp-bob">' + kito_body(True) + eyes(1.5, 1) + SMILE
         + arm('M40 70C32 76 30 84 34 90', True)
         + arm('M120 64C132 56 134 44 128 38', True, 'hp-wave')
         + f'<path d="M80 128C96 136 100 148 118 150C132 151 140 160 152 158" fill="none" stroke="{INK}" stroke-width="2" stroke-linecap="round"></path>'
         + f'<rect x="90" y="132" width="20" height="12" rx="5" fill="{SKY}"></rect>'
         + f'<rect x="112" y="143" width="20" height="12" rx="5" fill="#FFFFFF" stroke="{INK}" stroke-width="2"></rect>'
         + f'<rect x="134" y="151" width="20" height="12" rx="5" fill="{SUN}"></rect>'
         + SUNDOT + '</g>')
    return svg('0 0 160 180', b, 'Kito the kite waving', 'hp-kito-svg')

def wordmark(color):
    raw = open(os.path.join(os.path.dirname(os.path.abspath(__file__)), '../../public/brand/logo/windsms-wordmark-white.svg')).read()
    raw = re.sub(r'<metadata>.*?</metadata>', '', raw, flags=re.S)
    raw = re.sub(r'<title>.*?</title>', '', raw)
    raw = raw.replace(' xmlns:c2pa="http://c2pa.org/manifest"', '').replace('role="img"', 'aria-hidden="true"')
    raw = re.sub(r'<(path|circle|rect)([^>]*)/>', r'<\1\2></\1>', raw)
    if color != '#FFFFFF':
        raw = raw.replace('#FFFFFF', color)
    return raw

REFRESH = ('<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 8.5A7.5 7.5 0 0 0 5.2 9M5 15.5A7.5 7.5 0 0 0 18.8 15M19 4v4.5h-4.5M5 20v-4.5h4.5" '
           'fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg>')

def kito_small():
    # Kito's "sending" pose, as the campaign screen shows it
    b = (f'<path d="M6 58h24M14 72h28M6 86h20" stroke="{SKY}" stroke-width="3" stroke-linecap="round"></path>'
         f'<path d="M61 125C48 140 34 136 24 150C16 160 8 158 2 166" fill="none" stroke="{INK}" stroke-width="2" stroke-linecap="round"></path>'
         f'<rect x="30" y="128" width="20" height="12" rx="5" fill="{SKY}"></rect>'
         f'<rect x="8" y="148" width="20" height="12" rx="5" fill="#FFFFFF" stroke="{BLUE}" stroke-width="2"></rect>'
         '<g transform="rotate(20 80 72)">' + kito_body() + eyes(2.5, 0)
         + '<path d="M72 90Q80 96 88 90" fill="none" stroke="#FFFFFF" stroke-width="3.5" stroke-linecap="round"></path>'
         + arm('M120 66C134 62 140 66 148 62') + SUNDOT + '</g>')
    return svg('0 0 160 180', b)

ICON_TICK = (f'<svg viewBox="0 0 24 24" aria-hidden="true" class="hp-chip-ic"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" '
             'stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"></path></svg>')
CHEV = ('<svg viewBox="0 0 24 24" aria-hidden="true" class="hp-back"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" '
        'stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path></svg>')

# ---------------------------------------------------------------- CSS
CSS = """
.hp-root{container:hp/inline-size;width:100%}
.hp{background:@CLOUD@;color:@INK@;font-family:'Plus Jakarta Sans',system-ui,sans-serif;line-height:1.45;-webkit-font-smoothing:antialiased}
.hp *{box-sizing:border-box}
.hp h1,.hp h2,.hp .d{font-family:'Bricolage Grotesque',system-ui,sans-serif;letter-spacing:-0.02em;font-weight:800;margin:0}
.hp p{margin:0}
.hp-wrap{width:100%;max-width:1040px;margin:0 auto;padding:0 20px}
.hp svg{display:block}

/* hero */
.hp-hero{background:@BLUE@;color:#FFFFFF;overflow:hidden}
.hp-nav{display:flex;align-items:center;justify-content:space-between;padding-top:10px}
.hp-nav a{color:#FFFFFF;text-decoration:none;font-weight:700;font-size:14px;min-height:44px;display:inline-flex;align-items:center;padding:0 8px}
.hp-nav .hp-logo{padding:0}
.hp-logo svg{height:24px;width:auto}
.hp-hero-grid{display:grid;padding-top:22px}
.hp-hero h1{font-size:46px;line-height:.98}
.hp-sub{font-size:17px;color:@MIST@;margin-top:12px!important;max-width:28ch}
.hp-cta{display:flex;flex-direction:column;gap:10px;margin-top:22px}
.hp-btn{display:flex;align-items:center;justify-content:center;min-height:52px;padding:0 28px;border-radius:12px;background:#FFFFFF;color:@BLUE@;font-weight:700;font-size:16px;text-decoration:none}
.hp-btn:hover{background:@MIST@}
.hp-fine{font-size:13px;color:@MIST@;text-align:center;font-variant-numeric:tabular-nums}
.hp-scene{width:100%;max-width:400px;justify-self:center;margin-top:8px}
.hp-scene svg{width:100%;height:auto}

/* steps */
.hp-steps{padding:40px 0 44px}
.hp-steps h2{font-size:28px;line-height:1.05}
.hp-steps ol{list-style:none;margin:18px 0 0;padding:0;display:grid;gap:14px}
.hp-steps li{display:flex;align-items:center;gap:14px}
.hp-tile{flex:none;width:88px;height:74px;border-radius:16px;background:@MIST@;display:flex;align-items:center;justify-content:center}
.hp-tile svg{width:78px;height:auto}
.hp-steps h3{font-size:16px;font-weight:700;margin:0;font-family:inherit}
.hp-steps li p{font-size:14px;color:@SLATE@;margin-top:2px}

/* product */
.hp-proof{background:@INK@;color:#FFFFFF;padding:44px 0 48px}
.hp-proof-grid{display:grid;gap:26px}
.hp-proof h2{font-size:32px;line-height:1.05}
.hp-chips{list-style:none;margin:16px 0 0;padding:0;display:flex;flex-wrap:wrap;gap:8px}
.hp-chips li{display:inline-flex;align-items:center;gap:6px;padding:7px 11px;border-radius:999px;background:rgba(124,196,255,.14);color:@SKY@;font-size:13px;font-weight:700}
.hp-chip-ic{width:15px;height:15px}
.hp-shot{width:300px;max-width:100%;max-height:520px;margin:0 auto;background:#FFFFFF;color:@INK@;border-radius:28px;overflow:hidden;box-shadow:0 0 0 1px rgba(124,196,255,.28),0 24px 48px rgba(0,0,0,.35);-webkit-mask-image:linear-gradient(#000 78%,transparent);mask-image:linear-gradient(#000 78%,transparent)}
.hp-shot-head{display:flex;align-items:center;gap:4px;min-height:60px;padding:8px 18px 8px 4px}
.hp-shot-head .hp-back{width:44px;height:44px;padding:11px;flex:none}
.hp-shot-head h3{flex:1;min-width:0;margin:0;font-family:'Bricolage Grotesque',system-ui,sans-serif;font-size:20px;font-weight:800;letter-spacing:-0.02em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.hp-chip{flex:none;border-radius:6px;padding:4px 9px;font-size:12px;font-weight:700;background:@MIST@;color:@BLUE@}
.hp-shot-body{display:flex;flex-direction:column;gap:14px;padding:0 18px 22px}
.hp-hello{display:flex;align-items:center;gap:12px}
.hp-hello svg{width:64px;height:auto;flex:none}
.hp-big{font-family:'Bricolage Grotesque',system-ui,sans-serif;font-size:30px;line-height:1.1;font-weight:800;letter-spacing:-0.03em;font-variant-numeric:tabular-nums}
.hp-big span{font-size:18px;color:@SLATE@}
.hp-livetext{display:flex;align-items:center;gap:6px;font-size:13px;color:@SLATE@}
.hp-livetext i{width:8px;height:8px;border-radius:50%;background:@OK@}
.hp-seg{display:flex;gap:2px;height:14px;border-radius:8px;overflow:hidden;background:@LINE@;transform-origin:left center}
.hp-seg i{display:block;height:100%}
.hp-tiles{display:flex;gap:8px;margin:0}
.hp-tiles div{flex:1;border-radius:14px;padding:12px;display:flex;flex-direction:column}
.hp-tiles dd{margin:0;font-family:'Bricolage Grotesque',system-ui,sans-serif;font-size:24px;line-height:1.15;font-weight:800;font-variant-numeric:tabular-nums}
.hp-tiles dt{font-size:12px;font-weight:700}
.hp-refund{display:flex;align-items:center;gap:10px;border:1px solid @LINE@;border-radius:14px;padding:10px 12px;font-size:13px;font-variant-numeric:tabular-nums}
.hp-refund svg{width:22px;height:22px;flex:none;color:@BLUE@}
.hp-details{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:0;border:1px solid @LINE@;border-radius:16px;padding:16px;font-size:13px;font-variant-numeric:tabular-nums}
.hp-details dt{color:@SLATE@}
.hp-details dd{margin:0;font-weight:700}

/* end */
.hp-end{padding:36px 0 40px}
.hp-panel{background:@BLUE@;color:#FFFFFF;border-radius:24px;padding:24px 20px 22px;display:grid;gap:14px;text-align:center}
.hp-kito{width:112px;justify-self:center}
.hp-kito svg{width:100%;height:auto}
.hp-panel h2{font-size:27px;line-height:1.08}
.hp-panel .hp-link{color:#FFFFFF;font-size:14px;font-weight:700;min-height:44px;display:inline-flex;align-items:center;justify-content:center}
.hp-foot{border-top:1px solid @LINE@}
.hp-foot .hp-wrap{display:flex;flex-direction:column;gap:6px;padding-top:18px;padding-bottom:26px}
.hp-foot .hp-logo svg{height:20px}
.hp-foot nav{display:flex;flex-wrap:wrap;margin-left:-8px}
.hp-foot nav a{color:@BLUE@;font-size:13px;min-height:44px;display:inline-flex;align-items:center;padding:0 8px}

/* wide screens */
@container hp (min-width: 760px){
  .hp-hero-grid{grid-template-columns:1.05fr .95fr;align-items:end;gap:32px;padding-top:40px}
  .hp-hero-text{padding-bottom:64px}
  .hp-hero h1{font-size:76px}
  .hp-sub{font-size:20px}
  .hp-cta{flex-direction:row;align-items:center;gap:20px;margin-top:30px}
  .hp-fine{text-align:left;font-size:14px}
  .hp-scene{max-width:520px;margin-top:0}
  .hp-steps{padding:72px 0}
  .hp-steps h2{font-size:40px}
  .hp-steps ol{grid-template-columns:repeat(3,minmax(0,1fr));gap:28px;margin-top:28px}
  .hp-steps li{flex-direction:column;align-items:flex-start;gap:14px}
  .hp-tile{width:100%;height:168px;border-radius:20px}
  .hp-tile svg{width:170px}
  .hp-steps h3{font-size:19px}
  .hp-steps li p{font-size:16px}
  .hp-proof{padding:72px 0}
  .hp-proof-grid{grid-template-columns:1fr auto;align-items:center;gap:64px}
  .hp-proof h2{font-size:52px}
  .hp-chips{flex-direction:column;align-items:flex-start;margin-top:24px}
  .hp-chips li{font-size:15px}
  .hp-shot{margin:0}
  .hp-end{padding:64px 0 72px}
  .hp-panel{grid-template-columns:auto 1fr auto;align-items:center;text-align:left;gap:32px;padding:36px 44px}
  .hp-panel h2{font-size:38px;max-width:14ch}
  .hp-panel .hp-actions{display:flex;flex-direction:column;align-items:center;gap:4px}
  .hp-foot .hp-wrap{flex-direction:row;align-items:center;justify-content:space-between}
}

/* motion: transform and opacity only, so it stays smooth on cheap phones */
.hp-bob{animation:hp-bob 3.4s ease-in-out infinite}
@keyframes hp-bob{0%,100%{transform:translateY(0)}50%{transform:translateY(-7px)}}
.hp-drift{stroke-dasharray:70 220;animation:hp-drift 9s linear infinite}
@keyframes hp-drift{to{stroke-dashoffset:-290}}
.hp-trail{animation:hp-trail 1.6s linear infinite}
@keyframes hp-trail{to{stroke-dashoffset:-22}}
.hp-fly{opacity:0;transform:translate(290px,214px);animation:hp-fly 5s ease-in-out infinite}
@FLY@
.hp-land,.hp-tick,.hp-spark,.hp-row,.hp-plus,.hp-v,.hp-star,.hp-press,.hp-wave{transform-box:fill-box}
.hp-land{transform-origin:0% 100%;animation:hp-land 5s ease-out infinite}
@keyframes hp-land{0%,46%{opacity:0;transform:scale(0)}54%{opacity:1;transform:scale(1.08)}60%,94%{opacity:1;transform:scale(1)}100%{opacity:0;transform:scale(1)}}
.hp-tick{transform-origin:12% 50%;animation:hp-tick 5s ease-out infinite}
@keyframes hp-tick{0%,58%{opacity:0;transform:scale(.2)}66%{opacity:1;transform:scale(1.12)}70%,94%{opacity:1;transform:scale(1)}100%{opacity:0}}
.hp-spark{transform-origin:center;animation:hp-spark 5s ease-out infinite}
.hp-spark2{animation-delay:.12s}.hp-spark3{animation-delay:.24s}
@keyframes hp-spark{0%,60%{opacity:0;transform:scale(.3)}68%{opacity:1;transform:scale(1.2)}84%,100%{opacity:0;transform:scale(1.6)}}
.hp-row{animation:hp-row 4.5s ease-out infinite both}
.hp-row2{animation-delay:.35s}.hp-row3{animation-delay:.7s}
@keyframes hp-row{0%{opacity:0;transform:translateX(-8px)}14%,88%{opacity:1;transform:none}100%{opacity:0}}
.hp-plus{transform-origin:center;animation:hp-pop 4.5s ease-out infinite}
@keyframes hp-pop{0%,6%{transform:scale(1)}12%{transform:scale(1.18)}18%,100%{transform:scale(1)}}
.hp-v{animation:hp-v 4.5s ease-out infinite both}
.hp-v2{animation-delay:.3s}
@keyframes hp-v{0%{opacity:0;transform:translate(-14px,-10px)}18%,86%{opacity:1;transform:none}100%{opacity:0;transform:translate(-14px,-10px)}}
.hp-star{transform-origin:center;animation:hp-star 2.2s ease-in-out infinite}
@keyframes hp-star{0%,100%{transform:scale(1) rotate(0)}50%{transform:scale(.6) rotate(45deg)}}
.hp-press{transform-origin:center;animation:hp-press 3s ease-in-out infinite}
@keyframes hp-press{0%,24%{transform:scale(1)}30%{transform:scale(.88)}38%,100%{transform:scale(1)}}
.hp-wind{stroke-dasharray:14 30;animation:hp-wind 1.5s linear infinite}
.hp-wind2{animation-delay:-.5s}.hp-wind3{animation-delay:-1s}
@keyframes hp-wind{from{stroke-dashoffset:44}to{stroke-dashoffset:0}}
.hp-streak{stroke-dasharray:20;animation:hp-streak 3s ease-out infinite}
.hp-streak2{animation-delay:.1s}
@keyframes hp-streak{0%,34%{stroke-dashoffset:20;opacity:0}44%{stroke-dashoffset:0;opacity:1}70%,100%{stroke-dashoffset:-20;opacity:0}}
.hp-wave{transform-origin:0% 100%;animation:hp-wave 2.8s ease-in-out infinite}
@keyframes hp-wave{0%,56%,100%{transform:rotate(0)}10%,30%{transform:rotate(-20deg)}20%,40%{transform:rotate(10deg)}}
.hp-livetext i{animation:hp-blink 1.4s ease-in-out infinite}
@keyframes hp-blink{50%{opacity:.25}}
.hp-seg{animation:hp-fill 8s cubic-bezier(.2,.7,.3,1) infinite}
@keyframes hp-fill{0%{transform:scaleX(.3)}55%,100%{transform:scaleX(1)}}

@media (prefers-reduced-motion: reduce){
  .hp *{animation:none!important}
  .hp-fly{opacity:0}
}
"""
for _k, _v in dict(BLUE=BLUE, SKY=SKY, INK=INK, SUN=SUN, MIST=MIST, CLOUD=CLOUD, SLATE=SLATE, LINE=LINE, OK=OK, OKBG=OKBG, FLY=fly_keyframes()).items():
    CSS = CSS.replace("@" + _k + "@", _v)

# ---------------------------------------------------------------- page markup
def page():
    wm_white, wm_ink = wordmark('#FFFFFF'), wordmark(INK)
    steps = [
        (step_contacts(), 'Add contacts', 'From your phone or a file.'),
        (step_write(), 'Write once', 'Our AI mixer keeps every copy fresh.'),
        (step_send(), 'Send', 'See the cost first, then tap send.'),
    ]
    li = ''.join(f'<li><div class="hp-tile">{a}</div><div><h3>{t}</h3><p>{p}</p></div></li>' for a, t, p in steps)
    return f'''<div class="hp-root"><div class="hp">
<header class="hp-hero">
<div class="hp-wrap">
<nav class="hp-nav" aria-label="Site" data-skip><a class="hp-logo" href="#" aria-label="windsms home">{wm_white}</a><div><a href="#">Pricing</a><a href="#">Log in</a></div></nav>
<div class="hp-hero-grid">
<div class="hp-hero-text">
<h1>Bulk SMS, made breezy.</h1>
<p class="hp-sub">Send to all your customers, right from your phone.</p>
<div class="hp-cta"><a class="hp-btn" href="#">Create free account</a><p class="hp-fine">From ₦6.99 a page. No monthly fee.</p></div>
</div>
<div class="hp-scene">{hero_scene()}</div>
</div>
</div>
</header>
<main>
<section class="hp-steps"><div class="hp-wrap">
<h2>Three steps. That’s it.</h2>
<ol>{li}</ol>
</div></section>
<section class="hp-proof"><div class="hp-wrap hp-proof-grid">
<div>
<h2>Watch every message land.</h2>
<ul class="hp-chips"><li>{ICON_TICK}Cost shown before you send</li><li>{ICON_TICK}Failed messages refunded</li><li>{ICON_TICK}Your name, not a number</li></ul>
</div>
<div class="hp-shot" role="img" aria-label="The windsms campaign screen: 744 of 1,252 messages delivered so far, updating live" data-skip>
<div class="hp-shot-head">{CHEV}<h3>New menu alert</h3><span class="hp-chip">Sending</span></div>
<div class="hp-shot-body">
<div class="hp-hello">{kito_small()}<div><p class="hp-big">744 <span>of 1,252 delivered</span></p><p class="hp-livetext"><i></i>Updating live</p></div></div>
<div class="hp-seg"><i style="width: 59.4%; background: #18794E"></i><i style="width: 37.5%; background: #7CC4FF"></i><i style="width: 3%; background: #B4372A"></i></div>
<dl class="hp-tiles"><div style="background: #E4F4EC; color: #18794E"><dd>744</dd><dt>Delivered</dt></div><div style="background: #E7F1FD; color: #0F4C99"><dd>470</dd><dt>Awaiting</dt></div><div style="background: #FBEAE8; color: #B4372A"><dd>38</dd><dt>Failed</dt></div></dl>
<p class="hp-refund">{REFRESH}<span><strong>₦83.88 refunded</strong> for 12 confirmed failures. 26 others are still being checked with the network.</span></p>
<dl class="hp-details"><div><dt>From</dt><dd>BisiBakes</dd></div><div><dt>Route</dt><dd>Promo</dd></div><div><dt>Started</dt><dd>Today, 9:02 AM</dd></div><div><dt>Charged</dt><dd>₦8,751.48</dd></div></dl>
</div>
</div>
</div></section>
<section class="hp-end"><div class="hp-wrap">
<div class="hp-panel">
<div class="hp-kito">{kito_wave()}</div>
<h2>Your first campaign is one breeze away.</h2>
<div class="hp-actions"><a class="hp-btn" href="#">Create free account</a><a class="hp-link" href="#">See pricing</a></div>
</div>
</div></section>
</main>
<footer class="hp-foot" data-skip><div class="hp-wrap"><a class="hp-logo" href="#" aria-label="windsms home">{wm_ink}</a>
<nav aria-label="More pages"><a href="#">Pricing</a><a href="#">Contact</a><a href="#">Terms</a><a href="#">Privacy</a></nav></div></footer>
</div></div>'''

BODY = page()

def visible_words(markup):
    m = re.sub(r'<svg.*?</svg>', ' ', markup, flags=re.S)
    # drop nav, footer and the phone screen (UI, not page copy)
    m = re.sub(r'<nav class="hp-nav".*?</nav>', ' ', m, flags=re.S)
    m = re.sub(r'<footer.*?</footer>', ' ', m, flags=re.S)
    m = re.sub(r'<div class="hp-shot".*?</dl>\n</div>\n</div>', ' ', m, flags=re.S)
    t = H.unescape(re.sub(r'<[^>]+>', ' ', m))
    return re.findall(r"[\w₦][\w’'.,₦-]*", t)

words = visible_words(BODY)

FONTS = ('<link rel="preconnect" href="https://fonts.googleapis.com">'
         '<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700;12..96,800'
         '&amp;family=Plus+Jakarta+Sans:wght@400;500;600;700&amp;display=swap" rel="stylesheet">')

CSS_MIN = re.sub(r'/\*.*?\*/', '', CSS, flags=re.S)
CSS_MIN = '\n'.join(l.strip() for l in CSS_MIN.splitlines() if l.strip() and not l.strip().startswith('@keyframes')) + '\n' + '\n'.join(l.strip() for l in CSS_MIN.splitlines() if l.strip().startswith('@keyframes'))
# ---------------------------------------------------------------- canvas files
MAIN_H, DESK_H = 2240, 1960
main = f'''<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>windsms homepage</title>
<script src="./support.js"></script>
</head>
<body>
<x-dc>
<helmet>
{FONTS}
<style>
body{{margin:0}}
a{{color:#1B66C9}}a:hover{{color:#0B1E3A}}
{CSS_MIN}
</style>
</helmet>
{BODY.replace(' data-skip', '')}
</x-dc>
<script type="text/x-dc" data-dc-script data-props='{{"$preview":{{"width":390,"height":{MAIN_H}}}}}'>
class Component extends DCLogic {{
renderVals() {{
return {{}};
}}
}}
</script>
</body>
</html>
'''
desk = f'''<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>windsms homepage, wide screen</title>
<script src="./support.js"></script>
</head>
<body>
<x-dc>
<helmet>
{FONTS}
<style>
body{{margin:0}}
</style>
</helmet>
<div style="width: 100%">
<dc-import name="Main" hint-size="100%,{DESK_H}px"></dc-import>
</div>
</x-dc>
<script type="text/x-dc" data-dc-script data-props='{{"$preview":{{"width":1280,"height":{DESK_H}}}}}'>
class Component extends DCLogic {{
renderVals() {{
return {{}};
}}
}}
</script>
</body>
</html>
'''
now = datetime.datetime.now(datetime.UTC).strftime('%Y-%m-%dT%H:%M:%SZ')
canvas = {
    'v': 3, 'createdOnFiles': {'v': 1, 'at': now}, 'title': 'windsms homepage redesign',
    'launch': {'view': 'focused', 'file': 'Main.dc.html'}, 'pages': [],
    'boards': {
        'Main.dc.html': {'x': 0, 'y': 0, 'w': 390, 'h': MAIN_H, 'title': 'Homepage on a phone', 'expand': 'fill'},
        'Desktop.dc.html': {'x': 470, 'y': 0, 'w': 1280, 'h': DESK_H, 'title': 'Homepage on a computer', 'expand': 'fill'},
    },
    'order': ['Main.dc.html', 'Desktop.dc.html'],
    'notes': {
        'words': {'x': 0, 'y': -330, 'w': 390, 'size': 'm',
                  'text': f'Words on the page: about 275 today, {len(words)} in this design (not counting the menu, footer and the app screen). '
                          'Moved off the homepage: the AI mixer section (now step 2), the two price cards and the questions (to the Pricing page).'},
    },
    'designSystems': [],
}
if os.path.exists(CANVAS + '/canvas.json'):
    old = json.load(open(CANVAS + '/canvas.json'))
    canvas['createdOnFiles'] = old.get('createdOnFiles', canvas['createdOnFiles'])
open(CANVAS + '/canvas.json', 'w').write(json.dumps(canvas, indent=1, ensure_ascii=False))
open(CANVAS + '/Main.dc.html', 'w').write(main)
open(CANVAS + '/Desktop.dc.html', 'w').write(desk)

# ---------------------------------------------------------------- plain files for the dev session
open(OUT + '/homepage.css', 'w').write(CSS.strip() + '\n')
preview = f'''<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>windsms homepage mockup</title>{FONTS}
<link rel="stylesheet" href="homepage.css"><style>body{{margin:0}}</style></head>
<body>{BODY.replace(' data-skip', '')}</body></html>
'''
open(OUT + '/preview.html', 'w').write(preview)
for name, s in [('hero-scene', hero_scene()), ('step-contacts', step_contacts()), ('step-write', step_write()),
                ('step-send', step_send()), ('kito-wave', kito_wave())]:
    open(f'{OUT}/svg/{name}.svg', 'w').write(s + '\n')
print('words:', len(words))
print(' '.join(words))
print('main bytes', len(main), 'css bytes', len(CSS))
