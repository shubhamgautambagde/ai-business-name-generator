# AI Business Name Generator (008)

Core PHP 8.3+ / MySQL 8 / vanilla CSS+JS. No frameworks, no Composer, no build step.
Entrepreneurs enter an industry + keyword brief, review scored name ideas, filter by
style, shortlist favorites, compare up to 4, check domains live via public RDAP, and
export a CSV / printable report for independent trademark review.

## What is implemented (verified scope)

- **Brief → suggestions**: industry, up to 5 keywords, 8 naming styles, tone, length
  preference. Built-in naming engine scores memorability/pronounceability; optional
  owner-configured AI endpoint (OpenAI-compatible) is tried first, with the source
  labelled on the results page and honest fallback on any provider failure.
- **Style/score filters**, "generate more" (seeded fresh set), copy-to-clipboard.
- **Favorites / shortlist** preserved per owner; **comparison table** (2–4 names).
- **Domain check**: RDAP against fixed registry hosts (Verisign for .com/.net,
  rdap.org otherwise), allow-listed TLDs, timestamped results. Provider failure →
  **unknown**, never a guessed "available". 404 → "likely available, confirm at a
  registrar". **No result is trademark/legal clearance** (stated in UI + exports).
- **Export report**: CSV and printable HTML, with the legal disclaimer included.
- **Per-day generation limit** enforced server-side (free/premium, admin-editable),
  counted by owner + IP hash.
- **Accounts** (DB mode): register/login/logout, password reset by emailed token
  (only when owner enables mail; otherwise an honest "not enabled" message),
  dashboard with real counts, admin area (settings + audit log).
- **Demo mode**: with no DB configured the app still runs fully on session storage,
  clearly banner-labelled; accounts/admin are disabled, not faked. If a DB is
  configured but unreachable, the app says so instead of pretending to save.
- **Security**: PDO prepared statements, owner-scoped queries (IDOR-safe), CSRF tokens,
  `password_hash`, session regeneration on login, HttpOnly/SameSite cookies (+Secure
  on HTTPS), CSP/security headers, output escaping, SSRF-safe RDAP (fixed hosts),
  audit log, noindex on private pages, sitemap/robots, SEO meta/OG on public pages.
- **Pricing page** from config; **no payment gateway is bundled** — premium shows an
  honest "payment not enabled" state until the owner picks a gateway and integrates
  hosted checkout + verified webhooks (see Roadmap). No fake transactions anywhere.

## Page map & roles

| Route (`index.php?r=`) | Who | Purpose |
|---|---|---|
| home | guest/user | Brief form + how it works |
| generate (POST) | guest/user | Validate, enforce daily limit, create brief |
| results?id= | owner only | Suggestions, style/score filters, domain checks, shortlist toggles |
| shortlist / compare | owner only | Favorites, last domain status, 2–4 comparison |
| export?format=csv\|html | owner only | Shortlist report download |
| pricing / faq / privacy / terms / contact | public | Config-driven pricing; privacy/terms are owner-review placeholders |
| register / login / forgot / reset / dashboard | user (DB mode) | Account + real metrics + brief history |
| admin | admin (DB mode) | Counts, site/limit settings, audit log |
| domain (POST, JSON) | guest/user | RDAP check, CSRF-protected |
| sitemap / robots / health | public | SEO + ops |

Roles: `guest` (session owner key), `user`, `admin` (`users.role`). Every record is
scoped by `owner_key` (`u<id>` or `g<session-hash>`); cross-owner IDs return 404/null.

## Database

`database/schema.sql` — InnoDB/utf8mb4, UTC timestamps: `users`,
`password_reset_tokens`, `naming_briefs`, `name_suggestions`, `shortlists`,
`shortlisted_names` (unique per owner+suggestion), `domain_checks`, `reports`,
`usage_events`, `settings`, `audit_logs`. Omitted deliberately (documented in the SQL):
workspaces/RBAC tables, plans/subscriptions/payments/webhooks (no gateway chosen),
notifications, job queue. Money, when billing is added, must be DECIMAL + currency code.

## Install

**Quick demo (no DB):**
```bash
php -S localhost:8080 -t public
# open http://localhost:8080 — session demo mode
```

**Production / cPanel:**
1. Create a MySQL 8 database + least-privilege user in your host panel.
2. Upload the project; set the domain **document root to `public/`** (keep `config/`,
   `app/`, `storage/` outside web root; the root `.htaccess` is only a fallback).
3. Select PHP 8.3+ with PDO MySQL, cURL, mbstring, OpenSSL, JSON.
4. Visit `/install/` (temporarily expose it if docroot is `public/` — e.g. copy it
   under `public/install/` for setup, or run the SQL manually and copy
   `config/config.example.php` → `config/config.php` with your DB details, then
   insert an admin user). The installer imports the schema, creates the first admin,
   writes `config/config.php`, and locks itself.
5. **Delete `install/`**, enable HTTPS, set `site_url`, `support_email`, real pricing
   and privacy/terms text in config/pages.
6. Optional cron: `php scripts/cron/cleanup.php` daily (token/usage/audit retention).
7. Backups: `mysqldump` the database + copy `config/` and `storage/`; test a restore.

**Optional AI provider:** set `ai.endpoint`, `ai.api_key`, `ai.model` in
`config/config.php` after verifying that provider's current docs, pricing, terms and
rate limits. Keys stay server-side only. Empty = built-in generator.

## Tests

```bash
php tests/run.php        # generator, filters, slug/domain validation, honest AI fallback
find . -name '*.php' -exec php -l {} \;
```
Manual acceptance checks: generate → shortlist → reload (preserved) → compare →
domain check for a registered name (e.g. a big brand slug) vs a nonsense slug vs
offline (unknown) → export both formats → hit the daily limit (set it to 1 in admin)
→ try opening another session's `results?id=` (404).

## Known limitations

- Guest (pre-login) DB rows are not migrated into an account on login; shortlist after
  logging in for cross-device persistence. Session demo data dies with the session.
- No payment gateway, invoices, or subscription lifecycle yet (by design — owner must
  choose a gateway; plan flag exists on `users.plan`).
- RDAP coverage varies by TLD; some registries rate-limit — result shows "unknown".
- Login throttling is per-session; add server-level IP rate limiting in production.
- Privacy/terms/contact content and pricing are owner-supplied placeholders.

## Roadmap (prioritized)

1. Owner-chosen payment gateway (hosted checkout, signed webhooks, idempotent
   subscription states, receipts) + premium report.
2. Guest→account data migration on login; multiple named shortlists with notes.
3. Trademark-search links per jurisdiction (link-out only, still no clearance claim).
4. Registrar price/availability API (owner contract) beside RDAP status.
5. Logo/monogram previews, saved comparisons, email report delivery.

## Live demo & pricing

- **Static demo:** https://shubhamgautambagde.github.io/ai-business-name-generator/demo/
  This is a visual preview only. The full app is PHP 8.3+ / MySQL 8 and needs
  your own hosting; it does not run on GitHub Pages.
- **Pricing (INR, owner-editable in `config/config.example.php`):**
  Free ₹0 forever (20 generations/day) · Premium ₹999/month (200 generations/day).
  No payment gateway is bundled — Premium shows an honest "payment not enabled"
  state until the owner integrates hosted checkout with verified webhooks.
