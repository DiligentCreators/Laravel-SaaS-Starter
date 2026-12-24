# Phase 2 — UI-driven config: Web Push and settings polish

**Status:** complete  
**Depends on:** Phase 1 approved and complete  
**Next phase after approval:** [03-central-and-tenant-core.md](03-central-and-tenant-core.md)

## Goal

Finish UI-driven runtime configuration:

- Add Web Push as an encrypted, database-backed platform setting.
- Let a platform admin generate VAPID keys and send a test push from Central `/platform`.
- Cache runtime settings and invalidate that cache on save.
- Verify Stripe webhook signature verification uses the encrypted DB webhook secret, with `.env` fallback.
- Polish the Central settings UI so mail, Stripe, Web Push, and modules are grouped and easy to configure.

Do not implement Phase 3 tenant creation, Phase 4 email isolation, Phase 5 module registry, or Phase 6 public layout.

## Current repository facts

- `laravel-notification-channels/webpush` is not installed. There is no VAPID config, push subscription table, or service worker.
- Mail settings already support `log`, `smtp`, `postmark`, and `mailgun` at `/platform/mail`.
- Product settings already cover modules, Stripe, Socialite, SMS, support, Reverb, and demo flags at `/platform/product`.
- Secrets are encrypted, hidden, and write-only in the current forms.
- `ApplyMailSettings` and `ApplyProductSettings` run at boot and on `Queue::before`.
- `MailSettings::current()` and `ProductSettings::current()` hit the database, and also call `Schema::hasTable()`, on every apply. There is no cache.
- Stripe webhooks use Cashier `VerifyWebhookSignature` on `POST /stripe/webhook`. `ApplyProductSettings` already copies `stripe_webhook_secret` into `config('cashier.webhook.secret')`. Existing tests cover unsigned rejection and idempotent processing, but they do **not** prove that a DB-saved webhook secret is used instead of `.env`.
- Central settings currently live on two large forms. Phase 2 may keep those routes, but the UI must group Mail, Stripe, Web Push, and Modules cleanly.

## In scope

### 1. Package and persistence

- Add `laravel-notification-channels/webpush` with Composer. Confirm the installed package version before using its APIs.
- Add an encrypted `web_push_settings` table, model, factory, and settings service following the `MailSetting` / `ProductSetting` pattern.
- Fields:
    - `enabled` boolean, default false
    - `vapid_public_key` nullable string
    - `vapid_private_key` nullable encrypted text, write-only
    - `vapid_subject` nullable string, typically `mailto:` or `https:`
