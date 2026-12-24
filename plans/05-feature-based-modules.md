# Phase 5 — Feature-based modular architecture

**Status:** complete  
**Depends on:** Phase 4 approved and complete  
**Next phase after approval:** [06-public-layout-and-ui-polish.md](06-public-layout-and-ui-polish.md)

## Goal

Replace ad-hoc module flags with a clean, self-contained feature-module contract and `ModuleRegistry`, without breaking current behavior.

A module declares:

- key
- name
- description
- category
- default enabled state
- routes
- migrations
- nav items
- service provider hooks

Support:

- Global enable/disable from Central UI
- Per-tenant module overrides from the Central tenant detail UI
- Consistent enforcement in middleware, sidebar navigation, and backend actions

Add `php artisan make:saas-module {Name}` and `docs/modules.md` so a developer can plug in a new module quickly.

## Current repository facts

- Module flags live in `config/product.php`:
    - Enabled by default: `billing`, `branches`, `files`, `notifications`, `audit`, `api`, `platform`
    - Disabled by default: `domains`, `socialite`, `sms`, `support`, `realtime`
- `App\Product\ProductSettings` normalizes and saves those flags. `platform` is locked on.
- `App\Support\Product::moduleEnabled()` reads `config('product.modules.{key}')`.
- Middleware alias `module:` → `EnsureProductModule` aborts `404` when disabled.
- `HandleInertiaRequests` shares `product.modules` with the frontend.
- `resources/js/components/app-sidebar.tsx` hides some disabled modules.
- Routes are still declared centrally in `routes/web.php`, `routes/settings.php`, and `routes/api.php`.
- There is no `app/Modules` directory and no module generator.
- Pennant is installed (`laravel/pennant`, `config/pennant.php`, `features` table) but application code does not call `Feature::`. Phase 5 must either use Pennant cleanly for tenant overrides or remove unused Pennant. Prefer one entitlement/override layer, not two.

## Design rules

- Wrap the existing modules. Do not rewrite billing, branches, files, or other working features.
- Keep current keys and default enabled states unless a test proves a needed change.
- `platform` remains globally enabled and cannot be turned off from the product form.
- Disabled modules stay in the codebase. They return `404` or `403` and disappear from navigation.
- A globally disabled module cannot be turned on for one tenant.
- A globally enabled module may be turned off for one tenant.
- Tenant overrides apply only inside that tenant’s context. Central platform screens are not tenant-scoped module pages.
- Fail closed: unknown module keys are treated as disabled.

## Recommended structure

Keep the existing directory conventions. A dedicated module area is justified because the user asked for a feature-module architecture.

```text
app/Modules/
  Contracts/SaasModule.php
  ModuleRegistry.php
  ModuleManager.php
  Billing/BillingModule.php
  Branches/BranchesModule.php
  ...
app/Console/Commands/MakeSaasModuleCommand.php
docs/modules.md
```

`SaasModule` should stay small. Each concrete module can return route registrars, nav metadata, and provider hooks. Existing route files may keep the current routes at first if each module registers or exposes them through the registry. Do not leave two competing sources of truth.

`ModuleRegistry` is the list of modules. `ModuleManager` answers:

- is this module globally enabled?
- is this module enabled for the current tenant?
- which nav items should the current user see?

`Product::moduleEnabled()` may remain as a compatibility wrapper that delegates to the manager, so existing middleware and tests keep working during the wrap.

## Per-tenant overrides

Choose **one** implementation and document it in `docs/modules.md`:

1. **Pennant**, scoped to `Team`, if it stays clean with the current tenancy model; or
2. A lightweight `tenant_modules` table with `team_id`, `module`, and `enabled`.

Do not keep unused Pennant if the table implementation is chosen. If Pennant is kept, remove the unused-package concern by actually using it.

Central tenant detail UI (`platform/tenants/show`) gets a module override panel:

- Show globally disabled modules as locked off
- Allow enable/disable only when the module is globally enabled
- Audit override changes

Tenant requests must resolve overrides after `TenantContext` is set.

## Enforcement

Disabled modules must be enforced in all three places:

1. **Middleware:** keep `module:{key}` and make it tenant-aware.
2. **Sidebar / shared props:** `product.modules` or a new shared payload must reflect the current tenant’s effective modules, not only the global flags.
3. **Backend actions:** controllers, policies, or form requests for a module must still fail if someone posts directly to a hidden route. Middleware on the route group is the minimum. Add extra checks where a module is invoked from a shared controller.

API routes under `module:api` must follow the same rule.

## Artisan generator

