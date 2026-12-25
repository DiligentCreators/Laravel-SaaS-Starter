# Modules

A module is a named product feature that can be turned on or off without removing its code. The registry is `App\Modules\ModuleRegistry`. Runtime answers come from `App\Modules\ModuleManager`.

`App\Support\Product::moduleEnabled()` still exists and now delegates to the manager, so existing middleware and tests keep working.

## Built-in modules

Enabled by default:

- `billing`
- `branches`
- `files`
- `notifications`
- `audit`
- `api`
- `platform` (locked on)

Disabled by default:

- `domains`
- `socialite`
- `sms`
- `support`
- `realtime`

Global flags are stored with the other product settings and edited at `/platform/product`. `.env` `PRODUCT_MODULE_*` values are fallback only.

## Global flags and tenant overrides

Pennant stores per-tenant overrides, scoped to `Team`.

- A globally disabled module cannot be enabled for one tenant.
- A globally enabled module may be turned off for one tenant from `/platform/tenants/{team}`.
- `platform` stays globally enabled and cannot be overridden.
- Unknown module keys fail closed and are treated as disabled.
- Tenant overrides apply when `TenantContext` is set, or when an authenticated tenant request uses the user's current team. Central `/platform` screens use the global flags only.

Disabled modules stay in the codebase. Their routes return `404`, and the tenant sidebar hides them.

The `module:` middleware rejects a globally disabled module immediately. After authentication, the request is checked again so tenant overrides apply to routes that have no team slug, such as notifications and the API.

## Add a module

```bash
php artisan make:saas-module Reports
```

The command scaffolds the module class, tenant routes file, controller, migration stub, React page, and Pest test. It never overwrites existing files. Follow [module-blueprint.md](module-blueprint.md) for registration, permissions, navigation, email origin, theme compatibility, and tenant isolation tests.

Then:

1. Add `ReportsModule::class` to `ModuleRegistry::builtIn()`.
2. Add a `reports` key to `config/product.php` and `resources/js/types/product.ts`.
3. Keep routes in `routes/modules/reports.php` behind `middleware('module:reports')`.
4. Hide navigation when `product.modules.reports` is false or the user cannot `reports.view`.
5. Add Pest coverage for the enabled, disabled, permission, and isolation states.

Do not leave a second source of truth. The registry, config key, middleware, and navigation must use the same module key.

## Tests

Cover global disable, tenant override isolation, locked globally disabled modules, and direct requests to hidden routes. Existing module tests should keep passing with the modules enabled.
