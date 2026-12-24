# Configuration

Configure a running application from Central `/platform`. `.env` is fallback only.

After migrate, grant a platform admin and sign in:

```bash
php artisan platform-admin:grant {email}
```

Then open:

- `/platform/mail` for the mail driver, Postmark, Mailgun, SMTP, from address, and queue or request delivery
- `/platform/product` for product identity, tenant identification, modules, Stripe, Socialite, support, SMS, Reverb, and the demo flag
- `/platform/web-push` for Web Push, VAPID keys, and a test notification

Saved settings override `.env`. Blank secret fields keep the stored secret. Secrets are encrypted at rest and never returned to the browser. The application never writes `.env` from a web request.

See [runtime-settings.md](runtime-settings.md) for the architecture.

## Required environment values

These `.env` values are still required for first boot:

| Variable   | Purpose                                                                       |
| ---------- | ----------------------------------------------------------------------------- |
| `APP_NAME` | Fallback application name before product settings are saved.                  |
| `APP_URL`  | Canonical application URL.                                                    |
| `APP_KEY`  | Generated with `php artisan key:generate`. Required to decrypt saved secrets. |
| `DB_*`     | Database connection used by migrate and the running app.                      |

Do not commit `.env`.

## Product identity

Primary path: `/platform/product`.

| Fallback variable               | Purpose                                                          |
| ------------------------------- | ---------------------------------------------------------------- |
| `PRODUCT_NAME`                  | Name shown in the application shell. Defaults to `APP_NAME`.     |
| `PRODUCT_CENTRAL_DOMAIN`        | Host used for subdomain tenants. Defaults to the `APP_URL` host. |
| `PRODUCT_TENANT_IDENTIFICATION` | `path`, `subdomain`, or `custom`. Default: `path`.               |

Path URLs stay available in every identification mode. Subdomain and custom host resolution run only when the domains module is enabled.

## Modules

Primary path: `/platform/product`.

Existing foundation modules default to enabled:

- Billing
- Branches
- Files
- Notifications
- Audit
- API
- Platform

Optional modules default to disabled:

- Domains
- Socialite
- SMS
- Support
- Realtime

A disabled module returns `404` and is hidden from navigation. The platform module cannot be turned off from the product form. Central can also turn a globally enabled module off for one tenant from that tenant's detail page. See [modules.md](modules.md).

Fallback flags in `.env`:

- `PRODUCT_MODULE_BILLING`
- `PRODUCT_MODULE_BRANCHES`
- `PRODUCT_MODULE_FILES`
- `PRODUCT_MODULE_NOTIFICATIONS`
- `PRODUCT_MODULE_AUDIT`
- `PRODUCT_MODULE_API`
- `PRODUCT_MODULE_PLATFORM`
- `PRODUCT_MODULE_DOMAINS`
- `PRODUCT_MODULE_SOCIALITE`
- `PRODUCT_MODULE_SMS`
- `PRODUCT_MODULE_SUPPORT`
- `PRODUCT_MODULE_REALTIME`

The module registry, generator, and tenant override rules are documented in [modules.md](modules.md).

## Mail

Primary path: `/platform/mail`.

The form supports `log`, `smtp`, `postmark`, and `mailgun`. Delivery can be `queue` or `request`. Every outgoing message is stored in the email log.

| Fallback variable                                                             | Purpose                                                             |
| ----------------------------------------------------------------------------- | ------------------------------------------------------------------- |
| `MAIL_MAILER`                                                                 | Fallback driver before platform settings are saved. Default: `log`. |
| `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME`                                        | Fallback sender identity.                                           |
| `MAIL_HOST` / `MAIL_PORT` / `MAIL_USERNAME` / `MAIL_PASSWORD` / `MAIL_SCHEME` | Fallback SMTP credentials.                                          |
| `POSTMARK_API_KEY`                                                            | Optional Postmark token fallback.                                   |
| `MAILGUN_DOMAIN` / `MAILGUN_USERNAME` / `MAILGUN_SECRET` / `MAILGUN_REGION`   | Optional Mailgun fallback. Region is `us` or `eu`.                  |

