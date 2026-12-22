# Configuration

`config/product.php` holds the product identity, tenant identification mode, and module flags for every SaaS built from this foundation.

Copy `.env.example` to `.env` and set the values for the current product. Do not commit `.env`.

## Product identity

| Variable                        | Purpose                                                          |
| ------------------------------- | ---------------------------------------------------------------- |
| `PRODUCT_NAME`                  | Name shown in the application shell. Defaults to `APP_NAME`.     |
| `APP_URL`                       | Canonical application URL.                                       |
| `PRODUCT_CENTRAL_DOMAIN`        | Host used for subdomain tenants. Defaults to the `APP_URL` host. |
| `PRODUCT_TENANT_IDENTIFICATION` | `path`, `subdomain`, or `custom`. Default: `path`.               |

Path URLs stay available in every identification mode. Subdomain and custom host resolution run only when `PRODUCT_MODULE_DOMAINS=true`.

## Module flags

Existing foundation modules default to enabled:

- `PRODUCT_MODULE_BILLING`
- `PRODUCT_MODULE_BRANCHES`
- `PRODUCT_MODULE_FILES`
- `PRODUCT_MODULE_NOTIFICATIONS`
- `PRODUCT_MODULE_AUDIT`
- `PRODUCT_MODULE_API`
- `PRODUCT_MODULE_PLATFORM`

Optional modules default to disabled:

- `PRODUCT_MODULE_DOMAINS`
- `PRODUCT_MODULE_SOCIALITE`
- `PRODUCT_MODULE_SMS`
- `PRODUCT_MODULE_SUPPORT`
- `PRODUCT_MODULE_REALTIME`

Set a flag to `true` or `false`. A disabled module returns `404`.

Platform administrators can override these values from `/platform/product` after migrating. Saved product settings also cover tenant identification, support mail, Socialite, SMS, Stripe, Reverb, and the demo catalog flag. Secrets stay encrypted and are never returned to the browser.

## Domains

| Variable                             | Purpose                                             |
| ------------------------------------ | --------------------------------------------------- |
| `PRODUCT_MODULE_DOMAINS`             | Turns domain management and host resolution on.     |
| `PRODUCT_TENANT_IDENTIFICATION`      | Chooses path, subdomain, or custom host resolution. |
| `PRODUCT_CENTRAL_DOMAIN`             | Central host for `{slug}.{central}` tenants.        |
| `PRODUCT_DOMAIN_VERIFICATION_PREFIX` | DNS TXT host prefix. Default: `_dc-foundation`.     |

Custom domains must be verified before they resolve. Owners add the hostname in team settings, create a TXT record at `{prefix}.{hostname}` with value `dc-verify={token}`, then click Verify.

## Social identity

| Variable                                                            | Purpose                   |
| ------------------------------------------------------------------- | ------------------------- |
| `PRODUCT_MODULE_SOCIALITE`                                          | Turns social login on.    |
| `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` / `GOOGLE_REDIRECT_URI` | Google OAuth credentials. |
| `GITHUB_CLIENT_ID` / `GITHUB_CLIENT_SECRET` / `GITHUB_REDIRECT_URI` | GitHub OAuth credentials. |

A provider button appears only when the module is enabled and that provider has a client ID, client secret, and redirect URI.

## Support, SMS, and realtime

| Variable                                                 | Purpose                                             |
| -------------------------------------------------------- | --------------------------------------------------- |
| `PRODUCT_MODULE_SUPPORT`                                 | Turns the team support form on.                     |
| `SUPPORT_MAIL_ADDRESS`                                   | Optional inbox that receives support requests.      |
| `PRODUCT_MODULE_SMS`                                     | Marks SMS as available to product code.             |
| `SMS_DRIVER`                                             | Foundation driver. Default: `log`.                  |
| `SMS_FROM`                                               | Optional sender identity for a future provider.     |
| `PRODUCT_MODULE_REALTIME`                                | Marks realtime notifications as available.          |
| `BROADCAST_CONNECTION`                                   | Use `log` until realtime is enabled, then `reverb`. |
| `REVERB_APP_ID` / `REVERB_APP_KEY` / `REVERB_APP_SECRET` | Reverb application credentials.                     |
| `REVERB_HOST` / `REVERB_PORT` / `REVERB_SCHEME`          | Reverb server location.                             |

## Demo data

| Variable        | Purpose                                                                |
| --------------- | ---------------------------------------------------------------------- |
| `DEMO_ENABLED`  | Seeds the demo catalog when `true`. Removes demo records when `false`. |
| `DEMO_PASSWORD` | Shared password for seeded demo users. Default: `password`.            |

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

Keep `DEMO_ENABLED=false` on production unless a short, controlled test needs the catalog.

## Mail

Platform administrators can manage mail from `/platform/mail` after the first migration. Saved settings override the environment values below.

| Variable                                                                    | Purpose                                                             |
| --------------------------------------------------------------------------- | ------------------------------------------------------------------- |
| `MAIL_MAILER`                                                               | Fallback driver before platform settings are saved. Default: `log`. |
| `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME`                                      | Fallback sender identity.                                           |
| `POSTMARK_API_KEY`                                                          | Optional Postmark server token fallback.                            |
| `MAILGUN_DOMAIN` / `MAILGUN_USERNAME` / `MAILGUN_SECRET` / `MAILGUN_REGION` | Optional Mailgun SMTP fallback. Region is `us` or `eu`.             |

The platform mail form supports `log`, `smtp`, `postmark`, and `mailgun`. Postmark and Mailgun send through each provider's SMTP endpoint. Delivery can be `queue` or `request`. Every outgoing message is stored in the email log.

## Billing

Stripe remains the billing adapter:

- `STRIPE_KEY`
- `STRIPE_SECRET`
- `STRIPE_WEBHOOK_SECRET`
- `CASHIER_CURRENCY`
