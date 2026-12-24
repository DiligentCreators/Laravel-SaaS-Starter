# SaaS Starter Kit roadmap

This folder is the phase tracker for turning `Laravel-SaaS-Starter` into a reusable, developer-friendly, open-source SaaS foundation.

Work is strictly **one phase at a time**. Do not start the next phase until the previous phase is complete, checked, reported, and explicitly approved.

## How to use this tracker

1. Read this file first.
2. Pick the first phase whose status is `pending` or `in_progress`.
3. Follow that phase file only.
4. After the phase:
    - Run the required checks.
    - Run the security self-review.
    - Update this file with what was completed, test counts, and remaining notes.
    - Stop and wait for go-ahead.
5. When asked “next kya karna hai?” or “next phase”, read this file and open the next unfinished phase.

## Global architecture and security rules

These rules apply to every phase:

- Keep the official Laravel React Starter Kit with Teams intact: Fortify 2FA/passkeys, Wayfinder, Inertia, Tailwind 4, and shadcn/Radix.
- Runtime integrations use encrypted, database-backed settings loaded into Laravel `config()` at boot and before queued jobs. `.env` is fallback only.
- Never rewrite `.env` from a web request. Never modify or commit `.env`.
- Secrets stay write-only in the UI. The frontend receives only configured/not-configured flags.
- Keep single-database custom tenancy rock-solid: `Team` is the tenant, `BelongsToTenant`, fail-closed `TenantScope`, and `TenantContext` propagation into queued jobs.
- Public pages always use the shared public website layout for guests and logged-in users. They must never render inside the dashboard sidebar shell.
- Code, comments, migrations, tests, and docs stay in English.

## Required checks before finishing a phase

```bash
php artisan test
npx tsc --noEmit
./vendor/bin/pint --test
./vendor/bin/phpstan analyse
npm run check
```

Do not run `npm run build` unless explicitly requested.

For UI changes, verify in a real headed browser as a real user: logged out and logged in, desktop and mobile, validation errors, form submit, and console/hydration errors.

Then run a security self-check covering tenant isolation, authorization policies, fail-closed scopes, write-only encrypted secrets, CSRF/XSS/mass-assignment, and leaked secrets.

Stop any Vite, Artisan, or Node servers started for that phase. Do not kill servers that were already running.

## Current status

| Phase                                             | File                                                                   | Status       | Completed  |
| ------------------------------------------------- | ---------------------------------------------------------------------- | ------------ | ---------- |
| 0. Inspect repo and write plans                   | this file                                                              | **complete** | 2026-12-24 |
| 1. Open-source readiness and UI-first docs        | [01-open-source-docs.md](01-open-source-docs.md)                       | **complete** | 2026-12-24 |
| 2. UI-driven config: Web Push and settings polish | [02-ui-config-webpush.md](02-ui-config-webpush.md)                     | **complete** | 2026-12-24 |
| 3. Central and tenant core gaps                   | [03-central-and-tenant-core.md](03-central-and-tenant-core.md)         | **complete** | 2026-12-24 |
| 4. Strict isolated email logging                  | [04-isolated-email-logging.md](04-isolated-email-logging.md)           | **complete** | 2026-12-24 |
| 5. Feature-based modular architecture             | [05-feature-based-modules.md](05-feature-based-modules.md)             | **complete** | 2026-12-24 |
| 6. Shared public layout and UI/UX polish          | [06-public-layout-and-ui-polish.md](06-public-layout-and-ui-polish.md) | **complete** | 2026-12-24 |

**Next action:** roadmap complete. Wait for confirmation before any later work.

## Phase 0 inspection snapshot

Confirmed on 2026-12-24 against the current repository. Later phases must re-check files if the code has moved.

### Stack and quality tooling

- Laravel 13 (`laravel/framework` `^13.17`), Inertia Laravel `^3.0`, React 19, Fortify, Wayfinder, Tailwind 4, shadcn/Radix.
- Cashier, Sanctum, Socialite, Reverb, Pulse, Telescope, Pennant, MCP, and AI SDK are installed.
- `laravel-notification-channels/webpush` is **not** installed. No VAPID or push subscription code exists.
- Quality scripts: `php artisan test`, `npx tsc --noEmit`, `./vendor/bin/pint --test`, `./vendor/bin/phpstan analyse`, `npm run check`.
- CI (`.github/workflows/tests.yml`) uses PHP 8.5, Node 22, and `composer setup`.

### Tenancy

