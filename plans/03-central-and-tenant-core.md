# Phase 3 — Central and tenant core gaps

**Status:** complete  
**Depends on:** Phase 2 approved and complete  
**Next phase after approval:** [04-isolated-email-logging.md](04-isolated-email-logging.md)

## Goal

Close the remaining Central and tenant administration gaps:

- Platform admins can create a tenant and owner from Central `/platform`.
- Central has an overview dashboard and a searchable audit-log viewer, including impersonation events.
- Tenant team management UX is polished: members, roles, pending invitations, resend, and revoke.
- Central-to-tenant impersonation banner and exit flow work smoothly with a full audit trail.

Do not implement email-log isolation, the module registry, or public-page layout in this phase.

## Current repository facts

### Central

- Platform routes are in `routes/web.php`.
- `/platform` currently returns `404`. The working directory is `/platform/tenants`.
- `Platform\TenantController` lists tenants and shows one tenant. It can change lifecycle status and start impersonation.
- There is no create-tenant form.
- `ImpersonationController` starts impersonation, stores `impersonator_id`, writes `platform.impersonation.started` / `platform.impersonation.stopped`, and exits back to `/platform/tenants`.
- `ImpersonationBanner` is already mounted in `app-sidebar-layout` and `platform-layout`.
- Audit events are written by `App\Audit\AuditLogger` into `audit_logs`. Central settings and tenant status changes already record platform actions. `audit_logs.team_id` is nullable, so central events can exist without a tenant.
- Tenant audit UI exists at `/{team}/audit`. There is no central audit viewer.
- Platform sidebar currently has Tenants, Product settings, Mail settings, and Email logs. Phase 2 may also add Web Push.

### Tenant team management

- Team edit page: `resources/js/pages/teams/edit.tsx`.
- Members can have roles changed, be removed, suspended, or reactivated.
- Invitations can be created and cancelled.
- There is **no** resend-invitation route or UI.
- Invitations expire after 3 days.

### Team creation today

- `App\Actions\Teams\CreateTeam` creates a team, assigns the given user as owner, attaches the free plan, creates the default branch, and switches that user’s current team.
- Registration and the teams settings screen use this action.
- A platform “create tenant + owner” flow must reuse this foundation without switching the platform admin onto the new tenant unless that is explicitly intended. Prefer **not** switching the admin’s current team.

## In scope

### 1. Create tenant + owner

Add a Central workflow, for example:

- `GET /platform/tenants/create`
- `POST /platform/tenants`

The form must:

- Create a non-personal `Team`.
- Create a new owner user, or link an existing user by email.
- Assign the owner role.
- Optionally send a welcome/setup email.
- Validate tenant name, slug uniqueness, owner name/email, and password rules when creating a new user.
- Reject linking a user in a way that silently steals or duplicates ownership.
- Stay behind `module:platform` and `EnsurePlatformAdmin`.
- Write an audit event such as `platform.tenant.created`.
- Not grant the platform admin tenant membership unless they are also chosen as owner.

If a new user is created:

- Use the existing password rules.
- Do not email a raw password. Send a setup/reset style message or a welcome email that tells the owner to use password reset / first login, matching existing Fortify flows.

Reuse `CreateTeam` where it fits. If `CreateTeam` always switches the acting user, add a platform-specific action rather than changing the registration path unsafely.

### 2. Platform overview dashboard

Add `/platform` as the Central home, or redirect `/platform` to `/platform/overview`. Do not leave `/platform` as `404` after this phase.

The dashboard should show at least:

- Total tenants
- Active tenants
- Suspended tenants
- Total users
- Enabled modules
- Recent platform activity

Keep queries cheap: counts and a short recent-activity list. Do not load every tenant row onto the dashboard.

Update the platform sidebar so Overview is the first item. After impersonation exit, returning to the overview or tenant directory is acceptable; pick one and keep it consistent.

### 3. Central audit-log viewer

Add `/platform/audit-logs` with:

- Filter by action, tenant, actor, and date if practical
- Search by action or actor email
- Pagination
- Impersonation events clearly labeled
- Central events with `team_id = null` visible
- Tenant-scoped team audit pages unchanged for tenant users

Authorization: platform admin only. Tenant members must not open the central viewer.

Do not expose secrets in audit properties. Existing settings audits already store mailer/module metadata only; keep that rule for new events.

### 4. Tenant team management polish

On the tenant team settings page:

- Members list remains clear on desktop and mobile.
- Role changes for owner/admin/member keep current policy rules.
- Pending invitations stay visible.
- Add **resend invitation**: refresh expiry if needed, send the existing invitation notification again, audit `invitation.resent`, throttle the action.
- Keep **revoke/cancel invitation**.
- Validation and authorization errors must be visible.

Do not weaken `TeamPolicy`, seat limits, or invitation uniqueness.

### 5. Impersonation flow verification

Verify and fix if needed:

- Platform admin can impersonate a tenant member from the tenant detail page.
- Platform admins cannot be impersonated.
- Nested impersonation is rejected.
- The banner appears in the tenant app and can exit.
- Exit restores the platform admin session and writes `platform.impersonation.stopped`.
- After exit, the admin lands on a Central page, not a tenant dashboard they do not belong to.
- Impersonation events appear in the new central audit viewer.

