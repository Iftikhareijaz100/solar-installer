import { SITE } from '../site.js';
import { POSTS } from '../blog.js';

export function GET() {
  const pages = [
    ['/', '1.0', 'weekly'],
    ['/free-checks', '0.9', 'monthly', '2026-12-24'],
    ['/net-billing-calculator', '0.9', 'monthly', '2026-12-24'],
    ['/string-voltage-calculator', '0.9', 'monthly'],
    ['/electricity-bill-check', '0.9', 'monthly'],
    ['/solar-software', '0.9', 'monthly'],
    ['/pricing', '0.8', 'monthly'],
    ['/blog', '0.9', 'weekly'],
    ...POSTS.map((p) => [`/blog/${p.slug}`, '0.7', 'monthly', p.updated || p.date]),
    ['/contact', '0.7', 'yearly'],
    ['/about', '0.6', 'yearly'],
    ['/limits', '0.5', 'yearly', '2026-12-24'],
    ['/privacy', '0.3', 'yearly'],
    ['/terms', '0.3', 'yearly'],
  ];
  // Pages without a date of their own: change this when their content changes
  const changed = '2026-12-22';
  const body = `<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
${pages
  .map(([p, pr, cf, lm]) => `  <url><loc>${SITE.url}${p === '/' ? '/' : p}</loc><lastmod>${lm || changed}</lastmod><changefreq>${cf}</changefreq><priority>${pr}</priority></url>`)
  .join('\n')}
</urlset>
`;
  return new Response(body, { headers: { 'Content-Type': 'application/xml; charset=utf-8' } });
}
