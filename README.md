<div align="center">

# NameForge AI — AI Business Name Generator

**Find a business name worth building on.**

Enter your industry and keywords, review scored name ideas across eight naming styles, check domains live via RDAP, shortlist favorites, compare them side by side, and export a report for independent trademark review.

[![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![MySQL 8](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)](https://www.mysql.com/)
[![No framework](https://img.shields.io/badge/Core%20PHP-No%20framework%2C%20no%20build%20step-2ea44f)](#-tech-stack)
[![Live Demo](https://img.shields.io/badge/Live%20Demo-Try%20it%20now-ff6b35)](https://shubhamgautambagde.github.io/ai-business-name-generator/demo/)

### 🚀 [Live Demo →](https://shubhamgautambagde.github.io/ai-business-name-generator/demo/)

**A working interactive demo — try the tools in your browser.** Generate scored names from your brief, save favorites, compare finalists, run an optional live `.com` RDAP check, and export a CSV or printable report. No account needed.

</div>

---

## ✨ Features

### Generate
- **Brief-driven suggestions** — 15 industries, up to 5 keywords, 8 naming styles (Modern, Premium, Playful, Minimal, Bold, Eco, Classic, Tech), plus tone and length preference.
- **Scored ideas** — the built-in naming engine scores memorability and pronounceability. An optional owner-configured AI endpoint (OpenAI-compatible) is tried first, with the source labeled on the results page and honest fallback to the built-in generator on any provider failure.
- **Style/score filters**, "generate more" for a seeded fresh set, and copy-to-clipboard.

### Check & decide
- **Live RDAP domain checks** — against fixed registry hosts (Verisign for `.com`/`.net`, rdap.org otherwise) for allow-listed extensions, with timestamped results. Provider failure shows **"unknown"**, never a guessed "available"; a clear result reads **"likely available, confirm at a registrar"**.
- **Favorites & shortlist** preserved per owner, with a **comparison table** for 2–4 names (score, style, tagline, last domain status).
- **Exportable report** — CSV and printable HTML, with the legal disclaimer included, ready for independent trademark review.

### Accounts & admin
- **Accounts** (database mode): register/login/logout, dashboard with real counts, brief history, and password reset by emailed token when the owner enables mail (otherwise an honest "not enabled" message).
- **Server-enforced daily generation limit** (Free/Premium, admin-editable), counted by owner + IP hash.
- **Admin area** — counts, site/limit settings, and an audit log.
- **Demo mode** — with no database configured, the app still runs fully on session storage, clearly banner-labeled; accounts/admin are disabled, not faked. If a database is configured but unreachable, the app says so instead of pretending to save.

## 🛠 Tech Stack

| Layer | Technology |
|---|---|
| Backend | Core PHP 8.3+, no framework, no Composer |
| Database | MySQL 8 (InnoDB, `utf8mb4`, UTC timestamps, PDO prepared statements); session demo mode when no DB is configured |
| Frontend | Semantic HTML5, native CSS3, vanilla JavaScript — no build step |
| Domain checks | Public RDAP against fixed registry hosts (SSRF-safe) |
| AI (optional) | Owner-selected OpenAI-compatible chat endpoint; empty = built-in generator only |

## 💰 Pricing

| | Free | Premium |
|---|---|---|
| **Price** | **₹0 forever** | **₹999/month** |
| Name generations | 20/day | 200/day |
| Favorites & shortlist | ✅ | ✅ |
| Domain RDAP checks | ✅ | ✅ |
| CSV export | ✅ | Premium naming report |
| Priority styles & email support | — | ✅ |

Prices are owner-editable in `config/config.example.php`. **No payment gateway is bundled** — Premium shows an honest "payment not enabled" state until the owner integrates hosted checkout with verified webhooks. No fake transactions anywhere.

## 📦 Installation

### Quick demo (no database)
```bash
php -S localhost:8080 -t public
# Open http://localhost:8080 — session demo mode
```

### Production / cPanel
1. Create a MySQL 8 database and a least-privilege user in your host panel.
2. Upload the project and set the domain **document root to `public/`** (keep `config/`, `app/`, and `storage/` outside the web root; the root `.htaccess` is only a fallback).
3. Select PHP 8.3+ with PDO MySQL, cURL, mbstring, OpenSSL, and JSON.
4. Visit `/install/` (temporarily expose it if the document root is `public/` — e.g. copy it under `public/install/` for setup — or run the SQL manually, copy `config/config.example.php` → `config/config.php` with your DB details, and insert an admin user). The installer imports the schema, creates the first admin, writes `config/config.php`, and locks itself.
5. **Delete `install/`**, enable HTTPS, and set `site_url`, `support_email`, real pricing, and privacy/terms text in config/pages.
6. Optional cron: run `php scripts/cron/cleanup.php` daily (token/usage/audit retention).
7. Backups: `mysqldump` the database plus a copy of `config/` and `storage/`; test a restore.

**Optional AI provider:** set `ai.endpoint`, `ai.api_key`, and `ai.model` in `config/config.php` after verifying that provider's current docs, pricing, terms, and rate limits. Keys stay server-side only; empty means the built-in generator.

## 🧪 Demo vs. Full App — Honest Limits

| | Browser demo | Full app (self-hosted) |
|---|---|---|
| Where it runs | GitHub Pages, entirely in your browser | Your own PHP 8.3+ / MySQL 8 hosting |
| Name generator | Combinational in the browser from your keywords, industry roots, and style — no AI provider, no server | Built-in engine, or your configured AI endpoint with labeled source and honest fallback |
| Favorites | Saved in browser localStorage | Preserved per owner in the database |
| Domain check | Optional live `.com` RDAP check via rdap.org; failure shows "Unknown" | RDAP across allow-listed extensions, timestamped |
| Compare & export | ✅ In the browser (CSV / printable report / copy shortlist) | ✅ Plus per-owner shortlists and reports |
| Accounts, limits, admin | Explained, not faked | ✅ Real, server-enforced |
| Payments | None | **No gateway bundled** — "payment not enabled" until the owner adds one |

More honest limits:
- **Domain availability is never guaranteed.** "Likely available" means no RDAP record was found for that exact domain — confirm price and availability at a registrar; premium or reserved names can still be unavailable. **No result is trademark or legal clearance** (stated in the UI and exports); get independent trademark review before investing in a name.
- RDAP coverage varies by extension and some registries rate-limit — the result then shows "unknown".
- Guest (pre-login) database rows are not migrated into an account on login; shortlist after logging in for cross-device persistence. Session demo data dies with the session.
- No payment gateway, invoices, or subscription lifecycle yet (by design — the owner must choose a gateway; a plan flag exists on `users.plan`).
- Login throttling is per-session; add server-level IP rate limiting in production.
- Privacy/terms/contact content and pricing are owner-supplied placeholders.

## 📁 Project Structure

```
ai-business-name-generator/
├── public/
│   ├── index.php            # Front controller (routes via index.php?r=…)
│   └── assets/{css,js}/
├── app/
│   ├── bootstrap.php        # Config, PDO, auth, helpers
│   ├── generator.php        # Naming engine + optional AI endpoint
│   ├── domain.php           # SSRF-safe RDAP checks
│   └── store.php            # Persistence (DB or session demo mode)
├── config/config.example.php
├── database/                # schema.sql, seeds.sql, migrations/
├── demo/index.html          # Interactive browser demo (GitHub Pages)
├── install/index.php        # Installer — delete after setup
├── scripts/cron/cleanup.php # Daily token/usage/audit retention
├── storage/{logs,private}/  # Non-public runtime data
└── tests/run.php
```

**Routes** (`index.php?r=`): `home` (brief form), `generate`, `results`, `shortlist`, `compare`, `export?format=csv|html`, `pricing` / `faq` / `privacy` / `terms` / `contact`, `register` / `login` / `forgot` / `reset` / `dashboard`, `admin`, `domain` (POST, JSON, CSRF-protected), `sitemap` / `robots` / `health`. Roles: `guest` (session owner key), `user`, `admin`; every record is scoped by `owner_key`, and cross-owner IDs return 404/null.

Database tables: `users`, `password_reset_tokens`, `naming_briefs`, `name_suggestions`, `shortlists`, `shortlisted_names`, `domain_checks`, `reports`, `usage_events`, `settings`, `audit_logs`. Workspaces/RBAC, plans/subscriptions/payments, notifications, and job-queue tables are omitted deliberately (documented in the SQL); money, when billing is added, must be `DECIMAL` with a currency code.

## 🔐 Security Notes

- PDO prepared statements and owner-scoped queries throughout (IDOR-safe).
- CSRF tokens, `password_hash`, session regeneration on login, HttpOnly/SameSite cookies (+ Secure on HTTPS).
- CSP and security headers, output escaping, `noindex` on private pages, sitemap/robots, and SEO meta/OG on public pages.
- SSRF-safe RDAP: fixed registry hosts and allow-listed extensions only.
- Audit log for admin actions; AI keys stay server-side in `config/config.php`, never committed.
- Honest states everywhere a provider can fail — no guessed availability, no fake persistence, no fake payments.

### Tests
```bash
php tests/run.php        # Generator, filters, slug/domain validation, honest AI fallback
find . -name '*.php' -exec php -l {} \;
```
Manual acceptance: generate → shortlist → reload (preserved) → compare → domain check for a registered name vs. a nonsense slug vs. offline (unknown) → export both formats → hit the daily limit (set it to 1 in admin) → try opening another session's `results?id=` (404).

## 🗺 Roadmap / Owner Setup Checklist

**Before going live:** set `site_url` and `support_email`, confirm real pricing, replace privacy/terms placeholders after legal review, enable HTTPS, delete `install/`, schedule the cleanup cron, add server-level IP rate limiting, and set up verified backups.

**Roadmap:**
1. Owner-chosen payment gateway (hosted checkout, signed webhooks, idempotent subscription states, receipts) + premium report.
2. Guest → account data migration on login; multiple named shortlists with notes.
3. Trademark-search links per jurisdiction (link-out only, still no clearance claim).
4. Registrar price/availability API (owner contract) beside RDAP status.
5. Logo/monogram previews, saved comparisons, email report delivery.

---

<div align="center">

Built by **Shubham Bagde** · [Live Demo](https://shubhamgautambagde.github.io/ai-business-name-generator/demo/) · [GitHub](https://github.com/shubhamgautambagde/ai-business-name-generator)

</div>
