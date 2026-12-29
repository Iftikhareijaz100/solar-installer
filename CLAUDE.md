# SolarRequests: handoff notes

Read this before changing anything. Last updated: 28 December 2026.

**This repository is public.** Never put passwords, keys, account numbers, private
emails, customer data or visitor figures in any file or commit message, including this one.

## What this is

https://solarrequests.com is the website of SolarRequests, for solar installation
companies in Pakistan. The goal of the site is that an owner contacts us through the
form or WhatsApp. The offer is a done-for-you office service, with free checks as the
second draw. There is also a private owner dashboard (`/admin`) and a client app (`/app`).

## Rules from the owner

Site and copy:
- English only, in plain words a busy business owner understands.
- Honest copy: state limits, promise no results or savings, no invented reviews or prices.
- Public pages never say "AI", "AI agent", "AI automation" or "AI tool".
- No yellow-looking colour scheme. See `DESIGN.md` for the design.
- WhatsApp: 0315 2552692 (`wa.me/923152552692`).
- Keep it fast on phones and laptops. Do not break animations or SEO.

How to work with the owner:
- Keep replies short and plain. Give one clear recommendation.
- Say so when a request rests on a wrong fact, and check facts before stating them.
- Point out anything important that was missed, and say what you added.
- Do not repeat the same Search Console points again and again.

Ask first, every time:
- Before pushing or merging to `main`. It publishes to the live site.
- Before creating cron jobs, DNS records, mailboxes or accounts.
- Before deleting data. No destructive git commands.

Never:
- Type passwords or keys into pages. The owner signs in. Keys go in the `/admin` box.
- Read server settings or the database to get keys.
- Touch the owner's other projects or their databases.

## How publishing works

1. Push to `main`.
2. `.github/workflows/hostinger.yml` builds the site, adds `hostinger/.htaccess` and
   `hostinger/api/*.php`, pushes the result to the `hostinger` branch, and tells
   IndexNow which pages changed.
3. Hostinger deploys that branch by itself. It was live about 2 minutes after a push.

Do not edit the `hostinger` branch by hand. Work done on another branch is not live
until it reaches `main`.

## Code map

| Path | What it holds |
|---|---|
| `src/pages`, `src/components`, `src/layouts` | Astro 7 static site |
| `src/posts/*.md` | Blog articles |
| `src/site.js` | Name, phone, dates, export rate (`BUYBACK`) |
| `src/lib` | Calculations (bill, solar, money, net billing) |
| `src/scripts/fx.js`, `motion.js` | Animation and smooth scroll |
| `src/wb` | Free-check workbench used inside the client app |
| `hostinger/api` | PHP and MySQL backend (see `README.md`) |
| `scripts` | Share images, workbench bundle, IndexNow |

Not used by the live site: `api/*.js`, `vercel.json`, `supabase/`. Leave them alone
unless the owner asks to remove them. Private server settings are not in git; the
`README.md` says where they live.

## Checks before publishing

```bash
npm ci
npm run build
node --test tests/logic.test.mjs                 # 16 passed on 28 Dec 2026
for f in hostinger/api/*.php; do php -l "$f"; done   # if PHP is installed
```

Also look at changed pages at phone width (390px) and laptop width (1366px).

## Easy things to get wrong

- After editing `src/wb` or the `bill`, `solar` or `money` files in `src/lib`, run
  `npm run build:wb`. `hostinger/api/_wb_js.php` is generated; never edit it by hand.
- After adding a blog post, copy the frontmatter style of an existing post, then run
  `python3 scripts/make-og.py` (needs Python Playwright) and commit the new image.
- `src/pages/sitemap.xml.js` holds hand-set dates for pages that are not blog posts.
  Change a date only when that page's content changed.
- `SITE.rulesChecked` in `src/site.js` also shows as the privacy page's "Last updated".
- The export rate is in `BUYBACK` and also written inside articles and pages. When it
  changes, search all of `src` and `public` for the old figure.

## Done

- Site rebuilt: service-first home page, menu, colours, motion, phone layout, speed.
- Owner dashboard, client app, contact form, visit counts on Hostinger.
- SEO basics: titles, structured data, sitemap, robots, share images, `llms.txt`,
  IndexNow. Google Search Console and Bing Webmaster Tools are connected.
- Tool pages: net billing calculator, string voltage calculator, bill check. Eight guides.
- Security: headers, blocked hidden and private files, sign-in limits. A search of the
  git history on 24 December found no passwords or keys.
- 24 December: export rate corrected to Rs 8.13 (NEPRA, 5 December 2026). One real
  bill also showed 5.5% income tax taken off the export credit.

## Next

1. **Article 1**, waiting on the owner for a real net billing bill with name and
   reference number hidden. Title idea: "Net billing bill explained: why 18,000
   exported units can still cost Rs 4 lakh". Answer first: imported units cost about
   Rs 50 with taxes, exported units earn Rs 8.13. Link the calculator, rate guide and
   rules guide. With only one real bill, say so in the article.
2. **A named human author** with a real photo and two true lines of experience
   (the owner to provide). This is the main SEO gap.
3. **Five questions** that installers or customers really ask (the owner to provide).
4. **January 2027:** check whether NEPRA has set a new export rate.
5. Recheck the rules, then update `SITE.rulesChecked` (still 18 December 2026).
6. Small known item, left on purpose: an accessibility warning on the `tabpanel` role
   of `#pan-setup`.

## Article plan

One article every two weeks, published only after the owner approves it.

Topics in order: (1) the net billing bill, above; (2) old agreement: what happens if
panels are added; (3) 10 kW hybrid with spare units: export or bigger battery;
(4) zero exported units and the Export MDI check; (5) stuck green meter file;
(6) can a 6 kW system run two ACs; (7) preventing solar fires; (8) battery for a
1 ton AC overnight.

Steps: find a real question; check what Google's top pages miss; write a brief; get
something real (bill, photo, price, job story); draft plainly with the answer first;
check every fact and sum; search key sentences for copying; owner reads; publish.

Skip: fake panel spotting, daily panel prices, "what is net metering".

## Keeping this file current

At the end of each piece of work, update "Done", "Next" and the date at the top.
