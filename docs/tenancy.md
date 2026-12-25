# Tenancy

The public name remains **Team**. Internally, each team is a tenant.

This application uses a single database. Tenant-owned rows share tables and are isolated by `team_id`. There is no per-tenant database.

## Core classes

| Class                     | Path                                              | Role                                                                                   |
| ------------------------- | ------------------------------------------------- | -------------------------------------------------------------------------------------- |
| `Team`                    | `app/Models/Team.php`                             | The tenant model. Cashier bills the team, not the user.                                |
| `TenantContext`           | `app/Tenancy/TenantContext.php`                   | Holds the current tenant for the request or queued job.                                |
| `BelongsToTenant`         | `app/Concerns/BelongsToTenant.php`                | Adds the tenant scope and stamps `team_id` on create.                                  |
| `TenantScope`             | `app/Models/Scopes/TenantScope.php`               | Restricts queries to the current tenant and fails closed when isolation is required.   |
| `InitializeTenantContext` | `app/Http/Middleware/InitializeTenantContext.php` | Resolves the tenant from the route or host.                                            |
| `TenantCache`             | `app/Tenancy/TenantCache.php`                     | Prefixes cache keys with the current tenant. Throws when context is missing.           |
| `TenantStorage`           | `app/Tenancy/TenantStorage.php`                   | Prefixes private file paths with `tenants/{team_id}/`. Throws when context is missing. |

`TenantContext` is registered as a scoped container binding in `App\Providers\AppServiceProvider`.

## URLs and resolution

Path URLs stay available in every identification mode:

```text
/{team-slug}/dashboard
```

`PRODUCT_TENANT_IDENTIFICATION` may be `path`, `subdomain`, or `custom`. Host resolution runs only when the domains module is enabled and identification is not `path`.

`InitializeTenantContext` runs on web and API requests:

1. Clear any leftover tenant state.
2. Resolve the team from the `{current_team}` or `{team}` route parameter.
3. Resolve the team from the request host when host identification is enabled.
4. If the route tenant and the host tenant disagree, the request returns `404`.
5. If a tenant is resolved, bind it on `TenantContext` and require isolation.
6. If the route expects a team parameter and no team is resolved, require isolation anyway.

After the response, the middleware clears tenant state so it cannot leak into the next request.

## Fail-closed scoping

Models that use `BelongsToTenant` add `TenantScope` automatically.

- When a tenant is bound, queries are limited to that `team_id`.
- When isolation is required and no tenant is bound, the scope adds `whereRaw('0 = 1')`. The query returns no tenant rows.
- When isolation is not required, such as some identity lookups, the scope does not add a tenant constraint.

On create, `BelongsToTenant` stamps the current `team_id` when the attribute is empty and a tenant is bound.

`TenantCache` and `TenantStorage` throw `MissingTenantContextException` when tenant context is absent. They do not fall back to a global key or path.

## Identity queries that bypass the scope

Some operations must look across tenants for the signed-in user. Those queries intentionally bypass `TenantScope`:

- Listing a user's teams
- Listing a user's memberships
- Listing pending invitations on the dashboard

Use `withoutTenantScope()` or `withoutGlobalScope(TenantScope::class)` only for those identity cases, host resolution, or other reviewed exceptions. Do not bypass the scope to "make a query work" inside a tenant request.

## Queued jobs

`AppServiceProvider` stores the current tenant id on every queued job payload as `tenant_id`.

Before a job runs:

1. Push the current tenant state.
2. Clear context and require isolation.
3. Restore the team from the payload `tenant_id` when it is present.

After the job succeeds or fails, the previous tenant state is popped. A job dispatched from a tenant request therefore keeps that tenant. A job dispatched without a tenant runs with isolation required and no tenant bound.

## Tenant-owned tables

These models currently use `BelongsToTenant`:

- `team_members` (`Membership`)
- `team_invitations`
- `branches`
- `branch_members`
- `audit_logs`
- `stored_files`
- `tenant_domains`
- `support_requests`

Uploaded files are stored on the private local disk under `tenants/{team_id}/`.

Global tables include `users`, `passkeys`, `social_accounts`, `teams`, `plans`, settings tables, `email_logs`, and framework tables such as cache, jobs, Pulse, and Telescope.

`email_logs` is currently global. A later phase will isolate Central and tenant mail.

Cashier `subscriptions` belong to a team through `team_id`, but they do not use `BelongsToTenant`. Billing queries must still be constrained to the current team.

## Membership and lifecycle

- Owners and admins manage the team. Members have limited access.
- Suspended members cannot use tenant routes.
- Owners and admins manage branches. Members can open only the branches assigned to them.
- Team statuses are `active`, `suspended`, `deactivated`, and `archived`.
- Only `active` teams may use tenant routes. Other statuses return `403`.

Tenant routes use `EnsureTeamMembership` and `EnsureTenantIsActive`.

## Platform administration

Platform administrators use `/platform` routes. The current directory is `/platform/tenants`. `/platform` itself returns `404` until a later phase adds an overview.

Platform access does **not** grant tenant membership. A platform admin who is not a member of a team cannot open that team's dashboard.

Support access requires explicit impersonation from the tenant detail page. Impersonation is refused for other platform admins, writes `platform.impersonation.started` and `platform.impersonation.stopped` to the audit log, and shows a banner until the admin exits.

Grant platform access with:

```bash
php artisan platform-admin:grant {email}
```

The user must already exist. This is an Artisan command, not a public registration path.

## Related docs

- [configuration.md](configuration.md)
- [runtime-settings.md](runtime-settings.md)
- [creating-a-saas.md](creating-a-saas.md)
- [module-blueprint.md](module-blueprint.md)
- [project-conventions.md](project-conventions.md)
