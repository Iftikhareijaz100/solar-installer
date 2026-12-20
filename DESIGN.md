# SolarRequests site: design plan (December 2026 rebuild)

## Idea
One working day at a solar company, sunrise to sunset. The sun's path across the sky is the
thread that runs through the page: it rises in the hero, crosses the sky in the pinned
"day at your office" story, and sets in the footer.

## What the page must make clear (in this order)
1. We do the office work for solar companies (service, done for you).
2. You can see it working right now (bill photo to quotation demo).
3. The pain we remove, and the 2026 rules that make the paperwork harder.
4. What a day looks like with us (pinned story).
5. The list of jobs we take over.
6. Five free checks included in the account (never called "AI" on the site).
7. How it starts, what we never do, the price, guides, questions, contact.

## Section map (home)
Hero (dark dawn sky, live roof scene) -> ticker -> demo bench -> pain bubbles ->
2026 rules with count-up numbers (dark) -> day story (pinned, sky changes) ->
jobs list -> free checks workbench (tabs) -> phones vs us comparison (dark) ->
how it starts -> promises -> price band -> guides -> FAQ -> contact (dark) -> footer (sunset).

## Colour
night #0b1530 · night-2 #101c47 · solar blue #2f5bff (the one UI accent) · day #f8fafc ·
day-2 #eef3f9 · ink #0b1530 · WhatsApp green only for chat.
Warm gold (#ffcf66) and dawn peach (#ffb48a) appear only inside sun and sky drawings.

## Type
Geist for everything, tight tracking on display sizes. Geist Mono for numbers and times.

## Motion rules
- One clock: GSAP ticker + Lenis (fx.js). Components only toggle classes or set CSS variables.
- Signature: the pinned day story (sun on an arc, sky colour shifts, phone screens change).
- Second: the demo bench (scan beam, fields fill, check, approve).
- Everything else: word-rise headings, reveals, card tilt, button shine, count-ups.
- Curved horizon edges between sections.
- Reduced motion: no pin, no loops, everything visible.
- Phones: day story becomes a stacked list with each step's screen.

## Honesty rules (unchanged)
Samples are labelled as samples. No savings promises, no fake reviews, no invented prices:
quotation totals say "from your rate sheet".