`php artisan make:saas-module {Name}` should create a starter module class and, if useful, a short stub test. It must not generate unused demo product features. The command should register the new module in the registry or print the exact registration step if auto-registration would be unsafe.

## Documentation

Create `docs/modules.md` with:

- What a module is
- Current built-in modules and defaults
- How global flags and tenant overrides interact
- How to add a module with the Artisan command
- How to add routes, migrations, nav items, and tests
- How disabled modules fail closed
- Notes for service-based and product-based SaaS apps

Update `README.md` and `docs/configuration.md` to point at this guide.

## Out of scope

- Public layout and legal pages. Phase 6.
- Changing tenancy isolation.
- Building a marketplace or runtime module download.

## Implementation steps

1. Inventory every current `module:` route, sidebar check, and `Product::moduleEnabled()` call.
2. Introduce the contract, registry, and wrappers for existing modules.
3. Keep current global defaults and Central product-settings toggles working.
4. Add the tenant override layer and Central tenant detail UI.
5. Make middleware, shared props, and sidebar tenant-aware.
6. Add the Artisan command and `docs/modules.md`.
7. Decide Pennant keep-or-remove and do only that.
8. Add tests for global disable, tenant override, and direct-route access.
9. Run checks, browser verification, and security review.
10. Update `plans/README.md`, report, and stop.

## Tests

Add or update Pest tests for:

- Existing `ProductModuleTest` still passes after the wrap.
- Each built-in module can still be disabled globally and then returns `404`.
- A globally enabled module disabled for tenant A is unavailable to tenant A and still available to tenant B.
- A globally disabled module stays unavailable even if a tenant override row says enabled.
- Sidebar/shared module props match the effective tenant state.
- Direct POST to a disabled module route fails.
- Only platform admins can change tenant overrides.
- Tenant users cannot change their own module entitlements from the tenant app.
- `make:saas-module` creates the expected class and does not break the app.
- Existing billing, files, branches, notifications, audit, API, support, and domain tests still pass with modules enabled.

## Browser verification

Headed browser:

- Platform admin disables a module globally and the tenant sidebar item disappears; the tenant URL returns not found.
- Platform admin disables a module for one tenant only; the other tenant still sees it.
- Tenant detail override form shows validation or locked state for globally disabled modules.
- Desktop and mobile navigation stay consistent with the effective module set.
- No console or hydration errors.

## Security self-review

- Module checks are server-side. Hidden nav is not authorization.
- Tenant overrides cannot enable a globally disabled module.
- Tenant A cannot read or write tenant B’s overrides.
- Unknown module keys fail closed.
- The generator does not create publicly writable module paths or skip CSRF.
- Pennant or the override table is authorized and audited.
- Removing unused Pennant, if chosen, must not drop unrelated tables that other packages still need. Re-check before deleting the `features` migration history; prefer leaving historical migrations and adding a forward change only if the package is removed.

## Done when

- Existing modules run through the registry without behavior regressions.
- Global and per-tenant enablement are enforced in middleware, navigation, and backend actions.
- The generator and `docs/modules.md` exist.
- Required checks pass, browser verification is recorded, security self-review is recorded.
- `plans/README.md` marks Phase 5 complete and waiting for Phase 6 approval.

## Completion notes

Completed on 2026-12-24.

- Wrapped the existing product flags in `SaasModule`, `ModuleRegistry`, and `ModuleManager`. `Product::moduleEnabled()` delegates to the manager.
- Kept Pennant and used it for per-tenant overrides scoped to `Team`. A globally disabled or locked module cannot be enabled for one tenant. A globally enabled module may be turned off for one tenant.
- Central `/platform/tenants/{team}` can save those overrides. Changes are audited. Tenant users cannot change entitlements.
- `module:` still returns `404` for a globally disabled module. A second check after authentication applies tenant overrides on routes without a team slug, including notifications and the API.
- Added `php artisan make:saas-module {Name}` and `docs/modules.md`.
- Checks: `php artisan test` 370 passed / 1517 assertions; `npx tsc --noEmit` passed; `pint --test` passed; `phpstan analyse` passed; `npm run check` passed.
- Browser: platform admin disabled billing globally, Northwind hid Billing and `/demo-northwind/billing` returned `404`; after re-enabling billing globally, a Northwind-only override left Contoso billing available. Tenant detail showed billing locked off while it was globally disabled, and platform locked on. Desktop and mobile navigation matched. No console or hydration errors. Demo billing state was restored afterwards.
- Security self-review: module checks stay server-side, unknown keys fail closed, tenant overrides cannot enable a globally disabled module, only platform admins can write overrides, and Central screens stay on the global flags.
- Waiting for approval before Phase 6.
