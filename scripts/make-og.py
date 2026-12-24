# Draws the 1200x630 share images (WhatsApp, Facebook, X, LinkedIn previews) into public/og/.
# Run: python3 scripts/make-og.py   (needs Playwright + Chrome). Re-run after adding a blog post.
import re, pathlib, html
from playwright.sync_api import sync_playwright
ROOT = pathlib.Path(__file__).resolve().parent.parent
FONTS = (ROOT / 'public/fonts').as_uri()
pages = [
  ('home', 'Back office for solar companies in Pakistan', 'Your office work, done for you.', 'Quotations · Customer records · Follow-ups · Net metering files'),
  ('free-checks', 'Free for installers', 'Five free checks for solar installers.', 'String voltage · Bill check · Quotation · Inverter errors · Load extension'),
  ('pricing', 'Pricing', 'Free for 14 days. Then one price in rupees, in writing.', 'No card · No contract · Stop any time'),
  ('solar-software', 'Solar software', 'CRM and quotation software for solar installers.', 'Quotes · Customers · Net billing files · After-sales'),
  ('net-billing-calculator', 'Free tool', 'Net billing calculator for Pakistan.', 'Import cost · Export credit · Battery'),
  ('string-voltage-calculator', 'Free tool', 'Solar string voltage calculator.', 'Cold-morning voltage · MPPT range · Current'),
  ('electricity-bill-check', 'Free tool', 'Electricity bill check.', 'Units · Readings · Phase · Correction letter'),
  ('contact', 'Free setup call', 'Tell us about your solar company.', 'WhatsApp 0315 2552692'),
  ('blog', 'Guides and news', 'Guides and news for solar installers in Pakistan.', 'Rules · Installer guides · Running the business'),
]
for f in sorted((ROOT / 'src/posts').glob('*.md')):
    t = f.read_text(encoding='utf-8')
    title = re.search(r'^title: "(.*)"$', t, re.M).group(1)
    cat = re.search(r'^category: "(.*)"$', t, re.M).group(1)
    pages.append(('blog-' + f.stem, cat, title, 'solarrequests.com/blog'))
TPL = '''<!doctype html><html><head><style>
@font-face{{font-family:G;src:url({fonts}/geist.woff2)}}@font-face{{font-family:GM;src:url({fonts}/geist-mono.woff2)}}
*{{margin:0;box-sizing:border-box}}body{{width:1200px;height:630px;font-family:G;color:#fff;overflow:hidden;
background:radial-gradient(700px 420px at 92% 8%,rgba(255,214,140,.35),transparent 60%),radial-gradient(900px 600px at 100% 100%,rgba(61,107,255,.55),transparent 65%),linear-gradient(135deg,#0b1530 0%,#132462 60%,#2349e8 120%)}}
.grid{{position:absolute;inset:0;background-image:linear-gradient(rgba(157,181,255,.07) 1px,transparent 1px),linear-gradient(90deg,rgba(157,181,255,.07) 1px,transparent 1px);background-size:48px 48px}}
.sun{{position:absolute;right:120px;top:70px;width:120px;height:120px;border-radius:50%;background:radial-gradient(circle,#fff6d6 0 35%,#ffd987 70%);box-shadow:0 0 90px 30px rgba(255,214,140,.35)}}
.pv{{position:absolute;right:-40px;bottom:-30px;display:grid;grid-template-columns:repeat(5,120px);gap:10px;transform:perspective(900px) rotateX(48deg) rotateZ(-14deg)}}
.pv i{{height:74px;border-radius:6px;background:linear-gradient(135deg,#3d6bff,#1b2f9e);box-shadow:inset 0 0 0 2px rgba(157,181,255,.6)}}
.in{{position:absolute;left:72px;top:64px;right:400px;bottom:64px;display:flex;flex-direction:column}}
.k{{display:inline-flex;align-items:center;gap:12px;font-size:24px;font-weight:600;color:#c9d6ff}}.k:before{{content:"";width:12px;height:12px;border-radius:50%;background:#9db5ff;box-shadow:0 0 16px #9db5ff}}
h1{{margin-top:28px;font-size:{size}px;line-height:1.05;letter-spacing:-.035em;font-weight:700}}
.s{{margin-top:auto;font:500 22px GM;color:#b8c6f0}}
.b{{position:absolute;left:72px;bottom:28px;display:none}}
.brand{{position:absolute;right:72px;bottom:44px;font-size:30px;font-weight:700;letter-spacing:-.03em;display:flex;align-items:center;gap:12px;background:rgba(11,21,48,.55);padding:12px 20px;border-radius:16px;backdrop-filter:blur(6px)}}
.brand span{{width:22px;height:22px;border-radius:50%;background:radial-gradient(circle,#fff6d6 0 30%,#ffc53d 70%)}}
</style></head><body><div class="grid"></div><div class="sun"></div><div class="pv">{pv}</div>
<div class="in"><p class="k">{k}</p><h1>{h}</h1><p class="s">{s}</p></div><div class="brand"><span></span>SolarRequests</div></body></html>'''
out = ROOT / 'public/og'
out.mkdir(exist_ok=True)
with sync_playwright() as p:
    b = p.chromium.launch(executable_path='/usr/bin/google-chrome', args=['--no-sandbox', '--allow-file-access-from-files'])
    pg = b.new_page(viewport={'width': 1200, 'height': 630})
    for slug, k, h, s in pages:
        size = 78 if len(h) < 34 else 64 if len(h) < 60 else 54
        doc = TPL.format(fonts=FONTS, pv='<i></i>' * 15, k=html.escape(k), h=html.escape(h), s=html.escape(s), size=size)
        tmp = out / '_tmp.html'; tmp.write_text(doc, encoding='utf-8')
        pg.goto(tmp.as_uri()); pg.wait_for_timeout(250)
        pg.screenshot(path=str(out / f'{slug}.jpg'), type='jpeg', quality=84)
        print('og', slug)
    tmp.unlink()
    b.close()
