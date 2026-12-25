# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

### Added

- Committed AI agent guide in `AGENTS.md`, project conventions, Cursor rules, a module blueprint, prompt templates, and an extended `make:saas-module` scaffold that never overwrites existing files.
- Full UI/UX redesign with Central, Tenant, and Public shells, design tokens, Platform Settings and Workspace Settings tab hubs, a modules catalog, Team & Staff, scope badges, and redirects from the old settings URLs.
- Workspace roles and permissions powered by Spatie teams mode, with Owner, Admin, Member, and custom roles plus a per-module permission matrix.
- Per-workspace module toggles that stay inside Central global and per-tenant limits and never affect another workspace. Workspace toggles control visibility only; Central entitlements remain the billable module set.
- Configurable Central URL prefix with previous-prefix redirects, reserved-slug guards, and tenant routing modes for path, prefixed path, and subdomain URLs.
- Standalone Central administration so platform admins can sign in without belonging to a workspace.
- Central billing modes for per-workspace, per-module, and hybrid pricing, plus overview analytics for subscriptions, invoices, plans, and modules.
- Amazon SES as an encrypted Central mail driver, with write-only credentials, region settings, `.env` AWS fallback, and isolated email-log origin stamps.
- Cascading Central and workspace themes with runtime CSS tokens, WCAG foreground contrast, workspace overrides, and zero-flash head styles.
- Open-source contributor, security, and changelog files.
- Dedicated tenancy and runtime-settings documentation for developers.
- UI-first setup documentation. Mail, Stripe, modules, and related integrations are configured from Central `/platform` after migrate. `.env` is documented as fallback only.
- Encrypted Web Push settings at `/platform/web-push`, VAPID key generation, browser subscriptions, and a notifications opt-in.
- Runtime settings cache for mail, product, and Web Push, invalidated on save.
- Stripe webhook tests that prove the encrypted database secret is used, with `.env` fallback.
- Central tenant creation, overview dashboard, and searchable audit-log viewer.
- Tenant invitation resend with expiry refresh, throttling, and audit events.
- Isolated email logs: Central `/platform/email-logs` shows only central mail, and tenant owners/admins can review that team's mail at `/{team}/email-logs`.
- Feature-module registry, `make:saas-module`, and per-tenant module overrides on the Central tenant detail page.
- Shared public layout for the welcome, privacy, terms, and contact pages, including a throttled public contact form.

### Fixed

- Generic Central prefix matching now falls through to the original non-Central route, including notifications, settings, invitations, and auth pages.
- Non-owner role managers can only duplicate a role whose permissions they already hold.
- Public pages no longer share the Central prefix, workspace permissions, or workspace navigation with guests and tenant users.
- Previous Central prefixes no longer 301 anonymous visitors to the private Central URL; only signed-in platform admins receive a 302.
- Central prefix changes keep working with cached routes by using a static `{central_prefix}` pattern and resolving the active prefix at request time.
- Workspace invoice generation is idempotent per billing period, skips suspended, demo, and zero-total workspaces, and is throttled.
- Per-module and hybrid invoices bill Central module entitlements so a workspace toggle cannot hide a charge.
- Non-owner role managers can only grant permissions they already hold.
- Subdomain and custom-host routes bind `current_team` before nested parameters such as files, branches, roles, domains, and email logs.
- Team slug validation ignores the current workspace, and generated slug suffixes skip reserved words and Central prefixes.
- Canonical tenant URL redirects run only for authenticated workspace members.
- Billing settings reject decimal, non-integer, oversized, and non-ISO currency values.
- Team and Staff enforces `members.view` and `invitations.view` on the server, including invitation codes.
- Switching workspaces redirects to the target workspace dashboard for the active tenant routing mode.
- Inertia workspace switches land on the switched workspace dashboard, using a location visit for subdomain and custom-domain targets.
- Platform Settings general tab renders the Central URL from the shared application origin so SSR and the browser match.
- Reserved Central prefix validation errors stay on `/platform/settings` instead of being dropped by the legacy product settings redirect.
- Runtime settings cache no longer fails application boot when the database cache table is not migrated yet.
- Authenticated platform admins without a workspace are redirected to Central overview instead of failing dashboard URL generation.
- Same-origin Inertia workspace switches use a standard redirect instead of a 409 location visit, while subdomain and custom-domain switches still use `Inertia::location`.
- Platform Settings product forms fall back to shared Inertia page errors so reserved Central prefix messages stay visible after a validation redirect.

### Existing foundation

This repository already includes:

- Laravel 13, Inertia 3, React 19, Fortify authentication, two-factor authentication, and passkeys
- Teams with Owner, Admin, and Member roles
- Single-database tenancy with `Team` as the tenant, `BelongsToTenant`, fail-closed `TenantScope`, and queued `TenantContext` restoration
- Platform administration, encrypted mail settings, encrypted product settings, encrypted Web Push settings, and email logs
- Cashier billing, Sanctum API tokens, optional domain, Socialite, support, SMS, and realtime modules
