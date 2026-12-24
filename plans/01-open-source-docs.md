# Phase 1 — Open-source readiness and UI-first docs

**Status:** complete  
**Depends on:** Phase 0 plans approved  
**Next phase after approval:** [02-ui-config-webpush.md](02-ui-config-webpush.md)

## Goal

Make the repository ready for open-source developers. Setup must be documented as **UI-first**: Stripe, mail, modules, and later Web Push are configured from Central `/platform` after the first migrate. `.env` is fallback only.

This phase is documentation and repository health files. Do not implement Web Push, new platform screens, email isolation, the module registry, or the public layout yet.

## Current repository facts

- `README.md` still says “Configure `.env` before migrating” and lists Stripe, modules, Socialite, SMS, and Reverb as environment setup.
- `docs/configuration.md` is environment-variable first. Platform UI is mentioned, but not as the primary path.
- `docs/creating-a-saas.md` still tells a new product to set mail and Stripe in `.env`.
- Missing community files: `CONTRIBUTING.md`, `SECURITY.md`, `CHANGELOG.md`.
- Tenancy is summarized in `README.md`, but the `Team` / `BelongsToTenant` / `TenantScope` / `TenantContext` model needs a clearer developer document.
- Runtime settings already exist in code:
    - `mail_settings` + `App\Mail\MailSettings` + `App\Mail\ApplyMailSettings`
    - `product_settings` + `App\Product\ProductSettings` + `App\Product\ApplyProductSettings`
    - applied in `App\Providers\AppServiceProvider` at boot and on `Queue::before`
- Web Push is not implemented. Document it as a Phase 2 deliverable, not as a current feature.

## In scope

1. Audit and rewrite setup docs so a new developer can install, migrate, create a platform admin, and configure integrations from the UI.
2. Add `CONTRIBUTING.md`, `SECURITY.md`, and `CHANGELOG.md`.
3. Document tenancy, runtime encrypted settings, and the current modular flags clearly.
4. Keep all docs in English. Keep starter-kit patterns intact.

## Out of scope

- Installing Web Push, generating VAPID keys, or adding a Web Push UI.
- Changing application behavior, migrations, or frontend pages.
- Creating `docs/modules.md` in full module-registry form. That belongs to Phase 5. Phase 1 may describe the current `config/product.php` flags and point to the later guide.
- Public layout work.

## Files to update

| File                       | Action                                                                                                                                                                   |
| -------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `README.md`                | Rewrite setup, configuration, tenancy, and “creating a new SaaS” so the UI is the source of truth after migrate.                                                         |
| `docs/configuration.md`    | Document UI-first configuration for mail, Stripe, modules, Socialite, SMS, support, Reverb, and demo flags. Keep `.env` as fallback tables.                              |
| `docs/creating-a-saas.md`  | Replace `.env` integration steps with platform UI steps. Keep copy-install-migrate as the only required env work besides `APP_KEY`, `APP_URL`, and database credentials. |
| `CONTRIBUTING.md`          | New. Contribution workflow, coding standards, tests, and PR expectations.                                                                                                |
| `SECURITY.md`              | New. Supported versions, how to report vulnerabilities privately, and what is in/out of scope.                                                                           |
| `CHANGELOG.md`             | New. Unreleased section plus a short note of the current foundation capabilities.                                                                                        |
| `docs/tenancy.md`          | New. Dedicated tenancy model guide for open-source developers.                                                                                                           |
| `docs/runtime-settings.md` | New. Encrypted DB-backed settings architecture, boot/queue apply, write-only secrets, cache plan for Phase 2.                                                            |

Do not create other documentation files. Do not edit `.env` or `.env.example` except if a documented fallback key is missing; prefer documenting existing keys.

## Documentation requirements

### UI-first setup

The docs must state:

1. Required `.env` work is limited to application identity, URL, and database credentials, plus `php artisan key:generate`.
2. After `php artisan migrate`, grant a platform admin with `php artisan platform-admin:grant {email}`.
3. Sign in and configure integrations from Central:
    - `/platform/mail` for driver, Postmark, Mailgun, SMTP, from address, and queue vs request delivery
    - `/platform/product` for product name, tenant identification, modules, Stripe, Socialite, support, SMS, Reverb, and demo flags
4. Saved settings override `.env`. Blank secret fields keep the existing secret.
5. Secrets are encrypted at rest and never returned to the browser.
6. The application never writes `.env` from a web request.
7. `.env` remains a fallback for containers, CI, and first boot before a platform admin saves settings.
8. Web Push will follow the same pattern in Phase 2. Do not claim it is already configurable.

### Tenancy document

`docs/tenancy.md` must explain, using the real class names:

