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

## Billing

Stripe remains the billing adapter:

- `STRIPE_KEY`
- `STRIPE_SECRET`
- `STRIPE_WEBHOOK_SECRET`
- `CASHIER_CURRENCY`
