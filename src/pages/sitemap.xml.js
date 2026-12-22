import { SITE } from '../site.js';
import { POSTS } from '../blog.js';

export function GET() {
  const pages = [
    ['/', '1.0', 'weekly'],
    ['/free-checks', '0.9', 'monthly'],
    ['/string-voltage-calculator', '0.9', 'monthly'],
    ['/electricity-bill-check', '0.9', 'monthly'],
    ['/solar-software', '0.9', 'monthly'],
    ['/pricing', '0.8', 'monthly'],
    ['/blog', '0.9', 'weekly'],
    ...POSTS.map((p) => [`/blog/${p.slug}`, '0.7', 'monthly', p.updated || p.date]),
    ['/contact', '0.7', 'yearly'],
    ['/about', '0.6', 'yearly'],
    ['/limits', '0.5', 'yearly'],
    ['/privacy', '0.3', 'yearly'],
    ['/terms', '0.3', 'yearly'],
  ];
  const today = new Date().toISOString().slice(0, 10);
  const body = `<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
${pages
  .map(([p, pr, cf, lm]) => `  <url><loc>${SITE.url}${p === '/' ? '/' : p}</loc><lastmod>${lm || today}</lastmod><changefreq>${cf}</changefreq><priority>${pr}</priority></url>`)
  .join('\n')}
</urlset>
`;
  return new Response(body, { headers: { 'Content-Type': 'application/xml; charset=utf-8' } });
}
