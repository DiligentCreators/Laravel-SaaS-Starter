# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

### Added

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

- Runtime settings cache no longer fails application boot when the database cache table is not migrated yet.

### Existing foundation

This repository already includes:

- Laravel 13, Inertia 3, React 19, Fortify authentication, two-factor authentication, and passkeys
- Teams with Owner, Admin, and Member roles
- Single-database tenancy with `Team` as the tenant, `BelongsToTenant`, fail-closed `TenantScope`, and queued `TenantContext` restoration
- Platform administration, encrypted mail settings, encrypted product settings, encrypted Web Push settings, and email logs
- Cashier billing, Sanctum API tokens, optional domain, Socialite, support, SMS, and realtime modules
