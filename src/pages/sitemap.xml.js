import { SITE, TOOLS } from '../site.js';

export function GET() {
  const paths = ['/', '/tools', ...TOOLS.map((t) => `/${t.slug}`), '/services', '/rules', '/contact', '/privacy', '/terms'];
  const day = new Date().toISOString().slice(0, 10);
  const body = `<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
${paths.map((p) => `  <url><loc>${SITE.url}${p}</loc><lastmod>${day}</lastmod></url>`).join('\n')}
</urlset>
`;
  return new Response(body, { headers: { 'Content-Type': 'application/xml; charset=utf-8' } });
}
