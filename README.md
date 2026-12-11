# SolarRequests website

Marketing site for SolarRequests: AI tools and automation for solar installation companies in Pakistan.

- Static site built with Astro (`npm run build` → `dist/`), deployed on Vercel.
- Fonts are self-hosted in `public/fonts`. No third-party scripts.
- `api/contact.js` saves the contact form to Supabase. `api/visit.js` keeps anonymous page counts (path + day only).
- Database schema: `supabase/migrations/001_init.sql`.

## Environment variables (Vercel)

| Name | Value |
|---|---|
| `SUPABASE_URL` | Project URL, e.g. `https://<ref>.supabase.co` |
| `SUPABASE_PUBLISHABLE_KEY` | Publishable (anon) key. The tables only allow inserts and the counter function, so this key cannot read data. |

## Reading the data

In the Supabase dashboard → Table editor: `contact_requests` (form messages) and `page_visits` (daily counts per page).

## Keeping the rules section honest

The 2026 rules summary on the home page and the `rulesChecked` date in `src/site.js` must be reviewed whenever NEPRA or a DISCO changes the net billing rules.
