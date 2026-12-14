// Anonymous visit counter: stores only the page path and the date. No cookies, no IP address.
const URL_ = process.env.SUPABASE_URL;
const KEY = process.env.SUPABASE_PUBLISHABLE_KEY;
const BOT = /bot|crawl|spider|slurp|preview|lighthouse|headless|facebookexternalhit|whatsapp|curl|wget/i;

export async function POST(request) {
  const none = new Response(null, { status: 204, headers: { 'cache-control': 'no-store' } });
  if (!URL_ || !KEY) return none;
  if (BOT.test(request.headers.get('user-agent') || '')) return none;
  let path = '';
  try { path = String((await request.json()).path || ''); } catch { return none; }
  path = path.replace(/\/+$/, '') || '/';
  if (!/^\/[a-z0-9-]{0,40}$/.test(path)) return none;
  try {
    await fetch(`${URL_}/rest/v1/rpc/count_visit`, {
      method: 'POST',
      headers: { apikey: KEY, authorization: `Bearer ${KEY}`, 'content-type': 'application/json' },
      body: JSON.stringify({ p_path: path }),
    });
  } catch {}
  return none;
}