- `Team` is the tenant. Path URLs use `{current_team}` slugs.
- Core classes:
    - `app/Tenancy/TenantContext.php`
    - `app/Tenancy/TenantCache.php`
    - `app/Tenancy/TenantStorage.php`
    - `app/Concerns/BelongsToTenant.php`
    - `app/Models/Scopes/TenantScope.php`
    - `app/Http/Middleware/InitializeTenantContext.php`
- Queued jobs persist and restore `tenant_id` in `app/Providers/AppServiceProvider.php`.
- Tenant-owned tables currently include `team_members`, `team_invitations`, `branches`, `branch_members`, `audit_logs`, `stored_files`, `tenant_domains`, and `support_requests`.

### Runtime settings already in place

- `mail_settings` via `App\Mail\MailSettings` and `App\Mail\ApplyMailSettings`.
- `product_settings` via `App\Product\ProductSettings` and `App\Product\ApplyProductSettings`.
- Both are applied at boot and on `Queue::before`.
- Secrets are encrypted and hidden on `MailSetting` and `ProductSetting`.
- Blank secret fields do not overwrite stored secrets.
- Platform UI already exists at `/platform/mail` and `/platform/product`.
- `ProductSettings::current()` and `MailSettings::current()` query the database on every apply. There is **no** settings cache yet.

### Central platform today

- Routes live in `routes/web.php` under `platform.`.
- `/platform` and `/platform/tenant` return `404`. The directory is `/platform/tenants`.
- Existing screens: tenant list/detail, status changes, impersonation, product settings, mail settings, email logs.
- No create-tenant form, no overview dashboard, and no central audit-log viewer.
- Impersonation start/stop and audit events already exist in `ImpersonationController`.

### Email logging today

- `email_logs` has **no** `team_id` or `origin`.
- `LogOutgoingMail` and `EmailLogger` record every outgoing message globally.
- Central `/platform/email-logs` currently shows **all** emails, including tenant mail.

### Modules today

- Flags live in `config/product.php` and can be overridden from `/platform/product`.
- Middleware alias `module:` maps to `EnsureProductModule` and returns `404` when disabled.
- Sidebar navigation in `resources/js/components/app-sidebar.tsx` hides some disabled modules.
- There is no `ModuleRegistry`, no per-tenant module overrides, and no `docs/modules.md`.
- Pennant is installed (`features` table exists) but application code does not use `Feature::`.

### Public pages today

- `/` renders `resources/js/pages/welcome.tsx` with **no** layout (`resources/js/app.tsx` returns `null` for `welcome`).
- No `/privacy`, `/terms`, or `/contact` routes or pages exist.
- No shared `PublicLayout`.

### Docs and community files today

- Present: `README.md`, `docs/configuration.md`, `docs/creating-a-saas.md`, `LICENSE`.
- Missing: `CONTRIBUTING.md`, `SECURITY.md`, `CHANGELOG.md`, `plans/` (this folder is the new tracker).
- Current docs still tell developers to configure Stripe, modules, and other integrations in `.env` before the UI.

## Completion log

### 2026-12-24 — Phase 0

- Inspected the repository, routes, tenancy classes, settings classes, platform UI, email logs, modules, public pages, and existing docs.
- Created this tracker and the six phase plans.
- No application code was changed. Phase 1 has not started.

### 2026-12-24 — Phase 1

- Rewrote `README.md`, `docs/configuration.md`, and `docs/creating-a-saas.md` so setup is UI-first. `.env` is documented as fallback only.
- Added `docs/tenancy.md` and `docs/runtime-settings.md` with the real class and table names.
- Added `CONTRIBUTING.md`, `SECURITY.md`, and `CHANGELOG.md`.
- Documented Web Push as a later phase, not a current feature.
- Application code, migrations, frontend pages, `.env`, and `.env.example` were not changed.
- Checks: `php artisan test` 277 passed / 1073 assertions; `npx tsc --noEmit` passed; `pint --test` passed; `phpstan analyse` passed; `npm run check` passed after markdown formatting.
- Security self-review: docs keep platform admin grant as an Artisan command, state that platform access does not grant tenant membership, keep secrets write-only, and do not instruct committing `.env` or echoing decrypted secrets.
- Waiting for approval before Phase 2.

### 2026-12-24 — Phase 2

