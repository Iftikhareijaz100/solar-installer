# SolarRequests website

Marketing site for SolarRequests: AI tools and automation for solar installation companies in Pakistan.

- Static site built with Astro (`npm run build` → `dist/`). Live at https://solarrequests.com on Hostinger.
- Fonts are self-hosted in `public/fonts`. No third-party scripts.

## Backend (Hostinger, MySQL + PHP)

Everything runs on the Hostinger plan. No outside services.

- `hostinger/api/contact.php` saves the contact form to MySQL, limits floods (5 per hour per visitor), skips duplicates, and emails the owner.
- `hostinger/api/visit.php` keeps anonymous page counts (path + day only).
- `hostinger/api/admin.php` (+ `_adm_layout.php`, `_adm_views.php`) is the private owner dashboard at `/admin`: password plus an emailed 6-digit code for any new device or address, trusted-device list, analytics, requests, settings. Admin password, alert email and switches live in the database (`sr_settings`), never in Git. `visit.php` stores page views, time, scroll and clicks (no IP); `contact.php` also stores IP/device with a request.
- `hostinger/api/cron.php` runs daily from a Hostinger cron job: deletes requests 24 months after their last update (unless Customer), clears old rate-limit rows, emails a short summary.
- `hostinger/api/_db.php` holds the shared code and creates the tables on first use.
- `.github/workflows/hostinger.yml` builds the site and copies `hostinger/` into the `hostinger` branch, which Hostinger deploys.

Private settings are not in Git. They live in `public_html/api/config.local.php` on the server (blocked from the web by `.htaccess`), or in `solarrequests-config.php` one level above `public_html`:

```php
<?php return [
  'DB_HOST' => '127.0.0.1', 'DB_NAME' => '...', 'DB_USER' => '...', 'DB_PASS' => '...',
  'ADMIN_HASH' => '<output of password_hash()>',
  'HASH_SECRET' => '<random string>',
  'NOTIFY_EMAIL' => 'you@example.com',
];
```

## Vercel copy

`api/contact.js` and `api/visit.js` are the older Supabase versions used only by the Vercel preview. They are not configured, so the form there shows the WhatsApp fallback. The live site does not use them.

## Keeping the rules section honest

The 2026 rules summary on the home page and the `rulesChecked` date in `src/site.js` must be reviewed whenever NEPRA or a DISCO changes the net billing rules.