Review Central delivery history at `/platform/email-logs`. Tenant owners and admins review that team's mail at `/{team}/email-logs`. Central logs show only `origin = central` mail. Tenant logs show only that tenant's `origin = tenant` mail.

## Billing

Primary path: `/platform/product`.

Save the Stripe publishable key, secret key, webhook secret, and currency from the UI. The webhook endpoint is `/stripe/webhook`.

| Fallback variable       | Purpose                                    |
| ----------------------- | ------------------------------------------ |
| `STRIPE_KEY`            | Stripe publishable key fallback.           |
| `STRIPE_SECRET`         | Stripe secret key fallback.                |
| `STRIPE_WEBHOOK_SECRET` | Webhook signing secret fallback.           |
| `CASHIER_CURRENCY`      | Cashier currency fallback. Default: `usd`. |

## Domains

Enable the domains module from `/platform/product` and set identification to `subdomain` or `custom`.

| Fallback variable                    | Purpose                                                  |
| ------------------------------------ | -------------------------------------------------------- |
| `PRODUCT_MODULE_DOMAINS`             | Fallback flag for domain management and host resolution. |
| `PRODUCT_TENANT_IDENTIFICATION`      | Chooses path, subdomain, or custom host resolution.      |
| `PRODUCT_CENTRAL_DOMAIN`             | Central host for `{slug}.{central}` tenants.             |
| `PRODUCT_DOMAIN_VERIFICATION_PREFIX` | DNS TXT host prefix. Default: `_dc-foundation`.          |

Custom domains must be verified before they resolve. Owners add the hostname in team settings, create a TXT record at `{prefix}.{hostname}` with value `dc-verify={token}`, then click Verify.

## Social identity

Enable Socialite from `/platform/product` and save Google or GitHub credentials there.

A provider button appears only when the module is enabled and that provider has a client ID, client secret, and redirect URI.

| Fallback variable                                                   | Purpose                         |
| ------------------------------------------------------------------- | ------------------------------- |
| `PRODUCT_MODULE_SOCIALITE`                                          | Fallback flag for social login. |
| `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` / `GOOGLE_REDIRECT_URI` | Google OAuth fallback.          |
| `GITHUB_CLIENT_ID` / `GITHUB_CLIENT_SECRET` / `GITHUB_REDIRECT_URI` | GitHub OAuth fallback.          |

## Support, SMS, and realtime

Configure these from `/platform/product`.

| Fallback variable                                        | Purpose                                             |
| -------------------------------------------------------- | --------------------------------------------------- |
| `PRODUCT_MODULE_SUPPORT`                                 | Fallback flag for the team support form.            |
| `SUPPORT_MAIL_ADDRESS`                                   | Optional inbox that receives support requests.      |
| `PRODUCT_MODULE_SMS`                                     | Fallback flag for the SMS skeleton.                 |
| `SMS_DRIVER`                                             | Foundation driver. Default: `log`.                  |
| `SMS_FROM`                                               | Optional sender identity for a future provider.     |
| `PRODUCT_MODULE_REALTIME`                                | Fallback flag for realtime notifications.           |
| `BROADCAST_CONNECTION`                                   | Use `log` until realtime is enabled, then `reverb`. |
| `REVERB_APP_ID` / `REVERB_APP_KEY` / `REVERB_APP_SECRET` | Reverb application credential fallback.             |
| `REVERB_HOST` / `REVERB_PORT` / `REVERB_SCHEME`          | Reverb server location fallback.                    |

## Demo data

Primary path: `/platform/product`.

| Fallback variable | Purpose                                                                |
| ----------------- | ---------------------------------------------------------------------- |
| `DEMO_ENABLED`    | Seeds the demo catalog when `true`. Removes demo records when `false`. |
| `DEMO_PASSWORD`   | Shared password for seeded demo users. Default: `password`.            |