- Added encrypted `web_push_settings`, VAPID key generation, `/platform/web-push`, browser subscriptions, `public/sw.js`, and a notifications opt-in.
- Cached mail, product, and Web Push settings and invalidated the cache on save.
- Applied platform settings before Cashier webhook signature checks. Stripe tests prove the encrypted database secret is used, with `.env` fallback.
- Polished Central mail, product, and Web Push settings grouping. Secrets stay write-only.
- Generate VAPID keys now passes an OpenSSL config path, so Herd `php-cgi` can create keys without writing `.env`.
- Checks: `php artisan test` 308 passed / 1223 assertions; `npx tsc --noEmit` passed; `pint --test` passed; `phpstan analyse` passed; `npm run check` passed.
- Browser: guest redirected from `/platform/web-push`; platform admin generated keys, saved settings, saw write-only private key state, and got validation errors; tenant owner received `403`. HTTP `laravel-saas-starter.test` cannot register a service worker. Localhost opt-in reached the permission prompt, which could not be completed automatically. `.env` was not modified.
- Security self-review: private keys stay encrypted and hidden, generate/test routes are platform-admin only and throttled, subscriptions belong to the signed-in user, disabled Web Push fails closed, cache keys are not user-controlled.
- Waiting for approval before Phase 3.

### 2026-12-24 — Phase 3

- Added Central tenant creation with a new or existing owner, without switching the platform admin onto the new tenant.
- Added `/platform` overview and a searchable Central audit-log viewer, including impersonation events.
- Added throttled invitation resend and stacked member/invitation rows on the team edit page.
- Impersonation exit now returns to the Central overview.
- New platform-created owners receive an email verification message. Welcome mail never includes a password.
- Checks: `php artisan test` 333 passed / 1357 assertions; `npx tsc --noEmit` passed; `pint --test` passed; `phpstan analyse` passed; `npm run check` passed.
- Browser: guest redirected from `/platform`; platform admin opened overview, created a tenant, and filtered impersonation audit events; tenant owner resent and revoked an invitation; tenant owner `/platform` returned `403`. Desktop and mobile layouts passed. `.env` was not modified.
- Security self-review: platform routes fail closed, new users cannot mass-assign admin flags, existing owners are linked by exact email, invitation resend is team-scoped, and the central audit viewer strips secret-looking properties.
- Waiting for approval before Phase 4.

### 2026-12-24 — Phase 4

- Stamped every new email log with `origin` and nullable `team_id` from `TenantContext`. Historical rows were backfilled as central.
- Restricted Central `/platform/email-logs` to central mail and added owner/admin tenant pages at `/{team}/email-logs`.
- Checks: `php artisan test` 353 passed / 1463 assertions; `npx tsc --noEmit` passed; `pint --test` passed; `phpstan analyse` passed; `npm run check` passed.
- Browser: Central test mail stayed in Central logs; a queued tenant invitation appeared only on that tenant's page; a second tenant, members, and guessed ids were refused. Desktop and mobile layouts passed.
- Security self-review: named scopes, owner/admin policy, fail-closed unresolved tenant skips, encrypted bodies on show pages only, and queue `tenant_id` restoration before stamping.
- Waiting for approval before Phase 5.

### 2026-12-24 — Phase 5

- Wrapped existing module flags in a registry and manager. Global product toggles still work, and Pennant stores per-tenant overrides.
- Central tenant detail can turn a globally enabled module off for one tenant. Globally disabled modules stay locked off.
- Middleware, shared props, and the sidebar follow the current tenant. Notifications and API routes recheck overrides after login.
- Added `make:saas-module` and `docs/modules.md`.
- Checks: `php artisan test` 370 passed / 1517 assertions; `npx tsc --noEmit` passed; `pint --test` passed; `phpstan analyse` passed; `npm run check` passed.
- Browser: global billing disable hid the tenant nav item and returned `404`; a Northwind-only disable left Contoso billing available; locked states showed on the tenant detail form. Desktop and mobile passed.
- Security self-review: server-side module checks, fail-closed unknown keys, platform-admin-only overrides, and Central screens that ignore tenant overrides.
- Waiting for approval before Phase 6.

### 2026-12-24 — Phase 6

- Added a shared public layout for welcome, privacy, terms, and contact. Guests and signed-in users stay on that layout.
- Added placeholder legal pages and a throttled public contact form that sends mail when a support address is configured, otherwise logs the message.
- Public routes sit before the tenant slug prefix. Auth pages gained an appearance toggle.
- Checks: `php artisan test` 388 passed / 1669 assertions; `npx tsc --noEmit` passed; `pint --test` passed; `phpstan analyse` passed; `npm run check` passed.
- Browser: guests and signed-in users used the public pages on desktop and mobile; contact validation and success handling worked; tenant and platform CTAs matched the session; dark and light mode passed on public, auth, tenant, and Central pages.
- Security self-review: public payloads stay free of secrets, contact input is validated and escaped, CSRF and throttling remain on, and tenant slugs cannot capture the public routes.
- Roadmap complete.
