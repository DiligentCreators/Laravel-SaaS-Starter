# Phase 4 — Strict isolated email logging

**Status:** complete  
**Depends on:** Phase 3 approved and complete  
**Next phase after approval:** [05-feature-based-modules.md](05-feature-based-modules.md)

## Goal

Make outgoing email logs strictly isolated:

- Every log row records `origin` (`central` or `tenant`) and nullable `team_id`.
- Central `/platform/email-logs` shows **only** `origin = central` mail.
- Each tenant app shows **only** that tenant’s `origin = tenant` mail.
- Tenant mail never appears in Central logs. Central mail never appears in a tenant log. One tenant never sees another tenant’s mail.

## Current repository facts

- Table `email_logs` has no `team_id` and no `origin`.
- `App\Mail\EmailLogger` creates a row in `recordSending()` with mailer, status, addresses, subject, and encrypted bodies.
- `App\Listeners\LogOutgoingMail` handles `MessageSending` and `MessageSent`.
- Central UI:
    - `GET /platform/email-logs`
    - `GET /platform/email-logs/{emailLog}`
    - `App\Http\Controllers\Platform\EmailLogController`
    - pages `platform/email-logs/index` and `platform/email-logs/show`
- Current Central queries return **all** email logs.
- There is no tenant email-log page.
- Queued jobs restore `TenantContext` from payload `tenant_id` in `AppServiceProvider`.
- Mail bodies are encrypted at rest. Keep that.

Existing Central email-log tests in `tests/Feature/Platform/EmailLogTest.php` assume a platform admin can see a factory-created log. Those tests must be updated so factory/default logs used by Central are stamped `origin = central`.

## Data model

Add a new migration. Do not rewrite `2026_12_21_210120_create_email_logs_table.php`.

Columns:

- `team_id` nullable foreign key to `teams.id`, indexed, null on delete or restrict according to existing tenant FK style in this app. Prefer `nullOnDelete()` only if historical logs should survive tenant deletion; otherwise follow `audit_logs` / `stored_files` conventions after re-checking those migrations.
- `origin` string, not null, indexed, allowed values `central` and `tenant`.

Safe backfill for existing rows:

- If a reliable tenant signal exists, use it.
- If no reliable signal exists, backfill existing rows as `origin = central` and `team_id = null` **only after documenting that historical tenant vs central cannot be distinguished**. Prefer a conservative backfill that does **not** guess a tenant.
- After backfill, new writes must always set origin explicitly. Do not leave origin nullable for new rows.

Add a PHP enum, for example `App\Enums\EmailLogOrigin`.

## Stamping rules

Stamp at log-write time inside `EmailLogger`, not later in the UI.

| Send context                                                             | `origin`  | `team_id`          |
| ------------------------------------------------------------------------ | --------- | ------------------ |
| Central HTTP request, Artisan, platform test mail, platform welcome mail | `central` | `null`             |
| Tenant HTTP request with `TenantContext` bound                           | `tenant`  | current tenant id  |
| Queued notification/mailable whose job restored `TenantContext`          | `tenant`  | restored tenant id |
| Queued job with no tenant context                                        | `central` | `null`             |

Important details:

- Stamp from `TenantContext` at send time. Do not infer tenant from the recipient email address.
- Queued tenant mail must still be stamped after the worker restores context.
- Central impersonation is still a tenant request once the admin is acting inside a tenant URL. Mail sent in that tenant request is tenant mail for that team.
- Platform test mail from `/platform/mail` is central mail.
- If isolation is required and context is missing, fail closed: do not stamp a guessed tenant. Record as central only when the send is truly outside a tenant request; otherwise skip or fail according to the safest rule chosen during implementation, and cover that choice with a test.

Also stamp queued mail context if headers are needed to survive serialization. The worker-restored `TenantContext` is the primary source.

## Isolation enforcement

Enforce isolation in query, policy, and scope. UI filtering alone is not enough.

### Central

- `EmailLogController` index and show query `origin = central` and `team_id` null.
- Direct URL to a tenant log id from Central returns `404`.
- Add a policy or equivalent authorization so a platform admin still cannot open a tenant log through the Central controller.

### Tenant

- New page, for example `GET /{current_team}/email-logs` and `GET /{current_team}/email-logs/{emailLog}`.
- Visible to tenant owners/admins only, unless existing team policy already defines a better mail-admin ability. Members must not read full mail bodies.
- Query `origin = tenant` and `team_id = current team`.
- Use tenant route middleware: `auth`, `verified`, `EnsureTeamMembership`, `EnsureTenantIsActive`.
- Direct URL to a Central log or another tenant’s log returns `404`.
- Add sidebar navigation for authorized roles.

### Model / scope

`EmailLog` currently has no tenant scope because Central and tenant logs share one table with different origins. Do **not** attach the normal `BelongsToTenant` global scope if that would hide Central rows from platform queries or hide tenant rows incorrectly.

Instead use explicit, named query scopes, for example:

