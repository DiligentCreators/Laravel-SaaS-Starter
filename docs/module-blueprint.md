# Module blueprint

Use this checklist to add a product module without breaking tenancy, permissions, or module isolation.

Scaffold the starter files first:

```bash
php artisan make:saas-module Reports
```

The command creates missing files only. It never overwrites an existing file. Then complete the registration steps below.

## 1. Module class

Create `app/Modules/{Name}/{Name}Module.php` extending `App\Modules\Module`.

- `key()` is the stable kebab-case key used everywhere else.
- `name()`, `description()`, and `category()` feed Central module screens.
- `enabledByDefault()` is usually `false` for a new product module.
- `permissions()` returns the workspace matrix entries for this module.

Example permission:

```php
$this->permission('reports.view', 'View reports', 'reports', 'Reports', 'view');
```

## 2. Registration

1. Add `{Name}Module::class` to `ModuleRegistry::builtIn()`.
2. Add the same key to `config/product.php` `modules`.
3. Add the key to `resources/js/types/product.ts` `ProductModules`.
4. If Admin or Member should receive the new permissions by default, update `App\Permissions\DefaultRolePermissions`. Owner already receives every registered key.

Unknown keys fail closed. Do not leave a second source of truth.

## 3. Routes and middleware

Put tenant routes in `routes/modules/{key}.php`. `routes/tenant.php` loads every file in that directory for path, prefixed-path, and host tenant groups.

Protect the group with `middleware('module:{key}')`.

```php
Route::middleware('module:reports')->group(function () {
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
});
```

Keep route names stable after they ship. Disabled modules return `404`.

## 4. Controller, model, and migration

- Controller namespace: `App\Http\Controllers\{Name}`.
- Accept `Team $current_team` on tenant actions.
- Authorize with a policy or `$request->user()->hasWorkspacePermission($current_team, '{key}.view')`.
- Tenant-owned tables include `team_id` with a foreign key to `teams`.
- Tenant-owned models use `BelongsToTenant` and stamp `team_id`.
- Do not bypass `TenantScope` to make a tenant query work.

The scaffold writes a migration stub with `team_id`. Add the model, factory, and remaining columns before relying on the table.

## 5. Permissions

Declare permissions on the module class. Check them on the server. Hide actions and navigation with `usePermissions()`.

Cover at least one allowed role and one refused role in Pest.

## 6. Navigation

Add a tenant sidebar item in `resources/js/components/app-sidebar.tsx` only when:

- `product.modules.{key}` is true, and
- the current user `can('{key}.view')`.

Use Wayfinder route helpers after the named routes exist.

## 7. Email origin

Mail sent from a tenant request must run while `TenantContext` is bound so `EmailLogOriginResolver` stamps `tenant` and the current `team_id`.

- Central mail stays on Central routes with no tenant bound.
- A tenant request that cannot resolve a tenant must not be logged as Central.
- Add isolation tests if the module sends mail.

## 8. Theme compatibility

Reuse existing layout shells, design tokens, and shadcn components. Do not hard-code brand colors. Workspace theme overrides must still style the new page.

## 9. Tests, including tenant isolation

Add Pest coverage for:

- Enabled module: an authorized member can open the page.
- Disabled module: the route returns `404`.
- Missing permission: the request returns `403`.
- Tenant isolation: a member cannot read or mutate another team's records. Prefer `404` when existence must stay hidden.
- Cross-tenant listing queries return only the current team's rows.

Run:

```bash
php artisan test --compact --filter=Reports
```

## Scaffolded files

`make:saas-module Reports` writes:

- `app/Modules/Reports/ReportsModule.php`
- `routes/modules/reports.php`
- `app/Http/Controllers/Reports/ReportsController.php`
- a `create_reports_table` migration stub
- `resources/js/pages/reports/index.tsx`
- `tests/Feature/Reports/ReportsModuleTest.php`
