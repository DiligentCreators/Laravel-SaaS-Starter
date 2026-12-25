# Prompt: new module

Copy everything below into an agent chat. Replace `{Name}` and `{key}`.

```text
Add a new SaaS module named {Name} (key: {key}) to this repository.

Follow docs/project-conventions.md and docs/module-blueprint.md.

Steps:
1. Run php artisan make:saas-module {Name}. Do not overwrite existing files.
2. Register {Name}Module in ModuleRegistry::builtIn().
3. Add {key} to config/product.php and resources/js/types/product.ts.
4. Keep routes in routes/modules/{key}.php behind middleware module:{key}.
5. Add a tenant-owned model with team_id and BelongsToTenant. Complete the migration.
6. Declare permissions on the module class. Authorize on the server.
7. Update DefaultRolePermissions if Admin or Member should receive the new keys.
8. Add a sidebar item gated by product.modules.{key} and can('{key}.view').
9. If the module sends mail, keep tenant context bound so email logs stay isolated.
10. Use existing theme tokens and layouts.
11. Add Pest tests for enabled, disabled (404), permission denied (403), and tenant isolation.

Do not weaken tenancy, standalone Central, or email log isolation.
Do not commit unless I ask.
Run php artisan test --compact and the other project checks.

Return: files added, registration steps completed, and test results.
```
