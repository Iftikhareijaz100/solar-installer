import { SITE, TOOLS } from '../site.js';
import { FREE_TOOLS } from '../free-tools.js';

export function GET() {
  const pages = [
    ['/', '1.0', 'weekly'],
    ...TOOLS.map((t) => [`/${t.slug}`, '0.8', 'monthly']),
    ['/tools', '0.9', 'monthly'],
    ['/free-tools', '0.9', 'monthly'],
    ...FREE_TOOLS.map((t) => [`/${t.slug}`, '0.8', 'monthly']),
    ['/how-it-works', '0.8', 'monthly'],
    ['/pricing', '0.8', 'monthly'],
    ['/trial', '0.8', 'monthly'],
    ['/rules', '0.7', 'monthly'],
    ['/limits', '0.7', 'monthly'],
    ['/terms', '0.3', 'yearly'],
    ['/contact', '0.6', 'yearly'],
    ['/privacy', '0.3', 'yearly'],
  ];
  const today = new Date().toISOString().slice(0, 10);
  const body = `<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
${pages
  .map(([p, pr, cf]) => `  <url><loc>${SITE.url}${p === '/' ? '/' : p}</loc><lastmod>${today}</lastmod><changefreq>${cf}</changefreq><priority>${pr}</priority></url>`)
  .join('\n')}
</urlset>
`;
  return new Response(body, { headers: { 'Content-Type': 'application/xml; charset=utf-8' } });
}