- `central()` → `origin = central` and `team_id` null
- `forTenant(Team $team)` → `origin = tenant` and `team_id = team.id`

Controllers must use those scopes. A missing scope must not default to “show everything”.

## UI

- Keep the existing Central list/detail UX, but only for central mail.
- Reuse that pattern for the tenant list/detail pages.
- Do not show another tenant’s recipients or bodies.
- Keep encrypted body decryption on the authorized show page only.

## Out of scope

- Changing mail drivers or Web Push.
- Module registry work.
- Public contact-form mail beyond whatever stamping the contact form will later need. If Phase 6 is not done yet, contact mail does not exist.

## Suggested files

| Area    | Likely files                                                                                    |
| ------- | ----------------------------------------------------------------------------------------------- |
| Schema  | new migration, `EmailLog` model, factory states `central()` and `tenant()`                      |
| Stamp   | `app/Mail/EmailLogger.php`, possibly a small origin resolver                                    |
| Central | `EmailLogController`, existing tests                                                            |
| Tenant  | tenant email-log controller, policy, routes, pages, sidebar                                     |
| Tests   | sync mail, queued mail, central-only visibility, tenant-only visibility, cross-tenant isolation |

## Implementation steps

1. Re-read `EmailLogger`, `LogOutgoingMail`, queue tenant restoration, and current email-log tests.
2. Add the migration with a safe backfill.
3. Stamp origin and team id on every new log.
4. Add query scopes and lock down Central queries.
5. Add tenant pages, policy, and navigation.
6. Update factories and existing Central tests.
7. Write isolation tests for sync and queued mail.
8. Run checks, browser verification, and security review.
9. Update `plans/README.md`, report, and stop.

## Tests

Thorough Pest coverage is required:

- Sync central mail is stamped `origin = central`, `team_id = null`.
- Sync tenant mail is stamped `origin = tenant` with the current `team_id`.
- Queued central mail is stamped central.
- Queued tenant mail restores `TenantContext` and is stamped with that tenant.
- Central index/show returns only central rows.
- Central cannot open a tenant log by id.
- Tenant A index/show returns only tenant A rows.
- Tenant A cannot open tenant B’s log or a central log.
- Tenant members cannot view tenant email logs if the policy is owner/admin only.
- Guests and other tenants receive the expected redirect/`403`/`404`.
- Existing mail settings and test-mail flows still write logs, now with origin.

## Browser verification

Headed browser:

- Platform admin sends a test mail and sees it in Central email logs.
- A tenant invitation or other tenant mail does **not** appear in Central email logs.
- Tenant owner sees that tenant mail on the tenant email-log page.
- A second tenant owner cannot see the first tenant’s mail.
- Direct URL guessing of another log id fails.
- Desktop and mobile layouts for both log UIs.
- No console or hydration errors.

## Security self-review

- Isolation is enforced in the query, not only by hiding a nav link.
- Encrypted bodies remain encrypted at rest and are shown only on authorized show pages.
- Search filters cannot escape the origin/team constraint.
- Mass assignment cannot let a request set `origin` or `team_id`.
- Queue workers cannot stamp the wrong tenant because context is restored before mail is sent.
- Platform admin access still does not grant tenant membership, and Central logs still exclude tenant mail.

## Done when

- New mail is stamped correctly for sync and queued sends.
- Central and tenant log UIs are strictly isolated.
- Required checks pass, browser verification is recorded, security self-review is recorded.
- `plans/README.md` marks Phase 4 complete and waiting for Phase 5 approval.

## Completion notes

Completed on 2026-12-24.

- `email_logs` now stores `origin` (`central` or `tenant`) and nullable `team_id`. Existing rows were backfilled as central because historical tenant vs central mail cannot be distinguished.
- `EmailLogger` stamps origin from `TenantContext` at write time. Recipient addresses are never used. Unresolved tenant requests skip logging instead of guessing.
- Central `/platform/email-logs` queries `origin = central` and `team_id` null. Tenant `/{team}/email-logs` is owner/admin only and queries that team's tenant mail. Cross-tenant and cross-origin ids return `404`.
- Platform routes stay registered before the `{current_team}` prefix so `/platform/email-logs` cannot collide with a tenant slug.
- Checks: `php artisan test` 353 passed / 1463 assertions; `npx tsc --noEmit` passed; `pint --test` passed; `phpstan analyse` passed; `npm run check` passed.
- Browser: platform admin sent a test mail and saw it in Central logs. A queued tenant invitation was stamped tenant and appeared only on that tenant's email-log page. A second tenant owner could not see it. Guessing another log id returned `404`. Members received `403`. Guests were redirected to login. Desktop and mobile layouts passed for Central and tenant log UIs. Historical invitation rows remain in Central logs because of the conservative backfill.
- Security self-review: isolation is enforced in named query scopes and policy, encrypted bodies stay on authorized show pages, search cannot escape origin/team constraints, requests cannot set `origin` or `team_id`, and queued mail restored `tenant_id` before stamping.
- Waiting for approval before Phase 5.