- Add a `push_subscriptions` table using the package’s expected schema, adapted only if this app’s notifiable model requires it. Users are the notifiable model.
- Never store the VAPID private key in `.env` from the UI. `.env` keys such as `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, and `VAPID_SUBJECT` are fallback only.

### 2. Runtime apply

- Add `ApplyWebPushSettings` and call it from `AppServiceProvider` at boot and on `Queue::before`, beside the existing mail and product appliers.
- Map saved values into the package config, falling back to `.env` when a saved field is blank.
- If Web Push is disabled, or keys are missing, notifications that request the `webpush` channel must no-op cleanly. The rest of the app must keep working.
- Never apply or expose the private key to Inertia props.

### 3. Central UI

Add a platform Web Push screen, either as its own `/platform/web-push` page or as a clearly grouped section. Prefer a dedicated page if it keeps `/platform/product` readable.

The form must include:

- Global enable/disable toggle
- VAPID public key
- Write-only VAPID private key, with a configured/not-configured flag
- VAPID subject
- **Generate VAPID Keys** action, platform-admin only, CSRF protected
- **Send Test Push** action, throttled, sent to the current platform admin if they have a subscription

Also polish existing Central settings:

- Mail: keep Postmark, Mailgun, SMTP, and Log grouped and labeled
- Stripe: keep keys write-only and visually grouped
- Modules: keep the enable/disable list readable
- Platform sidebar: add Web Push if a new page is created
- Use existing shadcn/Radix, Wayfinder routes, and Inertia `<Form>` patterns

### 4. Browser subscription flow

- Register a service worker for Web Push.
- Add a clean opt-in flow for authenticated users. A settings or notifications surface is enough; do not redesign the whole app.
- Store subscriptions through the package APIs.
- If Web Push is disabled or keys are unset, hide or disable the opt-in and do not throw in the browser.
- Share only the public key and enabled flag with the frontend. Never share the private key.

### 5. Settings cache

- Cache mail, product, and Web Push settings after the first successful read.
- Invalidate the relevant cache key immediately on save.
- Do not cache decrypted secrets in a way that later gets serialized into logs or Inertia props. Cache the model attributes the appliers already need, or cache a dedicated runtime payload that never leaves the server.
- Keep the existing `Schema::hasTable()` guard for first migrate / empty database, but do not repeat an uncached schema check and settings query on every request once the cache is warm.
- Apply cached settings before queued jobs as well as HTTP requests.

### 6. Stripe webhook secret verification

- Add Pest tests proving:
    - A webhook signed with the encrypted DB `stripe_webhook_secret` is accepted.
    - The same payload signed only with the `.env` secret is rejected when a different DB secret is saved.
    - When no DB secret is saved, `.env` `STRIPE_WEBHOOK_SECRET` still works.
- Confirm `ApplyProductSettings` still runs before Cashier signature verification.
- Confirm the webhook secret is never returned by `/platform/product` form state.

## Out of scope

- Tenant email logs, module registry, public pages, create-tenant workflow.
- Changing Cashier checkout beyond webhook secret loading.
- Rewriting `.env`.

## Suggested files

Create with `php artisan make:` where a Laravel class is needed.

| Area          | Likely files                                                                                                                   |
| ------------- | ------------------------------------------------------------------------------------------------------------------------------ |
| Settings      | `app/Models/WebPushSetting.php`, `app/WebPush/WebPushSettings.php`, `app/WebPush/ApplyWebPushSettings.php`, migration, factory |
| Subscriptions | package migration for `push_subscriptions`, `User` notifiable trait as required by the installed package                       |
| HTTP          | `app/Http/Controllers/Platform/WebPushSettingController.php`, form requests, generate-keys and test-push actions               |
| Cache         | a small shared settings cache helper used by mail, product, and Web Push loaders                                               |
| Frontend      | platform edit page, service worker, subscription hook/component                                                                |
| Tests         | `tests/Feature/Platform/WebPushSettingTest.php`, subscription tests, cache invalidation tests, Stripe DB-secret tests          |
| Docs          | update Phase 1 docs so Web Push is listed as a current UI-managed integration                                                  |

Follow existing `MailSettingController` and `ProductSettingController` patterns: platform middleware, audit log on save, toast flash, blank secret means keep existing secret.

## Implementation steps

1. Search Laravel/package docs for the installed Web Push and notification APIs before coding.
2. Install the package. Do not change unrelated dependencies.
3. Add migrations, model, factory, settings service, and applier.
4. Wire apply-at-boot and apply-before-queue.
5. Add settings cache and invalidation for mail, product, and Web Push.
6. Add Central UI, generate keys, and test push.
7. Add service worker and browser subscription flow with a disabled/unconfigured fallback.
8. Add Stripe webhook secret tests and fix apply/middleware order only if a test proves a gap.
9. Polish Central settings grouping without removing current fields.
10. Update docs created in Phase 1.
11. Run checks, browser verification, and security review.
12. Update `plans/README.md`, report, and stop.

## Tests

Add or update Pest tests for:

- Platform admin can save Web Push settings.
- Non-admin and tenant users cannot open or update Web Push settings.
- Private key is never present in Inertia props.
- Blank private key does not overwrite the stored key.
- Generate VAPID keys stores encrypted material and returns only public values to the UI, or redirects without echoing the private key.
- Test push is rejected when Web Push is disabled or keys are missing.
- Test push is throttled.
- Subscription store/delete works for the authenticated user and cannot target another user.
- Settings cache is used on a second request and cleared after save.
- Stripe webhook secret tests described above.
- Existing mail, product, and webhook tests still pass.

## Browser verification

Headed browser, one login session where possible:

- Logged-out visitor cannot open `/platform/web-push`.
- Platform admin can save settings, generate keys, and see configured flags without raw private key text.
- Validation errors appear for invalid subject or missing required fields.
- Test push: if the browser permission prompt cannot be completed automatically, verify the UI fallback and the backend rejection/success paths with tests, and record what could not be clicked.
- Desktop and mobile layout for the new settings screens.
- No console or hydration errors.
- Confirm `.env` was not modified.

## Security self-review

- VAPID private key, Stripe secrets, and mail secrets remain encrypted and write-only.
- Generate-keys and test-push routes are platform-admin only, CSRF protected, and throttled.
- A tenant user cannot subscribe another user or read another user’s subscriptions.
- Disabled Web Push fails closed: no send, no browser subscribe requirement.
- Cache keys must not be user-controlled.
- Stripe webhook still rejects missing or invalid signatures.
- No `.env` rewrite, no secret in logs, toasts, or audit properties.

## Done when

- Web Push can be enabled and configured from Central UI without editing `.env`.
- Settings cache invalidates on save.
- Stripe webhook tests prove DB secret usage and `.env` fallback.
- Required checks pass, browser verification is recorded, security self-review is recorded.
- `plans/README.md` marks Phase 2 complete and waiting for Phase 3 approval.

## Completion notes

Completed on 2026-12-24.

- Installed `laravel-notification-channels/webpush` and added encrypted Web Push settings, subscriptions, Central UI, generate-keys, and a throttled test push.
- Cached runtime settings and added Stripe webhook secret tests.
- Generate keys works on Herd web PHP by passing an OpenSSL config file into `openssl_pkey_new()`. Keys stay in the database. `.env` was not rewritten.
- Browser verification used one platform-admin session on `http://laravel-saas-starter.test`. Guest access redirected to login. Invalid subjects and missing keys showed validation errors. Generated keys showed the public key and “A private key is configured.” Tenant users received `403`.
- Service worker registration requires a secure context. HTTP Herd showed the unsupported-browser fallback. `http://127.0.0.1:8000/notifications` showed the opt-in buttons. The browser permission prompt could not be completed automatically, so a live push subscribe/send was not clicked through. Backend subscribe, unsubscribe, disabled, and test-push rejection paths are covered by Pest.
- Required checks passed: 308 tests / 1223 assertions, TypeScript, Pint, PHPStan, and `npm run check`.
- Waiting for approval before Phase 3.
