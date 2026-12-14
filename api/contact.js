// Saves contact form requests to Supabase.
// Uses the publishable key: the table only allows INSERT for anonymous callers (row level security),
// so the key cannot be used to read anything back.
const URL_ = process.env.SUPABASE_URL;
const KEY = process.env.SUPABASE_PUBLISHABLE_KEY;

const clean = (v, max) => (typeof v === 'string' ? v.replace(/[\u0000-\u001f\u007f]/g, ' ').trim().slice(0, max) : '');

async function readBody(request) {
  const type = request.headers.get('content-type') || '';
  if (type.includes('application/json')) return request.json();
  const form = await request.formData();
  return Object.fromEntries(form);
}

function reply(request, status, data) {
  const wantsJson = (request.headers.get('accept') || '').includes('application/json');
  if (wantsJson) return Response.json(data, { status, headers: { 'cache-control': 'no-store' } });
  // Form posted without JavaScript: send the visitor back to a page
  const to = data.ok ? '/contact?sent=1' : '/contact?error=1';
  return new Response(null, { status: 303, headers: { location: to } });
}

export async function POST(request) {
  let body;
  try { body = await readBody(request); } catch { return reply(request, 400, { ok: false, error: 'bad request' }); }

  // Spam checks: hidden field must be empty, and a human takes more than 3 seconds to fill the form
  if (clean(body.website, 200)) return reply(request, 200, { ok: true });
  const started = Number(body.started);
  if (started && Date.now() - started < 3000) return reply(request, 200, { ok: true });

  const row = {
    name: clean(body.name, 80),
    company: clean(body.company, 120),
    phone: clean(body.phone, 20),
    city: clean(body.city, 60),
    team_size: clean(body.team_size, 40) || null,
    interest: clean(body.interest, 60) || null,
    message: clean(body.message, 2000) || null,
    consent: body.consent === 'yes' || body.consent === true,
  };
  const digits = row.phone.replace(/\D/g, '');
  if (!row.name || !row.company || !row.city || digits.length < 10 || digits.length > 15 || !row.consent)
    return reply(request, 422, { ok: false, error: 'missing fields' });

  if (!URL_ || !KEY) return reply(request, 503, { ok: false, error: 'not configured' });

  const res = await fetch(`${URL_}/rest/v1/contact_requests`, {
    method: 'POST',
    headers: { apikey: KEY, authorization: `Bearer ${KEY}`, 'content-type': 'application/json', prefer: 'return=minimal' },
    body: JSON.stringify(row),
  });
  if (!res.ok) return reply(request, 502, { ok: false, error: 'save failed' });
  return reply(request, 200, { ok: true });
}

export function GET() {
  return new Response('Method not allowed', { status: 405, headers: { allow: 'POST' } });
}
