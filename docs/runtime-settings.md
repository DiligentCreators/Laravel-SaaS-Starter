# Runtime settings

Mail and product integrations are configured from Central `/platform` after the first migrate. Saved values are stored in the database, encrypted when they are secrets, and loaded into Laravel `config()` at runtime.

`.env` is a fallback for first boot, CI, and containers. The application never rewrites `.env` from a web request.

Web Push is **not** implemented yet. A later phase will add encrypted Web Push settings with the same pattern.

## Tables and classes

| Concern | Table              | Reader                        | Applier                            | Platform UI         |
| ------- | ------------------ | ----------------------------- | ---------------------------------- | ------------------- |
| Mail    | `mail_settings`    | `App\Mail\MailSettings`       | `App\Mail\ApplyMailSettings`       | `/platform/mail`    |
| Product | `product_settings` | `App\Product\ProductSettings` | `App\Product\ApplyProductSettings` | `/platform/product` |

Models:

- `App\Models\MailSetting`
- `App\Models\ProductSetting`

Each table stores a single current row. `current()` returns `null` when the table is missing or the database is unavailable, so Artisan can still boot before migrate.

## Apply timing

`App\Providers\AppServiceProvider::configurePlatformSettings()` applies both settings:

1. During `boot()`, for HTTP requests and console commands.
2. On `Queue::before`, so queued mail and jobs see the latest saved settings.

After mail settings are applied, the active mailer is purged so the next send uses the new transport.

## What product settings control

Saved product settings override:

- Product name
- Tenant identification, central domain, and domain verification prefix
- Module flags
- Support address
- Socialite Google and GitHub credentials
- Stripe key, secret, webhook secret, and Cashier currency
- SMS driver and from identity
- Reverb credentials and host
- Demo catalog flag

Blank secret fields keep the stored secret. The platform module cannot be turned off from `/platform/product`.

## What mail settings control

Saved mail settings override:

- Driver: `log`, `smtp`, `postmark`, or `mailgun`
- From address and from name
- SMTP host, port, username, password, and scheme
- Postmark token and message stream
- Mailgun domain, region, username, and secret
- Delivery: `queue` or `request`

Postmark and Mailgun send through each provider's SMTP endpoint.

## Encrypted and hidden secrets

These columns use Laravel's `encrypted` cast and are listed in the model's hidden attributes.

Mail:

- `smtp_password`
- `postmark_token`
- `mailgun_secret`

Product:

- `google_client_secret`
- `github_client_secret`
- `stripe_key`
- `stripe_secret`
- `stripe_webhook_secret`
- `reverb_app_secret`

The platform forms never receive the raw secret. They receive flags such as:

- `smtp_password_configured`
- `postmark_token_configured`
- `mailgun_secret_configured`
- `stripe_secret_configured`
- `stripe_webhook_secret_configured`
- `google_client_secret_configured`

A blank secret input means "leave the current value unchanged".

## Stripe webhooks

`POST /stripe/webhook` verifies the Cashier signature with `config('cashier.webhook.secret')`.

`ApplyProductSettings` copies a saved `stripe_webhook_secret` into that config value, falling back to `STRIPE_WEBHOOK_SECRET` from `.env` when the saved value is empty.

If no webhook secret is configured, the webhook controller rejects the request.

A later phase will add explicit tests that a webhook signed with the encrypted database secret is accepted and that `.env` remains the fallback when no database secret is saved.

## Current cache gap

`MailSettings::current()` and `ProductSettings::current()` query the database on every apply. They also check whether the settings table exists.

A later phase will add safe settings caching and automatic invalidation on save so runtime settings do not hit the database redundantly on every request.

## Fallback environment variables

Use `.env` only as fallback. Do not treat these as the normal setup path after a platform admin can sign in.

Mail fallback:

- `MAIL_MAILER`
- `MAIL_FROM_ADDRESS`
- `MAIL_FROM_NAME`
- `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME`
- `POSTMARK_API_KEY`
- `MAILGUN_DOMAIN`, `MAILGUN_USERNAME`, `MAILGUN_SECRET`, `MAILGUN_REGION`

Product fallback:

- `PRODUCT_NAME`
- `PRODUCT_TENANT_IDENTIFICATION`
- `PRODUCT_CENTRAL_DOMAIN`
- `PRODUCT_DOMAIN_VERIFICATION_PREFIX`
- `PRODUCT_MODULE_*`
- `SUPPORT_MAIL_ADDRESS`
- `GOOGLE_*`, `GITHUB_*`
- `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET`, `CASHIER_CURRENCY`
- `SMS_DRIVER`, `SMS_FROM`
- `REVERB_*`
- `DEMO_ENABLED`

Required `.env` work for a new install is application identity, URL, database credentials, and `APP_KEY`.

## Related docs

- [configuration.md](configuration.md)
- [creating-a-saas.md](creating-a-saas.md)
- [tenancy.md](tenancy.md)