Run `php artisan demo:sync` or `php artisan db:seed` after changing the flag. The seeder marks demo users and teams with `is_demo`, so disabling the flag does not delete real accounts.

All demo users share `DEMO_PASSWORD`. Central users and tenant users sign in on the same `/login` screen. Local URL: `http://laravel-saas-starter.test/login`.

Guests who open `/platform/tenants` or `/{slug}/dashboard` are redirected to `/login`. After login they return to that original page. Direct `/login` sends the user to their current team dashboard.

Platform admin example: open `/platform/tenants`, sign in as `demo.platform@example.com` with `password`, then the tenant directory opens. Direct `/login` lands on `/demo-platform-admins-team/dashboard`; open `/platform/tenants` or click **Platform** in the sidebar.

Tenant example: open `/demo-northwind/dashboard`, sign in as `demo-northwind.owner@example.com` with `password`, then the Northwind dashboard opens.

`/platform` and `/platform/tenant` return `404`. Use `/platform/tenants`.

### Central accounts

| Email                       | Role                     | Where to go after login   |
| --------------------------- | ------------------------ | ------------------------- |
| `demo.platform@example.com` | Platform admin           | `/platform/tenants`       |
| `demo.owner@example.com`    | Owner of `demo-central`  | `/demo-central/dashboard` |
| `demo.admin@example.com`    | Admin of `demo-central`  | `/demo-central/dashboard` |
| `demo.member@example.com`   | Member of `demo-central` | `/demo-central/dashboard` |

### Tenant accounts

| Tenant          | Slug             | Status      | Plan | Users                                                                                                       |
| --------------- | ---------------- | ----------- | ---- | ----------------------------------------------------------------------------------------------------------- |
| Northwind       | `demo-northwind` | Active      | Free | `demo-northwind.owner@example.com`, `demo-northwind.admin@example.com`, `demo-northwind.member@example.com` |
| Contoso         | `demo-contoso`   | Active      | Pro  | `demo-contoso.owner@example.com`, `demo-contoso.admin@example.com`, `demo-contoso.member@example.com`       |
| Fabrikam        | `demo-fabrikam`  | Suspended   | Free | `demo-fabrikam.owner@example.com`, `demo-fabrikam.admin@example.com`, `demo-fabrikam.member@example.com`    |
| Adventure Works | `demo-adventure` | Deactivated | Pro  | `demo-adventure.owner@example.com`, `demo-adventure.admin@example.com`, `demo-adventure.member@example.com` |
| Tailspin        | `demo-tailspin`  | Archived    | Free | `demo-tailspin.owner@example.com`, `demo-tailspin.admin@example.com`, `demo-tailspin.member@example.com`    |

Each tenant user signs in with `DEMO_PASSWORD` and lands on `/{slug}/dashboard`. Suspended, deactivated, and archived tenants return `403` on tenant routes.

Keep the demo catalog disabled on production unless a short, controlled test needs it.

## Web Push

Primary path: `/platform/web-push`.

Platform administrators can enable Web Push, save a VAPID subject, paste or generate VAPID keys, and send a test notification. The private key is encrypted, write-only, and never returned to the browser. Generating keys stores them in the database and does not rewrite `.env`.

Authenticated users can opt in from `/notifications`. The frontend receives only the enabled flag and the public key. If Web Push is disabled or keys are missing, the opt-in stays hidden and send attempts no-op.

Browsers expose service workers only on HTTPS or localhost. An HTTP Herd host such as `http://laravel-saas-starter.test` shows the unsupported-browser fallback. Use HTTPS, `http://localhost`, or `http://127.0.0.1` to subscribe.

Fallback only: `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, and `VAPID_SUBJECT`. Do not run `php artisan webpush:vapid` from the UI, because that command writes `.env`.

## Related docs

- [creating-a-saas.md](creating-a-saas.md)
- [tenancy.md](tenancy.md)
- [runtime-settings.md](runtime-settings.md)
