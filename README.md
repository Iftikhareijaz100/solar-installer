# SolarRequests website

Free tools for solar installers in Pakistan, plus a page selling AI automation work. Live at https://solarrequests.com on Hostinger.

- Static site built with Astro (`npm run build` → `dist/`). Fonts are self-hosted. No third-party scripts.
- Calculation logic is in `src/lib/`, checked with `node --test tests/*.test.mjs`.
- Each tool is a page in `src/pages/` plus a script in `src/scripts/tools/`. The tool list, contact number and rules date are in `src/site.js`.

## Backend (Hostinger, PHP + MySQL)

- `hostinger/api/tool.php` sends tool photos or text to the AI provider and returns structured data. Prompts are fixed on the server (`_tasks.php`). Photos are not saved. Daily limits per visitor and for the whole site; with no database or no AI key it refuses.
- `hostinger/api/_ai.php` holds the AI connection (any OpenAI-compatible endpoint). The key is stored encrypted and set in the admin panel.
- `hostinger/api/contact.php` saves the contact form and emails the owner. `visit.php` keeps anonymous page counts.
- `hostinger/api/admin.php` is the owner panel at `/admin`: password plus an emailed code for new devices. "Tools and AI" has the AI key, the on/off switch, daily limits and the last 7 days of use.
- `hostinger/api/cron.php` runs daily from a Hostinger cron job and deletes old records.
- `.github/workflows/hostinger.yml` builds on every push to `main` and publishes to the `hostinger` branch, which Hostinger deploys.

Private settings are not in Git. They live in `public_html/api/config.local.php` on the server (blocked by `.htaccess`), or in `solarrequests-config.php` one level above `public_html`.

## Keep the rules page honest

Review `src/pages/rules.astro` and `rulesChecked` in `src/site.js` whenever NEPRA or a DISCO changes the net billing rules.

## Old version

The previous site and installer app are on the branch `backup-before-tools-rebuild`. Their database tables were not deleted.
