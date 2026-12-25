# Project conventions

This file is the committed source of truth for DC SaaS Foundation conventions. AI agents and contributors must follow it even if Laravel Boost regenerates `AGENTS.md`.

`AGENTS.md` keeps the Boost guideline block and points here. Cursor rules live in `.cursor/rules/`. This file is the committed source of truth for project conventions.

## Foundation

- Keep the official Laravel React Starter Kit with Teams intact: Fortify two-factor authentication and passkeys, Wayfinder, Inertia, Tailwind CSS 4, and shadcn/Radix.
- Improve and extend existing features. Do not remove or weaken them.
- Keep route names stable wherever possible. When a URL moves, redirect the old URL.
- After migrate, runtime settings stay encrypted and database-backed, loaded into `config()`. `.env` is fallback only. Secrets stay write-only in the UI and never return to the browser.
- Do not read, print, or modify `.env` from application code or agent sessions unless a human explicitly asks.
- Do not run `npm run build` or `npm run build:ssr` unless a human asks.

## Tenancy

The public name remains **Team**. Internally, each team is a tenant.

- Single database. Tenant-owned rows share tables and isolate by `team_id`. There is no per-tenant database.
- Tenant-owned models use `App\Concerns\BelongsToTenant`. `TenantScope` fails closed when isolation is required and no tenant is bound.
- Do not bypass `TenantScope` except for reviewed identity queries, host resolution, or other documented exceptions.
- Path tenant URLs stay available in every identification mode. Routing modes are `path`, `path_prefixed`, `subdomain`, and `custom`.
- Tenant routes live in `routes/tenant.php` and run behind authentication, membership, and active-tenant checks.

See [tenancy.md](tenancy.md).

## Standalone Central

- Platform admins do not need a workspace membership.
- Central `/platform` (or the configured central prefix) never shows the workspace switcher.
- Platform access does not grant tenant membership. Support access requires explicit, audited impersonation.
- Central and tenant users share one `/login` screen.

## Modules

- Modules implement `App\Modules\Contracts\SaasModule` and usually extend `App\Modules\Module`.
- Register built-in modules in `App\Modules\ModuleRegistry::builtIn()`.
- Use one module key across the registry, `config/product.php`, `module:` middleware, navigation, and permissions.
- A globally disabled module cannot be enabled for one tenant. A globally enabled module may be turned off for one tenant. `platform` stays locked on.
- Unknown module keys fail closed.
- Disabled modules return `404` and stay hidden from navigation.
- Add a new module with `php artisan make:saas-module {Name}` and follow [module-blueprint.md](module-blueprint.md).

## Permissions

- Workspace authorization uses Spatie teams mode. Roles are Owner, Admin, Member, and custom roles.
- Modules declare their own permission definitions in `permissions()`.
- Server checks use `$user->hasWorkspacePermission($team, 'resource.action')` or a policy. Hide UI with `usePermissions()`.
- Owner receives every registered permission. Update `DefaultRolePermissions` when Admin or Member should receive a new key by default.

## Theme

- Central appearance is the default. Workspaces may override theme when Central allows it.
- Use existing theme tokens and `ThemeResolver`. Do not introduce a second styling system.
- Keep contrast-safe foreground colors. Theme CSS is injected at runtime to avoid a flash of unthemed UI.

## Email log isolation

- Central `/platform/email-logs` shows only mail stamped `central`.
- Tenant `/{team}/email-logs` shows only that team's mail stamped `tenant`.
- Tenant mail is stamped only from `TenantContext`. Never guess a tenant send as Central.
- Module mail sent during a tenant request must run while tenant context is bound.

## Billing modes

- Central billing modes are `per_workspace`, `per_module`, and `hybrid`.
- Cashier bills the team, not the user.
- Keep Stripe keys in encrypted product settings. `.env` is fallback only.

## Testing and verification

Run these before finishing a behavior change:

```bash
php artisan test --compact
npx tsc --noEmit
vendor/bin/pint --test
vendor/bin/phpstan analyse
npm run check
```

- Prefer Pest feature tests and factories.
- Cover enabled and disabled module states, permission failures, and tenant isolation.
- Cross-tenant record access should return `404` when one tenant must not learn that another tenant's record exists.

## Hard rules

- Do not commit unless a human asks.
- Do not weaken tenancy, email-log isolation, standalone Central, or write-only secrets.
- Do not add a second source of truth for a module key, permission, or runtime setting.
