// Tells Bing and the other IndexNow search engines which pages are new or changed. Google does not use IndexNow.
// Run by the build workflow after a publish: node scripts/indexnow.mjs <old sitemap> <new sitemap>
// The key is public by design: it only proves the sender controls the site.
import { readFileSync, existsSync } from 'node:fs';
const HOST = 'solarrequests.com';
const KEY = '804d80174c34b4230f289d177f9825c4';
const read = (f) => {
  if (!f || !existsSync(f)) return new Map();
  return new Map([...readFileSync(f, 'utf8').matchAll(/<loc>(.*?)<\/loc><lastmod>(.*?)<\/lastmod>/g)].map((m) => [m[1], m[2]]));
};
const [oldFile, newFile, flag] = process.argv.slice(2);
const before = read(oldFile);
const now = read(newFile);
const changed = [...now].filter(([u, d]) => before.get(u) !== d).map(([u]) => u);
if (!changed.length) { console.log('No changed pages.'); process.exit(0); }
console.log(`Changed pages:\n${changed.join('\n')}`);
if (flag === '--dry') process.exit(0);

// Wait until the live site serves the new version, so nobody is sent to an old or missing page
const want = readFileSync(newFile, 'utf8').trim();
let live = false;
for (let i = 0; i < 20 && !live; i++) {
  await new Promise((r) => setTimeout(r, 15000));
  try { live = (await (await fetch(`https://${HOST}/sitemap.xml?t=${Date.now()}`, { cache: 'no-store' })).text()).trim() === want; } catch {}
}
if (!live) { console.log('::warning::The live site has not updated yet, so nothing was sent.'); process.exit(0); }
const res = await fetch('https://api.indexnow.org/indexnow', {
  method: 'POST', headers: { 'Content-Type': 'application/json; charset=utf-8' },
  body: JSON.stringify({ host: HOST, key: KEY, keyLocation: `https://${HOST}/${KEY}.txt`, urlList: changed }),
});
console.log(`IndexNow answered ${res.status}`);