- The public name is **Team**. Internally each team is a tenant.
- Path URLs stay `/{team-slug}/...`. Host resolution is optional.
- `InitializeTenantContext` resolves the tenant from the route or host and fails closed on mismatch.
- `BelongsToTenant` adds `TenantScope` and stamps `team_id` on create.
- `TenantScope` returns no tenant rows when isolation is required and context is missing.
- `TenantContext` is scoped, can be pushed/popped around queued jobs, and is restored from the job payload `tenant_id`.
- Identity queries such as a user’s teams and pending invitations intentionally bypass the tenant scope.
- Platform administrators use `/platform`. Platform access does not grant tenant membership. Support access requires explicit impersonation, which is audited.
- Suspended, deactivated, and archived tenants reject tenant routes with `403`.

Also list current tenant-owned tables and the private storage path `tenants/{team_id}/`.

### Runtime settings document

`docs/runtime-settings.md` must explain:

- Tables: `mail_settings`, `product_settings`.
- Loaders: `ApplyMailSettings`, `ApplyProductSettings`.
- Apply timing: `AppServiceProvider::boot()` and `Queue::before`.
- Encrypted/hidden secret columns.
- Form-state flags such as `stripe_secret_configured` instead of raw secrets.
- Stripe webhook verification reads `config('cashier.webhook.secret')` after settings are applied. Phase 2 will add explicit tests that the encrypted DB webhook secret is used, with `.env` fallback.
- Current gap: settings are read from the database on every apply. Phase 2 will add safe caching and invalidation on save.
- Web Push settings will be a new encrypted table in Phase 2.

### Community files

`CONTRIBUTING.md` should cover:

- PHP 8.3+ / CI on PHP 8.5, Node 22+, Composer, database.
- Local setup using the UI-first flow.
- Branching, Pint, PHPStan, Pest, TypeScript, and `npm run check`.
- Do not commit `.env`, secrets, or generated local files.
- Keep starter-kit auth, teams, and UI primitives.

`SECURITY.md` should cover:

- Private vulnerability reporting, not public issues.
- Supported branch: `main`.
- Scope: tenancy isolation, platform authorization, secret handling, mail, billing webhooks.
- Out of scope: social engineering, denial of service against third-party providers.

`CHANGELOG.md` should follow Keep a Changelog style:

- `## [Unreleased]`
- Note Phase 1 documentation work after it is done.
- Summarize the existing foundation without inventing version tags that do not exist.

## README updates that must not be lost

Keep the useful current README sections, corrected where they conflict with UI-first setup:

- Stack, requirements, local development, demo accounts, and login flow.
- Current capabilities list, updated to mention UI-managed mail and product settings.
- License and links to the docs files.

Remove or rewrite any sentence that tells developers to put Stripe keys, module flags, or mail credentials in `.env` as the normal setup path.

## Implementation steps

1. Re-read the current docs and the real code paths named above. Do not document features that are not implemented.
2. Write `docs/tenancy.md` and `docs/runtime-settings.md`.
3. Update `docs/configuration.md` and `docs/creating-a-saas.md`.
4. Rewrite `README.md` to match the new docs and link to them.
5. Add `CONTRIBUTING.md`, `SECURITY.md`, and `CHANGELOG.md`.
6. Proofread for English, consistent class names, and no leaked secrets or real credentials.
7. Run the Phase 1 checks below.
8. Update `plans/README.md`, report in Roman Urdu, and stop.

## Tests and checks

This phase should not change behavior. Still run:

```bash
php artisan test
npx tsc --noEmit
./vendor/bin/pint --test
./vendor/bin/phpstan analyse
npm run check
```

No new Pest tests are required unless a doc-linked command is added. Do not add tests just to document prose.

Browser testing is not required unless a public page is changed. Phase 1 should not change UI.

## Security self-review

- Docs must not instruct anyone to commit `.env` or paste live secrets.
- Docs must not show how to echo decrypted secrets back to the frontend.
- Docs must keep platform admin grant as an Artisan command, not a public registration path.
- Docs must state that platform access does not grant tenant membership.
- Confirm no application secret files were edited.

## Done when

- Setup docs are UI-first and `.env` is documented as fallback only.
- Tenancy and runtime settings are documented with the real class and table names.
- `CONTRIBUTING.md`, `SECURITY.md`, and `CHANGELOG.md` exist.
- Required checks pass.
- `plans/README.md` marks Phase 1 complete and waiting for Phase 2 approval.

## Completion notes

Completed on 2026-12-24.

- UI-first docs are in place for setup, configuration, and creating a new SaaS.
- Tenancy and runtime settings guides were added.
- Community files were added.
- Required checks passed: 277 tests, 1073 assertions.
- Waiting for approval before Phase 2.
