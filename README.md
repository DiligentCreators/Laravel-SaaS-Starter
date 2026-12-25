# DC SaaS Foundation

Reusable Laravel SaaS foundation for **Diligent Creators (Private) Limited**.

This repository is the starting point for future DC products. It provides authentication, team membership, fail-closed tenancy, billing, authorization, notifications, audit logging, tenant settings, private team files, platform administration, a Sanctum API, and optional skeletons for domains, product modules, and integrations.

Each new SaaS can keep the shared foundation and enable only the modules it needs.

## Stack

- PHP 8.3+
- Laravel 13
- Inertia.js 3 with React 19
- Laravel Fortify authentication, including two-factor authentication and passkeys
- Tailwind CSS 4 and shadcn/ui
- Pest, Pint, and PHPStan

## Requirements

- PHP 8.3 or newer
- Composer
- Node.js 22 or newer
- MySQL, SQLite, or another Laravel-supported database

## Setup

Required `.env` work is limited to application identity, URL, and database credentials.

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
```

On macOS or Linux, use `cp .env.example .env` instead of `copy`.

Set `APP_NAME`, `APP_URL`, and the database credentials, then migrate. Do not configure Stripe, mail, modules, Socialite, SMS, or Reverb in `.env` as the normal setup path. Those values are fallback only.

After migrate:

1. Register the first user.
2. Grant platform access:

```bash
php artisan platform-admin:grant {email}
```

3. Sign in and open `/platform/tenants`.
4. Configure mail at `/platform/mail`.
5. Configure product identity, modules, Stripe, and optional integrations at `/platform/product`.
6. Configure Web Push at `/platform/web-push`.

Saved platform settings override `.env`. Secrets are encrypted at rest, stay write-only in the UI, and are never returned to the browser. The application never writes `.env` from a web request.

See [docs/configuration.md](docs/configuration.md) and [docs/runtime-settings.md](docs/runtime-settings.md).

## Local development

```bash
composer run dev
```

The application is served by Laravel Herd at the project URL. Queue workers are required for invitation emails when `QUEUE_CONNECTION` is not `sync`.

## Demo data

The demo catalog is controlled from `/platform/product`. `DEMO_ENABLED` in `.env` is the fallback before product settings are saved. The default is `false`.

```bash
php artisan demo:sync
```

`php artisan db:seed` uses the same flag. When the flag is `true`, the command creates four central users with different roles, one central organization, and five tenants of different types, each with its own owner, admin, and member. When the flag is `false`, the command removes only records marked as demo data.

All demo accounts share `DEMO_PASSWORD`. The default password is `password`. Keep the demo catalog disabled on production after testing.

### Login screens

Central users and tenant users share one login screen. There is no separate tenant login page.

Local login URL: [http://laravel-saas-starter.test/login](http://laravel-saas-starter.test/login)

If a guest opens a protected page, the app sends them to that same `/login` screen. After a successful login, Fortify returns them to the page they originally opened. If they opened `/login` directly, they land on their current team dashboard.

The platform directory is `/platform/tenants`. `/platform` and `/platform/tenant` return `404`.

#### Central platform admin example

1. Open [http://laravel-saas-starter.test/platform/tenants](http://laravel-saas-starter.test/platform/tenants).
2. The guest is redirected to [http://laravel-saas-starter.test/login](http://laravel-saas-starter.test/login).
3. Sign in with:
    - Email: `demo.platform@example.com`
    - Password: `password`
4. After login, the browser returns to `/platform/tenants` and shows the tenant directory.

If you open `/login` first with the same account, you land on `/demo-platform-admins-team/dashboard`. Then click **Platform** in the sidebar, or open `/platform/tenants`.

#### Central organization example

1. Open [http://laravel-saas-starter.test/login](http://laravel-saas-starter.test/login).
2. Sign in with:
    - Email: `demo.owner@example.com`
    - Password: `password`
3. After login, the browser opens `/demo-central/dashboard`.

Admin and member accounts for Central Demo use the same login screen and the same password. Their emails are in the table below.

#### Tenant example

1. Open [http://laravel-saas-starter.test/demo-northwind/dashboard](http://laravel-saas-starter.test/demo-northwind/dashboard).
2. The guest is redirected to the same [http://laravel-saas-starter.test/login](http://laravel-saas-starter.test/login) screen.
3. Sign in with:
    - Email: `demo-northwind.owner@example.com`
    - Password: `password`
4. After login, the browser returns to `/demo-northwind/dashboard`.

The other tenant owners, admins, and members use that same `/login` screen. Replace the Northwind email with the tenant account from the table below.

### Central application

Use these accounts to test the central application and platform administration.

| Name                | Email                       | Role                     | Access                                                                                   |
| ------------------- | --------------------------- | ------------------------ | ---------------------------------------------------------------------------------------- |
| Demo Platform Admin | `demo.platform@example.com` | Platform admin           | After login, open `/platform/tenants`. Platform access does not grant tenant membership. |
| Demo Owner          | `demo.owner@example.com`    | Owner of `demo-central`  | `/demo-central/dashboard`                                                                |
| Demo Admin          | `demo.admin@example.com`    | Admin of `demo-central`  | `/demo-central/dashboard`                                                                |
| Demo Member         | `demo.member@example.com`   | Member of `demo-central` | `/demo-central/dashboard`                                                                |

The central organization is **Central Demo**, slug `demo-central`, status active, plan Free.

### Demo tenants

Each tenant has its own owner, admin, and member. Path URLs use the tenant slug, for example `/demo-northwind/dashboard`. Tenant users sign in on the same `/login` screen as central users.

| Tenant          | Slug             | Status      | Plan | Owner                              | Admin                              | Member                              |
| --------------- | ---------------- | ----------- | ---- | ---------------------------------- | ---------------------------------- | ----------------------------------- |
| Northwind       | `demo-northwind` | Active      | Free | `demo-northwind.owner@example.com` | `demo-northwind.admin@example.com` | `demo-northwind.member@example.com` |
| Contoso         | `demo-contoso`   | Active      | Pro  | `demo-contoso.owner@example.com`   | `demo-contoso.admin@example.com`   | `demo-contoso.member@example.com`   |
| Fabrikam        | `demo-fabrikam`  | Suspended   | Free | `demo-fabrikam.owner@example.com`  | `demo-fabrikam.admin@example.com`  | `demo-fabrikam.member@example.com`  |
| Adventure Works | `demo-adventure` | Deactivated | Pro  | `demo-adventure.owner@example.com` | `demo-adventure.admin@example.com` | `demo-adventure.member@example.com` |
| Tailspin        | `demo-tailspin`  | Archived    | Free | `demo-tailspin.owner@example.com`  | `demo-tailspin.admin@example.com`  | `demo-tailspin.member@example.com`  |

Active tenants can open their dashboard after login. Suspended, deactivated, and archived tenants reject tenant routes with `403`.

## Tests

```bash
php artisan test --compact
```

The full quality check is:

```bash
composer test
```

## Current capabilities

- Registration, login, email verification, and password reset
- Two-factor authentication and passkeys
- Personal teams, additional teams, invitations, and Owner/Admin/Member roles
- Profile, security, and appearance settings
- Shared-schema tenancy with the existing team as the tenant, current team URLs preserved
- Fail-closed tenant scoping for tenant-owned records, tenant-aware cache keys, storage paths, and queued jobs
- Team lifecycle statuses: active, suspended, deactivated, and archived
- Membership suspension and team branches with server-side access checks
- Local plans, seat and branch entitlements, and Stripe checkout through Cashier
- In-app notifications, append-only team audit logs, team timezone and language settings, and private tenant file storage
- Platform administration with a tenant directory, lifecycle status changes, audited impersonation, UI-managed product settings, UI-managed mail settings, UI-managed Web Push, and email logs
- Versioned Sanctum API tokens with abilities, expiration, revocation, and rate limits
- Product configuration, module flags, custom domain verification, and optional integration skeletons

## Tenancy

The public name remains **Team**. Internally, each team is a tenant.

- Global tables include `users`, `passkeys`, `social_accounts`, and framework tables such as cache, jobs, Pulse, and Telescope.
- Tenant-owned tables currently include `team_members`, `team_invitations`, `branches`, `branch_members`, `audit_logs`, `stored_files`, `tenant_domains`, and `support_requests`. Those tables keep `team_id` as the tenant key. Uploaded files are stored on the private local disk under `tenants/{team_id}/`.
- Owners and admins manage branches. Members can open only the branches assigned to them. Suspended members cannot use tenant routes.
- Tenant routes resolve the team from the existing slug URL, bind tenant context, and reject suspended, deactivated, and archived teams.
- Path URLs remain the default. When the domains module is enabled, a product can also resolve tenants from a subdomain or a verified custom domain. If the host tenant and the path tenant disagree, the request fails closed.
- Missing tenant context on an isolated query returns no tenant rows. Cache and storage helpers throw when tenant context is absent.
- Identity operations such as listing a user's teams and pending invitations intentionally bypass the tenant scope.
- Platform administrators use `/platform` routes. Platform access does not grant tenant membership. Support access requires explicit impersonation, which is written to the audit log.
- Grant platform access with `php artisan platform-admin:grant {email}`.
- Platform administrators can enable modules, set tenant identification, and configure Socialite, support, SMS, Stripe, Reverb, and demo flags from `/platform/product`. They can also turn a globally enabled module off for one tenant.
- Platform administrators can set the mail driver, Postmark, Mailgun, or SMTP credentials, queue or request delivery, and review Central email logs from `/platform/mail` and `/platform/email-logs`. Tenant owners and admins can review that team's isolated email logs.
- Platform administrators can enable Web Push, generate VAPID keys, and send a test notification from `/platform/web-push`. Authenticated users can opt in from the notifications page.
- API clients authenticate with Sanctum bearer tokens against `/api/v1`. Tokens are created from account settings or `POST /api/v1/tokens`, carry explicit abilities, and expire after 30 days.

The full tenancy model is documented in [docs/tenancy.md](docs/tenancy.md).

## Product configuration

After migrate, Central `/platform/product` is the source of truth for product identity, tenant identification, and module flags.

- Identification can be `path`, `subdomain`, or `custom`. The default is `path`.
- Existing modules such as billing, branches, files, notifications, audit, API, and platform stay enabled unless a product turns them off.
- Optional modules for domains, Socialite, SMS, support, and realtime stay disabled until a product enables them.
- Disabled modules return `404` and are hidden from navigation.

`.env` values such as `PRODUCT_TENANT_IDENTIFICATION` and `PRODUCT_MODULE_*` remain fallback only.

See [docs/configuration.md](docs/configuration.md), [docs/runtime-settings.md](docs/runtime-settings.md), [docs/modules.md](docs/modules.md), [docs/module-blueprint.md](docs/module-blueprint.md), [docs/project-conventions.md](docs/project-conventions.md), and [docs/creating-a-saas.md](docs/creating-a-saas.md).

## Optional modules

Enable optional modules from `/platform/product`.

### Domains

Turn the domains module on and set identification to `subdomain` or `custom`.

- Subdomain mode resolves `{team-slug}.{central-domain}`.
- Custom mode also resolves verified hostnames stored in `tenant_domains`.
- Owners add a custom domain from team settings, publish the DNS TXT record, and verify it before the host can resolve.
- Path URLs continue to work, so a product can decide later how domains and subdomains should be displayed.

### Social identity

Turn Socialite on and save Google or GitHub credentials in product settings. Login and registration show a provider button only when that provider is configured. Existing accounts are linked by email. New accounts are created only when registration is open. Two-factor authentication still applies.

### Support, SMS, and realtime

- Support stores authenticated team requests and can email the support address saved in product settings.
- SMS uses a log driver skeleton. A product can add a provider later without changing call sites.
- Realtime broadcasting uses the Reverb credentials saved in product settings and stays unused until a product turns the module on.

## Creating a new SaaS

1. Copy this repository.
2. Set the application name, URL, and database credentials in `.env`.
3. Migrate, create the first user, and grant platform access.
4. Configure mail, modules, Stripe, and optional integrations from Central `/platform`.
5. Keep path tenancy unless the product needs subdomains or custom domains.
6. Add product-specific features on top of the shared foundation.

The full checklist is in [docs/creating-a-saas.md](docs/creating-a-saas.md). Agent conventions are in [AGENTS.md](AGENTS.md) and [docs/project-conventions.md](docs/project-conventions.md).

## Documentation

- [AGENTS.md](AGENTS.md)
- [docs/project-conventions.md](docs/project-conventions.md)
- [docs/configuration.md](docs/configuration.md)
- [docs/creating-a-saas.md](docs/creating-a-saas.md)
- [docs/tenancy.md](docs/tenancy.md)
- [docs/runtime-settings.md](docs/runtime-settings.md)
- [docs/modules.md](docs/modules.md)
- [docs/module-blueprint.md](docs/module-blueprint.md)
- [docs/prompts/new-saas-from-boilerplate.md](docs/prompts/new-saas-from-boilerplate.md)
- [docs/prompts/new-module.md](docs/prompts/new-module.md)
- [docs/prompts/permission-protected-page.md](docs/prompts/permission-protected-page.md)
- [docs/prompts/theme-branding-change.md](docs/prompts/theme-branding-change.md)
- [CONTRIBUTING.md](CONTRIBUTING.md)
- [SECURITY.md](SECURITY.md)
- [CHANGELOG.md](CHANGELOG.md)

## License

MIT License. Copyright Diligent Creators (Private) Limited.

See [LICENSE](LICENSE).
