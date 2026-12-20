# Creating a new SaaS from this foundation

Use this repository as the shared starting point. Keep the foundation intact, then enable only the options the new product needs.

## 1. Create the application

1. Copy the repository into the new product.
2. Copy `.env.example` to `.env`.
3. Set `APP_NAME`, `PRODUCT_NAME`, `APP_URL`, and the database credentials.
4. Run `php artisan key:generate`, `php artisan migrate`, and `npm run build`.

## 2. Choose tenant URLs

Leave `PRODUCT_TENANT_IDENTIFICATION=path` unless the product needs host-based tenants.

- `path`: `/{team-slug}/dashboard`
- `subdomain`: `{team-slug}.{PRODUCT_CENTRAL_DOMAIN}` can resolve the tenant
- `custom`: verified customer hostnames can resolve the tenant

Enable `PRODUCT_MODULE_DOMAINS` when the product is ready to manage domains. The display of subdomain or custom URLs can be decided later for that product. Path URLs continue to work in every mode.

## 3. Choose modules

Keep the existing foundation modules enabled unless the product does not need them.

Turn these on only when required:

- Domains
- Social identity
- Support
- SMS
- Realtime

A disabled optional module stays in the codebase and can be enabled later without rebuilding the foundation.

## 4. Configure integrations

- Add Stripe keys before taking payments.
- Add Google or GitHub credentials before enabling Socialite.
- Set `SUPPORT_MAIL_ADDRESS` if support requests should also send email.
- Keep `SMS_DRIVER=log` until the product chooses an SMS provider.
- Keep `BROADCAST_CONNECTION=log` until realtime is enabled, then set the Reverb keys and `BROADCAST_CONNECTION=reverb`.

## 5. Add product-specific work

Build product features on top of teams, tenancy, billing, and the enabled modules. Do not rewrite historical migrations. Add new migrations for new product tables.

## 6. Check the result

Run `php artisan test --compact` and `composer test` before shipping the new SaaS.