## Out of scope

- Email log `origin` / `team_id` isolation. Phase 4.
- Per-tenant module overrides. Phase 5.
- Public marketing pages. Phase 6.

## Suggested files

| Area          | Likely files                                                                                                                                                  |
| ------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Create tenant | `app/Http/Controllers/Platform/TenantController.php` or a dedicated create controller, form request, action, `resources/js/pages/platform/tenants/create.tsx` |
| Overview      | overview controller + `resources/js/pages/platform/overview.tsx`                                                                                              |
| Audit viewer  | `app/Http/Controllers/Platform/AuditLogController.php` + index page                                                                                           |
| Invitations   | `TeamInvitationController::resend`, route, team edit UI                                                                                                       |
| Impersonation | existing controller, banner, and tests; change only if verification finds a gap                                                                               |
| Nav           | `resources/js/components/platform-sidebar.tsx`                                                                                                                |
| Tests         | platform tenant create, overview, audit viewer, invitation resend, impersonation                                                                              |

Use Wayfinder for new frontend routes. Use Form Requests. Keep Inertia page names under `platform/` so `resources/js/app.tsx` continues to apply `PlatformLayout`.

## Implementation steps

1. Re-read tenancy, team policy, invitation, and impersonation tests before changing behavior.
2. Add create-tenant workflow and tests first.
3. Add `/platform` overview and sidebar links.
4. Add central audit-log viewer with filters.
5. Add invitation resend and polish the team edit page.
6. Verify impersonation start, banner, exit, and audit trail in tests and the browser.
7. Run checks, browser verification, and security review.
8. Update `plans/README.md`, report, and stop.

## Tests

Add or update Pest tests for:

- Platform admin can create a tenant with a new owner.
- Platform admin can create a tenant and link an existing user as owner.
- Duplicate slug, invalid email, and weak password fail validation.
- Tenant users and guests cannot create tenants.
- Creating a tenant does not add the platform admin as a member unless selected as owner.
- Optional welcome email is sent when requested and skipped when not requested.
- `/platform` overview is visible only to platform admins and shows expected counts.
- Central audit viewer lists impersonation and tenant-create events, supports search/filter, and is forbidden to tenant users.
- Invitation resend is allowed for owners/admins, forbidden for members, throttled, and audited.
- Invitation revoke still works.
- Impersonation start/stop still works and is audited.
- Existing team, invitation, platform admin, and tenancy tests still pass.

## Browser verification

Headed browser:

- Logged-out user is redirected from `/platform` to `/login`.
- Platform admin can open overview, create a tenant, and see it in the directory.
- Create form shows validation errors.
- Central audit viewer can filter impersonation events.
- Tenant owner can resend and revoke an invitation.
- Impersonation banner appears, exit returns to Central, and the admin is no longer the tenant user.
- Desktop and mobile layouts for the new Central pages and the team edit page.
- No console or hydration errors.

## Security self-review

- Create-tenant, overview, and central audit routes fail closed for non-admins.
- New users cannot be created with mass-assigned admin flags.
- Linking an existing user requires an exact existing account; do not create a second user with the same email.
- Welcome mail must not contain a plaintext password.
- Invitation resend cannot target another team’s invitation.
- Impersonation still cannot target platform admins and still regenerates the session.
- Central audit viewer must not leak encrypted mail bodies or settings secrets.
- Tenant isolation remains intact: creating a tenant must stamp memberships with the new `team_id`.

## Done when

- Central can create tenants, show an overview, and review audit logs.
- Tenant team management includes resend/revoke and clear role UX.
- Impersonation banner and exit work with an audit trail.
- Required checks pass, browser verification is recorded, security self-review is recorded.
- `plans/README.md` marks Phase 3 complete and waiting for Phase 4 approval.

## Completion notes

Completed on 2026-12-24.

- Platform admins can create a tenant and owner from `/platform/tenants/create`. The actor is not switched onto the new tenant. New owners are created without platform-admin flags, receive a verification email, and can optionally get a welcome email that never includes a password.
- `/platform` is the Central overview with tenant, user, and module counts plus recent audit activity. The sidebar lists Overview first and Audit logs last.
- `/platform/audit-logs` searches Central and tenant events, labels impersonation, paginates, and strips secret-looking properties. Tenant users receive `403`.
- Tenant owners and admins can resend a pending invitation. The route is scoped to the team, throttled, audited as `invitation.resent`, and revoke still works.
- Impersonation exit returns to the Central overview. Nested impersonation and platform-admin targets stay forbidden.
- Browser verification used BrowserOS neo on `http://laravel-saas-starter.test`. Guest `/platform` redirected to login. Platform admin opened overview, created a tenant, and filtered impersonation events. Tenant owner invited, resent, and cancelled an invitation. Tenant owner `/platform` returned `403`. Desktop and mobile layouts were checked for the new Central pages and the team edit page. No console or hydration errors were recorded.
- Required checks passed: 333 tests / 1357 assertions, TypeScript, Pint, PHPStan, and `npm run check`.
- Security self-review: create, overview, and audit routes fail closed for non-admins; new users cannot mass-assign admin flags; existing owners are linked by exact email; invitation resend cannot target another team; impersonation still regenerates the session.
- Waiting for approval before Phase 4.
